<?php

declare(strict_types=1);

namespace RouterBenchmark\Adapter;

use Symfony\Component\Routing\Matcher\UrlMatcher;
use Symfony\Component\Routing\RequestContext;

final class SymfonyAdapter extends AbstractSymfonyAdapter
{
    public function name(): string
    {
        return 'Symfony Routing';
    }

    public function build(array $routes): void
    {
        $this->context = new RequestContext();
        $this->matcher = new UrlMatcher($this->buildCollection($routes), $this->context);
    }

    public function bundleSizeBytes(): ?int
    {
        return null;
    }
}
