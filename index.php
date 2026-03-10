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
