<?php

namespace Olz\Command;

use Olz\Command\Common\OlzCommand;
use Olz\Entity\SolvEvent;
use Olz\Entity\Termine\Termin;
use Olz\Parsers\SolvEventParser;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'olz:sync-solv-events')]
class SyncSolvEventsCommand extends OlzCommand {
    /** @return array<string> */
    protected function getAllowedAppEnvs(): array {
        return ['dev', 'test', 'staging', 'prod'];
    }

    protected function configure(): void {
        $this->addArgument('year', InputArgument::REQUIRED, 'Year (YYYY; 1996 or later)');
        $this->addOption(
            'backfill-only',
            null,
            InputOption::VALUE_NONE,
            'Only backfill the new SOLV ID (`solv_id`) for existing events; do not insert, update or delete.'
        );
    }

    protected SolvEventParser $solvEventParser;

    public function __construct() {
        parent::__construct();
        $this->solvEventParser = new SolvEventParser();
    }

    public function setSolvEventParser(SolvEventParser $solvEventParser): void {
        $this->solvEventParser = $solvEventParser;
    }

    protected function handle(InputInterface $input, OutputInterface $output): int {
        $year = $input->getArgument('year');
        if (!preg_match('/^[0-9]{4}$/', $year) || intval($year) < 1996) {
            $this->logAndOutput("Invalid year: {$year}. Must be in format YYYY and 1996 or later.", level: 'notice');
            return Command::INVALID;
        }
        $year = intval($year);
        $backfill_only = (bool) $input->getOption('backfill-only');
        $this->syncSolvEventsForYear($year, $backfill_only);
        return Command::SUCCESS;
    }

    public function syncSolvEventsForYear(int $year, bool $backfill_only = false): void {
        $this->logAndOutput("Syncing SOLV events for {$year}...");

        $csv = $this->solvFetcher()->fetchEventsCsvForYear($year);
        $this->generalUtils()->checkNotNull($csv, "No events CSV for year {$year}");

        $csv_excerpt = mb_substr($csv, 0, 255);
        $csv_length = mb_strlen($csv);
        $this->logAndOutput("Successfully read CSV: {$csv_excerpt}... ({$csv_length}).");

        $solv_events = $this->solvEventParser->parse_solv_events_csv($csv);
        if ($solv_events === null) {
            $this->logAndOutput("Could not parse events out of CSV.");
            return;
        }

        $solv_event_count = count($solv_events);
        $this->logAndOutput("Parsed {$solv_event_count} events out of CSV.");

        if ($backfill_only) {
            $this->backfillSolvIdsForYear($solv_events, $year);
            return;
        }

        $this->importSolvEventsForYear($solv_events, $year);
    }

    /** @param array<SolvEvent> $solv_events */
    private function backfillSolvIdsForYear(array $solv_events, int $year): void {
        $solv_event_repo = $this->entityManager()->getRepository(SolvEvent::class);
        $existing_solv_events = $solv_event_repo->getSolvEventsForYear($year);
        $existing_solv_events_index = [];
        foreach ($existing_solv_events as $existing_solv_event) {
            $existing_solv_events_index[$existing_solv_event->getSolvUid()] = $existing_solv_event;
        }
        $num_backfilled = 0;
        foreach ($solv_events as $solv_event) {
            $solv_uid = $solv_event->getSolvUid();
            $solv_id = $solv_event->getSolvId();
            $existing_solv_event = $existing_solv_events_index[$solv_uid] ?? null;
            if ($existing_solv_event === null || $solv_id === null) {
                continue;
            }
            if ($existing_solv_event->getSolvId() === $solv_id) {
                continue;
            }
            $existing_solv_event->setSolvId($solv_id);
            $this->logAndOutput("BACKFILLED ID {$solv_uid}");
            $num_backfilled++;
        }
        try {
            $this->entityManager()->flush();
        } catch (\Exception $e) {
            $this->logAndOutput("BACKFILL FLUSH FAILED: {$e}", level: 'error');
        }
        $this->logAndOutput("Backfilled {$num_backfilled} SOLV IDs for {$year}.");
    }

