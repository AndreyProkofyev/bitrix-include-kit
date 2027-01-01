<?php

declare(strict_types=1);

namespace App;

use Bitrix\Main\DI\ServiceLocator;

final class IncludeKit
{
    public static function topBanner(): void
    {
        ServiceLocator::getInstance()->get(id: TopBanner::class)->render();
    }
}
