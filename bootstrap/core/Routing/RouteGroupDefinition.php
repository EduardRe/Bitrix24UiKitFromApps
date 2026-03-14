<?php

declare(strict_types=1);

namespace Bootstrap\Core\Routing;

final class RouteGroupDefinition
{
    /**
     * @param array<int, RouteDefinition> $definitions
     */
    public function __construct(private readonly array $definitions)
    {
    }

    public function name(string $name): self
    {
        if ($this->definitions !== []) {
            $this->definitions[0]->name($name);
        }

        return $this;
    }

    public function middleware(string|array $middleware): self
    {
        foreach ($this->definitions as $definition) {
            $definition->middleware($middleware);
        }

        return $this;
    }
}
