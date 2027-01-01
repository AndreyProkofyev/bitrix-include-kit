<?php

declare(strict_types=1);

namespace Proand\Bitrix\Include\Tests\Fixtures;

use Closure;

final readonly class Message
{
    /** @param (Closure(): string)|null $nested */
    public function __construct(public string $text, public ?Closure $nested = null) {}
}
