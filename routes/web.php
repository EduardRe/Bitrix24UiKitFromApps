<?php

declare(strict_types=1);

use App\Http\Controllers\HomeController;
use Bootstrap\Core\Routing\Route;

Route::get('/', [HomeController::class, '__invoke'])->name('home');
