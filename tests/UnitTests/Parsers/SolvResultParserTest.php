<?php

declare(strict_types=1);

namespace Olz\Tests\UnitTests\Parsers;

use Olz\Parsers\SolvResultParser;
use Olz\Tests\UnitTests\Common\UnitTestCase;

/**
 * @internal
 *
 * @covers \Olz\Parsers\SolvResultParser
 */
final class SolvResultParserTest extends UnitTestCase {
    private string $race_result_lists_path = __DIR__.'/data/race_result_lists_01a26f9d-3e30-7391-b916-e61a6727a8b8.json';

    private string $result_list_path = __DIR__.'/data/result_list_01a26fbd-d5d9-76f5-8b70-b6fc827a99b5.json';

    public function testParseRaceResultListsJson(): void {
        $content = file_get_contents($this->race_result_lists_path) ?: '';
        $parser = new SolvResultParser();

        $lists = $parser->parse_solv_result_lists_json($content);

        $this->assertSame([
            [
                'id' => '01a26fbd-d5d9-76f5-8b70-b6fc827a99b5',
                'legacy_id' => 5377,
                'type' => 'default',
                'is_provisional' => false,
                'is_published' => true,
                'has_split_times' => true,
            ],
            [
                'id' => '01a26fbd-0000-0000-0000-000000000001',
                'legacy_id' => 5378,
                'type' => 'default',
                'is_provisional' => true,
                'is_published' => false,
                'has_split_times' => false,
            ],
            [
                'id' => '01a26fbd-0000-0000-0000-000000000002',
                'legacy_id' => 5379,
                'type' => 'leg',
                'is_provisional' => false,
                'is_published' => true,
                'has_split_times' => true,
            ],
        ], $lists);
    }

    public function testParseResultListsInvalidJson(): void {
        $parser = new SolvResultParser();

        try {
            $parser->parse_solv_result_lists_json('invalid-json');
            $this->fail('Error expected');
        } catch (\Exception $exc) {
            $this->assertSame(
                "Invalid JSON in parse_solv_result_lists_json: Syntax error\n\ninvalid-json",
                $exc->getMessage()
            );
        }
    }

    public function testParseResultListsEmptyRootDict(): void {
        $parser = new SolvResultParser();

        $this->assertSame([], $parser->parse_solv_result_lists_json('{}'));
    }

    public function testParseResultListsNotAnArray(): void {
        $parser = new SolvResultParser();

        $this->assertSame([], $parser->parse_solv_result_lists_json('{"data": 3}'));
    }

    public function testParseResultListsEmpty(): void {
        $parser = new SolvResultParser();

        $this->assertSame([], $parser->parse_solv_result_lists_json('{"data": []}'));
    }

    public function testParseResultListsWithoutId(): void {
        $parser = new SolvResultParser();

        $this->assertSame([], $parser->parse_solv_result_lists_json('{"data": [{}]}'));
    }

