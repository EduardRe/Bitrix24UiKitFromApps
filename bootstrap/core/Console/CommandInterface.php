<?php

declare(strict_types=1);

namespace Bootstrap\Core\Console;

interface CommandInterface
{
    public function getName(): string;

    public function getDescription(): string;

    /** @param array<int, string> $arguments */
    public function run(array $arguments): int;
}
