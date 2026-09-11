<?php

declare(strict_types=1);

namespace Bootstrap\Core\Console;

final class ConsoleApplication
{
    public function __construct(
        private readonly string $commandsPath,
        private readonly string $commandsNamespace,
    ) {}

    /** @param array<int, string> $arguments */
    public function run(array $arguments): int
    {
        $commandName = trim((string) ($arguments[1] ?? 'list'));
        $commands = $this->discoverCommands();

        if ($commandName === '' || $commandName === 'list' || $commandName === 'help') {
            $this->printHelp($commands);

            return 0;
        }

        if (isset($commands[$commandName])) {
            return $commands[$commandName]->run(array_slice($arguments, 2));
        }

        fwrite(STDERR, sprintf("Unknown command: %s\n", $commandName));
        $this->printHelp($commands);

        return 1;
    }

    /** @param array<string, CommandInterface> $commands */
    private function printHelp(array $commands): void
    {
        fwrite(STDOUT, "Available commands:\n");

        foreach ($commands as $command) {
            fwrite(STDOUT, sprintf("  %-24s %s\n", $command->getName(), $command->getDescription()));
        }
    }

    /** @return array<string, CommandInterface> */
    private function discoverCommands(): array
    {
        $commands = [];
        $commandFiles = glob(rtrim($this->commandsPath, '/\\').'/*Command.php') ?: [];
        $namespace = trim($this->commandsNamespace, '\\');

        foreach ($commandFiles as $commandFile) {
            $class = $namespace.'\\'.pathinfo($commandFile, PATHINFO_FILENAME);
            if (! class_exists($class) || ! is_subclass_of($class, CommandInterface::class)) {
                continue;
            }

            $command = new $class;
            $name = trim($command->getName());
            if ($name !== '') {
                $commands[$name] = $command;
            }
        }

        ksort($commands);

        return $commands;
    }
}
