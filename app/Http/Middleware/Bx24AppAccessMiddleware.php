<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Bootstrap\Core\Routing\HttpException;
use Closure;
use Symfony\Component\HttpFoundation\Request;

final class Bx24AppAccessMiddleware
{
    private const SESSION_KEY = '_bx24_app_guard';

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
        if (! $this->isEnabled()) {
            return $next($context);
        }

        $request = $this->resolveRequest($context);
        if ($request === null) {
            throw new HttpException(403, ['message' => 'Access denied']);
        }

        if ($this->isHandshakeRequest($request)) {
            $this->storeHandshakeContext($request);

            return $next($context);
        }

        $sessionContext = $_SESSION[self::SESSION_KEY] ?? null;
        if (! is_array($sessionContext) || ! $this->isSessionContextValid($sessionContext)) {
            throw new HttpException(403, ['message' => 'Direct access denied']);
        }

        $mode = $this->mode();
        $isIframe = $this->isIframeRequest($request);
        $isMarketplaceRef = $this->hasMarketplaceReferer($request, (string) ($sessionContext['domain'] ?? ''));

        if ($mode === 'strict') {
            if (! $isIframe || ! $isMarketplaceRef) {
                throw new HttpException(403, ['message' => 'Direct access denied']);
            }

            return $next($context);
        }

        // balanced: достаточно одного признака iframe-контекста
        if (! $isIframe && ! $isMarketplaceRef) {
            throw new HttpException(403, ['message' => 'Direct access denied']);
        }

        return $next($context);
    }

    private function isEnabled(): bool
    {
        return filter_var(getenv('APP_BX24_GUARD_ENABLED') ?: 'false', FILTER_VALIDATE_BOOLEAN);
    }

    private function mode(): string
    {
        $mode = strtolower(trim((string) (getenv('APP_BX24_GUARD_MODE') ?: 'balanced')));

        return in_array($mode, ['balanced', 'strict'], true) ? $mode : 'balanced';
    }

    private function isHandshakeRequest(Request $request): bool
    {
        $domain = trim((string) $request->query->get('DOMAIN', ''));
        $appSid = trim((string) $request->query->get('APP_SID', ''));
        $authId = trim((string) $request->request->get('AUTH_ID', ''));
        $refreshId = trim((string) $request->request->get('REFRESH_ID', ''));
        $memberId = trim((string) $request->request->get('member_id', ''));

        return $domain !== ''
            && $appSid !== ''
            && $authId !== ''
            && $refreshId !== ''
            && $memberId !== '';
    }

    private function storeHandshakeContext(Request $request): void
    {
        $expires = (int) $request->request->get('AUTH_EXPIRES', 0);
        if ($expires <= 0) {
            $expires = (int) (getenv('APP_BX24_GUARD_TTL') ?: 3600);
        }

        $expiresAt = time() + max(60, $expires);

        $_SESSION[self::SESSION_KEY] = [
            'domain' => (string) $request->query->get('DOMAIN', ''),
            'app_sid' => (string) $request->query->get('APP_SID', ''),
            'member_id' => (string) $request->request->get('member_id', ''),
            'expires_at' => $expiresAt,
        ];
    }

    /**
     * @param  array<string, mixed>  $sessionContext
     */
    private function isSessionContextValid(array $sessionContext): bool
    {
        $expiresAt = (int) ($sessionContext['expires_at'] ?? 0);
        if ($expiresAt <= time()) {
            return false;
        }

        return trim((string) ($sessionContext['domain'] ?? '')) !== ''
            && trim((string) ($sessionContext['app_sid'] ?? '')) !== ''
            && trim((string) ($sessionContext['member_id'] ?? '')) !== '';
    }

    private function isIframeRequest(Request $request): bool
    {
        $dest = strtolower(trim((string) $request->headers->get('Sec-Fetch-Dest', '')));

        return $dest === 'iframe';
    }

    private function hasMarketplaceReferer(Request $request, string $expectedDomain): bool
    {
        $referer = trim((string) $request->headers->get('Referer', ''));
        if ($referer === '') {
            return false;
        }

        $refererPath = (string) (parse_url($referer, PHP_URL_PATH) ?: '');
        if (! str_contains($refererPath, '/marketplace/app/')) {
            return false;
        }

        if ($expectedDomain === '') {
            return true;
        }

        $refererHost = (string) (parse_url($referer, PHP_URL_HOST) ?: '');

        return strtolower($refererHost) === strtolower($expectedDomain);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function resolveRequest(array $context): ?Request
    {
        $request = $context['request'] ?? null;

        return $request instanceof Request ? $request : null;
    }
}
