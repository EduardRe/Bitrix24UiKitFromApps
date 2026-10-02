## Инструкция

### Установка

Требования: PHP 8.2, Composer 2 и Node.js 22.13+ (ветка 22 LTS).
Composer разрешает зависимости для PHP 8.2.0 через `config.platform.php`.
TypeScript используется в ветке 6.0, совместимой с `typescript-eslint`.

Клонируем репозиторий в директорию (к примеру) `/local/appsBx24/exampleApp`.
В этой же директории выполняем:

```bash
npm install
# или
pnpm install

composer install
```

Создаем файл `.env` на основе `.env.example` и меняем значения под себя (пример конфига ниже).
- Обратите внимание на `BASE_URL`: это директория приложения от корня сайта, либо `/`, если приложение в корне сайта.

```dotenv
# URL адрес сайта
HOST=domen.ru
# Протокол (http или https)
PROTOCOL=https
# Порт на котором будет работать Vite
PORT=5173
# Публичная директория - в ней будет сборка
PUBLIC_DIRECTORY=public
# Директория для сборки
BUILD_DIRECTORY=build
# Финальный URL адрес (не советую тут ничего менять)
APP_URL="${PROTOCOL}://${HOST}"
# Базовый путь (/local/appsBx24/exampleApp/ или /)
BASE_URL="/local/appsBx24/exampleApp/"
# Режим роутера: hash (без server rewrite) или history (нужен rewrite на index.php)
VITE_ROUTER_MODE=hash
# Fallback для серверов без rewrite: ссылки будут вида /index.php/...
APP_USE_INDEX_PHP_FALLBACK=false
# Автоподключение Bitrix core (только для коробки)
APP_AUTOLOAD_BITRIX_CORE=false
# Подробный вывод PHP-ошибок (только локально и на тестовом стенде и во время разработки)
APP_DEBUG=false
# Защита от прямого открытия /local/... (только через контекст Bitrix App)
APP_BX24_GUARD_ENABLED=false
# Режим: balanced (iframe ИЛИ marketplace referer) / strict (iframe И marketplace referer)
APP_BX24_GUARD_MODE=balanced
# TTL fallback (сек), если AUTH_EXPIRES не пришел в handshake
APP_BX24_GUARD_TTL=3600
```

### Что внутри

- Frontend: Vue 3, Vite, Vue Router, Pinia, pinia-plugin-persistedstate, TypeScript
- UI: `@bitrix24/b24ui-nuxt`, `@bitrix24/b24icons-vue`
- Backend: PHP + Flight + Symfony HttpFoundation (`Request`)
- HTTP-клиент: Axios
- Views: PHP templates через `Bootstrap\Core\Support\View::render(...)`
- Front controller: `index.php`
- Валидация: Laravel-подобные `rules`
- Сборка фронтенда: `public/build`

### Структура проекта

- `index.php` — единая точка входа
- `bootstrap/` — инициализация приложения и роутера
- `bootstrap/core/Support` — инфраструктурные сервисы (`Env`, `View`, `Vite`, `IframeContext`)
- `bootstrap/core/Support/ErrorHandler.php` — обработка PHP-ошибок и исключений
- `routes/web.php` — web routes
- `routes/api.php` — api routes
- `app/Http/Controllers` — контроллеры
- `views/` — PHP views
- `resources/js/` — Vue frontend
- `public/build/` — production build Vite

### Запуск в dev режиме

```bash
npm run dev
# или
pnpm dev
```

Также возможно сервер будет блочить порт `5173` (или тот, который вы будете использовать) открыть его можно в Битрикс ВМ следующей командой
```bash
firewall-cmd --add-port=5173/tcp --permanent
firewall-cmd --reload
```

### Запуск сборки проекта (build)

```bash
npm run build
# или
pnpm build
```

### Проверка кода и тесты

PHP-код проверяется Laravel Pint:

```bash
# Автоматически исправить форматирование
composer format

# Только проверить форматирование
composer lint
# или
composer format:check
```

Проверка frontend-кода:

