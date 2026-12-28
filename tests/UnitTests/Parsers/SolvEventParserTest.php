<?php

declare(strict_types=1);

namespace Olz\Tests\UnitTests\Parsers;

use Olz\Parsers\SolvEventParser;
use Olz\Tests\UnitTests\Common\UnitTestCase;

/**
 * @internal
 *
 * @covers \Olz\Parsers\SolvEventParser
 */
final class SolvEventParserTest extends UnitTestCase {
    private string $fixtures_path = __DIR__.'/data/fixtures-swiss-orienteering.csv';
    private string $invalid_fixtures_path = __DIR__.'/data/fixtures-invalid.csv';
    private string $error_fixtures_path = __DIR__.'/data/fixtures-error.csv';

    public function testParseFixtures(): void {
        $fixtures = file_get_contents($this->fixtures_path) ?: '';
        $parser = new SolvEventParser();

        $solv_events = $parser->parse_solv_events_csv($fixtures);

        $this->assertNotNull($solv_events);
        // The fixture without a legacy_unique_id is skipped.
        $this->assertCount(2, $solv_events);

        $event = $solv_events[0];
        $this->assertSame(13693, $event->getSolvUid());
        $this->assertSame('01a26f9d-7d61-77a5-b450-36aee74d2cc2', $event->getSolvId());
        $this->assertSame('race', $event->getFixtureType());
        $this->assertSame('2026-12-29', $event->getDate()->format('Y-m-d'));
        $this->assertSame('2026-12-30', $event->getEndDate()?->format('Y-m-d'));
        $this->assertSame(2, $event->getDuration());
        $this->assertSame('ski', $event->getKind());
        $this->assertSame('night', $event->getDayNight());
        $this->assertSame(1, $event->getNational());
        $this->assertSame('sr', $event->getRegion());
        $this->assertSame('**A', $event->getType());
        $this->assertSame('Baschi Sprint Ski-OL', $event->getName());
        $this->assertSame('https://example.com/ausschreibung', $event->getLink());
        $this->assertSame('Ski-O Swiss', $event->getClub());
        $this->assertSame('Goms-Biel', $event->getMap());
        $this->assertSame('Biel (Goms VS)', $event->getLocation());
        $this->assertSame(659975, $event->getCoordX());
        $this->assertSame(145149, $event->getCoordY());
        $this->assertSame('2026-12-23', $event->getDeadline()?->format('Y-m-d'));
        $this->assertSame('pico-events', $event->getEntryportal());
        $this->assertSame('sprint', $event->getDistance());
        $this->assertSame('forest', $event->getTerrain());
        $this->assertSame('individual', $event->getFormat());
        $this->assertSame('', $event->getChampionship());
        $this->assertSame(1, $event->getIsRanking());
        $this->assertSame('01a26f9d-0000-0000-0000-000000000000', $event->getGroupedWith());
        $this->assertSame('Sponsor AG', $event->getSponsors());
        $this->assertSame('42', $event->getResultLists());
        $this->assertSame('43', $event->getStartLists());
        $this->assertSame('2026-12-19 21:28:15', $event->getLastModification()->format('Y-m-d H:i:s'));
        $this->assertNull($event->getStartLink());
        $this->assertNull($event->getRankLink());

        $second_event = $solv_events[1];
        $this->assertSame(13664, $second_event->getSolvUid());
        $this->assertSame('day', $second_event->getDayNight());
        $this->assertSame(0, $second_event->getNational());
        $this->assertSame(1, $second_event->getDuration());
        $this->assertSame('2027-01-10', $second_event->getEndDate()?->format('Y-m-d'));
        $this->assertSame(0, $second_event->getCoordX());
        $this->assertSame(0, $second_event->getCoordY());
        $this->assertNull($second_event->getDeadline());
        $this->assertSame('', $second_event->getLink());
        $this->assertSame('OLC Kapreolo', $second_event->getClub());
        $this->assertSame('ol-events', $second_event->getEntryportal());
        $this->assertSame('2027-01-05 10:00:00', $second_event->getLastModification()->format('Y-m-d H:i:s'));
    }

    public function testParseInvalidFixtures(): void {
        $fixtures = file_get_contents($this->invalid_fixtures_path) ?: '';
        $parser = new SolvEventParser();

        $solv_events = $parser->parse_solv_events_csv($fixtures);

        $this->assertNull($solv_events);
    }

    public function testParseErrorFixtures(): void {
        $fixtures = file_get_contents($this->error_fixtures_path) ?: '';
        $parser = new SolvEventParser();

        $solv_events = $parser->parse_solv_events_csv($fixtures);

        $this->assertNull($solv_events);
    }
}
