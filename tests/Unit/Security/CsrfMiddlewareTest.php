<?php

declare(strict_types=1);

namespace Tests\Unit\Security;

use App\Http\Middleware\CsrfMiddleware;
use Bootstrap\Core\Routing\HttpException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

final class CsrfMiddlewareTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $_SESSION = [];
    }

    public function test_safe_request_does_not_require_csrf_token(): void
    {
        $called = false;
        $request = Request::create('/api/v1/ping', 'GET');

        $result = (new CsrfMiddleware)->handle(
            ['uri' => '/api/v1/ping', 'request' => $request],
            static function () use (&$called): string {
                $called = true;

                return 'ok';
            },
        );

        self::assertSame('ok', $result);
        self::assertTrue($called);
    }

    public function test_state_changing_request_without_token_is_rejected(): void
    {
        $request = Request::create('/api/v1/ping', 'POST');

        $this->expectException(HttpException::class);
        $this->expectExceptionCode(403);

        (new CsrfMiddleware)->handle(
            ['uri' => '/api/v1/ping', 'request' => $request],
            static fn (): string => 'must not be called',
        );
    }

    public function test_state_changing_request_with_session_token_is_accepted(): void
    {
        $token = CsrfMiddleware::token();
        $request = Request::create('/api/v1/ping', 'POST');
        $request->headers->set('X-CSRF-Token', $token);

        $result = (new CsrfMiddleware)->handle(
            ['uri' => '/api/v1/ping', 'request' => $request],
            static fn (): string => 'ok',
        );

        self::assertSame('ok', $result);
    }
}