```bash
npm run lint
npm test
npm run typecheck
npm run build
```

Запуск всех тестов:

```bash
composer test
```

Полный локальный прогон включает Unit/Feature-тесты и реальные HTTP-проверки защищенных файлов. Для HTTP-тестов URL автоматически собирается из `APP_URL` и `BASE_URL` в `.env`.

Изолированный прогон для CI, не зависящий от запущенного веб-сервера:

```bash
composer test:ci
```

Отдельный запуск HTTP-проверок:

```bash
composer test:http-security
```

Проверяются доступность API-контрактов, CSRF, Bitrix24 App Guard, маршрутизация и запрет доступа к `.env`, `.env.example`, `phpunit.xml`, Composer/npm/pnpm-файлам через HTTP.

### Обработка ошибок

Регистрация обработчика выполняется в `bootstrap/app.php` до запуска роутера. При `APP_DEBUG=true` приложение показывает класс исключения, файл, строку и trace:

- web-запросы получают диагностическую HTML-страницу с HTTP-статусом `500`;
- API-запросы получают JSON с сообщением и диагностическими полями.

При `APP_DEBUG=false` клиент получает только общее сообщение об ошибке без внутренних деталей. Подробный режим не следует включать в production.

### Параметры iframe

На PHP URL родительской страницы доступен через Symfony `Request`, который helper получает самостоятельно. Получить параметры можно через `IframeContext`:

```php
use Bootstrap\Core\Support\IframeContext;

$id = IframeContext::getReferrerParameters('id');
$parameters = IframeContext::getReferrerParameters(['id', 'test']);
```

Frontend-helper `getIframeParameters` работает аналогично и читает URL из `document.referrer`.

Пример использования во frontend:

```ts
import {getIframeParameters} from '@/core/iframeContext'

const applicationId = getIframeParameters('id')
const parameters = getIframeParameters(['id', 'test', 'mode'])
```

Для URL `https://portal.example.test/marketplace/app/3/?id=15&test=Y` результатом будут `'15'` и объект:

```ts
{
    id: '15',
    test: 'Y',
    mode: null
}
```

### CI

CI разделен на две независимые job:

- `backend` — PHP 8.2, Composer, Pint, PHP syntax check и `composer test:ci`;
- `frontend` — Node.js 22, `npm ci`, `npm audit`, lint, build и typecheck.

Основным менеджером frontend-зависимостей является npm (`package-lock.json`). `pnpm-lock.yaml` сохранен как альтернативный вариант установки.

### Безопасность служебных файлов

Корневой `.htaccess` запрещает прямую выдачу конфигурационных, lock-файлов и других служебных файлов. Статическое правило проверяется PHPUnit, а реальный HTTP-ответ проверяется отдельным integration-тестом с ожидаемым статусом `403`.

### Точки входа (как пример)

- SPA: `/local/appsBx24/exampleApp/`
- API: `/local/appsBx24/exampleApp/api/v1/ping`

### Как работает backend

Приложение использует единый front controller:

```php
<?php

declare(strict_types=1);

$router = require __DIR__ . '/bootstrap/web.php';
$router->run();
```

Роуты регистрируются в:

- `routes/web.php`
- `routes/api.php`

### Автоподключение ядра Bitrix

Для коробки можно включить автоматическое подключение ядра (ядро подключается до обработки роутов, что позволяет дергать методы битрикса в сервисах и/или контроллерах):

```dotenv
APP_AUTOLOAD_BITRIX_CORE=true
```

При включении флага приложение:

- определяет `NO_KEEP_STATISTIC` и `NOT_CHECK_PERMISSIONS`
- подключает `$_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php'`
- проверяет существование файла и выбрасывает ошибку, если файл не найден

### Защита от прямого открытия `/local/...`

Доступ к web-маршрутам можно ограничить только контекстом Bitrix App через middleware `bx24.guard`.

Переменные:

- `APP_BX24_GUARD_ENABLED=true|false` — включение/выключение защиты
- `APP_BX24_GUARD_MODE=balanced|strict`
- `APP_BX24_GUARD_TTL=3600` — fallback TTL в секундах

