<?php

declare(strict_types=1);

namespace RouterBenchmark\Benchmarks;

use PhpBench\Attributes as Bench;
use RouterBenchmark\Contract\RouterAdapter;
use RouterBenchmark\Model\Scenario;
use RouterBenchmark\RouterRegistry;
use RouterBenchmark\ScenarioFactory;

#[Bench\Iterations(5)]
#[Bench\Revs(10)]
final class RouterBench
{
    private RouterAdapter $router;
    private Scenario $scenario;

    /** @param array{router: int, scenario: string} $params */
    #[Bench\ParamProviders(['provideCases'])]
    #[Bench\BeforeMethods('setUp')]
    public function benchRouting(array $params): void
    {
        foreach ($this->scenario->requests as $request) {
            if (!$this->router->match($request->method, $request->path)) {
                throw new \RuntimeException('Expected route did not match');
            }
        }
    }

    /** @param array{router: int, scenario: string} $params */
    public function setUp(array $params): void
    {
        $this->router = RouterRegistry::all()[$params['router']];
        $this->scenario = ScenarioFactory::all()[$params['scenario']];
        $this->router->build($this->scenario->routes);
    }

    /** @return iterable<string, array{router: int, scenario: string}> */
    public function provideCases(): iterable
    {
        $routers = RouterRegistry::all();
        foreach (ScenarioFactory::all() as $scenarioName => $_scenario) {
            foreach ($routers as $index => $router) {
                yield $scenarioName.' / '.$router->name() => ['router' => $index, 'scenario' => $scenarioName];
            }
        }
    }
}
