<?php

declare(strict_types=1);

namespace Bootstrap\Core\Support;

use Symfony\Component\HttpFoundation\Request;

final class IframeContext
{
    /**
     * @param  string|array<int, string>  $parameterNames
     * @return string|array<string, string|null>|null
     */
    public static function getReferrerParameters(
        string|array $parameterNames,
    ): string|array|null {
        $request = Request::createFromGlobals();
        $referrer = trim((string) $request->headers->get('Referer', ''));
        $parameters = self::parseReferrer($referrer);

        if (is_string($parameterNames)) {
            if (trim($parameterNames) === '') {
                return null;
            }

            return self::getParameter($parameters, $parameterNames);
        }

        $result = [];
        foreach ($parameterNames as $parameterName) {
            if (trim($parameterName) === '') {
                continue;
            }

            $result[$parameterName] = self::getParameter($parameters, $parameterName);
        }

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    private static function parseReferrer(string $referrer): array
    {
        if ($referrer === '') {
            return [];
        }

        $query = parse_url($referrer, PHP_URL_QUERY);
        if (! is_string($query) || $query === '') {
            return [];
        }

        parse_str($query, $parameters);

        return $parameters;
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    private static function getParameter(array $parameters, string $parameterName): ?string
    {
        $value = $parameters[$parameterName] ?? null;

        return is_string($value) ? $value : null;
    }
}
