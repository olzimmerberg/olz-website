<?php

namespace Olz\Fetchers;

use Olz\Common\Utils\WithUtilsTrait;

class SolvFetcher {
    use WithUtilsTrait;

    private string $gateway_url = "https://gateway.swiss-orienteering.ch/";
    /** @var non-empty-string */
    protected static string $user_agent_string = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/111.0.0.0 Safari/537.36';

    public function fetchEventsCsvForYear(int|string $year): ?string {
        $this->sleep(3);

        $sane_year = intval($year);
        $path = "api/v1/public/activities/fixtures/csv";
        $query = "?from={$sane_year}-01-01&to={$sane_year}-12-31&fixture_type=race,training,event&sort_column=start_date&sort_order=asc";
        $url = "{$this->gateway_url}{$path}{$query}";

        $ch = $this->curlInit($url);
        $result = $this->httpUtils()->curlExec($ch);

        // The new endpoint serves UTF-8, so no re-encoding is needed.
        return $result ?: '';
    }

    public function fetchRaceResultLists(string $race_id): ?string {
        $this->sleep(3);

        $path = "api/v1/public/activities/races/{$race_id}/result-lists";
        $url = "{$this->gateway_url}{$path}";

        $ch = $this->curlInit($url);
        $result = $this->httpUtils()->curlExec($ch);

        // The gateway serves UTF-8, so no re-encoding is needed.
        return $result ?: '';
    }

    public function fetchResultList(string $result_list_id): ?string {
        $this->sleep(3);

        $path = "api/v1/public/activities/result-lists/{$result_list_id}";
        $query = "?split_times=1";
        $url = "{$this->gateway_url}{$path}{$query}";

        $ch = $this->curlInit($url);
        $result = $this->httpUtils()->curlExec($ch);

        // The gateway serves UTF-8, so no re-encoding is needed.
        return $result ?: '';
    }

    /** @param non-empty-string $url */
    protected function curlInit(string $url): \CurlHandle {
        $ch = $this->httpUtils()->curlInit($url, [
            'userAgent' => self::$user_agent_string,
        ]);
        curl_setopt($ch, CURLOPT_REFERER, 'https://swiss-orienteering.ch/');
        curl_setopt($ch, CURLOPT_AUTOREFERER, true);
        return $ch;
    }

    protected function sleep(int $seconds): void {
        sleep($seconds);
    }
}
