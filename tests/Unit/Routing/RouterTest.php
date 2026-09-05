<?php

declare(strict_types=1);

namespace Tests\Unit\Routing;

use Bootstrap\Core\Routing\Router;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class RouterTest extends TestCase
{
    public function test_named_route_uses_application_base_path(): void
    {
        $router = new Router('/local/appsBx24/templateApp/');
        $router->get('/api/v1/ping', static fn (): array => [])->name('api.ping');

        self::assertSame(
            '/local/appsBx24/templateApp/api/v1/ping',
            $router->url('api.ping'),
        );
    }

    public function test_named_route_uses_index_fallback_when_enabled(): void
    {
        $router = new Router('/local/appsBx24/templateApp/', true);
        $router->get('/api/v1/ping', static fn (): array => [])->name('api.ping');

        self::assertSame(
            '/local/appsBx24/templateApp/index.php/api/v1/ping',
            $router->url('api.ping'),
        );
    }

    public function test_unknown_named_route_throws(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Route [missing] is not defined.');

        (new Router('/'))->url('missing');
    }
}
