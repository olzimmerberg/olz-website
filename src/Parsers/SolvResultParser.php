<?php

namespace Olz\Parsers;

use Olz\Entity\SolvResult;

class SolvResultParser {
    /**
     * Parses the result lists published for a race by the gateway.
     *
     * @return list<array{id: string, legacy_id: int, type: string, is_provisional: bool, is_published: bool, has_split_times: bool}>
     */
    public function parse_solv_result_lists_json(string $json_content): array {
        $data = $this->decodeJson($json_content, __FUNCTION__);
        $result_lists = $data['data'] ?? null;
        if (!is_array($result_lists)) {
            return [];
        }
        $lists = [];
        foreach ($result_lists as $item) {
            if (!is_array($item)) {
                continue;
            }
            $id = $item['id'] ?? null;
            if (!is_string($id) || $id === '') {
                continue;
            }
            $lists[] = [
                'id' => $id,
                'legacy_id' => intval($item['legacy_id'] ?? 0),
                'type' => strval($item['type'] ?? ''),
                'is_provisional' => boolval($item['is_provisional'] ?? false),
                'is_published' => boolval($item['is_published'] ?? false),
                'has_split_times' => boolval($item['has_split_times'] ?? false),
            ];
        }
        return $lists;
    }

    /**
     * Parses a single result list (including split times) into SOLV results.
     *
     * @return array<SolvResult>
     */
    public function parse_solv_result_list_json(string $json_content): array {
        $data = $this->decodeJson($json_content, __FUNCTION__);
        $result_list = $data['data'] ?? null;
        $classes = is_array($result_list) ? ($result_list['result_list_classes'] ?? null) : null;
        if (!is_array($classes)) {
            return [];
        }
        $results = [];
        foreach ($classes as $class_data) {
            if (!is_array($class_data)) {
                continue;
            }
            $class_name = strval($class_data['short_name'] ?? '') ?: $this->localizedName($class_data['name'] ?? null);
            $entries = $class_data['entries'] ?? [];
            if (!is_array($entries)) {
                continue;
            }
            $class_info = [
                'distance' => intval($class_data['course_length'] ?? 0),
                'elevation' => intval($class_data['course_climb'] ?? 0),
                'control_count' => intval($class_data['course_control_count'] ?? 0),
                'competitor_count' => count($entries),
            ];
            foreach ($entries as $entry) {
                if (!is_array($entry)) {
                    continue;
                }
                $position = $entry['position'] ?? null;
                $rank = is_numeric($position) ? intval($position) : 0;
                $first_club = is_array($entry['clubs'] ?? null) ? ($entry['clubs'][0] ?? null) : null;
                $club = is_array($first_club) ? $this->localizedName($first_club['name'] ?? null) : '';

                // The legacy results endpoint was queried with `club=OL Zimmerberg`
                // (which returned OL Zimmerberg members plus the class winners) and
                // the old parser then dropped non-Zimmerberg winners. The net effect
                // is that only entries with an OL Zimmerberg club are imported.
                if (!preg_match('/zimmerberg/i', $club)) {
                    continue;
                }
                $results[] = $this->entryToSolvResult($entry, $class_name, $class_info, $rank, $club);
            }
        }
        return $results;
    }

    /** @return array<string, mixed> */
    private function decodeJson(string $json_content, string $method): array {
        if (!json_validate($json_content, 512, JSON_INVALID_UTF8_IGNORE)) {
            $msg = json_last_error_msg();
            throw new \Exception("Invalid JSON in {$method}: {$msg}\n\n{$json_content}");
        }
        $data = json_decode($json_content, true, 512, JSON_INVALID_UTF8_SUBSTITUTE);
        return is_array($data) ? $data : [];
    }

    private function localizedName(mixed $name): string {
        if (is_array($name)) {
            return strval($name['de'] ?? $name['en'] ?? $name['fr'] ?? $name['it'] ?? '');
        }
        return is_string($name) ? $name : '';
    }

    /**
     * @param array<string, mixed>                                                            $entry
     * @param array{distance: int, elevation: int, control_count: int, competitor_count: int} $class_info
     */
    private function entryToSolvResult(array $entry, string $class_name, array $class_info, int $rank, string $club): SolvResult {
        $name = trim(trim(strval($entry['firstname'] ?? '')).' '.trim(strval($entry['lastname'] ?? '')));
        $birth_year_raw = $entry['birth_year'] ?? null;
        $birth_year = $birth_year_raw !== null ? substr(strval($birth_year_raw), -2) : '';
        $time_raw = $entry['time'] ?? null;
        $result = is_numeric($time_raw) ? intval(round(floatval($time_raw))) : -1;

        $split_times = $entry['split_times'] ?? [];
        $splits = is_array($split_times) && $split_times !== []
            ? (json_encode($split_times, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '')
            : '';
        $last_split = is_array($split_times) ? end($split_times) : false;
        $last_control_code = 0;
        $finish_split = 0;
        if (is_array($last_split)) {
            $last_control_code = intval($last_split['control_code'] ?? 0);
            $last_split_time = $last_split['time'] ?? null;
            if ($result >= 0 && is_numeric($last_split_time)) {
                $finish_split = $result - intval(round(floatval($last_split_time)));
            }
        }

        $solv_result = new SolvResult();
        $solv_result->setPerson(0);
        $solv_result->setClass(mb_substr($class_name, 0, 15));
        $solv_result->setRank($rank);
        $solv_result->setName(mb_substr($name, 0, 31));
        $solv_result->setBirthYear($birth_year);
        $solv_result->setDomicile(mb_substr(trim(strval($entry['city'] ?? '')), 0, 31));
        $solv_result->setClub(mb_substr($club, 0, 31));
        $solv_result->setResult($result);
        $solv_result->setSplits($splits);
        $solv_result->setLastControlCode($last_control_code);
        $solv_result->setFinishSplit($finish_split);
        $solv_result->setClassDistance($class_info['distance']);
        $solv_result->setClassElevation($class_info['elevation']);
        $solv_result->setClassControlCount($class_info['control_count']);
        $solv_result->setClassCompetitorCount($class_info['competitor_count']);
        return $solv_result;
    }
}
