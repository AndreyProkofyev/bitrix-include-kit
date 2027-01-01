<?php

declare(strict_types=1);

namespace Proand\Bitrix\Include;

interface ViewRendererInterface
{
    /**
     * Renders the view file <viewDirectory>/<view>.php with $data and returns its output.
     */
    public function render(string $view, object $data): string;
}
