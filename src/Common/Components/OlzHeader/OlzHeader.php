<?php

namespace Olz\Common\Components\OlzHeader;

use Olz\Common\Components\OlzComponent;
use Olz\Common\Components\OlzHeaderWithoutRouting\OlzHeaderWithoutRouting;

/**
 * @extends OlzComponent<array{
 *   title?: string,
 *   description?: string,
 *   canonical_url?: string,
 *   norobots?: bool,
 *   auth_only?: bool,
 *   back_link?: ?string,
 *   skip_auth_menu?: bool,
 *   additional_headers?: list<string>,
 * }> */
class OlzHeader extends OlzComponent {
    public function getHtml(mixed $args): string {
        $is_insecure_nonlocal = !($_SERVER['HTTPS'] ?? false) && preg_match('/olzimmerberg\.ch/', $_SERVER['HTTP_HOST']);
        $host_has_www = preg_match('/www\./', $_SERVER['HTTP_HOST']);
        $host = str_replace('www.', '', $_SERVER['HTTP_HOST']);
        if ($is_insecure_nonlocal || $host_has_www) {
            $request_uri = $_SERVER['REQUEST_URI'];
            $this->httpUtils()->redirect("https://{$host}{$request_uri}", ['status' => 308]);
        }
        return OlzHeaderWithoutRouting::render($args, $this);
    }
}
