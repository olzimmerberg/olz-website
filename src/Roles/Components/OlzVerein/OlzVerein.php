<?php

namespace Olz\Roles\Components\OlzVerein;

use Olz\Common\Components\OlzFooter\OlzFooter;
use Olz\Common\Components\OlzGraph\OlzGraph;
use Olz\Common\Components\OlzHeader\OlzHeader;
use Olz\Common\Components\OlzRootComponent;
use Olz\Common\Utils\HttpParams;
use Olz\Entity\Measurement;
use Olz\Roles\Components\OlzOrganigramm\OlzOrganigramm;

/** @extends HttpParams<array{von?: ?string}> */
class OlzVereinParams extends HttpParams {
}

/**
 * @phpstan-import-type Series from OlzGraph
 *
 * @extends OlzRootComponent<array{}>
 */
class OlzVerein extends OlzRootComponent {
    /** Sektion => covered ZIP codes (hardcoded for now). */
    private const SEKTION_ZIPS = [
        'Adliswil' => ['8134'],
        'Horgen' => ['8810', '8815', '8816'],
        'Langnau am Albis' => ['8135'],
        'Oberrieden' => ['8942'],
        'Richterswil' => ['8805', '8833', '8832'],
        'Thalwil' => ['8136', '8800', '8802', '8803'],
        'Wädenswil' => ['8804', '8820', '8824', '8825'],

        // 'Einsiedeln' => ['8840'],
        // 'Hausen a.A.' => ['8915'],
        // 'Affoltern a.A.' => ['8910'],
        'Zürich' => ['8000', '8032', '8045', '8038', '8050', '8003', '8048', '8047', '8055', '8057', '8041', '8052', '8049'],
    ];

    public function hasAccess(): bool {
        return true;
    }

    public function searchSqlWhenHasAccess(array $terms): string|array|null {
        $code_href = $this->envUtils()->getCodeHref();
        return $this->searchUtils()->getStaticResultQuery([
            'link' => "{$code_href}karten",
            'icon' => "{$code_href}assets/icns/link_map_16.svg",
            'title' => $this->getPageTitle(),
            'text' => $this->getPageDescription(),
        ], $terms);
    }

    public function getPageTitle(): string {
        return "Verein";
    }

    public function getPageDescription(): string {
        return "Die wichtigsten Kontaktadressen und eine Liste aller Vereinsorgane der OL Zimmerberg.";
    }

    public function getHtmlWhenHasAccess(mixed $args): string {
        $this->httpUtils()->validateGetParams(OlzVereinParams::class);
        $code_href = $this->envUtils()->getCodeHref();

        $out = OlzHeader::render([
            'title' => $this->getPageTitle(),
            'description' => $this->getPageDescription(),
            'canonical_url' => "{$code_href}verein",
        ]);

        $db = $this->dbUtils()->getDb();
        $result = $db->query("SELECT id, name FROM roles WHERE featured_position IS NOT NULL ORDER BY featured_position ASC");
        $featured_out = '';
        // @phpstan-ignore-next-line
        while ($row = $result->fetch_assoc()) {
            $id = $row['id'];
            $title = $row['name'];
            $featured_out .= "<div><b><a href='javascript:olz.highlightOrganigramm(&quot;role-{$id}&quot;)' class='linkint'>{$title}</a></b></div>";
        }
        $out .= "<div class='content-full'><h1>Verein</h1><div id='organigramm'>";
        $out .= <<<ZZZZZZZZZZ
            <h2>Häufig gesucht</h2>
            {$featured_out}
            <div>
                <br />
                <div><b>PC-Konto</b></div>
                <div><b>IBAN: </b>CH91 0900 0000 8525 6448 8</div>
                <div><b>Empfänger: </b>OL Zimmerberg, 8800 Thalwil</div>
            </div>
            ZZZZZZZZZZ;

        $out .= OlzOrganigramm::render();

        $out .= "</div></div>";

        if ($this->authUtils()->hasPermission('vorstand')) {
            $out .= $this->getStatistikDiagram();
        }

        $out .= OlzFooter::render();
        return $out;
    }

    private function getStatistikDiagram(): string {
        $sektion_series = $this->getSektionSeries();
        return implode('', [
            $this->renderChart(
                'Entwicklung Benutzer und Mitglieder',
                'Anzahl Website-Benutzer, aktiver Benutzer, Vereins-Mitglieder und Benutzer mit Mitgliedschaft.',
                [
                    ['label' => 'Vereins-Mitglieder', 'measurements' => ['num_members'], 'color' => '#008800'],
                    ['label' => 'Website-Benutzer', 'measurements' => ['num_users'], 'color' => '#0077cc'],
                    ['label' => 'Aktive Benutzer', 'measurements' => ['num_active_users'], 'color' => '#cc0000'],
                    ['label' => 'Benutzer mit Mitgliedschaft', 'measurements' => ['num_member_users'], 'color' => '#cc6600'],
                ],
            ),
            $this->renderChart(
                'Entwicklung Sektionen',
                'Anzahl Vereins-Mitglieder nach Sektion.',
                $sektion_series,
            ),
            $this->renderChart(
                'Entwicklung Trainings',
                'Durchschnittliche Anzahl Teilnehmer pro Training.',
                [
                    ['label' => 'Ø Trainings-Teilnahmen', 'measurements' => ['avg_training_participants'], 'color' => '#008800'],
                ],
            ),
            $this->renderChart(
                'Entwicklung Wettkämpfe',
                'Anzahl Teilnahmen an Orientierungslauf-Wettkämpfen (SOLV).',
                [
                    ['label' => 'SOLV-Teilnahmen', 'measurements' => ['num_solv_participations'], 'color' => '#008800'],
                ],
            ),
            $this->renderChart(
                'Entwicklung Termine',
                'Anzahl Termine auf der Website.',
                [
                    ['label' => 'Termine', 'measurements' => ['num_termine'], 'color' => '#008800'],
                ],
            ),
            $this->renderChart(
                'Entwicklung Website-Aktivität',
                'Anzahl News-Einträge auf der Website.',
                [
                    ['label' => 'News', 'measurements' => ['num_news'], 'color' => '#008800'],
                ],
            ),
        ]);
    }

    /** @return list<Series> */
    private function getSektionSeries(): array {
        $series = [];
        $sektion_zips = [];
        foreach (self::SEKTION_ZIPS as $label => $zips) {
            $series[] = [
                'label' => $label,
                'measurements' => array_map(fn (string $zip): string => "num_members_in_{$zip}", $zips),
            ];
            $sektion_zips = array_merge($sektion_zips, $zips);
        }
        $sektion_names = array_map(
            fn (string $zip): string => "num_members_in_{$zip}",
            $sektion_zips,
        );
        $measurement_repo = $this->entityManager()->getRepository(Measurement::class);
        $names = $measurement_repo->createQueryBuilder('m')
            ->select('DISTINCT m.name')
            ->where("m.name LIKE 'num_members_in_%'")
            ->andWhere('m.name NOT IN (:sektion_names)')
            ->setParameter('sektion_names', $sektion_names)
            ->getQuery()
            ->getSingleColumnResult()
        ;
        $series[] = [
            'label' => "Andere",
            'measurements' => $names,
            'color' => '#aaa',
        ];
        return $series;
    }

    /**
     * @param list<Series> $series
     */
    private function renderChart(
        string $title,
        string $description,
        array $series,
    ): string {
        return OlzGraph::render([
            'title' => $title,
            'description' => $description,
            'series' => $series,
        ], $this);
    }
}
