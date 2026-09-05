<?php

declare(strict_types=1);

namespace Tests\Unit\Security;

use App\Http\Middleware\Bx24AppAccessMiddleware;
use Bootstrap\Core\Routing\HttpException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

final class Bx24AppAccessMiddlewareTest extends TestCase
{
    private const ENV_KEYS = [
        'APP_BX24_GUARD_ENABLED',
        'APP_BX24_GUARD_MODE',
        'APP_BX24_GUARD_TTL',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->setEnv('APP_BX24_GUARD_ENABLED', 'true');
        $this->setEnv('APP_BX24_GUARD_MODE', 'strict');
        $this->setEnv('APP_BX24_GUARD_TTL', '3600');

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        foreach (self::ENV_KEYS as $key) {
            putenv($key);
        }

        parent::tearDown();
    }

    public function test_direct_request_is_rejected_when_guard_is_enabled(): void
    {
        $request = Request::create('/v1', 'GET');

        $this->expectException(HttpException::class);
        $this->expectExceptionCode(403);

        (new Bx24AppAccessMiddleware)->handle(
            ['uri' => '/v1', 'request' => $request],
            static fn (): string => 'must not be called',
        );
    }

    public function test_valid_bitrix_handshake_creates_session_context(): void
    {
        $request = Request::create('/v1', 'POST', [
            'AUTH_ID' => 'auth-token',
            'REFRESH_ID' => 'refresh-token',
            'member_id' => 'member-id',
            'AUTH_EXPIRES' => '600',
        ]);
        $request->query->set('DOMAIN', 'portal.example.test');
        $request->query->set('APP_SID', 'app-sid');

        $result = (new Bx24AppAccessMiddleware)->handle(
            ['uri' => '/v1', 'request' => $request],
            static fn (): string => 'ok',
        );

        self::assertSame('ok', $result);
        self::assertSame('portal.example.test', $_SESSION['_bx24_app_guard']['domain']);
        self::assertSame('member-id', $_SESSION['_bx24_app_guard']['member_id']);
    }

    public function test_strict_guard_accepts_iframe_with_marketplace_referer(): void
    {
        $_SESSION['_bx24_app_guard'] = [
            'domain' => 'portal.example.test',
            'app_sid' => 'app-sid',
            'member_id' => 'member-id',
            'expires_at' => time() + 600,
        ];

        $request = Request::create('/v1', 'GET');
        $request->headers->set('Sec-Fetch-Dest', 'iframe');
        $request->headers->set(
            'Referer',
            'https://portal.example.test/marketplace/app/3/?id=10',
        );

        self::assertSame('ok', (new Bx24AppAccessMiddleware)->handle(
            ['uri' => '/v1', 'request' => $request],
            static fn (): string => 'ok',
        ));
    }

    public function test_expired_session_context_is_rejected(): void
    {
        $_SESSION['_bx24_app_guard'] = [
            'domain' => 'portal.example.test',
            'app_sid' => 'app-sid',
            'member_id' => 'member-id',
            'expires_at' => time() - 1,
        ];

        $request = Request::create('/v1', 'GET');
        $request->headers->set('Sec-Fetch-Dest', 'iframe');
        $request->headers->set(
            'Referer',
            'https://portal.example.test/marketplace/app/3/',
        );

        $this->expectException(HttpException::class);
        $this->expectExceptionCode(403);

        (new Bx24AppAccessMiddleware)->handle(
            ['uri' => '/v1', 'request' => $request],
            static fn (): string => 'must not be called',
        );
    }

    public function test_strict_guard_rejects_marketplace_referer_from_another_domain(): void
    {
        $_SESSION['_bx24_app_guard'] = [
            'domain' => 'portal.example.test',
            'app_sid' => 'app-sid',
            'member_id' => 'member-id',
            'expires_at' => time() + 600,
        ];

        $request = Request::create('/v1', 'GET');
        $request->headers->set('Sec-Fetch-Dest', 'iframe');
        $request->headers->set(
            'Referer',
            'https://another.example.test/marketplace/app/3/',
        );

        $this->expectException(HttpException::class);
        $this->expectExceptionCode(403);

        (new Bx24AppAccessMiddleware)->handle(
            ['uri' => '/v1', 'request' => $request],
            static fn (): string => 'must not be called',
        );
    }

    public function test_disabled_guard_allows_direct_request(): void
    {
        $this->setEnv('APP_BX24_GUARD_ENABLED', 'false');

        $result = (new Bx24AppAccessMiddleware)->handle(
            ['uri' => '/v1'],
            static fn (): string => 'ok',
        );

        self::assertSame('ok', $result);
    }

    private function setEnv(string $key, string $value): void
    {
        putenv("{$key}={$value}");
    }
}
