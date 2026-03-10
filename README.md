## Инструкция

### Установка

Клонируем репозиторий в директорию (к примеру) `/local/appsBx24/exampleApp`.
В этой же директории выполняем:

```bash
pnpm install
# или
npm install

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
```

### Пример `index.php`

```php
<?php
declare(strict_types=1);

$router = require __DIR__ . '/bootstrap/web.php';

use App\Http\Middleware\CsrfMiddleware;

Vite::setProps([
    'appName' => 'Bitrix App Template',
    'csrfToken' => CsrfMiddleware::token(),
    'api' => [
        'ping' => $router->url('api.ping'),
    ],
]);

echo '<div id="app"></div>';
Vite::asset(['resources/js/main.ts']);
```


### Запуск в dev режиме

```bash
pnpm dev
# или
npm run dev
```

### Запуск сборки проекта (build)

```bash
pnpm build
# или
npm run build
```

### Точки входа (как пример)

- SPA: `/local/appsBx24/exampleApp/`
- API: `/local/appsBx24/exampleApp/api/v1/ping`

### Пример API-запроса

- `GET /api/v1/ping?limit=3&status=ready`
- Возвращает JSON-массив объектов.

### Стек

- Frontend: Vue 3, Vite, Vue Router, Pinia, pinia-plugin-persistedstate, TypeScript
- UI: `@bitrix24/b24ui-nuxt`, `@bitrix24/b24icons-vue`
- Backend: PHP + Flight
- HTTP-клиент: Axios
- Валидация: Laravel-подобные `rules`

### Роутинг (Laravel-style)

```php
Route::prefix('api/v1', static function (): void {
    Route::middleware('csrf', static function (): void {
        Route::get('/ping', [PingController::class, '__invoke'])->name('api.ping');
        Route::post('/ping', [PingController::class, 'store']);
    });
});
```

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

CSRF-токен передается во фронт через `Vite::setProps(...)` и автоматически подставляется в `axios` в `resources/js/main.ts`.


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
