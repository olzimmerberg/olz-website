<?php

declare(strict_types=1);

namespace Olz\Tests\UnitTests\Common\Utils;

use Olz\Common\Utils\StatisticsUtils;
use Olz\Entity\Measurement;
use Olz\Tests\Fake\Entity\FakeMeasurementRepository;
use Olz\Tests\UnitTests\Common\UnitTestCase;

/**
 * @internal
 *
 * @covers \Olz\Common\Utils\StatisticsUtils
 */
final class StatisticsUtilsTest extends UnitTestCase {
    public function testRenderChart(): void {
        $measurement = new Measurement();
        $measurement->setName('num_members');
        $measurement->setYear(2020);
        $measurement->setMonth(3);
        $measurement->setValue(42.0);
        $measurement->setVersion(1);
        /** @var FakeMeasurementRepository $measurement_repo */
        $measurement_repo = $this->entityManager()->getRepository(Measurement::class);
        $measurement_repo->entitiesToBeFoundForQuery = fn (array $criteria): array => [$measurement];
        $statistics_utils = new StatisticsUtils();

        $html = $statistics_utils->renderChart('Titel', 'Beschreibung', [
            ['label' => 'Mitglieder', 'names' => ['num_members'], 'color' => '#123456'],
        ]);

        $this->assertStringContainsString("<div class='content-full'>", $html);
        $this->assertStringContainsString('<h2>Titel</h2>', $html);
        $this->assertStringContainsString('<p>Beschreibung</p>', $html);
        $this->assertStringContainsString("<svg class='olz-verein-statistik'", $html);
        $this->assertStringContainsString("aria-label='Titel'", $html);
        $this->assertStringContainsString('Mitglieder', $html);
        $this->assertStringContainsString('#123456', $html);
    }

    public function testRenderChartSvgWithoutData(): void {
        /** @var FakeMeasurementRepository $measurement_repo */
        $measurement_repo = $this->entityManager()->getRepository(Measurement::class);
        $measurement_repo->entitiesToBeFoundForQuery = fn (array $criteria): array => [];
        $statistics_utils = new StatisticsUtils();

        $svg = $statistics_utils->renderChartSvg([
            ['label' => 'Leer', 'names' => ['nonexistent']],
        ]);

        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringContainsString('Leer', $svg);
    }
}
