<?php

declare(strict_types=1);

namespace Bootstrap\Core\Support;

final class Env
{
    private static bool $loaded = false;

    public static function load(): bool
    {
        if (self::$loaded) {
            return true;
        }

        $envPath = self::path();
        if (! is_file($envPath)) {
            return false;
        }

        $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return false;
        }

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || ! str_contains($line, '=')) {
                continue;
            }

            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);

            if (
                (str_starts_with($value, '"') && str_ends_with($value, '"')) ||
                (str_starts_with($value, "'") && str_ends_with($value, "'"))
            ) {
                $value = substr($value, 1, -1);
            }

            $value = self::expandVariables($value);
            $_ENV[$key] = $value;
            putenv("{$key}={$value}");
        }

        self::$loaded = true;

        return true;
    }

    private static function expandVariables(string $value): string
    {
        $result = preg_replace_callback('/\${([^}]+)}/', static function (array $match): string {
            $key = trim($match[1]);

            return (string) ($_ENV[$key] ?? getenv($key) ?? $match[0]);
        }, $value);

        return $result ?? $value;
    }

    private static function path(): string
    {
        return dirname(__DIR__, 3).'/.env';
    }
}
