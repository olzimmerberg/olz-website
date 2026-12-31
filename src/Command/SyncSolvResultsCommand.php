<?php

namespace Olz\Command;

use Olz\Command\Common\OlzCommand;
use Olz\Entity\SolvEvent;
use Olz\Entity\SolvResult;
use Olz\Parsers\SolvResultParser;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'olz:sync-solv-results')]
class SyncSolvResultsCommand extends OlzCommand {
    private const RANK_LINK_TEMPLATE = 'https://swiss-orienteering.ch/de/veranstaltungen/wettkaempfe/ranglisten/rangliste?fixtureId=%s&type=race&tab=results';

    /** @return array<string> */
    protected function getAllowedAppEnvs(): array {
        return ['dev', 'test', 'staging', 'prod'];
    }

    protected function configure(): void {
        $this->addArgument('year', InputArgument::REQUIRED, 'Year (YYYY; 1996 or later)');
    }
    protected SolvResultParser $solvResultParser;

    public function __construct() {
        parent::__construct();
        $this->solvResultParser = new SolvResultParser();
    }

    public function setSolvResultParser(SolvResultParser $solvResultParser): void {
        $this->solvResultParser = $solvResultParser;
    }

    protected function handle(InputInterface $input, OutputInterface $output): int {
        $year = $input->getArgument('year');
        if (!preg_match('/^[0-9]{4}$/', $year) || intval($year) < 1996) {
            $this->logAndOutput("Invalid year: {$year}. Must be in format YYYY and 1996 or later.", level: 'notice');
            return Command::INVALID;
        }
        $year = intval($year);
        $this->syncSolvResultsForYear($year);
        return Command::SUCCESS;
    }

    public function syncSolvResultsForYear(int $year): void {
        $this->logAndOutput("Syncing SOLV results for {$year}...");
        $solv_event_repo = $this->entityManager()->getRepository(SolvEvent::class);
        $existing_solv_events = $solv_event_repo->getSolvEventsForYear($year);
        $num_events = count($existing_solv_events);
        $this->logAndOutput("SOLV events from DB: {$num_events} results.");

        foreach ($existing_solv_events as $solv_event) {
            $solv_id = $solv_event->getSolvId();
            // Legacy events without a new SOLV ID cannot be queried on the
            // gateway. Events with a rank link have already been synced.
            if ($solv_id === null || ($solv_event->getRankLink() ?? '') !== '') {
                continue;
            }
            $this->logAndOutput("Event with SOLV ID {$solv_id} has new results.");
            $lists_json = $this->solvFetcher()->fetchRaceResultLists($solv_id);
            $this->generalUtils()->checkNotNull($lists_json, "No race result lists JSON");
            $result_lists = $this->solvResultParser->parse_solv_result_lists_json($lists_json);

            $results = [];
            foreach ($result_lists as $result_list) {
                if ($result_list['type'] !== 'default' || $result_list['is_provisional'] || !$result_list['is_published']) {
                    continue;
                }
                $detail_json = $this->solvFetcher()->fetchResultList($result_list['id']);
                $this->generalUtils()->checkNotNull($detail_json, "No result list JSON");
                array_push($results, ...$this->solvResultParser->parse_solv_result_list_json($detail_json));
            }
            $results_count = count($results);
            $this->logAndOutput("Number of results fetched & parsed: {$results_count}");
            if ($results_count === 0) {
                continue;
            }

            $solv_uid = $solv_event->getSolvUid();
            // Remove any unassigned results left behind by an aborted
            // previous run, so that re-importing them does not create
            // duplicate rows.
            $solv_result_repo = $this->entityManager()->getRepository(SolvResult::class);
            $solv_result_repo->deleteUnassignedResultsForEvent($solv_uid);
            foreach ($results as $result) {
                $result->setEvent($solv_uid);
                $result->setSolvEvent($solv_event);
                try {
                    $this->entityManager()->persist($result);
                    $this->entityManager()->flush();
                } catch (\Exception $e) {
                    $this->logAndOutput("Result could not be inserted: {$result->getName()} - {$e->getMessage()}", level: 'warning');
                }
            }
            $rank_link = sprintf(self::RANK_LINK_TEMPLATE, $solv_id);
            $solv_event_repo->setResultForSolvEvent($solv_event, $rank_link);
        }
    }
}
