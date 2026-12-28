<?php

namespace Olz\Common\Components\OlzTodo;

use Olz\Common\Components\OlzComponent;
use Olz\Common\Components\OlzEmbedInterface;

/**
 * @phpstan-type Args array{text: string}
 *
 * @extends OlzComponent<Args>
 *
 * @implements OlzEmbedInterface<Args>
 */
class OlzTodo extends OlzComponent implements OlzEmbedInterface {
    public function getHtml(mixed $args): string {
        $text = $args['text'];
        $display = $text !== '' ? $text : 'Diese Stelle muss noch angepasst werden.';
        $esc_display = htmlspecialchars($display, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return "<span class='olz-todo'>⚠️ TODO: {$esc_display}</span>";
    }

    /** @return Args */
    public function parseEmbed(string $args): array {
        return ['text' => trim($args)];
    }
}
