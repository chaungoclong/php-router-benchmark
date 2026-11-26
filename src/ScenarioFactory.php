<?php

declare(strict_types=1);

namespace RouterBenchmark;

use RouterBenchmark\Model\RequestTarget;
use RouterBenchmark\Model\RouteDefinition;
use RouterBenchmark\Model\Scenario;

final class ScenarioFactory
{
    /** @return array<string, Scenario> */
    public static function all(): array
    {
        return [
            'static' => self::staticRoutes(),
            'dynamic' => self::dynamicRoutes(),
            'high-load' => self::highLoad(),
        ];
    }

    private static function staticRoutes(): Scenario
    {
        $pages = ['/', '/about', '/pricing', '/contact', '/login', '/register', '/docs', '/status', '/terms', '/privacy'];
        $routes = [];
        $requests = [];
        foreach ($pages as $index => $path) {
            $routes[] = new RouteDefinition('GET', $path, 'page_'.$index);
            $requests[] = new RequestTarget('GET', $path);
        }
        foreach (['health', 'metrics', 'version', 'features', 'plans', 'regions', 'currencies', 'languages'] as $index => $resource) {
            $path = '/api/'.$resource;
            $routes[] = new RouteDefinition('GET', $path, 'api_'.$index);
            $requests[] = new RequestTarget('GET', $path);
        }

        return new Scenario('static', '18 exact-match website and API routes', $routes, $requests, 1_000);
    }

    private static function dynamicRoutes(): Scenario
    {
        $resources = ['users', 'teams', 'projects', 'orders', 'invoices', 'products', 'articles', 'comments'];
        $routes = [];
        $requests = [];
        foreach ($resources as $index => $resource) {
            $base = '/api/'.$resource;
            $routes[] = new RouteDefinition('GET', $base, $resource.'_index');
            $routes[] = new RouteDefinition('POST', $base, $resource.'_create');
            $routes[] = new RouteDefinition('GET', $base.'/{id:[0-9]+}', $resource.'_show');
            $routes[] = new RouteDefinition('PATCH', $base.'/{id:[0-9]+}', $resource.'_update');
            $routes[] = new RouteDefinition('DELETE', $base.'/{id:[0-9]+}', $resource.'_delete');
            $routes[] = new RouteDefinition('GET', $base.'/{id:[0-9]+}/activity/{slug:[a-z0-9-]+}', $resource.'_activity');
            $id = (string) (1000 + $index);
            array_push(
                $requests,
                new RequestTarget('GET', $base),
                new RequestTarget('POST', $base),
                new RequestTarget('GET', $base.'/'.$id),
                new RequestTarget('PATCH', $base.'/'.$id),
                new RequestTarget('DELETE', $base.'/'.$id),
                new RequestTarget('GET', $base.'/'.$id.'/activity/created-by-import'),
            );
        }

        return new Scenario('dynamic', '48 REST routes with IDs, verbs, and nested slugs', $routes, $requests, 300);
    }

    private static function highLoad(): Scenario
    {
        $routes = [];
        $requests = [];
        for ($module = 1; $module <= 50; $module++) {
            for ($resource = 1; $resource <= 10; $resource++) {
                $prefix = '/v'.(($module % 3) + 1).'/module-'.$module.'/resource-'.$resource;
                $name = 'm'.$module.'_r'.$resource;
                $routes[] = new RouteDefinition('GET', $prefix, $name.'_index');
                $routes[] = new RouteDefinition('POST', $prefix, $name.'_create');
                $routes[] = new RouteDefinition('GET', $prefix.'/{id:[0-9]+}', $name.'_show');
                $routes[] = new RouteDefinition('PUT', $prefix.'/{id:[0-9]+}', $name.'_replace');
                if (($module + $resource) % 7 === 0) {
                    $requests[] = new RequestTarget('GET', $prefix);
                    $requests[] = new RequestTarget('GET', $prefix.'/'.($module * 100 + $resource));
                    $requests[] = new RequestTarget('PUT', $prefix.'/'.($module * 100 + $resource));
                }
            }
        }

        return new Scenario('high-load', '2,000 routes with mixed early/late static and dynamic matches', $routes, $requests, 50);
    }
}
