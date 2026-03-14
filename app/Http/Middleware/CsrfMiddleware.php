<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Bootstrap\Core\Routing\HttpException;
use Closure;
use Symfony\Component\HttpFoundation\Request;

final class CsrfMiddleware
{
    private const TOKEN_KEY = '_csrf_token';

    /**
     * @param array{
     *   method?: string,
     *   uri?: string,
     *   params?: array<int, mixed>,
     *   request?: Request
     * } $context
     */
    public function handle(array $context, Closure $next): mixed
    {
        $config = require __DIR__ . '/../../../config/csrf.php';

        $this->ensureToken();

        $request = $this->resolveRequest($context);
        $method = strtoupper($request?->getMethod() ?? (string) ($context['method'] ?? 'GET'));
        if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return $next($context);
        }

        $uri = (string) ($context['uri'] ?? '/');
        if ($this->isExcepted($uri, (array) ($config['except'] ?? []))) {
            return $next($context);
        }

        $provided = $request?->headers->get('X-CSRF-Token')
            ?? $request?->request->get('_token')
            ?? '';

        $provided = (string) $provided;
        $sessionToken = (string) ($_SESSION[self::TOKEN_KEY] ?? '');

        if ($provided === '' || $sessionToken === '' || !hash_equals($sessionToken, $provided)) {
            throw new HttpException(419, [
                'message' => 'CSRF token mismatch',
            ]);
        }

        return $next($context);
    }

    public static function token(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        if (!isset($_SESSION[self::TOKEN_KEY]) || !is_string($_SESSION[self::TOKEN_KEY])) {
            $_SESSION[self::TOKEN_KEY] = bin2hex(random_bytes(32));
        }

        return $_SESSION[self::TOKEN_KEY];
    }

    private function ensureToken(): void
    {
        self::token();
    }

    /**
     * @param array<int, string> $patterns
     */
    private function isExcepted(string $uri, array $patterns): bool
    {
        $path = '/' . ltrim($uri, '/');

        foreach ($patterns as $pattern) {
            $pattern = '/' . ltrim(trim($pattern), '/');
            $regex = '#^' . str_replace('\*', '.*', preg_quote($pattern, '#')) . '$#';
            if (preg_match($regex, $path) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, mixed> $context
     */
    private function resolveRequest(array $context): ?Request
    {
        $request = $context['request'] ?? null;
        return $request instanceof Request ? $request : null;
    }
}
