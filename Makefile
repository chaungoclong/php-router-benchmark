.DEFAULT_GOAL := help

.PHONY: help install bench bench-quick bench-detail load load-server check clean

K6_VUS ?= 10
K6_DURATION ?= 10s
K6_SCENARIO ?= high-load
K6_ROUTERS ?= fast-route,symfony,symfony-compiled,league-route,routir

help: ## Show available commands
	@awk 'BEGIN {FS = ":.*## "; print "PHP Router Benchmark\n"} /^[a-zA-Z_-]+:.*## / {printf "  %-14s %s\n", $$1, $$2}' $(MAKEFILE_LIST)

install: ## Install Composer dependencies
	composer install

bench: ## Run the standard command-line benchmark
	php bin/benchmark

bench-quick: ## Run a short smoke benchmark
	php bin/benchmark --quick

bench-detail: ## Run statistically detailed PHPBench benchmarks
	vendor/bin/phpbench run --report=aggregate

load: ## Run sequential k6 load tests against every router
	VUS=$(K6_VUS) DURATION=$(K6_DURATION) SCENARIO=$(K6_SCENARIO) ROUTERS=$(K6_ROUTERS) bin/run-k6

load-server: ## Start the persistent HTTP benchmark server
	php bin/load-server --scenario=$(K6_SCENARIO)

check: ## Validate the project and smoke-test every scenario
	composer validate --strict
	php bin/benchmark --quick --repeats=1
	vendor/bin/phpbench run --iterations=1 --revs=1 --report=aggregate

clean: ## Remove generated PHPBench reports
	rm -rf .phpbench
