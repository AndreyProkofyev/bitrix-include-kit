<?php

declare(strict_types=1);

namespace App;

final readonly class BannerData
{
    public function __construct(
        public string $text,
        public string $url,
    ) {}
}
