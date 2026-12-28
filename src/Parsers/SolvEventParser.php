<?php

namespace Olz\Parsers;

use Olz\Common\Utils\WithUtilsTrait;
use Olz\Entity\SolvEvent;

class SolvEventParser {
    use WithUtilsTrait;

    /**
     * Parses the CSV export of the public "fixtures" endpoint of
     * gateway.swiss-orienteering.ch.
     *
     * @return array<SolvEvent>
     */
    public function parse_solv_events_csv(string $csv_content): ?array {
        $rows = $this->parseCsv($csv_content);
        if ($rows === null) {
            return null;
        }
        $header = array_shift($rows);
        if ($header === null) {
            return null;
        }
        $num_header = count($header);
        if ($num_header <= 3) {
            return null;
        }
        // Without the key columns this is not a fixtures CSV (e.g. an error
        // page). Abort instead of returning an empty list, which would make
        // the sync delete all events for the year.
        if (!in_array('legacy_unique_id', $header, true) || !in_array('start_date', $header, true)) {
            return null;
        }
        $solv_events = [];
        foreach ($rows as $row) {
            $record = [];
            for ($col_index = 0; $col_index < $num_header; $col_index++) {
                $csv_column_name = $header[$col_index] ?? '';
                $record[$csv_column_name] = $row[$col_index] ?? '';
            }
            $solv_uid = intval($record['legacy_unique_id'] ?? '');
            $start_date_raw = $record['start_date'] ?? '';
            // Without a legacy ID or a start date, the fixture cannot be keyed.
            if ($solv_uid <= 0 || $start_date_raw === '') {
                continue;
            }
            $solv_events[] = $this->recordToSolvEvent($solv_uid, $record);
        }
        return $solv_events;
    }

    /** @param array<string, string> $record */
    private function recordToSolvEvent(int $solv_uid, array $record): SolvEvent {
        $start_date = $this->dateUtils()->sanitizeDateValue($record['start_date'] ?? '');
        if ($start_date === null) {
            throw new \Exception("No SolvEvent start_date for {$solv_uid}");
        }
        $end_date = $this->parseOptionalDate($record['end_date'] ?? '');
        [$coord_x, $coord_y] = $this->parseCoords($record['coords_wgs84'] ?? '');

        $solv_event = new SolvEvent();
        $solv_event->setSolvId(($record['id'] ?? '') ?: null);
        $solv_event->setSolvUid($solv_uid);
        $solv_event->setDate($start_date);
        $solv_event->setEndDate($end_date);
        $solv_event->setDuration($this->computeDuration($start_date, $end_date));
        $solv_event->setFixtureType($record['fixture_type'] ?? '');
        $solv_event->setKind($record['discipline_slug'] ?? '');
        $solv_event->setDistance($record['distance_slug'] ?? '');
        $solv_event->setTerrain($record['terrain_slug'] ?? '');
        $solv_event->setFormat($record['format_slug'] ?? '');
        $solv_event->setDayNight(match ($record['is_night'] ?? '') {
            '1' => 'night',
            '0' => 'day',
            default => '',
        });
        $solv_event->setNational($this->isNational($record['classification_slug'] ?? '') ? 1 : 0);
        $solv_event->setRegion($record['region_slug'] ?? '');
        $solv_event->setType($record['short_code'] ?? '');
        $solv_event->setChampionship($record['championship_slug'] ?? '');
        $solv_event->setIsRanking(intval($record['is_ranking_event'] ?? ''));
        $solv_event->setGroupedWith($record['grouped_with'] ?? '');
        $solv_event->setName($record['name'] ?? '');
        $solv_event->setLink($this->getFirstValue($record['urls'] ?? ''));
        $solv_event->setClub($this->getFirstValue($record['clubs'] ?? ''));
        $solv_event->setSponsors($record['sponsors'] ?? '');
        $solv_event->setMap($record['map_name'] ?? '');
        $solv_event->setLocation($record['location_name'] ?? '');
        $solv_event->setCoordX($coord_x);
        $solv_event->setCoordY($coord_y);
        $solv_event->setDeadline($this->parseDeadline($record['end_of_registration'] ?? ''));
        $solv_event->setEntryportal($record['entry_portal_slug'] ?? '');
        $solv_event->setStartLink(null);
        $solv_event->setStartLists($record['published_start_lists'] ?? '');
        $solv_event->setRankLink(null);
        $solv_event->setResultLists($record['published_result_lists'] ?? '');
        $solv_event->setLastModification($this->parseUpdatedAt($record['updated_at'] ?? ''));

        return $solv_event;
    }

    /** @return array<int, array<int, string>>|null */
    private function parseCsv(string $csv_content): ?array {
        $csv_content = preg_replace('/^\xEF\xBB\xBF/', '', $csv_content) ?? $csv_content;
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            return null;
        }
        fwrite($stream, $csv_content);
        rewind($stream);
        $rows = [];
        while (($row = fgetcsv($stream, null, ';', '"', '')) !== false) {
            if ($row === [null]) {
                continue;
            }
            $rows[] = array_map(fn ($value) => $value ?? '', $row);
        }
        fclose($stream);
        if (count($rows) <= 1) {
            return null;
        }
        return $rows;
    }

    private function isNational(string $classification_slug): bool {
        return str_starts_with($classification_slug, 'national');
    }

    private function getFirstValue(string $value): string {
        $parts = explode('|', $value);
        return trim($parts[0]);
    }

    private function computeDuration(\DateTime $start_date, ?\DateTime $end_date): int {
        if ($end_date === null || $end_date < $start_date) {
            return 1;
        }
        $diff = $end_date->diff($start_date);
        return intval($diff->days) + 1;
    }

    private function parseOptionalDate(string $value): ?\DateTime {
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        return $this->dateUtils()->sanitizeDateValue($value);
    }

    private function parseDeadline(string $value): ?\DateTime {
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        return $this->dateUtils()->sanitizeDateValue(substr($value, 0, 10));
    }

    private function parseUpdatedAt(string $value): \DateTime {
        $value = trim($value);
        if ($value === '') {
            return new \DateTime();
        }
        $normalized = str_replace('T', ' ', $value);
        $normalized = preg_replace('/([0-9]{2}:[0-9]{2}:[0-9]{2}).*$/', '$1', $normalized) ?? $normalized;
        return $this->dateUtils()->sanitizeDatetimeValue($normalized) ?? new \DateTime();
    }

    /**
     * The new endpoint provides WGS84 coordinates (`lat|lng`), while the
     * `solv_events` table stores CH1903 coordinates (as `coord_x` = easting,
     * `coord_y` = northing).
     *
     * @return array{0: int, 1: int}
     */
    private function parseCoords(string $coords_wgs84): array {
        $parts = explode('|', $coords_wgs84);
        $lat_raw = trim($parts[0]);
        $lng_raw = trim($parts[1] ?? '');
        if ($lat_raw === '' || $lng_raw === '') {
            return [0, 0];
        }
        $lat = floatval($lat_raw);
        $lng = floatval($lng_raw);
        if ($lat === 0.0 || $lng === 0.0) {
            return [0, 0];
        }
        $coord_x = intval(round($this->mapUtils()->WGStoCHy($lat, $lng)));
        $coord_y = intval(round($this->mapUtils()->WGStoCHx($lat, $lng)));
        return [$coord_x, $coord_y];
    }
}