Режимы:

- `balanced` — запрос пропускается при наличии активного handshake в сессии и хотя бы одного признака контекста (`iframe` или marketplace referer)
- `strict` — запрос пропускается при наличии активного handshake в сессии и одновременно двух признаков (`iframe` и marketplace referer)

Пример `routes/web.php`:

```php
<?php

declare(strict_types=1);

use App\Http\Controllers\HomeController;
use App\Http\Controllers\InstallController;
use Bootstrap\Core\Routing\Route;

Route::middleware('bx24.guard', static function (): void {
    Route::match(['get', 'post'], '/', [HomeController::class, '__invoke'])->name('home');
    Route::post('/v1/install', [InstallController::class, 'install']);
});
```

### Роутинг (Laravel-style)

```php
Route::prefix('api/v1', static function (): void {
    Route::middleware('csrf', static function (): void {
        Route::get('/ping', [PingController::class, '__invoke'])->name('api.ping');
        Route::post('/ping', [PingController::class, 'store'])->name('api.ping.store');
    });
});
```

Для объединения нескольких HTTP-методов у одного URI можно использовать `match`:

```php
Route::match(['get', 'post'], '/', [HomeController::class, '__invoke'])->name('home');
```

Регистр методов не важен: `['get', 'post']` и `['GET', 'POST']` работают одинаково.

### Views

PHP templates лежат в `views/`.

Контроллер может возвращать view в стиле Laravel:

```php
<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Middleware\CsrfMiddleware;
use Bootstrap\Core\Routing\Route;
use Bootstrap\Core\Support\View;

final class HomeController
{
    public function __invoke(): string
    {
        $appName = 'Bitrix App Template';
        $pageTitle = 'Title';

        return View::render('app', [
            'appName' => $appName,
            'pageTitle' => $pageTitle,
            'props' => [
                'appName' => $appName,
                'csrfToken' => CsrfMiddleware::token(),
                'api' => [
                    'ping' => Route::url('api.ping'),
                ],
            ],
        ]);
    }
}
```

### Как работает `View::render(...)`

- обычные данные попадают в PHP view как переменные
- специальный ключ `props` автоматически передается во frontend через `Vite::setProps(...)`
- во view переменная `props` не пробрасывается

Пример `views/app.php`:

```php
<?php

declare(strict_types=1);

use Bootstrap\Core\Support\Vite;
?>
<?php /** @var string $appName */ ?>
<?php /** @var string $pageTitle */ ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
</head>
<body data-app-name="<?= htmlspecialchars($appName, ENT_QUOTES, 'UTF-8') ?>">
<div id="app"></div>
<?php Vite::asset(['resources/js/main.ts']); ?>
</body>
</html>
```

### Frontend props

Данные из `props` доступны во frontend через:

```ts
window.vite_vue_js_props
```

### Request в контроллерах

`Request` подставляется в action автоматически по type-hint:

```php
<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\PingRequest;
use Symfony\Component\HttpFoundation\Request;

final class PingController
{
    public function __invoke(Request $request): array
    {
        return $this->makeItems($request->query->all());
    }

    public function store(Request $request): array
    {
        return $this->makeItems($request->getPayload()->all());
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<int, array<string, int|string>>
     */
    private function makeItems(array $payload): array
    {
        $validated = PingRequest::validate($payload);
        $limit = (int) $validated['limit'];
        $status = (string) $validated['status'];

        $items = [];
        for ($i = 1; $i <= $limit; $i++) {
            $items[] = [
                'id' => 100 + $i,
                'title' => "Demo item #{$i}",
                'status' => $status,
                'value' => random_int(1, 100),
                'random' => random_int(1000, 9999),
            ];
        }

        return $items;
    }
}
```

### Пример API-запроса

- `GET /api/v1/ping?limit=3&status=ready`
- Возвращает JSON-массив объектов.
- Невалидный JSON body возвращает `400` с сообщением `Invalid JSON payload`.

### Сервисы

Сервисы размещаются в `app/Services`.

