<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use PHPUnit\Framework\TestCase;

final class EnvExampleTest extends TestCase
{
    public function test_environment_example_contains_required_application_settings(): void
    {
        $path = dirname(__DIR__, 3).'/.env.example';
        self::assertFileExists($path);

        $contents = file_get_contents($path);
        self::assertIsString($contents);

        foreach ([
            'HOST',
            'PROTOCOL',
            'APP_URL',
            'BASE_URL',
            'APP_DEBUG',
            'VITE_ROUTER_MODE',
            'APP_AUTOLOAD_BITRIX_CORE',
            'APP_BX24_GUARD_ENABLED',
            'APP_BX24_GUARD_MODE',
            'APP_BX24_GUARD_TTL',
        ] as $key) {
            self::assertMatchesRegularExpression(
                '/^'.preg_quote($key, '/').'=/m',
                $contents,
                "Missing {$key} in .env.example",
            );
        }
    }
}
