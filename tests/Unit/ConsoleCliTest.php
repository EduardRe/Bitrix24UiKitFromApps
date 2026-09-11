<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class ConsoleCliTest extends TestCase
{
    public function test_console_help_runs_through_real_entry_point(): void
    {
        [$exitCode, $output] = $this->runConsole('help');

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('app:test', $output);
    }

    public function test_console_unknown_command_returns_failure_through_real_entry_point(): void
    {
        [$exitCode, $output] = $this->runConsole('unknown-command');

        self::assertSame(1, $exitCode);
        self::assertStringContainsString('Unknown command', $output);
    }

    /** @return array{0:int,1:string} */
    private function runConsole(string $command): array
    {
        $console = dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'artisan';
        $process = proc_open(
            [PHP_BINARY, $console, $command],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            dirname($console),
            ['APP_AUTOLOAD_BITRIX_CORE' => 'false'],
        );

        self::assertIsResource($process);
        $output = stream_get_contents($pipes[1]).stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        return [proc_close($process), $output];
    }
}
