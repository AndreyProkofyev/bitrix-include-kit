# Bitrix Include Kit

## Проблема

В Laravel блок страницы со своей логикой выводят через контроллер или view composer, в Symfony — через контроллер, который вызывает шаблон: прикладной код выбирает данные, решает, показывать ли блок, и передаёт готовый объект в представление.

В 1С-Битрикс для такого блока обычно пишут свой компонент или подключают штатную включаемую область `bitrix:main.include`. Компонент требует каталог компонента, описание параметров и соглашение `$arResult`, даже если блок — один баннер. Включаемая область — это физический PHP-файл, в котором условие показа, запрос к инфоблоку и HTML лежат вперемешку. Когда тот же баннер нужен в другом шаблоне, файл копируют вместе с логикой, и условия показа расходятся. Проверить такое условие без запуска Битрикса нельзя.

**Bitrix Include Kit** даёт include action: контроллер проекта сам решает, показывать ли блок, получает данные от сервиса и передаёт DTO в отдельную view. Один механизм обслуживает баннеры, плашки, меню и подборки без своего компонента на каждый блок.

```php
#region local/templates/shop/header.php
App\IncludeKit::topBanner();
#endregion local/templates/shop/header.php
```

## Кейсы

### Баннер акции только для гостей

Интернет-магазин товаров показывает над шапкой акцию на чайники и кофеварки только неавторизованным посетителям. Если активной акции нет, блок не выводится.

**Было.** Компонент `bitrix:main.include` подключает файл, где условие, выборка и разметка находятся вместе:

```php
#region local/include/top_banner.php
global $USER;

if (!$USER->IsAuthorized()) {
    $banner = CIBlockElement::GetList(
        arOrder: ['SORT' => 'ASC'],
        arFilter: ['IBLOCK_ID' => $bannerIblockId, 'ACTIVE' => 'Y'],
        arNavStartParams: ['nTopCount' => 1],
    )->GetNext();
    if ($banner) {
        ?>
        <aside class="top-banner"><?= htmlspecialchars(string: $banner['NAME'], flags: ENT_QUOTES | ENT_SUBSTITUTE, encoding: 'UTF-8') ?></aside>
        <?php
    }
}
#endregion local/include/top_banner.php
```

**Стало.** Контроллер [TopBanner](examples/local/classes/TopBanner.php) проверяет условие до выборки и передаёт [DTO](examples/local/classes/BannerData.php) в [view](examples/local/view/home/top_banner.php):

```php
#region local/classes/TopBanner.php
final readonly class TopBanner
{
    public function __construct(
        private ViewRendererInterface $renderer,
        private BannerService $banners,
    ) {}

    public function render(): void
    {
        if (!$this->banners->isGuest()) {
            return;
        }

        $banner = $this->banners->firstActive();
        if (!$banner instanceof BannerData) {
            return;
        }

        echo $this->renderer->render(view: 'home/top_banner', data: $banner);
    }
}
#endregion local/classes/TopBanner.php
```

Для авторизованного покупателя контроллер завершает работу, и запроса к акциям нет. `local/view/home/top_banner.php` получает DTO в `$data` и только выводит разметку. Шапка сайта вызывает [фасад приложения](examples/local/classes/IncludeKit.php): `App\IncludeKit::topBanner()`.

### Условия доставки для оптовиков

Раздел каталога и корзина показывают оптовикам условия доставки. Тот же DTO уходит в ежемесячное письмо этим покупателям.

**Было.** Условие по группе и запрос повторяются во включаемых областях и в шаблоне письма.

**Стало.** Контроллер проверяет группу покупателя, а сервис рассылки получает ту же view строкой:

```php
#region local/classes/WholesaleDelivery.php
final readonly class WholesaleDelivery
{
    public function __construct(
        private ViewRendererInterface $renderer,
        private DeliveryService $delivery,
    ) {}

    public function capture(bool $wholesale): string
    {
        if (!$wholesale) {
            return '';
        }

        return $this->renderer->render(view: 'delivery/wholesale', data: $this->delivery->conditions());
    }
}
#endregion local/classes/WholesaleDelivery.php
```

