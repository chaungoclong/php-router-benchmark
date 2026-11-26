<?php

declare(strict_types=1);

namespace RouterBenchmark;

use RouterBenchmark\Contract\RouterAdapter;
use RouterBenchmark\Model\Scenario;

final class BenchmarkRunner
{
    /** @return array{seconds: float, operations: int, matches: int, ops_per_second: float, memory_bytes: int, bundle_bytes: ?int} */
    public function run(RouterAdapter $router, Scenario $scenario, int $batches): array
    {
        $router->build($scenario->routes);

        // Warm compiled/lazy internals before taking the measurement.
        foreach ($scenario->requests as $request) {
            $router->match($request->method, $request->path);
        }

        gc_collect_cycles();
        $memoryBefore = memory_get_usage();
        memory_reset_peak_usage();

        $matches = 0;
        $start = hrtime(true);
        for ($batch = 0; $batch < $batches; $batch++) {
            foreach ($scenario->requests as $request) {
                $matches += (int) $router->match($request->method, $request->path);
            }
        }
        $seconds = (hrtime(true) - $start) / 1_000_000_000;
        $memoryBytes = max(0, memory_get_peak_usage() - $memoryBefore);
        $operations = $batches * count($scenario->requests);

        if ($matches !== $operations) {
            throw new \RuntimeException(sprintf('%s matched %d of %d requests in %s', $router->name(), $matches, $operations, $scenario->name));
        }

        return [
            'seconds' => $seconds,
            'operations' => $operations,
            'matches' => $matches,
            'ops_per_second' => $operations / $seconds,
            'memory_bytes' => $memoryBytes,
            'bundle_bytes' => $router->bundleSizeBytes(),
        ];
    }
}
