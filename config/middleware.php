<?php

declare(strict_types=1);

use App\Http\Middleware\CsrfMiddleware;

return [
    'csrf' => CsrfMiddleware::class,
];
