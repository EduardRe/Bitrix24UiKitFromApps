<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Http\Controllers\Api\PingController;
use Bootstrap\Core\Validation\ValidationException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

/**
 * Демонстрационные тесты REST API. При создании реального приложения этот класс можно удалить.
 */
final class PingApiTest extends TestCase
{
    public function test_get_ping_returns_requested_items(): void
    {
        $request = Request::create('/api/v1/ping', 'GET', [
            'limit' => '2',
            'status' => 'ready',
        ]);

        $items = (new PingController)->__invoke($request);

        self::assertCount(2, $items);
        self::assertSame('Demo item #1', $items[0]['title']);
        self::assertSame('ready', $items[0]['status']);
        self::assertSame(101, $items[0]['id']);
    }

    public function test_post_ping_accepts_json_payload(): void
    {
        $request = Request::create(
            '/api/v1/ping',
            'POST',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'limit' => 1,
                'status' => 'processing',
            ], JSON_THROW_ON_ERROR),
        );

        $items = (new PingController)->store($request);

        self::assertCount(1, $items);
        self::assertSame('processing', $items[0]['status']);
    }

    public function test_ping_rejects_invalid_parameters(): void
    {
        $request = Request::create('/api/v1/ping', 'GET', [
            'limit' => '11',
            'status' => 'unknown',
        ]);

        try {
            (new PingController)->__invoke($request);
            self::fail('ValidationException was not thrown.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('limit', $exception->errors());
            self::assertArrayHasKey('status', $exception->errors());
        }
    }
}
