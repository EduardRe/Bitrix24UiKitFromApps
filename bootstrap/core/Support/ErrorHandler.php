<?php

declare(strict_types=1);

namespace Bootstrap\Core\Support;

use ErrorException;
use Throwable;

final class ErrorHandler
{
    private static bool $responseSent = false;

    public static function register(bool $debug): void
    {
        if ($debug) {
            ini_set('display_errors', '0');
            error_reporting(E_ALL);
        }

        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            if ((error_reporting() & $severity) === 0) {
                return false;
            }

            throw new ErrorException($message, 0, $severity, $file, $line);
        });

        set_exception_handler(static function (Throwable $exception) use ($debug): void {
            self::render($exception, $debug);
        });

        register_shutdown_function(static function () use ($debug): void {
            $error = error_get_last();
            if ($error === null || ! in_array($error['type'], self::fatalErrorTypes(), true)) {
                return;
            }

            self::render(
                new ErrorException(
                    $error['message'],
                    0,
                    $error['type'],
                    $error['file'],
                    $error['line'],
                ),
                $debug,
            );
        });
    }

    /**
     * @return array<int, int>
     */
    private static function fatalErrorTypes(): array
    {
        return [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR];
    }

    private static function render(Throwable $exception, bool $debug): void
    {
        if (self::$responseSent) {
            return;
        }

        self::$responseSent = true;
        http_response_code(500);

        if (self::isApiRequest()) {
            header('Content-Type: application/json; charset=utf-8');
            $payload = [
                'message' => $debug ? $exception->getMessage() : 'Internal Server Error',
            ];

            if ($debug) {
                $payload['exception'] = $exception::class;
                $payload['file'] = $exception->getFile();
                $payload['line'] = $exception->getLine();
                $payload['trace'] = $exception->getTraceAsString();
            }

            echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            return;
        }

        header('Content-Type: text/html; charset=utf-8');
        $message = $debug ? self::debugHtml($exception) : '<h1>500 Internal Server Error</h1>';
        echo $message;
    }

    private static function isApiRequest(): bool
    {
        $path = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');

        return str_contains($path, '/api/');
    }

    private static function debugHtml(Throwable $exception): string
    {
        $details = sprintf(
            "%s: %s\n\nFile: %s:%d\n\n%s",
            $exception::class,
            $exception->getMessage(),
            $exception->getFile(),
            $exception->getLine(),
            $exception->getTraceAsString(),
        );

        return '<h1>500 Internal Server Error</h1><pre>'
            .htmlspecialchars($details, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            .'</pre>';
    }
}
