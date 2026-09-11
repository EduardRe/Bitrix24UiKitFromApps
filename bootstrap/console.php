<?php

declare(strict_types=1);

use Bootstrap\Core\Support\Env;

$autoloadPath = __DIR__.'/../vendor/autoload.php';
if (! is_file($autoloadPath)) {
    throw new RuntimeException('Composer autoload is missing. Run "composer install".');
}

require_once $autoloadPath;

Env::load();

if (trim((string) ($_SERVER['DOCUMENT_ROOT'] ?? '')) === '') {
    $appRoot = realpath(__DIR__.'/..') ?: dirname(__DIR__);
    $localMarker = DIRECTORY_SEPARATOR.'local'.DIRECTORY_SEPARATOR;
    $localPosition = stripos($appRoot, $localMarker);

    $_SERVER['DOCUMENT_ROOT'] = $localPosition === false
        ? $appRoot
        : substr($appRoot, 0, $localPosition);
}

$autoloadBitrixCore = filter_var(
    getenv('APP_AUTOLOAD_BITRIX_CORE') ?: 'false',
    FILTER_VALIDATE_BOOLEAN,
);

if ($autoloadBitrixCore) {
    $bitrixPrologPath = rtrim((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), '/\\')
        .'/bitrix/modules/main/include/prolog_before.php';

    if (! is_file($bitrixPrologPath)) {
        throw new RuntimeException(sprintf(
            'Bitrix core autoload is enabled, but file not found: %s',
            $bitrixPrologPath,
        ));
    }

    if (! defined('NO_KEEP_STATISTIC')) {
        define('NO_KEEP_STATISTIC', true);
    }

    if (! defined('NOT_CHECK_PERMISSIONS')) {
        define('NOT_CHECK_PERMISSIONS', true);
    }

    require_once $bitrixPrologPath;
}
