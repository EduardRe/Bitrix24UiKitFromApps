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
}
