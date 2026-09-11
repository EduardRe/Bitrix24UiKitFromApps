<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Bootstrap\Core\Console\CommandInterface;

final class TestCommand implements CommandInterface
{
    public function getName(): string
    {
        return 'app:test';
    }

    public function getDescription(): string
    {
        return 'Run a test command';
    }

    /** @param array<int, string> $arguments */
    public function run(array $arguments): int
    {
        fwrite(STDOUT, "Test command completed successfully.\n");
        fwrite(STDOUT, sprintf("PHP: %s\n", PHP_VERSION));
        fwrite(STDOUT, sprintf("Time: %s\n", date('Y-m-d H:i:s')));

        return 0;
    }
}