    /** @param array<SolvEvent> $solv_events */
    private function importSolvEventsForYear(array $solv_events, int $year): void {
        $solv_event_repo = $this->entityManager()->getRepository(SolvEvent::class);
        $termin_repo = $this->entityManager()->getRepository(Termin::class);
        $existing_solv_events = $solv_event_repo->getSolvEventsForYear($year);
        $existing_solv_events_index = [];
        foreach ($existing_solv_events as $existing_solv_event) {
            $existing_solv_id = $existing_solv_event->getSolvId();
            // Rows without a new SOLV ID cannot be matched; leave them alone.
            if ($existing_solv_id === null) {
                continue;
            }
            $existing_solv_events_index[$existing_solv_id] = $existing_solv_event;
        }
        $solv_id_still_exists = [];
        foreach ($existing_solv_events_index as $existing_solv_id => $existing_solv_event) {
            $solv_id_still_exists[$existing_solv_id] = false;
        }
        foreach ($solv_events as $solv_event) {
            $solv_id = $solv_event->getSolvId();
            if ($solv_id === null) {
                // Cannot key this fixture without the new SOLV ID.
                continue;
            }
            $solv_uid = $solv_event->getSolvUid();
            $solv_id_still_exists[$solv_id] = true;
            $existing_solv_event = $existing_solv_events_index[$solv_id] ?? null;
            $outdated = $existing_solv_event ? $solv_event->getLastModification() > $existing_solv_event->getLastModification() : false;
            if (!$existing_solv_event) {
                try {
                    $this->entityManager()->persist($solv_event);
                    $this->entityManager()->flush();
                    $this->logAndOutput("INSERTED {$solv_uid}");
                } catch (\Exception $e) {
                    $this->logAndOutput("INSERT FAILED {$solv_uid}: {$e}");
                }
            } elseif ($outdated) {
                $existing_solv_event->setDate($solv_event->getDate());
                $existing_solv_event->setDuration($solv_event->getDuration());
                $existing_solv_event->setKind($solv_event->getKind());
                $existing_solv_event->setDayNight($solv_event->getDayNight());
                $existing_solv_event->setNational($solv_event->getNational());
                $existing_solv_event->setRegion($solv_event->getRegion());
                $existing_solv_event->setType($solv_event->getType());
                $existing_solv_event->setName($solv_event->getName());
                $existing_solv_event->setLink($solv_event->getLink());
                $existing_solv_event->setClub($solv_event->getClub());
                $existing_solv_event->setMap($solv_event->getMap());
                $existing_solv_event->setLocation($solv_event->getLocation());
                $existing_solv_event->setCoordX($solv_event->getCoordX());
                $existing_solv_event->setCoordY($solv_event->getCoordY());
                $existing_solv_event->setDeadline($solv_event->getDeadline());
                $existing_solv_event->setEntryportal($solv_event->getEntryportal());
                $existing_solv_event->setSolvUid($solv_event->getSolvUid());
                $existing_solv_event->setSolvId($solv_event->getSolvId());
                $existing_solv_event->setFixtureType($solv_event->getFixtureType());
                $existing_solv_event->setEndDate($solv_event->getEndDate());
                $existing_solv_event->setDistance($solv_event->getDistance());
                $existing_solv_event->setTerrain($solv_event->getTerrain());
                $existing_solv_event->setFormat($solv_event->getFormat());
                $existing_solv_event->setChampionship($solv_event->getChampionship());
                $existing_solv_event->setIsRanking($solv_event->getIsRanking());
                $existing_solv_event->setGroupedWith($solv_event->getGroupedWith());
                $existing_solv_event->setSponsors($solv_event->getSponsors());
                $existing_solv_event->setResultLists($solv_event->getResultLists());
                $existing_solv_event->setStartLists($solv_event->getStartLists());
                $existing_solv_event->setLastModification($solv_event->getLastModification());

                $termine = $termin_repo->findBy(['solv_event' => $existing_solv_event]);
                foreach ($termine as $termin) {
                    $this->termineUtils()->updateTerminFromSolvEvent($termin, $existing_solv_event);
                }

                try {
                    $this->entityManager()->flush();
                    $this->logAndOutput("UPDATED {$solv_uid}");
                } catch (\Exception $e) {
                    $this->logAndOutput("UPDATE FAILED {$solv_uid}: {$e}");
                }
            }
        }
        foreach ($solv_id_still_exists as $existing_solv_id => $still_exists) {
            if (!$still_exists) {
                $existing_solv_event = $existing_solv_events_index[$existing_solv_id];
                $solv_uid = $existing_solv_event->getSolvUid();
                try {
                    $this->entityManager()->remove($existing_solv_event);
                    $this->entityManager()->flush();
                    $this->logAndOutput("DELETED {$solv_uid}");
                } catch (\Exception $e) {
                    $this->logAndOutput("DELETE FAILED {$solv_uid}: {$e}");
                }
            }
        }
    }
}
