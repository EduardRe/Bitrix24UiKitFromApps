<?php

declare(strict_types=1);

$router = require __DIR__ . '/app.php';

$requestUriPath = (string)(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$basePrefix = rtrim($router->basePath(), '/');
$requestPath = ($basePrefix !== '' && $basePrefix !== '/' && str_starts_with($requestUriPath, $basePrefix))
    ? substr($requestUriPath, strlen($basePrefix))
    : $requestUriPath;
$requestPath = $requestPath === '' ? '/' : $requestPath;

if (str_starts_with($requestPath, '/api/') || str_starts_with($requestPath, '/web/')) {
    $router->run();
    exit;
}

return $router;
