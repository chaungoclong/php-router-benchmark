<?php

declare(strict_types=1);

namespace RouterBenchmark\Model;

final readonly class Scenario
{
    /**
     * @param list<RouteDefinition> $routes
     * @param list<RequestTarget> $requests
     */
    public function __construct(
        public string $name,
        public string $description,
        public array $routes,
        public array $requests,
        public int $defaultBatches,
    ) {
    }
}
