<?php

namespace Olz\Common\Utils;

use Symfony\Contracts\Service\Attribute\Required;

trait StatisticsUtilsTrait {
    protected function statisticsUtils(): StatisticsUtils {
        $util = WithUtilsCache::get('statisticsUtils');
        assert($util);
        return $util;
    }

    #[Required]
    public function setStatisticsUtils(StatisticsUtils $new): void {
        WithUtilsCache::set('statisticsUtils', $new);
    }
}
