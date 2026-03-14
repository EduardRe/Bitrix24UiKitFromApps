<?php

declare(strict_types=1);

use App\Http\Controllers\Api\PingController;
use Bootstrap\Core\Routing\Route;

Route::prefix('api/v1', static function (): void {
    // CSRF middleware можно повесить на группу (как в Laravel web-группе).
    Route::middleware('csrf', static function (): void {
        Route::get('/ping', [PingController::class, '__invoke'])->name('api.ping');
        Route::post('/ping', [PingController::class, 'store'])->name('api.ping.store');

        // Примеры CRUD-маршрутов (раскомментируйте при необходимости):
        // Route::post('/items', [ItemsController::class, 'store'])->name('api.items.store');
        // Route::put('/items/@id:[0-9]+', [ItemsController::class, 'update'])->name('api.items.update');
        // Route::patch('/items/@id:[0-9]+', [ItemsController::class, 'patch'])->name('api.items.patch');
        // Route::delete('/items/@id:[0-9]+', [ItemsController::class, 'destroy'])->name('api.items.destroy');

        // Пример нескольких middleware для группы (alias + FQCN):
        // Route::middleware(['csrf', \App\Http\Middleware\SomeMiddleware::class], static function (): void {
        //     Route::match(['get', 'post'], '/secure/demo', [DemoController::class, 'index'])
        //         ->name('api.secure.demo');
        // });

        // Пример необязательного параметра:
        // - /api/v1/reports
        // - /api/v1/reports/day
        // - /api/v1/reports/week
        // - /api/v1/reports/month
        // Route::get('/reports(/@period:(day|week|month))', [ReportsController::class, 'index'])->name('api.reports.index');
    });
});
