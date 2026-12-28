<?php

declare(strict_types=1);

namespace Olz\Tests\UnitTests\Command;

use Olz\Command\SyncSolvEventsCommand;
use Olz\Common\Utils\WithUtilsCache;
use Olz\Fetchers\SolvFetcher;
use Olz\Tests\Fake\Entity\FakeSolvEvent;
use Olz\Tests\UnitTests\Common\UnitTestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

class FakeSyncSolvEventsCommandSolvFetcher extends SolvFetcher {
    public function fetchEventsCsvForYear(int|string $year): ?string {
        $header = 'id;fixture_type;start_date;end_date;discipline_slug;distance_slug;terrain_slug;name;is_night;short_code;classification_slug;championship_slug;format_slug;map_name;location_name;coords_wgs84;clubs;end_of_registration;region_slug;sponsors;entry_portal_slug;urls;is_ranking_event;grouped_with;published_result_lists;published_start_lists;legacy_unique_id;updated_at';
        switch ($year) {
            case 2020:
            case '2020':
                return
                "{$header}\n".
                "id-new;race;2020-04-01;2020-04-01;foot;;;Inserted Event;0;;ordinary;;individual;Dübendorf;Dübendorf;47.397|8.618;OLC Kapreolo;;zhsh;;pico-events;http://staging.olzimmerberg.ch;0;;;;20203;2020-03-13T09:13:27+01:00\n".
                "id-mod;race;2020-04-02;2020-04-02;foot;;;Modified Event (after);0;;ordinary;;individual;Sihlwald;Albispass;47.27|8.56;OL Zimmerberg;;zhsh;;pico-events;;0;;;;20202;2020-03-13T13:09:27+01:00";
            default:
                return "{$header}\n";
        }
    }
}

class FakeSyncSolvEventsCommandBackfillSolvFetcher extends SolvFetcher {
    public function fetchEventsCsvForYear(int|string $year): ?string {
        $header = 'id;fixture_type;start_date;end_date;discipline_slug;distance_slug;terrain_slug;name;is_night;short_code;classification_slug;championship_slug;format_slug;map_name;location_name;coords_wgs84;clubs;end_of_registration;region_slug;sponsors;entry_portal_slug;urls;is_ranking_event;grouped_with;published_result_lists;published_start_lists;legacy_unique_id;updated_at';
        switch ($year) {
            case 2020:
            case '2020':
                return
                "{$header}\n".
                "id-new;race;2020-04-01;2020-04-01;foot;;;Inserted Event;0;;ordinary;;individual;Dübendorf;Dübendorf;47.397|8.618;OLC Kapreolo;;zhsh;;pico-events;http://staging.olzimmerberg.ch;0;;;;20203;2020-03-13T09:13:27+01:00\n".
                "id-mod2;race;2020-04-02;2020-04-02;foot;;;Modified Event (after);0;;ordinary;;individual;Sihlwald;Albispass;47.27|8.56;OL Zimmerberg;;zhsh;;pico-events;;0;;;;20202;2020-03-13T13:09:27+01:00";
            default:
                return "{$header}\n";
        }
    }
}

/**
 * @internal
 *
 * @covers \Olz\Command\SyncSolvEventsCommand
 */
final class SyncSolvEventsCommandTest extends UnitTestCase {
    private string $csv_excerpt = 'id;fixture_type;start_date;end_date;discipline_slug;distance_slug;terrain_slug;name;is_night;short_code;classification_slug;championship_slug;format_slug;map_name;location_name;coords_wgs84;clubs;end_of_registration;region_slug;sponsors;entry_portal_slug;';

    public function testSyncSolvEventsCommand(): void {
        $solv_fetcher = new FakeSyncSolvEventsCommandSolvFetcher();

        $input = new ArrayInput(['year' => '2020']);
        $output = new BufferedOutput();

        $job = new SyncSolvEventsCommand();
        $job->setSolvFetcher($solv_fetcher);
        $job->run($input, $output);

        $this->assertSame([
            'INFO Running command Olz\Command\SyncSolvEventsCommand...',
            'INFO Syncing SOLV events for 2020...',
            "INFO Successfully read CSV: {$this->csv_excerpt}... (764).",
            'INFO Parsed 2 events out of CSV.',
            'INFO INSERTED 20203',
            'INFO UPDATED 20202',
            'INFO DELETED 20201',
            'INFO Successfully ran command Olz\Command\SyncSolvEventsCommand.',
        ], $this->getLogs());

        $entity_manager = WithUtilsCache::get('entityManager');
        $flushed = $entity_manager->flushed_persisted;
        $this->assertCount(1, $flushed);
        $this->assertSame(20203, $flushed[0]->getSolvUid());
        $this->assertSame('id-new', $flushed[0]->getSolvId());
        $this->assertSame('Inserted Event', $flushed[0]->getName());
        $this->assertSame('2020-03-13 09:13:27', $flushed[0]->getLastModification()->format('Y-m-d H:i:s'));

        $modified_event = FakeSolvEvent::withResults();
        $this->assertSame(20202, $modified_event->getSolvUid());
        $this->assertSame('id-mod', $modified_event->getSolvId());
        $this->assertSame('Modified Event (after)', $modified_event->getName());
        $this->assertSame('2020-03-13 13:09:27', $modified_event->getLastModification()->format('Y-m-d H:i:s'));

        $removed = $entity_manager->flushed_removed;
        $this->assertCount(1, $removed);
        $this->assertSame(20201, $removed[0]->getSolvUid());
    }

    public function testSyncSolvEventsCommandBackfillOnly(): void {
        $solv_fetcher = new FakeSyncSolvEventsCommandBackfillSolvFetcher();

        $input = new ArrayInput(['year' => '2020', '--backfill-only' => true]);
        $output = new BufferedOutput();

        $job = new SyncSolvEventsCommand();
        $job->setSolvFetcher($solv_fetcher);
        $job->run($input, $output);

        $this->assertSame([
            'INFO Running command Olz\Command\SyncSolvEventsCommand...',
            'INFO Syncing SOLV events for 2020...',
            "INFO Successfully read CSV: {$this->csv_excerpt}... (765).",
            'INFO Parsed 2 events out of CSV.',
            'INFO BACKFILLED ID 20202',
            'INFO Backfilled 1 SOLV IDs for 2020.',
            'INFO Successfully ran command Olz\Command\SyncSolvEventsCommand.',
        ], $this->getLogs());

        $entity_manager = WithUtilsCache::get('entityManager');
        // Backfill-only never inserts...
        $this->assertCount(0, $entity_manager->flushed_persisted);
        // ...and never deletes.
        $this->assertSame([], $entity_manager->flushed_removed);

        $backfilled_event = FakeSolvEvent::withResults();
        $this->assertSame(20202, $backfilled_event->getSolvUid());
        $this->assertSame('id-mod2', $backfilled_event->getSolvId());
        // Other fields must remain untouched.
        $this->assertSame('Event with results', $backfilled_event->getName());

        $untouched_event = FakeSolvEvent::withoutResults();
        $this->assertSame('id-old', $untouched_event->getSolvId());
    }
}
