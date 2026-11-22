<?php

namespace Olz\Common\Utils;

use Symfony\Contracts\Service\Attribute\Required;

trait EmbedUtilsTrait {
    protected function embedUtils(): EmbedUtils {
        $util = WithUtilsCache::get('embedUtils');
        assert($util);
        return $util;
    }

    #[Required]
    public function setEmbedUtils(EmbedUtils $new): void {
        WithUtilsCache::set('embedUtils', $new);
    }
}
