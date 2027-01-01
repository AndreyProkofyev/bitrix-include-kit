<?php

declare(strict_types=1);

namespace Proand\Bitrix\Include;

enum MissingViewPolicy
{
    case Throw;
    case Log;
}
