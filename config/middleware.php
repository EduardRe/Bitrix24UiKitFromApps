<?php

declare(strict_types=1);

use App\Http\Middleware\Bx24AppAccessMiddleware;
use App\Http\Middleware\CsrfMiddleware;

return [
    'csrf' => CsrfMiddleware::class,
    'bx24.guard' => Bx24AppAccessMiddleware::class,
];