`DeliveryService` берёт данные из D7 ORM, `proand/bitrix-mvc-iblock` или любого другого источника. Если файла `local/view/delivery/wholesale.php` нет, по умолчанию `render()` бросает `RuntimeException`.

Один контроллер может выбрать разные view для одного DTO: подвал выводит `layout/footer`, а на оформлении заказа — `layout/footer_compact`. Текст, который правит контент-менеджер, остаётся в `bitrix:main.include`; каталог с фильтром и постраничной навигацией — в штатном компоненте.

## Подключение

```sh
composer require proand/bitrix-include-kit
```

Добавьте сервисы из [examples/bitrix/.settings_extra.php](examples/bitrix/.settings_extra.php) в `services.value` файла `bitrix/.settings_extra.php`. Этот файл — конфигурация приложения, он хранится в Git. Секция `services` заменяется целиком, поэтому сохраните в ней остальные сервисы.

```php
#region bitrix/.settings_extra.php
return [
    'services' => [
        'value' => [
            ViewRendererInterface::class => [
                'constructor' => static fn (): ViewRendererInterface => new PhpViewRenderer(
                    viewDirectory: Application::getDocumentRoot() . '/local/view',
                ),
            ],
            TopBanner::class => [
                'constructor' => static fn (): TopBanner => new TopBanner(
                    renderer: ServiceLocator::getInstance()->get(id: ViewRendererInterface::class),
                    banners: ServiceLocator::getInstance()->get(id: BannerService::class),
                ),
            ],
        ],
    ],
];
```

Если `/bitrix/*` указан в `.gitignore`, добавьте исключение `!/bitrix/.settings_extra.php`.

Фасад приложения скрывает `ServiceLocator` от шаблона:

```php
#region local/classes/IncludeKit.php
final class IncludeKit
{
    public static function topBanner(): void
    {
        ServiceLocator::getInstance()->get(id: TopBanner::class)->render();
    }
}
#endregion local/classes/IncludeKit.php
```

`ViewRendererInterface` объявляет один метод: `render(string $view, object $data): string`. `PhpViewRenderer` исполняет файл `<viewDirectory>/<view>.php`, передаёт ему только `$data` и возвращает вывод view. Вложенный вывод той же view не меняет данные внешнего блока. Стили и скрипты view подключает штатным `Asset` Битрикса.

На рабочем сайте недостающая view может не прерывать страницу: `new PhpViewRenderer(viewDirectory: $directory, logger: $logger, missingView: MissingViewPolicy::Log)` запишет ошибку в PSR-3 логгер и вернёт пустую строку. Логгер необязателен; без него политика `Log` ничего не записывает.

## Совместимость

| Компонент | Версии и условия |
|---|---|
| PHP | `^8.3`, проверки на 8.3 и 8.4 |
| Битрикс | Рендерер работает без ядра; пример DI использует `ServiceLocator` модуля `main` |
| PSR-3 | `psr/log` 1.1, 2.x и 3.x |

`viewDirectory` — абсолютный путь к существующему каталогу представлений. Пакет не хранит кеш: данные кеширует сервис приложения. Условие показа, зависящее от пользователя, проверяется при каждом вызове контроллера.

## Безопасность

Имя view задаёт код приложения. Пакет принимает только сегменты из `[a-z0-9_-]`, разделённые `/`, и сам добавляет `.php`. Пути с `..`, потоки и символические ссылки за пределы каталога представлений отклоняются при обеих политиках. В лог отсутствующей view попадают имя события, имя view и класс DTO, без данных. Права доступа проверяет контроллер до выборки, вывод экранирует view. [Политика безопасности](SECURITY.md)

## Попробовать без Битрикса

```sh
composer install --no-dev
php examples/run.php
```

Скрипт выводит баннер для гостя, проверяет экранирование и убеждается, что для авторизованного покупателя и при отсутствии акции вывод пустой. Подробнее — в [examples/README.md](examples/README.md).
