<?php

declare(strict_types=1);

namespace RouterBenchmark\Model;

final readonly class RequestTarget
{
    public function __construct(
        public string $method,
        public string $path,
    ) {
    }
}
