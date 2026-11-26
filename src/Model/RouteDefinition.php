<?php

declare(strict_types=1);

namespace RouterBenchmark\Model;

final readonly class RouteDefinition
{
    public function __construct(
        public string $method,
        public string $path,
        public string $name,
    ) {
    }
}
