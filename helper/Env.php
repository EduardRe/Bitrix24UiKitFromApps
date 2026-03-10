<?php

namespace Vite;
class Env
{
    private static bool $loaded = false;

    public static function load(): bool
    {
        if (self::$loaded) {
            return true;
        }

        if (!file_exists(self::getPathEnvFile())) {
            return false;
        }

        self::loadEnv();

        self::$loaded = true;
        return true;
    }

    private static function loadEnv(): void
    {
        $lines = file(self::getPathEnvFile(), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {

            if (str_starts_with(trim($line), '#')) {
                continue;
            }

            if (!str_contains($line, '=')) {
                continue;
            }

            [$key, $value] = explode('=', $line, 2);

            $key = trim($key);
            $value = trim($value);

            // Убираем кавычки вокруг значения, если они есть
            if (
                (str_starts_with($value, '"') && str_ends_with($value, '"')) ||
                (str_starts_with($value, "'") && str_ends_with($value, "'"))
            ) {
                $value = substr($value, 1, -1);
            }

            $value = self::expandVariables($value);

            $_ENV[$key] = $value;
            putenv("$key=$value");
        }
    }

    private static function expandVariables(string $value): string
    {
        return preg_replace_callback('/\${([^}]+)}/', function ($match) {
            $key = trim($match[1]);
            return $_ENV[$key] ?? getenv($key) ?? $match[0];
        }, $value);
    }

    private static function getPathEnvFile(): string
    {
        return __DIR__ . '/../.env';
    }
}