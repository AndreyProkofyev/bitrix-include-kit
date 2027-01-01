<?php

declare(strict_types=1);

use App\BannerService;
use App\TopBanner;
use Bitrix\Main\Application;
use Bitrix\Main\DI\ServiceLocator;
use Proand\Bitrix\Include\MissingViewPolicy;
use Proand\Bitrix\Include\PhpViewRenderer;
use Proand\Bitrix\Include\ViewRendererInterface;
use Psr\Log\LoggerInterface;

return [
    'services' => [
        'value' => [
            #region Блоки магазина
            # Здесь же приложение регистрирует BannerService и LoggerInterface.
            ViewRendererInterface::class => [
                'constructor' => static fn (): ViewRendererInterface => new PhpViewRenderer(
                    viewDirectory: Application::getDocumentRoot() . '/local/view',
                    logger: ServiceLocator::getInstance()->get(id: LoggerInterface::class),
                    missingView: MissingViewPolicy::Log,
                ),
            ],
            TopBanner::class => [
                'constructor' => static fn (): TopBanner => new TopBanner(
                    renderer: ServiceLocator::getInstance()->get(id: ViewRendererInterface::class),
                    banners: ServiceLocator::getInstance()->get(id: BannerService::class),
                ),
            ],
            #endregion Блоки магазина
        ],
    ],
];
