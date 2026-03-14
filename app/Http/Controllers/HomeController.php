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
