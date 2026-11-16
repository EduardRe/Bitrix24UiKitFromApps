<?php

declare(strict_types=1);

namespace Bootstrap\Core\Routing;

use Bootstrap\Core\Validation\ValidationException;
use Closure;
use Flight;
use flight\net\Response;
use ReflectionFunction;
use ReflectionMethod;
use ReflectionNamedType;
use RuntimeException;
use Symfony\Component\HttpFoundation\Exception\JsonException as HttpJsonException;
use Symfony\Component\HttpFoundation\Request;

final class Router
{
    private array $prefixStack = [''];

    private array $middlewareStack = [[]];

    private array $routeMiddlewares = [];

    private array $middlewareAliases = [];

    private array $namedRoutes = [];

    private $renderSpa;

    private string $basePrefix;

    public function __construct(
        private readonly string $basePath,
        private readonly bool $useIndexPhpFallback = false,
    ) {
        $normalizedBase = trim($this->basePath, '/');
        $this->basePrefix = $normalizedBase === '' ? '' : '/'.$normalizedBase;
    }

    public function get(string $uri, callable|array|string $action): RouteDefinition
    {
        return $this->register('GET', $uri, $action);
    }

    public function post(string $uri, callable|array|string $action): RouteDefinition
    {
        return $this->register('POST', $uri, $action);
    }

    public function put(string $uri, callable|array|string $action): RouteDefinition
    {
        return $this->register('PUT', $uri, $action);
    }

    public function patch(string $uri, callable|array|string $action): RouteDefinition
    {
        return $this->register('PATCH', $uri, $action);
    }

    public function delete(string $uri, callable|array|string $action): RouteDefinition
    {
        return $this->register('DELETE', $uri, $action);
    }

    public function match(array $methods, string $uri, callable|array|string $action): RouteGroupDefinition
    {
        $definitions = [];

        foreach ($methods as $method) {
            if (! is_string($method) || trim($method) === '') {
                throw new RuntimeException('Route method in match() must be a non-empty string.');
            }

            $normalizedMethod = strtoupper(trim($method));
            $definitions[] = $this->register($normalizedMethod, $uri, $action);
        }

        return new RouteGroupDefinition($definitions);
    }

    public function prefix(string $prefix, callable $callback): void
    {
        $currentPrefix = end($this->prefixStack) ?: '';
        $this->prefixStack[] = $this->normalizeUri("{$currentPrefix}/{$prefix}");

        try {
            $callback();
        } finally {
            array_pop($this->prefixStack);
        }
    }

    public function middleware(string|array $middleware, callable $callback): void
    {
        $current = end($this->middlewareStack) ?: [];
        $merged = array_values(array_unique(array_merge($current, $this->normalizeMiddleware($middleware))));
        $this->middlewareStack[] = $merged;

        try {
            $callback();
        } finally {
            array_pop($this->middlewareStack);
        }
    }

    public function setMiddlewareAliases(array $aliases): void
    {
        $this->middlewareAliases = $aliases;
    }

    public function appendRouteMiddleware(string $method, string $uri, string|array $middleware): void
    {
        $key = $this->routeKey($method, $uri);
        $current = $this->routeMiddlewares[$key] ?? [];
        $this->routeMiddlewares[$key] = array_values(array_unique(array_merge($current, $this->normalizeMiddleware($middleware))));
    }

    public function fallback(callable $handler): void
    {
        $this->renderSpa = $handler;
    }

    public function nameRoute(string $name, string $method, string $uri): void
    {
        $this->namedRoutes[$name] = [
            'method' => $method,
            'uri' => $uri,
        ];
    }

    public function url(string $name): string
    {
        if (! isset($this->namedRoutes[$name])) {
            throw new RuntimeException("Route [{$name}] is not defined.");
        }

        $uri = $this->namedRoutes[$name]['uri'];

        return $this->publicRouteUri($uri, $this->useIndexPhpFallback);
    }

    public function basePath(): string
    {
        return $this->basePath;
    }

