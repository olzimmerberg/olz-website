<?php

namespace Olz\Common\Components;

/**
 * @template-covariant T of array
 */
interface OlzEmbedInterface {
    /** @return T */
    public function parseEmbed(string $args): array;
}
