<?php

declare(strict_types=1);

namespace Bootstrap\Core\Routing;

final class RouteDefinition
{
    public function __construct(
        private readonly Router $router,
        private readonly string $method,
        private readonly string $uri,
    ) {
    }

    public function name(string $name): self
    {
        $this->router->nameRoute($name, $this->method, $this->uri);
        return $this;
    }

    public function middleware(string|array $middleware): self
    {
        $this->router->appendRouteMiddleware($this->method, $this->uri, $middleware);
        return $this;
    }
}