    public function testParseResultListJson(): void {
        $content = file_get_contents($this->result_list_path) ?: '';
        $parser = new SolvResultParser();

        $results = $parser->parse_solv_result_list_json($content);

        // Non-Zimmerberg entries (Gruen: Lawrie Vieli; BLAU: all entries;
        // Hellrot: Lorenz Eugster) are filtered out.
        $this->assertCount(5, $results);

        $first_result = $results[0];
        $this->assertSame(0, $first_result->getPerson());
        $this->assertSame('Gruen', $first_result->getClass());
        $this->assertSame(1, $first_result->getRank());
        $this->assertSame('Benjamin Klieber', $first_result->getName());
        $this->assertSame('08', $first_result->getBirthYear());
        $this->assertSame('Hausen am Albis', $first_result->getDomicile());
        $this->assertSame('OL Zimmerberg', $first_result->getClub());
        $this->assertSame(1189, $first_result->getResult());
        $this->assertSame('[{"control_code":"47","sequence":1,"status":"OK","time":"94.000"},{"control_code":"61","sequence":7,"status":"OK","time":"412.000"},{"control_code":"99","sequence":12,"status":"OK","time":"1160.000"}]', $first_result->getSplits());
        $this->assertSame(99, $first_result->getLastControlCode());
        $this->assertSame(29, $first_result->getFinishSplit());
        $this->assertSame(2500, $first_result->getClassDistance());
        $this->assertSame(90, $first_result->getClassElevation());
        $this->assertSame(12, $first_result->getClassControlCount());
        // Competitor count is the total number of entries in the class,
        // including filtered-out entries.
        $this->assertSame(4, $first_result->getClassCompetitorCount());

        $this->assertSame('Bigna Hotz', $results[1]->getName());
        $this->assertSame('09', $results[1]->getBirthYear());
        $this->assertSame(4, $results[1]->getRank());
        $this->assertSame(1310, $results[1]->getResult());
        $this->assertSame(27, $results[1]->getFinishSplit());
        $this->assertSame(99, $results[1]->getLastControlCode());

        // DidNotFinish Zimmerberg entries are kept, with no time or finish split.
        $this->assertSame('Jorin Mohn', $results[2]->getName());
        $this->assertSame('09', $results[2]->getBirthYear());
        $this->assertSame(0, $results[2]->getRank());
        $this->assertSame(-1, $results[2]->getResult());
        $this->assertSame(0, $results[2]->getFinishSplit());
        $this->assertSame(99, $results[2]->getLastControlCode());
        $this->assertSame('OL Zimmerberg', $results[2]->getClub());

        $this->assertSame('Tim Attinger', $results[3]->getName());
        $this->assertSame('Hellrot', $results[3]->getClass());
        $this->assertSame(1, $results[3]->getRank());
        $this->assertSame(2378, $results[3]->getResult());
        $this->assertSame(32, $results[3]->getFinishSplit());
        $this->assertSame(3500, $results[3]->getClassDistance());
        $this->assertSame(170, $results[3]->getClassElevation());
        $this->assertSame(14, $results[3]->getClassControlCount());
        $this->assertSame(3, $results[3]->getClassCompetitorCount());

        $this->assertSame('Sara Rüegg', $results[4]->getName());
        $this->assertSame('Hellrot', $results[4]->getClass());
        $this->assertSame(2, $results[4]->getRank());
        $this->assertSame(2518, $results[4]->getResult());
        $this->assertSame(45, $results[4]->getFinishSplit());
    }

    public function testParseResultListFiltersNonZimmerbergEntries(): void {
        $content = file_get_contents($this->result_list_path) ?: '';
        $parser = new SolvResultParser();

        $names = array_map(fn ($result) => $result->getName(), $parser->parse_solv_result_list_json($content));

        $this->assertNotContains('Lawrie Vieli', $names);
        $this->assertNotContains('Ladina Gasser', $names);
        $this->assertNotContains('Lavio Müller', $names);
        $this->assertNotContains('Lorenz Eugster', $names);
    }

    public function testParseResultListWithoutSplits(): void {
        $parser = new SolvResultParser();
        $json = <<<'ZZZZZZZZZZ'
            {"data": {"result_list_classes": [{
                "short_name": "H10",
                "course_length": 1600,
                "course_climb": 10,
                "course_control_count": 17,
                "entries": [{
                    "firstname": "Martin",
                    "lastname": "Tester",
                    "birth_year": 2010,
                    "city": "Richterswil",
                    "time": "664.000",
                    "position": 4,
                    "clubs": [{"name": {"de": "OL Zimmerberg"}}],
                    "split_times": []
                }]
            }]}}
            ZZZZZZZZZZ;

        $results = $parser->parse_solv_result_list_json($json);

        $this->assertCount(1, $results);
        $this->assertSame('', $results[0]->getSplits());
        $this->assertSame(0, $results[0]->getLastControlCode());
        $this->assertSame(0, $results[0]->getFinishSplit());
        $this->assertSame(664, $results[0]->getResult());
    }

    public function testParseResultListInvalidJson(): void {
        $parser = new SolvResultParser();

        try {
            $parser->parse_solv_result_list_json('invalid-json');
            $this->fail('Error expected');
        } catch (\Exception $exc) {
            $this->assertSame(
                "Invalid JSON in parse_solv_result_list_json: Syntax error\n\ninvalid-json",
                $exc->getMessage()
            );
        }
    }

    public function testParseResultListEmptyRootDict(): void {
        $parser = new SolvResultParser();

        $this->assertSame([], $parser->parse_solv_result_list_json('{}'));
    }

    public function testParseResultListNoClasses(): void {
        $parser = new SolvResultParser();

        $this->assertSame([], $parser->parse_solv_result_list_json('{"data": {"result_list_classes": 3}}'));
    }
}