    public function run(): void
    {
        Flight::map('methodNotFound', function (): void {
            if (str_starts_with($this->requestPath(), '/api/')) {
                Flight::json([
                    'success' => false,
                    'error' => 'Method not allowed',
                ], 405);

                return;
            }

            Flight::halt(405, 'Method Not Allowed');
        });

        Flight::map('notFound', function (): void {
            $requestPath = $this->requestPath();

            if (str_starts_with($requestPath, '/api/')) {
                Flight::json([
                    'success' => false,
                    'error' => 'Not found',
                ], 404);

                return;
            }

            if (! is_callable($this->renderSpa)) {
                http_response_code(404);
                echo 'Not Found';

                return;
            }

            ($this->renderSpa)();
        });

        Flight::start();
    }

    private function register(string $method, string $uri, callable|array|string $action): RouteDefinition
    {
        $prefix = end($this->prefixStack) ?: '';
        $fullUri = $this->normalizeUri("{$prefix}/{$uri}");
        $routeKey = $this->routeKey($method, $fullUri);
        $this->routeMiddlewares[$routeKey] = end($this->middlewareStack) ?: [];

        $handler = function (...$params) use ($action, $method, $fullUri, $routeKey): void {
            try {
                $request = Request::createFromGlobals();
                $middlewares = $this->routeMiddlewares[$routeKey] ?? [];

                $result = $this->runMiddlewarePipeline(
                    $middlewares,
                    fn (): mixed => $this->invokeAction($action, $params, $request),
                    $method,
                    $fullUri,
                    $params,
                    $request,
                );
            } catch (HttpException $e) {
                $this->respondJson($e->payload(), $e->status());

                return;
            } catch (HttpJsonException) {
                $this->respondJson([
                    'message' => 'Invalid JSON payload',
                ], 400);

                return;
            } catch (ValidationException $e) {
                $errors = $e->errors();
                $message = 'Проверьте введенные данные.';
                foreach ($errors as $messages) {
                    if (isset($messages[0]) && trim($messages[0]) !== '') {
                        $message = $messages[0];
                        break;
                    }
                }

                $this->respondJson([
                    'message' => $message,
                    'errors' => $errors,
                ], 422);

                return;
            }

            if (is_array($result)) {
                Flight::json(
                    $result,
                    200,
                    true,
                    'utf-8',
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
                );

                return;
            }

            if (is_string($result)) {
                echo $result;
            }
        };

        foreach ($this->routeUrisForRegistration($fullUri) as $routeUri) {
            Flight::route("{$method} {$routeUri}", $handler);
        }

        return new RouteDefinition($this, $method, $fullUri);
    }

    private function invokeAction(callable|array|string $action, array $params, Request $request): mixed
    {
        if (is_callable($action)) {
            return $this->invokeCallable($action, $params, $request);
        }

        if (is_array($action) && count($action) === 2) {
            [$class, $method] = $action;

            if (! is_string($class) || ! is_string($method)) {
                throw new RuntimeException('Controller action is invalid.');
            }

            $instance = new $class;

            return $this->invokeCallable([$instance, $method], $params, $request);
        }

        if (is_string($action) && str_contains($action, '@')) {
            [$class, $method] = explode('@', $action, 2);
            $instance = new $class;

            return $this->invokeCallable([$instance, $method], $params, $request);
        }

        throw new RuntimeException('Unsupported route action.');
    }

    private function runMiddlewarePipeline(
        array $middlewares,
        Closure $handler,
        string $method,
        string $uri,
        array $params,
        Request $request,
    ): mixed {
        $context = [
            'method' => $method,
            'uri' => $uri,
            'params' => $params,
            'request' => $request,
        ];

        $pipeline = array_reduce(
            array_reverse($middlewares),
            function (Closure $next, string $middlewareAlias): Closure {
                return function (array $ctx) use ($next, $middlewareAlias): mixed {
                    $class = $this->resolveMiddlewareClass($middlewareAlias);

                    $middleware = new $class;
                    if (! method_exists($middleware, 'handle')) {
                        throw new RuntimeException("Middleware [{$middlewareAlias}] has no handle method.");
                    }

                    return $middleware->handle($ctx, $next);
                };
            },
            fn (array $ctx): mixed => $handler(),
        );

        return $pipeline($context);
    }

