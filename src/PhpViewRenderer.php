<?php

declare(strict_types=1);

namespace Proand\Bitrix\Include;

use Proand\Bitrix\Include\Internal\ViewDirectory;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use RuntimeException;

final readonly class PhpViewRenderer implements ViewRendererInterface
{
    private ViewDirectory $directory;
    private LoggerInterface $logger;

    public function __construct(
        string $viewDirectory,
        ?LoggerInterface $logger = null,
        private MissingViewPolicy $missingView = MissingViewPolicy::Throw,
    ) {
        $this->directory = new ViewDirectory(viewDirectory: $viewDirectory);
        $this->logger = $logger ?? new NullLogger();
    }

    public function render(string $view, object $data): string
    {
        $path = $this->directory->resolve(view: $view);
        if ($path === null) {
            $this->logger->error(message: 'Missing view', context: [
                'event' => 'include.view_missing',
                'view' => $view,
                'dataClass' => $data::class,
            ]);
            if ($this->missingView === MissingViewPolicy::Throw) {
                throw new RuntimeException(message: 'Missing view: ' . $view);
            }

            return '';
        }

        $level = ob_get_level();
        ob_start();
        try {
            # No bound object, captured variables or named path in the view scope.
            call_user_func_array(
                callback: static function (object $data, string ...$paths): void {
                    unset($paths);
                    require func_get_arg(position: 1);
                },
                args: [$data, $path],
            );
            if (ob_get_level() !== $level + 1) {
                throw new RuntimeException(message: 'Unbalanced view output buffers.');
            }

            return (string) ob_get_clean();
        } finally {
            while (ob_get_level() > $level) {
                if (!ob_end_clean()) {
                    break;
                }
            }
        }
    }
}
