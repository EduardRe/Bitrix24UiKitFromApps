<?php

declare(strict_types=1);

namespace Tests\Support;

use Bootstrap\Core\Support\Env;

final class HttpTestClient
{
    public static function baseUrl(): string
    {
        Env::load();

        $baseUrl = trim((string) getenv('TEST_HTTP_BASE_URL'));
        if ($baseUrl !== '') {
            return rtrim($baseUrl, '/');
        }

        $appUrl = rtrim(trim((string) getenv('APP_URL')), '/');
        $basePath = trim((string) getenv('BASE_URL'));
        if ($appUrl === '') {
            throw new \RuntimeException(
                'APP_URL and BASE_URL must be set to run HTTP tests.',
            );
        }

        return $appUrl.'/'.trim($basePath, '/');
    }

    /**
     * @return array{status:int, contentType:string, body:string}
     */
    public static function get(string $url, string $method = 'GET'): array
    {
        return self::request($url, $method);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{status:int, contentType:string, body:string}
     */
    public static function postJson(string $url, array $payload): array
    {
        return self::request($url, 'POST', json_encode($payload, JSON_THROW_ON_ERROR));
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{status:int, contentType:string, body:string}
     */
    public static function postJsonWithCsrf(string $pageUrl, string $url, array $payload): array
    {
        if (! function_exists('curl_init')) {
            throw new \RuntimeException('The cURL PHP extension is required for HTTP tests.');
        }

        $handle = curl_init($pageUrl);
        if ($handle === false) {
            throw new \RuntimeException('Unable to initialize cURL.');
        }

        curl_setopt_array($handle, [
            CURLOPT_COOKIEFILE => '',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => false,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_TIMEOUT => 10,
        ]);

        $pageBody = curl_exec($handle);
        if ($pageBody === false) {
            $error = curl_error($handle);
            curl_close($handle);

            throw new \RuntimeException("cURL error fetching CSRF token: {$error}");
        }

        if (preg_match('/window\.vite_vue_js_props\s*=\s*(\{.*?\});<\/script>/s', $pageBody, $matches) !== 1) {
            curl_close($handle);

            throw new \RuntimeException('The application page does not contain frontend props.');
        }

        $props = json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);
        $csrfToken = is_array($props) ? ($props['csrfToken'] ?? null) : null;
        if (! is_string($csrfToken) || $csrfToken === '') {
            curl_close($handle);

            throw new \RuntimeException('The application page does not contain a CSRF token.');
        }

        curl_setopt_array($handle, [
            CURLOPT_URL => $url,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_THROW_ON_ERROR),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'X-CSRF-Token: '.$csrfToken,
            ],
        ]);

        $body = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $contentType = (string) curl_getinfo($handle, CURLINFO_CONTENT_TYPE);
        $error = curl_error($handle);
        curl_close($handle);

        if ($body === false) {
            throw new \RuntimeException("cURL error: {$error}");
        }

        return [
            'status' => $status,
            'contentType' => $contentType,
            'body' => $body,
        ];
    }

    /**
     * @return array{status:int, contentType:string, body:string}
     */
    private static function request(string $url, string $method, ?string $requestBody = null): array
    {
        if (! function_exists('curl_init')) {
            throw new \RuntimeException('The cURL PHP extension is required for HTTP tests.');
        }

        $handle = curl_init($url);
        if ($handle === false) {
            throw new \RuntimeException('Unable to initialize cURL.');
        }

        curl_setopt_array($handle, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => false,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_TIMEOUT => 10,
        ]);
        if ($requestBody !== null) {
            curl_setopt_array($handle, [
                CURLOPT_POSTFIELDS => $requestBody,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            ]);
        }

        $responseBody = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $contentType = (string) curl_getinfo($handle, CURLINFO_CONTENT_TYPE);
        $error = curl_error($handle);
        curl_close($handle);

        if ($responseBody === false) {
            throw new \RuntimeException("cURL error: {$error}");
        }

        return [
            'status' => $status,
            'contentType' => $contentType,
            'body' => $responseBody,
        ];
    }
}