    private function resolveMiddlewareClass(string $middlewareAlias): string
    {
        $class = $this->middlewareAliases[$middlewareAlias] ?? $middlewareAlias;
        $class = ltrim($class, '\\');

        if (! class_exists($class)) {
            throw new RuntimeException("Middleware [{$middlewareAlias}] is not defined.");
        }

        return $class;
    }

    private function normalizeUri(string $uri): string
    {
        $segments = array_values(array_filter(explode('/', $uri), static fn (string $part): bool => $part !== ''));

        return '/'.implode('/', $segments);
    }

    private function routeKey(string $method, string $uri): string
    {
        return strtoupper($method).' '.$this->normalizeUri($uri);
    }

    private function normalizeMiddleware(string|array $middleware): array
    {
        if (is_string($middleware)) {
            return [trim($middleware)];
        }

        return array_values(array_filter(array_map(
            static fn (mixed $item): string => is_string($item) ? trim($item) : '',
            $middleware,
        )));
    }

    private function requestPath(): string
    {
        $path = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
        $base = $this->basePrefix;

        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
            $path = $path === '' ? '/' : $path;
        }

        if ($this->useIndexPhpFallback && str_starts_with($path, '/index.php')) {
            $path = substr($path, strlen('/index.php'));
            $path = $path === '' ? '/' : $path;
        }

        if (! str_starts_with($path, '/')) {
            $path = '/'.$path;
        }

        return $path;
    }

    private function respondJson(array $payload, int $status): void
    {
        $httpStatus = array_key_exists($status, Response::$codes) ? $status : 500;
        Flight::json(
            $payload,
            $httpStatus,
            true,
            'utf-8',
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        );
    }

    private function invokeCallable(callable|array $callable, array $routeParams, Request $request): mixed
    {
        $reflection = is_array($callable)
            ? new ReflectionMethod($callable[0], $callable[1])
            : new ReflectionFunction(Closure::fromCallable($callable));

        $resolvedParams = [];
        $routeParamIndex = 0;

        foreach ($reflection->getParameters() as $parameter) {
            $type = $parameter->getType();

            if (
                $type instanceof ReflectionNamedType
                && ! $type->isBuiltin()
                && $type->getName() === Request::class
            ) {
                $resolvedParams[] = $request;

                continue;
            }

            if (array_key_exists($routeParamIndex, $routeParams)) {
                $resolvedParams[] = $routeParams[$routeParamIndex];
                $routeParamIndex++;

                continue;
            }

            if ($parameter->isDefaultValueAvailable()) {
                $resolvedParams[] = $parameter->getDefaultValue();

                continue;
            }

            if ($parameter->allowsNull()) {
                $resolvedParams[] = null;

                continue;
            }

            throw new RuntimeException(sprintf(
                'Unable to resolve parameter [$%s] in route action.',
                $parameter->getName(),
            ));
        }

        if (is_array($callable)) {
            [$instance, $method] = $callable;

            return $instance->{$method}(...$resolvedParams);
        }

        return $callable(...$resolvedParams);
    }

    /**
     * @return array<int, string>
     */
    private function routeUrisForRegistration(string $uri): array
    {
        // Регистрируем несколько форм одного и того же маршрута,
        // чтобы одинаково работать за разными прокси/веб-серверами.
        $routeUris = [
            $this->normalizeUri($uri),
            $this->publicRouteUri($uri, false),
            $this->normalizeUri('/index.php'.$uri),
        ];

        if ($this->useIndexPhpFallback) {
            $routeUris[] = $this->publicRouteUri($uri, true);
        }

        return array_values(array_unique($routeUris));
    }

    private function publicRouteUri(string $uri, bool $withIndexPhp): string
    {
        $prefix = $withIndexPhp ? '/index.php' : '';

        return $this->normalizeUri("{$this->basePrefix}{$prefix}{$uri}");
    }
}
