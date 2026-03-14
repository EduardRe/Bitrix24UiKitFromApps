<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Bootstrap\Core\Support\View;

final class InstallController
{
    public function install(): string
    {
        return View::render('app_install', [
            'appName' => 'Установка приложения',
            'pageTitle' => 'Установка приложения',
        ]);
    }
}
