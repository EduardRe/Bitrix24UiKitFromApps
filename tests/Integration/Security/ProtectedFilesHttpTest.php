<?php

declare(strict_types=1);

namespace Tests\Integration\Security;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\HttpTestClient;

final class ProtectedFilesHttpTest extends TestCase
{
    #[DataProvider('environmentFileProvider')]
    public function test_protected_project_file_is_not_available_over_http(string $file): void
    {
        $url = HttpTestClient::baseUrl().'/'.$file;
        $response = HttpTestClient::get($url);

        self::assertSame(
            403,
            $response['status'],
            "Expected HTTP 403 for {$url}, received HTTP {$response['status']}.",
        );
    }

    /**
     * @return array<string, array{string}>
     */
    public static function environmentFileProvider(): array
    {
        return [
            'environment file' => ['.env'],
            'environment example file' => ['.env.example'],
            'phpunit configuration' => ['phpunit.xml'],
            'composer manifest' => ['composer.json'],
            'composer lock' => ['composer.lock'],
            'npm manifest' => ['package.json'],
            'npm lock' => ['package-lock.json'],
            'pnpm lock' => ['pnpm-lock.yaml'],
            'artisan entrypoint' => ['artisan'],
        ];
    }
}