Рекомендуемая структура:

- `app/Services/Bx24/*` — обертки над Bitrix API (`CUser`, `CCrm*` и т.д.)
- `app/Services/*` — прикладные сервисы уровня приложения

Примеры в проекте:

- `app/Services/Bx24/UserService.php` — пример обертки над `CUser`
- `app/Services/ExampleService.php` — пример сервиса, который использует `UserService`

### Middleware и конфиг

Регистрация middleware вынесена в конфиг, чтобы не менять ядро.

`config/middleware.php`:

```php
<?php

use App\Http\Middleware\CsrfMiddleware;

return [
    'csrf' => CsrfMiddleware::class,
];
```

`config/csrf.php`:

```php
<?php

return [
    // Пути-исключения для CSRF (поддерживается *).
    'except' => [
        // '/api/v1/public/*',
    ],
];
```

`routes/api.php` (группа с middleware):

```php
Route::prefix('api/v1', static function (): void {
    Route::middleware('csrf', static function (): void {
        Route::get('/ping', [PingController::class, '__invoke'])->name('api.ping');
        Route::post('/ping', [PingController::class, 'store']);
    });
});
```

Поддерживаются оба подхода:

- Через alias: `Route::middleware('csrf', ...)`
- Через FQCN: `Route::middleware(\App\Http\Middleware\CsrfMiddleware::class, ...)`

Можно использовать несколько middleware сразу:

```php
Route::middleware(['csrf', \App\Http\Middleware\SomeMiddleware::class], static function (): void {
    Route::match(['get', 'post'], '/secure/demo', [DemoController::class, 'index'])
        ->name('api.secure.demo');
});
```

CSRF-токен передается во фронт через `View::render(..., ['props' => [...]])` и автоматически подставляется в `axios` в `resources/js/main.ts`.

### 404 и fallback

- для API отсутствующие маршруты возвращают JSON 404
- для web routes отсутствующие маршруты возвращают обычный HTTP 404
- если нужен SPA fallback, его можно зарегистрировать отдельно через `Route::fallback(...)`

### Консольные команды

Команды размещаются в `app/Console/Commands` и автоматически обнаруживаются по суффиксу `Command.php`.

```bash
php artisan list
php artisan app:test
```

Новая команда должна реализовать `Bootstrap\Core\Console\CommandInterface` и вернуть целочисленный код завершения из метода `run()`.


### Ссылки

- Bitrix UI Kit: https://github.com/bitrix24/b24ui
- Bitrix Icons: https://github.com/bitrix24/b24icons
- Bitrix JS SDK: https://github.com/bitrix24/b24jssdk
- Starter (Vue): https://github.com/bitrix24/starter-b24ui-vue
- Starter (Nuxt): https://github.com/bitrix24/starter-b24ui

---

## Стандартное описание Bitrix24 UI Kit

# Vue Starter Template

[![Bitrix24 UI](https://img.shields.io/badge/Made%20with-Bitrix24%20UI-2fc6f6?logo=bitrix24&labelColor=020420)](https://bitrix24.github.io/b24ui/)

Use this template to get started with [Bitrix24 UI](https://bitrix24.github.io/b24ui/) quickly.

- [Live demo](https://bitrix24.github.io/starter-b24ui-vue/)
- [@bitrix24/b24ui](https://bitrix24.github.io/b24ui/docs/getting-started/installation/vue/)
- [@bitrix24/b24icons](https://bitrix24.github.io/b24icons/)
- [@bitrix24/b24jssdk](https://bitrix24.github.io/b24jssdk/)

> The starter template for Nuxt is on https://github.com/bitrix24/starter-b24ui.

## Quick Start

```bash [Terminal]
git clone https://github.com/bitrix24/starter-b24ui.git <project-name>
cd <project-name>
```

## Setup

Make sure to install the dependencies:

```bash
pnpm install
```

## Development Server

Start the development server on `http://localhost:5173`:

```bash
pnpm dev
```

## Production

Build the application for production:

```bash
pnpm build
```

Locally preview production build:

```bash
pnpm preview
```
