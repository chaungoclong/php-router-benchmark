<?php

declare(strict_types=1);

namespace RouterBenchmark\Adapter;

use FastRoute\Dispatcher;
use FastRoute\RouteCollector;
use RouterBenchmark\Contract\RouterAdapter;

use function FastRoute\simpleDispatcher;

final class FastRouteAdapter implements RouterAdapter
{
    private Dispatcher $dispatcher;

    public function name(): string
    {
        return 'FastRoute';
    }

    public function build(array $routes): void
    {
        $this->dispatcher = simpleDispatcher(static function (RouteCollector $collector) use ($routes): void {
            foreach ($routes as $route) {
                $collector->addRoute($route->method, $route->path, $route->name);
            }
        });
    }

    public function match(string $method, string $path): bool
    {
        return $this->dispatcher->dispatch($method, $path)[0] === Dispatcher::FOUND;
    }

    public function bundleSizeBytes(): ?int
    {
        return null;
    }
}
