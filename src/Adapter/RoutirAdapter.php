<?php

declare(strict_types=1);

namespace RouterBenchmark\Adapter;

use RouterBenchmark\Contract\RouterAdapter;
use Routir\API\Router;
use Routir\Compiler\Compiler;
use Routir\Compiler\CompilerOptions;
use Routir\Contracts\MatcherInterface;
use Routir\Contracts\MatchStatus;

final class RoutirAdapter implements RouterAdapter
{
    private MatcherInterface $matcher;
    private int $buildNumber = 0;
    private ?int $bundleSizeBytes = null;

    public function name(): string
    {
        return 'Routir (O2)';
    }

    public function build(array $routes): void
    {
        $router = new Router();

        foreach ($routes as $route) {
            [$path, $requirements] = $this->normalizePath($route->path);
            $builder = $router
                ->match([$route->method], $path, static fn (): string => 'ok')
                ->name($route->name);

            if ($requirements !== []) {
                $builder->where($requirements);
            }
        }

        $artifactDirectory = sprintf(
            '%s/php-router-benchmark-routir-%d-%d-%d',
            sys_get_temp_dir(),
            getmypid(),
            spl_object_id($this),
            ++$this->buildNumber,
        );
        $result = new Compiler()->compileToDirectory(
            collection: $router->getCollection(),
            outputDir: $artifactDirectory,
            options: new CompilerOptions(
                optimizationLevel: 2,
                lintGeneratedPhp: false,
                runSmokeTest: false,
            ),
        );

        $matcherFile = $result['releaseDir'].'/matcher.php';
        $size = filesize($matcherFile);
        $this->bundleSizeBytes = $size !== false ? $size : null;

        /** @var MatcherInterface $matcher */
        $matcher = require $matcherFile;
        $this->matcher = $matcher;
    }

    public function match(string $method, string $path): bool
    {
        return $this->matcher->match($method, $path)->status === MatchStatus::Found;
    }

    public function bundleSizeBytes(): ?int
    {
        return $this->bundleSizeBytes;
    }

    /**
     * Convert FastRoute-style inline constraints into Routir's route builder format.
     *
     * @return array{string, array<string, string>}
     */
    private function normalizePath(string $path): array
    {
        $requirements = [];
        $normalized = preg_replace_callback(
            '/\{([a-zA-Z_][a-zA-Z0-9_]*):([^}]+)\}/',
            static function (array $match) use (&$requirements): string {
                $requirements[$match[1]] = $match[2];

                return '{'.$match[1].'}';
            },
            $path,
        );

        return [$normalized ?? $path, $requirements];
    }
}
