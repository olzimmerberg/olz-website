<?php

declare(strict_types=1);

namespace Olz\Tests\IntegrationTests\Command;

use Doctrine\ORM\EntityManagerInterface;
use Olz\Command\SyncSolvEventsCommand;
use Olz\Common\Utils\WithUtilsCache;
use Olz\Entity\SolvEvent;
use Olz\Fetchers\SolvFetcher;
use Olz\Tests\Fake\FakeSolvFetcher;
use Olz\Tests\IntegrationTests\Common\IntegrationTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

class FakeSyncSolvEventsCommandIntegrationTestSolvFetcher extends FakeSolvFetcher {
    public function fetchEventsCsvForYear(int|string $year): ?string {
        return $this->getMockedResponse(
            "solv_events_{$year}",
            __DIR__,
            function () use ($year) {
                $real_fetcher = new SolvFetcher();
                return $real_fetcher->fetchEventsCsvForYear($year);
            }
        ) ?: null;
    }
}

/**
 * @internal
 *
 * @covers \Olz\Command\SyncSolvEventsCommand
 */
final class SyncSolvEventsCommandIntegrationTest extends IntegrationTestCase {
    public function testRun(): void {
        $this->withLockedDb(function () {
            $job = $this->getSut();
            WithUtilsCache::set('solvFetcher', new FakeSyncSolvEventsCommandIntegrationTestSolvFetcher());
            $input = new ArrayInput(['year' => '2020']);
            $output = new BufferedOutput();

            $result = $job->run($input, $output);

            $this->assertSame([
                'INFO Running command Olz\Command\SyncSolvEventsCommand...',
                'INFO Syncing SOLV events for 2020...',
                'INFO Successfully read CSV: id;fixture_type;start_date;end_date;discipline_slug;distance_slug;terrain_slug;name;is_night;short_code;classification_slug;championship_slug;format_slug;map_name;location_name;coords_wgs84;clubs;end_of_registration;region_slug;sponsors;entry_portal_slug;... (1074).',
                'INFO Parsed 3 events out of CSV.',
                'INFO INSERTED 10241',
                'INFO INSERTED 10563',
                'INFO INSERTED 10317',
                'INFO DELETED 12345',
                'INFO Successfully ran command Olz\Command\SyncSolvEventsCommand.',
            ], $this->getLogs());

            $this->assertSame(Command::SUCCESS, $result);

            $entity_manager = $this->getEntityManager();
            $solv_event_repo = $entity_manager->getRepository(SolvEvent::class);
            $all_events = $solv_event_repo->findAll();

            $this->assertSame([
                '6. Nationaler OL 🥶',
                '59. Schweizer 5er Staffel',
                'Zimmerberg Berg-OL',
                '13. Zimmerberg-OL / JOM-Schlusslauf',
                '4. Milchsuppe-Abend OL 2020',
            ], array_map(function ($event) {
                return $event->getName();
            }, $all_events));
        });
    }

    protected function getSut(): SyncSolvEventsCommand {
        // @phpstan-ignore-next-line
        return self::getContainer()->get(SyncSolvEventsCommand::class);
    }

    protected function getEntityManager(): EntityManagerInterface {
        // @phpstan-ignore-next-line
        return self::getContainer()->get(EntityManagerInterface::class);
    }
}
