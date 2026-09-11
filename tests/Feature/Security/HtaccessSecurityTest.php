<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class HtaccessSecurityTest extends TestCase
{
    private string $htaccess;

    protected function setUp(): void
    {
        parent::setUp();

        $path = dirname(__DIR__, 3).'/.htaccess';
        self::assertFileExists($path);

        $contents = file_get_contents($path);
        self::assertIsString($contents);
        $this->htaccess = $contents;
    }

    public function test_hidden_files_are_forbidden(): void
    {
        self::assertStringContainsString(
            'RewriteRule "(^|/)\\.(?!well-known/)" - [F,L]',
            $this->htaccess,
        );
    }

    public function test_phpunit_configuration_is_forbidden(): void
    {
        self::assertStringContainsString(
            'phpunit\\.xml',
            $this->htaccess,
        );
    }

    public function test_project_configuration_files_are_forbidden(): void
    {
        self::assertStringContainsString('composer\\.(json|lock)', $this->htaccess);
        self::assertStringContainsString('package(-lock)?\\.json', $this->htaccess);
        self::assertStringContainsString('pnpm-lock\\.yaml', $this->htaccess);
    }

    public function test_artisan_is_forbidden(): void
    {
        self::assertStringContainsString('(^|/)(artisan|composer', $this->htaccess);
    }

    #[DataProvider('environmentFileProvider')]
    public function test_environment_file_is_covered_by_hidden_file_rule(string $file): void
    {
        self::assertStringContainsString('.'.'env', $file);
        self::assertMatchesRegularExpression(
            '/RewriteRule\s+"\(\^\|\/\)\\\.\(\?!well-known\/\)"\s+-\s+\[F,L\]/',
            $this->htaccess,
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
        ];
    }
}
