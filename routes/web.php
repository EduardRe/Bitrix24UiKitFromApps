<?php

declare(strict_types=1);

use App\Http\Controllers\HomeController;
use App\Http\Controllers\InstallController;
use Bootstrap\Core\Routing\Route;

Route::middleware('bx24.guard', static function (): void {
    Route::match(['get', 'post'], '/v1', [HomeController::class, '__invoke'])->name('home');
    Route::post('/v1/install', [InstallController::class, 'install']);
});
