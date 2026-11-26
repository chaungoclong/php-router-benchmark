<?php

declare(strict_types=1);

namespace RouterBenchmark;

use RouterBenchmark\Adapter\FastRouteAdapter;
use RouterBenchmark\Adapter\LeagueRouteAdapter;
use RouterBenchmark\Adapter\RoutirAdapter;
use RouterBenchmark\Adapter\SymfonyAdapter;
use RouterBenchmark\Adapter\SymfonyCompiledAdapter;
use RouterBenchmark\Contract\RouterAdapter;

final class RouterRegistry
{
    /** @return array<string, RouterAdapter> */
    public static function named(): array
    {
        return [
            'fast-route' => new FastRouteAdapter(),
            'symfony' => new SymfonyAdapter(),
            'symfony-compiled' => new SymfonyCompiledAdapter(),
            'league-route' => new LeagueRouteAdapter(),
            'routir' => new RoutirAdapter(),
        ];
    }

    /** @return list<RouterAdapter> */
    public static function all(): array
    {
        return array_values(self::named());
    }
}
