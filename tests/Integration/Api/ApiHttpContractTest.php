<?php

declare(strict_types=1);

namespace Tests\Integration\Api;

use PHPUnit\Framework\TestCase;
use Tests\Support\HttpTestClient;

final class ApiHttpContractTest extends TestCase
{
    public function test_unknown_api_route_returns_json404(): void
    {
        $response = HttpTestClient::get($this->url('/api/v1/missing'));

        self::assertSame(404, $response['status']);
        self::assertStringStartsWith('application/json', $response['contentType']);
        self::assertSame(['success' => false, 'error' => 'Not found'], json_decode(
            $response['body'],
            true,
            512,
            JSON_THROW_ON_ERROR,
        ));
    }

    public function test_unsupported_api_method_returns_json405(): void
    {
        $response = HttpTestClient::get($this->url('/api/v1/ping'), 'PUT');

        self::assertSame(405, $response['status']);
        self::assertStringStartsWith('application/json', $response['contentType']);
    }

    private function url(string $path): string
    {
        return HttpTestClient::baseUrl().'/'.ltrim($path, '/');
    }
}
