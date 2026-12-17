# Examples

This directory contains example code for the OpenFGA PHP SDK.

## Getting started examples

- [Hello World](hello-world/example.php) - The simplest possible introduction to OpenFGA in just a few lines of code.
- [Quickstart](quick-start/example.php) - A comprehensive example demonstrating the essential steps to get started with OpenFGA.

## Advanced examples

- [Duplicate Filtering](duplicate-filtering/example.php) - Shows what happens to a tuple listed twice in one write, both written and deleted, or already stored, and how `OnDuplicateWrites::IGNORE` and `OnMissingDeletes::IGNORE` skip the last.
- [Non-Transactional Writes](non-transactional-writes/example.php) - Writes a batch of tuples in chunks, one at a time and then several at once through an async HTTP client, and keeps the chunks the server accepted when it refuses one.
- [Event-Driven Telemetry](event-driven-telemetry/example.php) - Listens to the events the client fires for each call and each request it sends, to log calls, time them, and spot failed responses.
- [Observability](observability/example.php) - Records OpenTelemetry spans and metrics for every call the client makes and every request it sends.

## Running examples

To run the examples, you need a running OpenFGA server. See [Introduction](../docs/Getting Started/Introduction.md) for how to start one.

The examples send their requests through Buzz's cURL client, so they need the `curl` PHP extension (ext-curl).

Install the Composer dependencies from the SDK's root directory:

```bash
composer install
```

Then run the examples from this directory:

```bash
php hello-world/example.php
php quick-start/example.php
php duplicate-filtering/example.php
php non-transactional-writes/example.php
php event-driven-telemetry/example.php
php observability/example.php
```

Each example connects to the OpenFGA server at `FGA_API_URL`, falling back to `http://localhost:8080` when it isn't set:

```bash
FGA_API_URL=http://openfga.internal:8080 php hello-world/example.php
```

The observability example records OpenTelemetry spans. To print them when it ends, run it with OpenTelemetry's console exporter:

```bash
OTEL_PHP_AUTOLOAD_ENABLED=true OTEL_TRACES_EXPORTER=console OTEL_METRICS_EXPORTER=none OTEL_LOGS_EXPORTER=none php observability/example.php
```

Each example checks the answers it gets and prints ❌ when one isn't what it expected. The integration suite runs every example against its OpenFGA server and fails if one exits with an error, prints ❌, or prints a PHP error, so a change to the SDK that breaks an example breaks the build. See `tests/Integration/ExamplesTest.php`.
