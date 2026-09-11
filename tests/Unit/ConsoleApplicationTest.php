<?php

declare(strict_types=1);

namespace Tests\Unit;

use Bootstrap\Core\Console\ConsoleApplication;
use PHPUnit\Framework\TestCase;

final class ConsoleApplicationTest extends TestCase
{
    private ConsoleApplication $application;

    protected function setUp(): void
    {
        parent::setUp();
        $this->application = new ConsoleApplication(
            dirname(__DIR__, 2).'/app/Console/Commands',
            'App\\Console\\Commands',
        );
    }

    public function test_help_lists_available_commands(): void
    {
        $code = $this->application->run(['console', 'help']);

        self::assertSame(0, $code);
    }

    public function test_unknown_command_returns_non_zero_exit_code(): void
    {
        ob_start();
        $code = $this->application->run(['console', 'unknown']);
        ob_end_clean();

        self::assertSame(1, $code);
    }

    public function test_known_command_returns_its_exit_code(): void
    {
        $code = $this->application->run(['console', 'app:test']);

        self::assertSame(0, $code);
    }
}
