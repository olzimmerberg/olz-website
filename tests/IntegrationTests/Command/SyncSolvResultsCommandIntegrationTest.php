<?php

declare(strict_types=1);

namespace Olz\Tests\IntegrationTests\Command;

use Doctrine\ORM\EntityManagerInterface;
use Olz\Command\SyncSolvResultsCommand;
use Olz\Common\Utils\WithUtilsCache;
use Olz\Entity\SolvEvent;
use Olz\Entity\SolvPerson;
use Olz\Entity\SolvResult;
use Olz\Fetchers\SolvFetcher;
use Olz\Tests\Fake\FakeSolvFetcher;
use Olz\Tests\IntegrationTests\Common\IntegrationTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

class FakeSyncSolvResultsCommandIntegrationTestSolvFetcher extends FakeSolvFetcher {
    public function fetchRaceResultLists(string $race_id): ?string {
        return $this->getMockedResponse(
            "race_result_lists_{$race_id}",
            __DIR__,
            function () use ($race_id) {
                $real_fetcher = new SolvFetcher();
                return $real_fetcher->fetchRaceResultLists($race_id);
            }
        ) ?: null;
    }

    public function fetchResultList(string $result_list_id): ?string {
        return $this->getMockedResponse(
            "result_list_{$result_list_id}",
            __DIR__,
            function () use ($result_list_id) {
                $real_fetcher = new SolvFetcher();
                return $real_fetcher->fetchResultList($result_list_id);
            }
        ) ?: null;
    }
}

/**
 * @internal
 *
 * @covers \Olz\Command\SyncSolvResultsCommand
 */
final class SyncSolvResultsCommandIntegrationTest extends IntegrationTestCase {
    public function testRun(): void {
        $this->withLockedDb(function () {
            $job = $this->getSut();
            WithUtilsCache::set('solvFetcher', new FakeSyncSolvResultsCommandIntegrationTestSolvFetcher());
            $input = new ArrayInput(['year' => '2020']);
            $output = new BufferedOutput();

            $result = $job->run($input, $output);

            $this->assertSame([
                'INFO Running command Olz\Command\SyncSolvResultsCommand...',
                'INFO Syncing SOLV results for 2020...',
                'INFO SOLV events from DB: 1 results.',
                'INFO Event with SOLV ID id-12345 has new results.',
                'INFO Number of results fetched & parsed: 4',
                'INFO Successfully ran command Olz\Command\SyncSolvResultsCommand.',
            ], $this->getLogs());

            $this->assertSame(Command::SUCCESS, $result);

            $entity_manager = $this->getEntityManager();
            $solv_person_repo = $entity_manager->getRepository(SolvPerson::class);
            $all_persons = $solv_person_repo->findAll();
            $solv_result_repo = $entity_manager->getRepository(SolvResult::class);
            $all_results = $solv_result_repo->findAll();

            $this->assertSame([
                'Toni 😁 Thalwiler',
                'Hanna Horgener',
                'Walter Wädenswiler',
                'Regula Richterswiler',
            ], array_map(function ($person) {
                return $person->getName();
            }, $all_persons));

            // rank_link is updated via DQL, so clear the identity map first.
            $entity_manager->clear();
            $solv_event = $entity_manager->getRepository(SolvEvent::class)->find(3);
            $this->assertSame(
                'https://swiss-orienteering.ch/de/veranstaltungen/wettkaempfe/ranglisten/rangliste?fixtureId=id-12345&type=race&tab=results',
                $solv_event?->getRankLink()
            );

            $this->assertSame([
                '1 6822 HAL 1234 12',
                '2 6822 DAM 4321 43',
                '3 6822 HAK 4231 32',
                '1 7411 HAL 1234 12',
                '3 7411 HAK 4231 32',
                '4 7411 DAK 4321 43',
                '0 12345 Gruen 1189 29',
                '0 12345 Gruen 1310 27',
                '0 12345 Hellrot 2378 32',
                '0 12345 Hellrot 2518 45',
            ], array_map(function ($result) {
                $person = $result->getPerson();
                $event = $result->getEvent();
                $class = $result->getClass();
                $time = $result->getResult();
                $finish_split = $result->getFinishSplit();
                return "{$person} {$event} {$class} {$time} {$finish_split}";
            }, $all_results));

            $first_result = $all_results[6];
            $this->assertSame('Benjamin Klieber', $first_result->getName());
            $this->assertSame('08', $first_result->getBirthYear());
            $this->assertSame('Hausen am Albis', $first_result->getDomicile());
            $this->assertSame('OL Zimmerberg', $first_result->getClub());
            $this->assertSame(1, $first_result->getRank());
            $this->assertSame(99, $first_result->getLastControlCode());
            $this->assertSame(2500, $first_result->getClassDistance());
            $this->assertSame(90, $first_result->getClassElevation());
            $this->assertSame(12, $first_result->getClassControlCount());
            $this->assertSame(5, $first_result->getClassCompetitorCount());
            $this->assertSame(3, $first_result->getSolvEvent()?->getId());
            $this->assertStringContainsString('"control_code":"99"', $first_result->getSplits());
        });
    }

    public function testMultipleRunsDoNotDuplicateResults(): void {
        $this->withLockedDb(function () {
            $job = $this->getSut();
            WithUtilsCache::set('solvFetcher', new FakeSyncSolvResultsCommandIntegrationTestSolvFetcher());
            $input = new ArrayInput(['year' => '2020']);
            $output = new BufferedOutput();

            $job->run($input, $output);

            $entity_manager = $this->getEntityManager();
            $solv_result_repo = $entity_manager->getRepository(SolvResult::class);
            $count_after_first_run = count($solv_result_repo->findAll());

            // A second run (e.g. after an aborted sync) must not insert the
            // same results again.
            $job->run($input, $output);
            $count_after_second_run = count($solv_result_repo->findAll());

            $this->assertGreaterThan(0, $count_after_first_run);
            $this->assertSame($count_after_first_run, $count_after_second_run);
        });
    }

    protected function getSut(): SyncSolvResultsCommand {
        // @phpstan-ignore-next-line
        return self::getContainer()->get(SyncSolvResultsCommand::class);
    }

    protected function getEntityManager(): EntityManagerInterface {
        // @phpstan-ignore-next-line
        return self::getContainer()->get(EntityManagerInterface::class);
    }
}
