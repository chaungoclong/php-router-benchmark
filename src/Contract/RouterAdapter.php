<?php

declare(strict_types=1);

namespace RouterBenchmark\Contract;

use RouterBenchmark\Model\RouteDefinition;

interface RouterAdapter
{
    public function name(): string;

    /** @param list<RouteDefinition> $routes */
    public function build(array $routes): void;

    public function match(string $method, string $path): bool;

    public function bundleSizeBytes(): ?int;
}
