<?php

declare(strict_types=1);

return [
    // Аналог VerifyCsrfToken::$except в Laravel.
    // Middleware подключен -> CSRF защита включена.
    'except' => [
        // 'api/v1/webhook/*',
    ],
];
