<?php

declare(strict_types=1);

use App\BannerData;
use App\BannerService;
use App\TopBanner;
use Proand\Bitrix\Include\PhpViewRenderer;

$loader = require __DIR__ . '/../vendor/autoload.php';
$loader->addPsr4(prefix: 'App\\', paths: __DIR__ . '/local/classes');

#region Данные магазина
$banners = new class implements BannerService {
    public bool $guest = true;
    public int $queries = 0;
    public ?BannerData $active = null;

    public function isGuest(): bool
    {
        return $this->guest;
    }

    public function firstActive(): ?BannerData
    {
        ++$this->queries;

        return $this->active;
    }
};

$banner = new TopBanner(
    renderer: new PhpViewRenderer(viewDirectory: __DIR__ . '/local/view'),
    banners: $banners,
);
#endregion Данные магазина

#region Гость и покупатель
$banners->active = new BannerData(text: 'Чайники & кофеварки со скидкой 15%', url: '/sale/');
ob_start();
$banner->render();
$html = (string) ob_get_clean();
if (!str_contains(haystack: $html, needle: 'Чайники &amp; кофеварки') || $banners->queries !== 1) {
    throw new RuntimeException(message: 'Гость должен увидеть экранированный текст акции.');
}
echo "Гость видит баннер.\n", $html;

$banners->guest = false;
ob_start();
$banner->render();
$html = (string) ob_get_clean();
if ($html !== '') {
    throw new RuntimeException(message: 'Покупатель не должен видеть баннер, запрос не нужен.');
}
echo "Покупатель авторизован. Баннера нет, запросов к акциям — ", $banners->queries - 1, ".\n";

$banners->guest = true;
$banners->active = null;
ob_start();
$banner->render();
$html = (string) ob_get_clean();
if ($html !== '') {
    throw new RuntimeException(message: 'Без активной акции баннера быть не должно.');
}
echo "Акций нет. Место под баннер не занято.\n";
#endregion Гость и покупатель
