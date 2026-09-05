<?php

declare(strict_types=1);

namespace Bootstrap\Core\Routing;

use RuntimeException;

final class Route
{
    private static ?Router $router = null;

    public static function bind(Router $router): void
    {
        self::$router = $router;
    }

    public static function get(string $uri, callable|array|string $action): RouteDefinition
    {
        return self::router()->get($uri, $action);
    }

    public static function post(string $uri, callable|array|string $action): RouteDefinition
    {
        return self::router()->post($uri, $action);
    }

    public static function put(string $uri, callable|array|string $action): RouteDefinition
    {
        return self::router()->put($uri, $action);
    }

    public static function patch(string $uri, callable|array|string $action): RouteDefinition
    {
        return self::router()->patch($uri, $action);
    }

    public static function delete(string $uri, callable|array|string $action): RouteDefinition
    {
        return self::router()->delete($uri, $action);
    }

    public static function match(array $methods, string $uri, callable|array|string $action): RouteGroupDefinition
    {
        return self::router()->match($methods, $uri, $action);
    }

    public static function prefix(string $prefix, callable $callback): void
    {
        self::router()->prefix($prefix, $callback);
    }

    public static function middleware(string|array $middleware, callable $callback): void
    {
        self::router()->middleware($middleware, $callback);
    }

    public static function fallback(callable $handler): void
    {
        self::router()->fallback($handler);
    }

    public static function url(string $name): string
    {
        return self::router()->url($name);
    }

    private static function router(): Router
    {
        if (! self::$router) {
            throw new RuntimeException('Route facade is not bound to router.');
        }

        return self::$router;
    }
}
