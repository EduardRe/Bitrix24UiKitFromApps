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

    public function test_validation_error_returns_first_field_message(): void
    {
        $response = HttpTestClient::postJsonWithCsrf($this->url('/v1'), $this->url('/api/v1/ping'), [
            'limit' => 11,
            'status' => 'unknown',
        ]);
        $payload = json_decode($response['body'], true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(422, $response['status'], $response['body']);
        self::assertStringStartsWith('application/json', $response['contentType']);
        self::assertSame('The limit may not be greater than 10.', $payload['message']);
        self::assertArrayHasKey('limit', $payload['errors']);
        self::assertArrayHasKey('status', $payload['errors']);
    }

    public function test_get_ping_without_required_parameters_returns_json422(): void
    {
        $response = HttpTestClient::get($this->url('/api/v1/ping'));
        $payload = json_decode($response['body'], true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(422, $response['status'], $response['body']);
        self::assertStringStartsWith('application/json', $response['contentType']);
        self::assertSame('The limit field is required.', $payload['message']);
        self::assertArrayHasKey('limit', $payload['errors']);
        self::assertArrayHasKey('status', $payload['errors']);
    }

    public function test_post_without_csrf_token_returns_json403(): void
    {
        $response = HttpTestClient::postJson($this->url('/api/v1/ping'), [
            'limit' => 2,
            'status' => 'processing',
        ]);
        $payload = json_decode($response['body'], true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(403, $response['status'], $response['body']);
        self::assertStringStartsWith('application/json', $response['contentType']);
        self::assertSame('CSRF token mismatch', $payload['message']);
    }

    private function url(string $path): string
    {
        return HttpTestClient::baseUrl().'/'.ltrim($path, '/');
    }
}
