<?php

namespace App\Http\Controllers;

final class InstallController {
    public function install() {

        return view('app_install', [
            'appName' => 'Установка приложения',
            'pageTitle' => 'Установка приложения',
        ]);
    }
}