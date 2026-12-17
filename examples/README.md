# Examples

This directory contains example code for the OpenFGA PHP SDK.

## Getting Started Examples

- [Hello World](hello-world/example.php) - The simplest possible introduction to OpenFGA in just a few lines of code.
- [Quick Start](quick-start/example.php) - A comprehensive example demonstrating the essential steps to get started with OpenFGA.

## Advanced Examples

- [Duplicate Filtering](duplicate-filtering/example.php) - Demonstrates automatic duplicate tuple filtering and delete precedence.
- [Non-Transactional Writes](non-transactional-writes/example.php) - Writes a batch of tuples in chunks, one at a time and then several at once through an async HTTP client.
- [Event-Driven Telemetry](event-driven-telemetry/example.php) - Custom event listeners for observability without tight coupling.
- [Observability](observability/example.php) - OpenTelemetry integration for production monitoring and tracing.

## Running Examples

To run the examples, you will need to have a running OpenFGA instance. See [docs/Introduction](../docs/Introduction.md) for instructions on how to get started.

The examples send their requests through Buzz's cURL client, so they need the `curl` PHP extension (ext-curl).

Install the Composer dependencies from the SDK's root directory:

```bash
composer install
```

Run the examples using the following commands:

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

The integration suite runs every example against its OpenFGA server and fails if one exits with an error or prints one, so a change to the SDK that breaks an example breaks the build. See `tests/Integration/ExamplesTest.php`.
