<?php

declare(strict_types=1);

namespace App;

use Proand\Bitrix\Include\ViewRendererInterface;

final readonly class TopBanner
{
    public function __construct(
        private ViewRendererInterface $renderer,
        private BannerService $banners,
    ) {}

    #region Показ баннера гостям
    public function render(): void
    {
        # Условие показа проверяется до выборки: авторизованный покупатель не вызывает запрос.
        if (!$this->banners->isGuest()) {
            return;
        }

        $banner = $this->banners->firstActive();
        if (!$banner instanceof BannerData) {
            return;
        }

        echo $this->renderer->render(view: 'home/top_banner', data: $banner);
    }
    #endregion Показ баннера гостям
}
