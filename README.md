# PHP Router Benchmark

A small, reproducible comparison of four PHP routers:

- [FastRoute](https://github.com/nikic/FastRoute), a focused regex-based dispatcher
- [Symfony Routing](https://symfony.com/doc/current/routing.html), Symfony's standalone routing component
- [League Route](https://route.thephpleague.com/7.x/), a PSR-7/PSR-15 router built on FastRoute
- [Routir](https://github.com/chaungoclong/routir), measured using its production-oriented AOT compiled `-O2` matcher

The generated dataset covers exact page/API paths, REST-style dynamic paths with method and parameter constraints, and a 2,000-route application. Route registration happens before timing; only warm route matching is measured.

## Setup

Requirements: PHP 8.4 or newer, Composer, and Make (optional). The k6 workflow additionally uses k6 and `curl`.

```bash
make install
make bench
```

Without Make:

```bash
composer install
php bin/benchmark
```

## Commands

```bash
make help          # list commands
make bench         # friendly CLI comparison (three measured runs)
make bench-quick   # short smoke run
make bench-detail  # PHPBench aggregate statistics
make load          # sequential k6 load tests against every router
make check         # Composer validation plus smoke benchmarks
```

The CLI can target or resize a run:

```bash
php bin/benchmark --scenario=dynamic --repeats=5
php bin/benchmark --scenario=high-load --batches=100
```

## Load testing with k6

Install [Grafana k6](https://grafana.com/docs/k6/latest/set-up/install-k6/), then run:

```bash
make load
```

The command starts a persistent local HTTP server, prepares every router once, and runs the same constant-VU workload against each router sequentially. Sequential runs prevent routers from competing for the same CPU during a comparison. Each HTTP response performs one complete pass over the selected scenario's request targets; the custom `routed_operations` counter therefore represents actual route matches, while `http_reqs` represents HTTP round trips.

Tune the workload with Make variables:

```bash
make load K6_SCENARIO=dynamic K6_VUS=25 K6_DURATION=30s
make load K6_ROUTERS=fast-route,routir K6_VUS=50
```

Available scenarios are `static`, `dynamic`, and `high-load`. Router IDs are `fast-route`, `symfony`, `symfony-compiled`, `league-route`, and `routir`. The server listens only on `127.0.0.1:8080` by default. For manual operation, run `make load-server` in one terminal and point k6 at it from another.

## Reading results

The CLI prints median operations per second, elapsed time, peak matching memory usage, and compiled bundle file size (when applicable) across repeated runs. Higher throughput is better. PHPBench runs each router/scenario pair in isolated iterations and reports mode, relative standard deviation, and peak memory.

This benchmark deliberately calls each library's public, native matching API. FastRoute and Routir accept method/path strings, Symfony accepts a path plus request context, and League Route 7 accepts a PSR-7 request. Consequently, League Route's result includes creation of a lightweight Nyholm PSR-7 request. This is representative of calling the router at an application boundary, but it is not a measurement of each library's internal matching algorithm alone.

Routir route compilation uses optimization level `-O2` and happens during adapter setup, outside the timed matching loop. Generated artifacts are written beneath the system temporary directory.

Benchmark numbers are sensitive to CPU scaling, background work, PHP version, extensions, and opcache/JIT. Compare results from the same machine and run `make bench-detail` when the difference matters.

## Project layout

- `src/Adapter/` contains the small library integrations.
- `src/ScenarioFactory.php` generates deterministic, realistic route data.
- `bin/benchmark` is the dependency-free CLI front end.
- `benchmarks/RouterBench.php` exercises the same adapters and data through PHPBench.
