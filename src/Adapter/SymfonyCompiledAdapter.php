<?php

declare(strict_types=1);

namespace RouterBenchmark\Adapter;

use Symfony\Component\Routing\Matcher\CompiledUrlMatcher;
use Symfony\Component\Routing\Matcher\Dumper\CompiledUrlMatcherDumper;
use Symfony\Component\Routing\RequestContext;

final class SymfonyCompiledAdapter extends AbstractSymfonyAdapter
{
    private int $buildNumber = 0;
    private ?int $bundleSizeBytes = null;

    public function name(): string
    {
        return 'Symfony (Compiled)';
    }

    public function build(array $routes): void
    {
        $collection = $this->buildCollection($routes);
        $bundleFile = sprintf(
            '%s/php-router-benchmark-symfony-%d-%d-%d.php',
            sys_get_temp_dir(),
            getmypid(),
            spl_object_id($this),
            ++$this->buildNumber,
        );

        if (file_put_contents($bundleFile, new CompiledUrlMatcherDumper($collection)->dump()) === false) {
            throw new \RuntimeException(sprintf('Unable to write compiled Symfony routes to %s', $bundleFile));
        }

        $size = filesize($bundleFile);
        $this->bundleSizeBytes = $size !== false ? $size : null;

        /** @var array<int, mixed> $compiledRoutes */
        $compiledRoutes = require $bundleFile;
        $this->context = new RequestContext();
        $this->matcher = new CompiledUrlMatcher($compiledRoutes, $this->context);
    }

    public function bundleSizeBytes(): ?int
    {
        return $this->bundleSizeBytes;
    }
}
