<?php

declare(strict_types=1);

namespace RouterBenchmark\Adapter;

use League\Route\Router;
use Nyholm\Psr7\ServerRequest;
use RouterBenchmark\Contract\RouterAdapter;

final class LeagueRouteAdapter implements RouterAdapter
{
    private Router $router;

    public function name(): string
    {
        return 'League Route';
    }

    public function build(array $routes): void
    {
        $this->router = new Router();
        foreach ($routes as $route) {
            $this->router->map($route->method, $route->path, static fn (): never => throw new \LogicException('Handler is not dispatched'));
        }
    }

    public function match(string $method, string $path): bool
    {
        return $this->router->match(new ServerRequest($method, $path))->isFound();
    }

    public function bundleSizeBytes(): ?int
    {
        return null;
    }
}
