<?php

declare(strict_types=1);

namespace App;

interface BannerService
{
    public function isGuest(): bool;

    public function firstActive(): ?BannerData;
}
