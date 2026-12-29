<?php

declare(strict_types=1);

namespace Olz\Tests\UnitTests\Command;

use Olz\Command\SyncSolvResultsCommand;
use Olz\Common\Utils\WithUtilsCache;
use Olz\Entity\SolvEvent;
use Olz\Entity\SolvResult;
use Olz\Fetchers\SolvFetcher;
use Olz\Tests\UnitTests\Common\UnitTestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

class FakeSyncSolvResultsCommandSolvFetcher extends SolvFetcher {
    public function fetchRaceResultLists(string $race_id): ?string {
        switch ($race_id) {
            case 'id-old':
                return <<<'ZZZZZZZZZZ'
                    {"data": [
                        {"id": "result-list-1234", "legacy_id": 1234, "type": "default", "is_provisional": false, "is_published": true, "has_split_times": true},
                        {"id": "result-list-1236", "legacy_id": 1236, "type": "default", "is_provisional": true, "is_published": false, "has_split_times": false},
                        {"id": "result-list-1237", "legacy_id": 1237, "type": "leg", "is_provisional": false, "is_published": true, "has_split_times": true}
                    ]}
                    ZZZZZZZZZZ;
            default:
                return "{}";
        }
    }

    public function fetchResultList(string $result_list_id): ?string {
        switch ($result_list_id) {
            case 'result-list-1234':
                return <<<'ZZZZZZZZZZ'
                    {"data": {"result_list_classes": [
                        {
                            "short_name": "H10",
                            "name": {"de": "H10"},
                            "course_length": 1600,
                            "course_climb": 10,
                            "course_control_count": 17,
                            "entries": [
                                {
                                    "firstname": "Thurgauer",
                                    "lastname": "Gewinner",
                                    "birth_year": 2010,
                                    "city": "Thundorf",
                                    "time": "554.000",
                                    "position": 1,
                                    "clubs": [{"name": {"de": "thurgorienta"}}],
                                    "split_times": [{"control_code": "190", "sequence": 17, "status": "OK", "time": "523.000"}]
                                },
                                {
                                    "firstname": "Martin",
                                    "lastname": "Tester",
                                    "birth_year": 2010,
                                    "city": "Richterswil",
                                    "time": "664.000",
                                    "position": 4,
                                    "clubs": [{"name": {"de": "OL Zimmerberg"}}],
                                    "split_times": [
                                        {"control_code": "131", "sequence": 1, "status": "OK", "time": "38.000"},
                                        {"control_code": "190", "sequence": 17, "status": "OK", "time": "633.000"}
                                    ]
                                }
                            ]
                        },
                        {
                            "short_name": "H12",
                            "name": {"de": "H12"},
                            "course_length": 1900,
                            "course_climb": 10,
                            "course_control_count": 20,
                            "entries": [
                                {
                                    "firstname": "Unser",
                                    "lastname": "Gewinner",
                                    "birth_year": 2008,
                                    "city": "Oberrieden",
                                    "time": "702.000",
                                    "position": 1,
                                    "clubs": [{"name": {"de": "OL Zimmerberg"}}],
                                    "split_times": [{"control_code": "190", "sequence": 20, "status": "OK", "time": "670.000"}]
                                },
                                {
                                    "firstname": "Toni",
                                    "lastname": "Pfister",
                                    "birth_year": 2009,
                                    "city": "Horgen",
                                    "time": "825.000",
                                    "position": 9,
                                    "clubs": [{"name": {"de": "OL Zimmerberg"}}],
                                    "split_times": [{"control_code": "190", "sequence": 20, "status": "OK", "time": "800.000"}]
                                }
                            ]
                        }
                    ]}}
                    ZZZZZZZZZZ;
            default:
                return "{}";
        }
    }
}

/**
 * @internal
 *
 * @covers \Olz\Command\SyncSolvResultsCommand
 */
final class SyncSolvResultsCommandTest extends UnitTestCase {
    public function testSyncSolvResultsCommand(): void {
        $solv_fetcher = new FakeSyncSolvResultsCommandSolvFetcher();

        $input = new ArrayInput(['year' => '2020']);
        $output = new BufferedOutput();

        $job = new SyncSolvResultsCommand();
        $job->setSolvFetcher($solv_fetcher);
        $job->run($input, $output);

        $this->assertSame([
            'INFO Running command Olz\Command\SyncSolvResultsCommand...',
            'INFO Syncing SOLV results for 2020...',
            'INFO SOLV events from DB: 2 results.',
            'INFO Event with SOLV ID id-old has new results.',
            'INFO Number of results fetched & parsed: 3',
            'INFO Successfully ran command Olz\Command\SyncSolvResultsCommand.',
        ], $this->getLogs());

        $entity_manager = WithUtilsCache::get('entityManager');
        $flushed = $entity_manager->flushed_persisted;
        $this->assertCount(3, $flushed);

        $solv_event_repo = $entity_manager->getRepository(SolvEvent::class);
        $this->assertSame([
            20201 => 'https://swiss-orienteering.ch/de/veranstaltungen/wettkaempfe/ranglisten/rangliste?fixtureId=id-old&type=race&tab=results',
        ], $solv_event_repo->updatedRankIdBySolvEventId);
        $solv_result_repo = $entity_manager->getRepository(SolvResult::class);
        $this->assertSame([20201], $solv_result_repo->deletedUnassignedResultsForEventUids);
        $this->assertSame('Martin Tester', $flushed[0]->getName());
        $this->assertSame('Unser Gewinner', $flushed[1]->getName());
        $this->assertSame('Toni Pfister', $flushed[2]->getName());
        foreach ($flushed as $result) {
            $this->assertSame(20201, $result->getEvent());
            $this->assertSame(20201, $result->getSolvEvent()?->getId());
        }
        $this->assertSame('[{"control_code":"131","sequence":1,"status":"OK","time":"38.000"},{"control_code":"190","sequence":17,"status":"OK","time":"633.000"}]', $flushed[0]->getSplits());
        $this->assertSame(190, $flushed[0]->getLastControlCode());
        $this->assertSame(31, $flushed[0]->getFinishSplit());
    }
}
