When an authorization call is slow or fails, you want to know which request it was, how long it took, and what the server said. The SDK answers that two ways: it records OpenTelemetry spans and metrics for every request it sends, and it fires events you can listen to in plain PHP. This guide shows you how to turn both on and what you get from each.

## What the SDK records

Give the client a telemetry provider, and it records:

- **A span for every HTTP request**, named `HTTP {METHOD}` (for example `HTTP POST`). A retried request gets one span per attempt, and the token request of client credentials authentication gets its own.
- **Two short spans for every API request**, `http.request.sent` and `http.response.received`, carrying the OpenFGA operation and store the request was for. Retries don't add more.
- **Authentication spans**, `openfga.auth.token_request` when client credentials authentication fetches a token and `openfga.auth.auth_failure` when authentication fails.
- **Three metrics**: `openfga.http.requests.total`, `openfga.auth.events.total`, and `openfga.auth.duration`.

The [reference](#span-and-metric-reference) at the end lists every attribute.

The SDK doesn't record a span for each client method such as `check()`. `TelemetryInterface` also declares operation, retry, and circuit breaker methods, with the `openfga.operations.*`, `openfga.retries.*`, and `openfga.circuit_breaker.*` metrics, but the client doesn't call them, so you won't see that data.

## Installing OpenTelemetry

The SDK depends only on the OpenTelemetry API, and only when you use it. Install the OpenTelemetry SDK, plus the OTLP exporter to send data to a collector:

```bash
composer require open-telemetry/sdk open-telemetry/exporter-otlp
```

Without the `open-telemetry/api` package, which `open-telemetry/sdk` installs, `TelemetryFactory::create()` returns `null` and the client works as before, without telemetry.

## Sending telemetry to a collector

The quickest setup lets the OpenTelemetry SDK configure itself from environment variables. Set them in the environment PHP runs in, before Composer's autoloader loads:

```bash
export OTEL_PHP_AUTOLOAD_ENABLED=true
export OTEL_SERVICE_NAME=document-service
export OTEL_EXPORTER_OTLP_ENDPOINT=http://localhost:4318
export OTEL_EXPORTER_OTLP_PROTOCOL=http/protobuf
```

Then give the client a provider from `TelemetryFactory::create()`. It uses the global tracer and meter providers the OpenTelemetry SDK registered:

```php
use OpenFGA\Client;
use OpenFGA\Observability\TelemetryFactory;

$client = new Client(
    url: $_ENV['FGA_API_URL'] ?? 'http://localhost:8080',
    telemetry: TelemetryFactory::create(
        serviceName: 'document-service',
        serviceVersion: '2.4.0',
    ),
);

$stores = $client->listStores()->unwrap();
```

Every request this client sends now reaches your collector. `serviceName` and `serviceVersion` name the instrumentation scope of the SDK's spans and metrics, shown as `otel_scope_name` and `otel_scope_version` in Prometheus. They default to `openfga-php-sdk` and `1.0.0`. The service your observability platform groups data by is the resource's `service.name`, which comes from `OTEL_SERVICE_NAME`.

### Configuring the exporters in code

To configure the exporters in PHP instead, build the providers and register them as the globals before you create the client:

```php
use OpenFGA\Client;
use OpenFGA\Observability\TelemetryFactory;
use OpenTelemetry\Contrib\Otlp\{MetricExporter, OtlpHttpTransportFactory, SpanExporter};
use OpenTelemetry\SDK\Common\Attribute\Attributes;
use OpenTelemetry\SDK\Metrics\MeterProvider;
use OpenTelemetry\SDK\Metrics\MetricReader\ExportingReader;
use OpenTelemetry\SDK\Resource\{ResourceInfo, ResourceInfoFactory};
use OpenTelemetry\SDK\Sdk;
use OpenTelemetry\SDK\Trace\SpanProcessor\BatchSpanProcessor;
use OpenTelemetry\SDK\Trace\TracerProvider;

$collector = $_ENV['OTEL_EXPORTER_OTLP_ENDPOINT'] ?? 'http://localhost:4318';
$transports = new OtlpHttpTransportFactory();

$resource = ResourceInfoFactory::defaultResource()->merge(
    ResourceInfo::create(Attributes::create(['service.name' => 'document-service'])),
);

$tracerProvider = TracerProvider::builder()
    ->setResource($resource)
    ->addSpanProcessor(BatchSpanProcessor::builder(
        new SpanExporter($transports->create("{$collector}/v1/traces", 'application/x-protobuf')),
    )->build())
    ->build();

$meterProvider = MeterProvider::builder()
    ->setResource($resource)
    ->addReader(new ExportingReader(
        new MetricExporter($transports->create("{$collector}/v1/metrics", 'application/x-protobuf')),
    ))
    ->build();

Sdk::builder()
    ->setTracerProvider($tracerProvider)
    ->setMeterProvider($meterProvider)
    ->setAutoShutdown(true)
    ->buildAndRegisterGlobal();

$client = new Client(
    url: $_ENV['FGA_API_URL'] ?? 'http://localhost:8080',
    telemetry: TelemetryFactory::create(
        serviceName: 'document-service',
        serviceVersion: '2.4.0',
    ),
);
```

`setAutoShutdown(true)` flushes what the batch processor and the metric reader hold when the script ends, so a short script still exports its data.

## Grouping spans into one trace

The SDK's spans join whatever span is active when you make the call. With no active span, each of them starts a trace of its own, which is hard to read. Activate a span around the work, and the SDK's spans become its children. With the client from above, and a store and model that hold Anne's tuple:

```php
use OpenTelemetry\API\Globals;

use function OpenFGA\tuple;

$tracer = Globals::tracerProvider()->getTracer('document-service');
$span = $tracer->spanBuilder('GET /documents/roadmap')->startSpan();
$scope = $span->activate();

try {
    $canView = $client->check(
        store: $storeId,
        model: $modelId,
        tuple: tuple('user:anne', 'viewer', 'document:roadmap'),
    )->unwrap()->getAllowed();
} finally {
    $scope->detach();
    $span->end();
}
```

## Spotting failed requests

Read failures from the `http.status_code` attribute, or from the `success` attribute of `openfga.http.requests.total`. The SDK sets a span status, but in a form OpenTelemetry exporters don't recognize, so every span arrives with the status Unset.

A request that got no response, such as one refused by a closed port, has no `http.status_code`, and its metric has `status_code` `0`.

## Testing your instrumentation

`TelemetryFactory::createWithCustomProviders()` takes a tracer and a meter you built, so a test can collect the SDK's spans in memory and check them:

```php
use OpenFGA\Client;
use OpenFGA\Observability\TelemetryFactory;
use OpenTelemetry\SDK\Metrics\MeterProvider;
use OpenTelemetry\SDK\Trace\SpanDataInterface;
use OpenTelemetry\SDK\Trace\SpanExporter\InMemoryExporter;
use OpenTelemetry\SDK\Trace\SpanProcessor\SimpleSpanProcessor;
use OpenTelemetry\SDK\Trace\TracerProvider;

test('listing stores sends one traced request', function (): void {
    $spans = new InMemoryExporter();
    $tracerProvider = new TracerProvider(new SimpleSpanProcessor($spans));

    $client = new Client(
        url: $_ENV['FGA_API_URL'] ?? 'http://localhost:8080',
        telemetry: TelemetryFactory::createWithCustomProviders(
            tracer: $tracerProvider->getTracer('document-service'),
            meter: MeterProvider::builder()->build()->getMeter('document-service'),
        ),
    );

    $client->listStores()->unwrap();

    $names = array_map(
        static fn (SpanDataInterface $span): string => $span->getName(),
        $spans->getSpans(),
    );

    expect($names)->toBe(['http.request.sent', 'HTTP GET', 'http.response.received']);
});
```

## Event-driven telemetry

Events give you the same moments without OpenTelemetry. Listen to them to log requests, count failures, or feed a monitoring system you already run.

### Available events

The client fires two events for each API request it sends:

- **`HttpRequestSentEvent`**, before the request goes out.
- **`HttpResponseReceivedEvent`**, after a response arrives or the request fails.

They fire once per API request. Most calls send one request, but each chunk of a non-transactional write is its own request with its own pair of events. Retries happen in between and don't fire them again. Both events are in the `OpenFGA\Events` namespace and have these methods:

| Method | Returns |
| ------ | ------- |
| `getOperation()` | The operation, from the request path: for example `check`, `batchCheck`, `listObjects`, `writeTuples`, `readTuples`, `authorizationModels`, `stores`, or `authZenEvaluation` |
| `getStoreId()` | The store ID in the path, or `null` |
| `getModelId()` | The model ID in the path, or `null`. Most calls send the model in the body, so this is set only for paths such as `/stores/{id}/authorization-models/{id}` |
| `getRequest()` | The PSR-7 request, with the `Authorization`, `Proxy-Authorization`, and `Cookie` headers shown as `[redacted]` |
| `getPayload()` | The same details as an array, with the URI's query string and user info left out |
| `getEventId()`, `getOccurredAt()` | A unique ID and the time the event fired |

`HttpResponseReceivedEvent` adds:

| Method | Returns |
| ------ | ------- |
| `getResponse()` | The PSR-7 response, or `null` when none arrived |
| `getException()` | What failed the request, such as a `NetworkException`, or `null` |
| `isSuccessful()` | `false` when the request failed without a response the SDK could use, such as a transport error or a body over `httpMaxResponseBytes`. A `400` or `500` response counts as successful here, so read `getResponse()->getStatusCode()` |

`OperationStartedEvent` and `OperationCompletedEvent` also exist in that namespace, but the client doesn't fire them.

### Listening to events

Create an `EventDispatcher`, add a listener for each event class, and pass the dispatcher to the client. This listener logs every call and counts the ones that failed:

```php
use OpenFGA\Client;
use OpenFGA\Events\{EventDispatcher, HttpRequestSentEvent, HttpResponseReceivedEvent};

use function OpenFGA\{dsl, model, store, tuple, tuples, write};

final class AuthorizationCallLog
{
    private int $failures = 0;

    public function onRequestSent(HttpRequestSentEvent $event): void
    {
        echo "-> {$event->getOperation()} ({$event->getRequest()->getMethod()})\n";
    }

    public function onResponseReceived(HttpResponseReceivedEvent $event): void
    {
        $status = $event->getResponse()?->getStatusCode();

        if (null === $status || 400 <= $status) {
            ++$this->failures;
            $reason = $event->getException()?->getMessage() ?? "HTTP {$status}";
            echo "<- {$event->getOperation()} failed: {$reason}\n";

            return;
        }

        echo "<- {$event->getOperation()}: {$status}\n";
    }

    public function failures(): int
    {
        return $this->failures;
    }
}

$log = new AuthorizationCallLog();

$events = new EventDispatcher();
$events->addListener(HttpRequestSentEvent::class, $log->onRequestSent(...));
$events->addListener(HttpResponseReceivedEvent::class, $log->onResponseReceived(...));

$client = new Client(
    url: $_ENV['FGA_API_URL'] ?? 'http://localhost:8080',
    eventDispatcher: $events,
);

$storeId = store(name: 'document-service', client: $client);

$modelId = model(
    model: dsl(
        dsl: <<<DSL
        model
          schema 1.1

        type user

        type document
          relations
            define viewer: [user]
        DSL,
        client: $client,
    ),
    store: $storeId,
    client: $client,
);

write(
    tuples: tuples(tuple('user:anne', 'viewer', 'document:roadmap')),
    client: $client,
    store: $storeId,
    model: $modelId,
);

$canView = $client->check(
    store: $storeId,
    model: $modelId,
    tuple: tuple('user:anne', 'viewer', 'document:roadmap'),
)->unwrap()->getAllowed();

echo $canView ? "Anne can view the roadmap\n" : "Anne can't view the roadmap\n";
echo "Failed calls: {$log->failures()}\n";

$client->deleteStore(store: $storeId)->unwrap();
```

It prints a line for each request and response:

```text
-> stores (POST)
<- stores: 201
-> authorizationModels (POST)
<- authorizationModels: 201
-> writeTuples (POST)
<- writeTuples: 200
-> check (POST)
<- check: 200
Anne can view the roadmap
Failed calls: 0
-> stores (GET)
<- stores: 200
-> stores (DELETE)
<- stores: 204
```

`deleteStore()` reads the store before it deletes it, so it sends two requests.

Listeners run in the order you add them, inside the call, so keep them quick: send slow work, such as an HTTP call to an alerting service, to a queue. A listener that throws fails the call.

When the client has `telemetry`, it adds its own listeners to your dispatcher to record the event spans.

> [!WARNING]
> Give each client that has `telemetry` its own dispatcher. Two such clients sharing one dispatcher both add their listeners to it, so every event span is recorded once per client.

## Span and metric reference

### Spans

| Span | Kind | Attributes |
| ---- | ---- | ---------- |
| `HTTP {METHOD}` | Client | `http.method`, `http.url`, `http.scheme`, `http.host`, `http.target`, `http.user_agent`, `net.peer.port` (when the URL has a port), `openfga.sdk.name`, `openfga.sdk.version`, and with a response `http.status_code` and `http.response.size` (from `Content-Length`, `0` without it) |
| `http.request.sent` | Internal | `http.method`, `http.url`, `http.request.body.size`, `openfga.operation`, `openfga.store_id`, `openfga.model_id` |
| `http.response.received` | Internal | `openfga.operation`, `openfga.store_id`, `openfga.model_id`, `http.status_code`, `http.response.body.size`, and on failure `exception.type` and `exception.message` |
| `openfga.auth.token_request` | Internal | `event`, `success`, `strategy` (`client_credentials`), `auth.duration` in seconds |
| `openfga.auth.auth_failure` | Internal | `event`, `success`, `strategy` (the authentication class), `error` (the error kind, such as `token_request_failed`), `auth.duration` |

`http.url` and `http.target` leave out the query string and user info. An attribute without a value, such as `openfga.store_id` on `POST /stores`, is left out.

Client credentials authentication reuses its token until shortly before it expires, so `openfga.auth.token_request` appears only when it fetches a new one. A pre-shared key records no authentication spans or metrics.

### Metrics

| Metric | Type | Unit | Attributes |
| ------ | ---- | ---- | ---------- |
| `openfga.http.requests.total` | Counter | requests | `method`, `status_code` (`0` with no response), `success` (`true` below `400`) |
| `openfga.auth.events.total` | Counter | events | `event`, `success`, `strategy`, and `error` on failure |
| `openfga.auth.duration` | Histogram | seconds | as `openfga.auth.events.total` |

`openfga.http.requests.total` counts attempts, so a request retried once counts twice. Prometheus shows it as `openfga_http_requests_total`.

## Troubleshooting

### No data reaches the collector

1. Check what the factory returned. `null` usually means `open-telemetry/api` isn't installed. The factory also returns `null` when reading the global providers throws.
2. Check the global tracer provider. With the API installed but the OpenTelemetry SDK not configured, `TelemetryFactory::create()` still returns a provider, and its spans go nowhere:

   ```php
   use OpenTelemetry\API\Globals;
   use OpenTelemetry\API\Trace\NoopTracerProvider;

   if (Globals::tracerProvider() instanceof NoopTracerProvider) {
       echo "OpenTelemetry isn't configured: set OTEL_PHP_AUTOLOAD_ENABLED or register providers in code\n";
   }
   ```

3. Create the client after OpenTelemetry is configured. `TelemetryFactory::create()` reads the global providers once, when you call it.

### Each span is its own trace

Nothing was active when the SDK started its spans. See [Grouping spans into one trace](#grouping-spans-into-one-trace).

## Related topics

- [Installation](../Getting Started/Installation.md) lists the `telemetry` and `eventDispatcher` options on `Client`.
- [Exceptions](Exceptions.md) explains the `NetworkException` an event or span reports.
- [Concurrency](Concurrency.md) covers bulk writes, which send one request per chunk.
- The [OpenTelemetry PHP documentation](https://opentelemetry.io/docs/languages/php/) covers exporters, sampling, and the `OTEL_*` variables.
