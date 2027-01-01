# Примеры

Интернет-магазин товаров. Над шапкой показывается баннер акции для новых покупателей: его видят только гости. Если активной акции нет, место под баннер не остаётся пустым.

```sh
composer install --no-dev
php examples/run.php
```

Битрикс для запуска не нужен, данные вымышлены. Скрипт вызывает контроллер напрямую, печатает протокол и проверяет результат.

## Задача

Баннер — небольшой блок со своей выборкой и условием показа. Свой компонент ради него — оверхед. Штатная включаемая область `bitrix:main.include` подключает PHP-файл, в котором условие, запрос и HTML лежат вместе. Include action разделяет их: контроллер решает, показывать ли блок, и собирает DTO, view только выводит разметку.

## Кейс 1. Баннер только для гостей

### Как это пишут через bitrix:main.include

`local/include/top_banner.php`:

```php
<?php
global $USER;

if (!$USER->IsAuthorized()) {
    $banner = CIBlockElement::GetList(
        arOrder: ['SORT' => 'ASC'],
        arFilter: ['IBLOCK_ID' => $bannerIblockId, 'ACTIVE' => 'Y'],
        nTopCount: 1,
    )->GetNext();
    if ($banner) {
        ?>
        <aside class="top-banner"><a href="<?= $banner['CODE'] ?>"><?= $banner['NAME'] ?></a></aside>
        <?php
    }
}
```

Чтобы показать тот же баннер в другом шаблоне, файл подключают повторно или копируют вместе с условием.

### С proand/bitrix-include-kit

В [шапке](local/templates/shop/header.php) остаётся одна строка:

```php
<?php App\IncludeKit::topBanner(); ?>
```

[Фасад](local/classes/IncludeKit.php) берёт контроллер из ServiceLocator.

[Контроллер](local/classes/TopBanner.php):

```php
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
        if ($banner === null) {
            return;
        }

        echo $this->renderer->render(view: 'home/top_banner', data: $banner);
    }
    #endregion Показ баннера гостям
}
```

[DTO](local/classes/BannerData.php) содержит только поля для вывода. [View](local/view/home/top_banner.php) получает его в `$data`:

```php
<?php /** `var \App\BannerData $data */ ?>
<aside class="top-banner">
    <a href="<?= htmlspecialchars(string: $data->url, flags: ENT_QUOTES | ENT_SUBSTITUTE, encoding: 'UTF-8') ?>">
        <?= htmlspecialchars(string: $data->text, flags: ENT_QUOTES | ENT_SUBSTITUTE, encoding: 'UTF-8') ?>
    </a>
</aside>
```

Рендерер и контроллер регистрируются в [bitrix/.settings_extra.php](bitrix/.settings_extra.php).

## Кейс 2. Другие группы и другие блоки

Условие показа — обычный код контроллера: баннер только для оптовиков, плашка только в корзине, блок только на главной. Шапка, подвал и подборки подключаются тем же способом, каждый со своим контроллером и view. Один механизм закрывает множество мелких блоков без своего компонента на каждый.

## Что проверяет run.php

- гость видит баннер, текст экранирован;
- авторизованный покупатель не видит баннер, и выборка не выполняется;
- без активной акции вывод пустой.

## Файлы

| Файл | Что показывает |
| --- | --- |
| [run.php](run.php) | Прогон сценариев без Битрикса |
| [local/templates/shop/header.php](local/templates/shop/header.php) | Подключение блока одной строкой |
| [local/classes/IncludeKit.php](local/classes/IncludeKit.php) | Фасад приложения |
| [local/classes/TopBanner.php](local/classes/TopBanner.php) | Контроллер: условие, выборка, DTO, `render()` |
| [local/classes/BannerData.php](local/classes/BannerData.php) | DTO баннера |
| [local/classes/BannerService.php](local/classes/BannerService.php) | Сервис выборки приложения |
| [local/view/home/top_banner.php](local/view/home/top_banner.php) | View |
| [bitrix/.settings_extra.php](bitrix/.settings_extra.php) | Регистрация рендерера и контроллера |
