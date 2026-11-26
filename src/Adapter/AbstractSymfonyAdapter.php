<?php

declare(strict_types=1);

namespace RouterBenchmark\Adapter;

use RouterBenchmark\Contract\RouterAdapter;
use RouterBenchmark\Model\RouteDefinition;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;
use Symfony\Component\Routing\Matcher\UrlMatcher;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

abstract class AbstractSymfonyAdapter implements RouterAdapter
{
    protected UrlMatcher $matcher;
    protected RequestContext $context;

    public function match(string $method, string $path): bool
    {
        $this->context->setMethod($method);
        try {
            $this->matcher->match($path);

            return true;
        } catch (ResourceNotFoundException) {
            return false;
        }
    }

    /** @param list<RouteDefinition> $routes */
    protected function buildCollection(array $routes): RouteCollection
    {
        $collection = new RouteCollection();
        foreach ($routes as $definition) {
            $path = preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_]*):([^}]+)\}/', '{$1}', $definition->path);
            preg_match_all('/\{([a-zA-Z_][a-zA-Z0-9_]*):([^}]+)\}/', $definition->path, $matches, PREG_SET_ORDER);
            $requirements = [];
            foreach ($matches as $match) {
                $requirements[$match[1]] = $match[2];
            }
            $collection->add($definition->name, new Route(
                $path ?? $definition->path,
                requirements: $requirements,
                methods: [$definition->method],
            ));
        }

        return $collection;
    }
}
