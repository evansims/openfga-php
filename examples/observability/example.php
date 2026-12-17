<?php

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

use Buzz\Client\Curl;
use Nyholm\Psr7\Factory\Psr17Factory;
use OpenFGA\Client;
use OpenFGA\Observability\TelemetryFactory;
use OpenTelemetry\API\Globals;
use OpenTelemetry\API\Trace\NoopTracerProvider;

use function OpenFGA\{allowed, dsl, model, store, tuple, tuples, write};

/*
 * OpenTelemetry Observability Example
 *
 * Give the client a telemetry provider, and it records OpenTelemetry spans and metrics
 * for every call you make and every request it sends. To print the spans when this example ends, run it with:
 *
 *   OTEL_PHP_AUTOLOAD_ENABLED=true OTEL_TRACES_EXPORTER=console OTEL_METRICS_EXPORTER=none \
 *   OTEL_LOGS_EXPORTER=none php observability/example.php
 */

$url = $_ENV['FGA_API_URL'] ?? getenv('FGA_API_URL') ?: 'http://localhost:8080';

$storeId = null;
$client = null;
$exitCode = 0;

try {
    echo "🔭 OpenFGA OpenTelemetry Observability Example\n\n";

    // =============================================================================
    // Example 1: A client with OpenTelemetry instrumentation
    // =============================================================================

    echo "📊 Setting up OpenFGA client with OpenTelemetry instrumentation...\n";

    // TelemetryFactory::create() uses the tracer and meter providers OpenTelemetry registered,
    // so configure OpenTelemetry first: here, with the OTEL_* environment variables above.
    $client = new Client(
        url: $url,
        telemetry: TelemetryFactory::create(
            serviceName: 'document-service',
            serviceVersion: '2.4.0',
        ),
        httpClient: new Curl(new Psr17Factory),
        httpResponseFactory: new Psr17Factory,
        httpStreamFactory: new Psr17Factory,
        httpRequestFactory: new Psr17Factory,
    );

    echo "✅ Client configured with telemetry support\n\n";

    // =============================================================================
    // Example 2: Instrumented authorization operations
    // =============================================================================

    // Each call below gets a span named after the client method, such as openfga.check. Each
    // request it sends gets an "HTTP {METHOD}" span, such as "HTTP POST", and two short spans,
    // http.request.sent and http.response.received, as children of the call's span.
    echo "🔍 Performing instrumented authorization operations...\n";

    echo "Creating store...\n";
    $storeId = store(name: 'document-service-demo', client: $client);
    echo "✅ Store created: {$storeId}\n";

    echo "Creating authorization model...\n";
    $modelDsl = '
        model
          schema 1.1

        type user

        type document
          relations
            define owner: [user]
            define writer: [user] or owner
            define reader: [user] or writer
    ';

    $authModel = dsl(dsl: $modelDsl, client: $client);
    $modelId = model(model: $authModel, client: $client, store: $storeId);

    echo "✅ Authorization model created: {$modelId}\n";

    echo "Writing relationship tuples...\n";
    write(
        client: $client,
        store: $storeId,
        model: $modelId,
        tuples: tuples(
            tuple('user:alice', 'owner', 'document:budget'),
            tuple('user:bob', 'reader', 'document:budget'),
        ),
    );
    echo "✅ Relationship tuples written\n";

    echo "Checking permissions...\n";

    $canAliceRead = allowed(
        client: $client,
        store: $storeId,
        model: $modelId,
        tuple: tuple('user:alice', 'reader', 'document:budget'),
    );

    // allowed() also returns false when the check fails, so check() proves the denial
    $canBobWrite = $client->check(
        store: $storeId,
        model: $modelId,
        tuple: tuple('user:bob', 'writer', 'document:budget'),
    )->unwrap()->getAllowed();

    echo $canAliceRead
        ? "✅ Alice can read the budget (owners are readers)\n"
        : "❌ Alice can't read the budget, or the check failed\n";
    echo $canBobWrite
        ? "❌ Bob can write the budget, but he's only a reader\n"
        : "✅ Bob can't write the budget (readers aren't writers)\n";

    echo "\n";

    // =============================================================================
    // What gets recorded?
    // =============================================================================

    echo "📋 What the client records:\n";
    echo "   • A span for every call, named after the client method, such as openfga.check\n";
    echo "   • A span for every HTTP request, named HTTP {METHOD}, one per attempt\n";
    echo "   • http.request.sent and http.response.received spans with the operation and store\n";
    echo "   • A span before each retry, and spans for client credentials token requests and authentication failures\n";
    echo "   • Metrics: openfga.operations.*, openfga.http.requests.total, openfga.retries.*, openfga.auth.*\n\n";

    echo "🔧 Production Setup Tips:\n";
    echo "   • Install open-telemetry/sdk and open-telemetry/exporter-otlp\n";
    echo "   • Set OTEL_SERVICE_NAME, the service name your backend groups data by\n";
    echo "   • Set OTEL_EXPORTER_OTLP_ENDPOINT to your collector\n";
    echo "   • Activate a span around each request you handle, so the SDK's spans join its trace\n\n";

    if (! class_exists(Globals::class) || Globals::tracerProvider() instanceof NoopTracerProvider) {
        echo "💡 OpenTelemetry isn't configured, so these spans went nowhere.\n";
        echo "   Run the example as the comment at the top of the file shows to print them.\n";
    } else {
        echo "✨ Example completed! Check your OpenTelemetry exporter for the spans.\n";
    }
} catch (Throwable $e) {
    echo '❌ Error: ' . $e->getMessage() . "\n";
    echo "💡 Make sure OpenFGA is running on {$url}\n";
    echo "   You can start it with: docker run -p 8080:8080 openfga/openfga run\n";

    $exitCode = 1;
} finally {
    // Clean up the store regardless of success or failure
    if (null !== $storeId && null !== $client) {
        try {
            echo "\n🧹 Cleaning up...\n";
            $client->deleteStore(store: $storeId);
            echo "✅ Store deleted successfully\n";
        } catch (Throwable $cleanupError) {
            echo '⚠️  Failed to delete store: ' . $cleanupError->getMessage() . "\n";
        }
    }

    exit($exitCode);
}
