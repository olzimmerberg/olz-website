<?php

declare(strict_types=1);

namespace Olz\Tests\UnitTests\Common\Components;

use Olz\Common\Components\OlzGraph\OlzGraph;
use Olz\Entity\Measurement;
use Olz\Tests\Fake\Entity\FakeMeasurementRepository;
use Olz\Tests\UnitTests\Common\UnitTestCase;

/**
 * @internal
 *
 * @covers \Olz\Common\Components\OlzGraph\OlzGraph
 */
final class OlzGraphTest extends UnitTestCase {
    public function testGraph(): void {
        $measurement = new Measurement();
        $measurement->setName('num_members');
        $measurement->setYear(2020);
        $measurement->setMonth(3);
        $measurement->setValue(42.0);
        $measurement->setVersion(1);
        /** @var FakeMeasurementRepository $measurement_repo */
        $measurement_repo = $this->entityManager()->getRepository(Measurement::class);
        $measurement_repo->entitiesToBeFoundForQuery = fn (array $criteria): array => [$measurement];

        $olz_graph = new OlzGraph();
        $html = $olz_graph->getHtml($olz_graph->parseEmbed('Mitglieder=num_members'));

        $this->assertStringContainsString('<svg', $html);
        $this->assertStringContainsString('Mitglieder', $html);
    }

    public function testGraphYearly(): void {
        $measurement = new Measurement();
        $measurement->setName('num_members_in_8800');
        $measurement->setYear(2020);
        $measurement->setMonth(0);
        $measurement->setValue(42.0);
        $measurement->setVersion(1);
        /** @var FakeMeasurementRepository $measurement_repo */
        $measurement_repo = $this->entityManager()->getRepository(Measurement::class);
        $measurement_repo->entitiesToBeFoundForQuery = fn (array $criteria): array => [$measurement];

        $olz_graph = new OlzGraph();
        $html = $olz_graph->getHtml($olz_graph->parseEmbed('Thalwil=num_members_in_8800'));

        $this->assertStringContainsString('<polyline', $html);
        $this->assertStringContainsString("stroke-dasharray='4 4'", $html);
        $this->assertStringContainsString('Thalwil', $html);
    }

    public function testGraphEmpty(): void {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('GRAPH benötigt mindestens eine Messreihe');

        (new OlzGraph())->parseEmbed('');
    }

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

        $html = (new OlzGraph())->getHtml([
            'title' => 'Titel',
            'description' => 'Beschreibung',
            'series' => [
                ['label' => 'Mitglieder', 'measurements' => ['num_members'], 'color' => '#123456'],
            ],
        ]);

        $this->assertStringContainsString("<div class='content-full'>", $html);
        $this->assertStringContainsString('<h2>Titel</h2>', $html);
        $this->assertStringContainsString('<p>Beschreibung</p>', $html);
        $this->assertStringContainsString("<svg class='olz-verein-statistik'", $html);
        $this->assertStringContainsString("aria-label='Titel'", $html);
        $this->assertStringContainsString('Mitglieder', $html);
        $this->assertStringContainsString('#123456', $html);
    }

    public function testRenderChartSvgMonthlyAndYearly(): void {
        $monthly = new Measurement();
        $monthly->setName('num_members');
        $monthly->setYear(2020);
        $monthly->setMonth(3);
        $monthly->setValue(10.0);
        $monthly->setVersion(1);
        $yearly = new Measurement();
        $yearly->setName('num_members');
        $yearly->setYear(2019);
        $yearly->setMonth(0);
        $yearly->setValue(100.0);
        $yearly->setVersion(1);
        /** @var FakeMeasurementRepository $measurement_repo */
        $measurement_repo = $this->entityManager()->getRepository(Measurement::class);
        $measurement_repo->entitiesToBeFoundForQuery = fn (array $criteria): array => [$monthly, $yearly];

        $svg = (new OlzGraph())->renderChartSvg([
            ['label' => 'Mitglieder', 'measurements' => ['num_members'], 'color' => '#123456'],
        ]);

        $this->assertStringContainsString("stroke='#123456' stroke-width='2' />", $svg);
        $this->assertStringContainsString("stroke='#123456' stroke-width='2' stroke-dasharray='4 4' />", $svg);
    }

    public function testRenderChartSvgWithoutData(): void {
        /** @var FakeMeasurementRepository $measurement_repo */
        $measurement_repo = $this->entityManager()->getRepository(Measurement::class);
        $measurement_repo->entitiesToBeFoundForQuery = fn (array $criteria): array => [];

        $svg = (new OlzGraph())->renderChartSvg([
            ['label' => 'Leer', 'measurements' => ['nonexistent']],
        ]);

        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringContainsString('Leer', $svg);
    }
}
