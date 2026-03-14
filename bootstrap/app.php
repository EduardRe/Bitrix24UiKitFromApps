<?php

declare(strict_types=1);

use App\Http\Middleware\CsrfMiddleware;
use Bootstrap\Core\Routing\Route;
use Bootstrap\Core\Routing\Router;
use Vite\Env;

require_once __DIR__ . '/../helper/Vite.php';

$autoloadPath = __DIR__ . '/../vendor/autoload.php';
if (!is_file($autoloadPath)) {
    throw new RuntimeException('Composer autoload is missing. Run "composer install".');
}
require_once $autoloadPath;

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

Env::load();

CsrfMiddleware::token();

$documentRoot = rtrim(str_replace('\\', '/', (string)($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
$appRoot = str_replace('\\', '/', (string)realpath(__DIR__ . '/..'));

$configuredBasePath = trim((string) getenv('BASE_URL'));
$basePath = '/';

if ($configuredBasePath !== '') {
    $basePath = '/' . trim($configuredBasePath, '/') . '/';
} elseif ($documentRoot !== '' && str_starts_with($appRoot, $documentRoot)) {
    $relative = trim(substr($appRoot, strlen($documentRoot)), '/');
    $basePath = $relative === '' ? '/' : "/{$relative}/";
}

$useIndexPhpFallback = filter_var(
    getenv('APP_USE_INDEX_PHP_FALLBACK') ?: 'false',
    FILTER_VALIDATE_BOOLEAN
);

$router = new Router($basePath, $useIndexPhpFallback);
$middlewareAliasesPath = __DIR__ . '/../config/middleware.php';
$middlewareAliases = is_file($middlewareAliasesPath)
    ? require $middlewareAliasesPath
    : [];

$router->setMiddlewareAliases(is_array($middlewareAliases) ? $middlewareAliases : []);

Route::bind($router);

require __DIR__ . '/../routes/api.php';
require __DIR__ . '/../routes/web.php';

return $router;
