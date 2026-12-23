When an authorization call is slow or fails, you want to know which call it was, how long it took, and what the server said. The SDK answers that two ways: it records OpenTelemetry spans and metrics for every call you make and every request it sends, and it fires events you can listen to in plain PHP. This guide shows you how to turn both on and what you get from each.

## What the SDK records

Give the client a telemetry provider, and it records:

- **A span for every call**, named after the client method, such as `openfga.check` or `openfga.writeTuples`. It lasts the whole call, retries included, and the request and retry spans below are its children. A helper records the client method it calls, so `write()` records `openfga.writeTuples`. `dsl()` sends nothing and records nothing.
- **A span for every HTTP request**, named `HTTP {METHOD}` (for example `HTTP POST`). A retried request gets one span per attempt, and the token request of client credentials authentication gets its own.
- **Two short spans for every API request**, `http.request.sent` and `http.response.received`, carrying the OpenFGA operation and store the request was for. Retries don't add more.
- **A retry span**, `openfga.retry_attempt`, before each resend.
- **Authentication spans**, `openfga.auth.token_request` when client credentials authentication fetches a token and `openfga.auth.auth_failure` when authentication fails.
- **Metrics** for calls, requests, retries, and authentication: `openfga.operations.total`, `openfga.operations.duration`, `openfga.http.requests.total`, `openfga.retries.total`, `openfga.retries.delay`, `openfga.auth.events.total`, and `openfga.auth.duration`.

A `check()` that the server answers at once records this tree:

```text
openfga.check
├── http.request.sent
├── HTTP POST
└── http.response.received
```

`deleteStore()` reads the store before it deletes it, so its span holds two requests. A `streamedListObjects()` span stays open until you read the stream to its end or drop it, but it's the active span only while `streamedListObjects()` runs, so the calls you make while you read the stream aren't its children. A stream you keep until the script ends can lose its span: see [The span of a streamed call is missing](#the-span-of-a-streamed-call-is-missing).

The [reference](#span-and-metric-reference) at the end lists every attribute.

`TelemetryInterface` also declares a circuit breaker method and the `openfga.circuit_breaker.state_changes.total` metric. The client has no circuit breaker, so it never calls that method and the metric isn't emitted.

An `httpService` you pass to the `Client` sends its request events to the dispatcher it was built with, so the client records no `http.request.sent` or `http.response.received` spans for its requests.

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
    url: getenv('FGA_API_URL') ?: 'http://localhost:8080',
    telemetry: TelemetryFactory::create(
        serviceName: 'document-service',
        serviceVersion: '2.4.0',
    ),
);

$stores = $client->listStores()->unwrap();
```

Every call this client makes now reaches your collector. `serviceName` and `serviceVersion` name the instrumentation scope of the SDK's spans and metrics, shown as `otel_scope_name` and `otel_scope_version` in Prometheus. They default to `openfga-php-sdk` and `1.0.0`. The service your observability platform groups data by is the resource's `service.name`, which comes from `OTEL_SERVICE_NAME`.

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

$collector = getenv('OTEL_EXPORTER_OTLP_ENDPOINT') ?: 'http://localhost:4318';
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
    url: getenv('FGA_API_URL') ?: 'http://localhost:8080',
    telemetry: TelemetryFactory::create(
        serviceName: 'document-service',
        serviceVersion: '2.4.0',
    ),
);
```

`setAutoShutdown(true)` flushes what the batch processor and the metric reader hold when the script ends, so a short script still exports its data.

## Grouping spans into one trace

Each call's spans share one trace, under its `openfga.{operation}` span. With no active span, that span starts a new trace, so each call is a trace of its own, unconnected to the request your application was handling. Activate a span around the work, and each call's span becomes its child. With the client from above, and a store and model that hold Anne's tuple:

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

## Spotting failed calls

Filter on span status. A call that fails ends its `openfga.{operation}` span with the status Error, records the exception on it, and uses the exception's message as the description, such as `Bad Request (400): The request is invalid`. An `HTTP {METHOD}` span ends with Error when the server answers `400` or above, described as `HTTP 400`, and when no response arrives, described by the transport error. Successful calls and requests end with Ok.

In metrics, a failed call has `success` `false` in `openfga.operations.total`, and a failed request has `success` `false` in `openfga.http.requests.total`. A request that got no response, such as one refused by a closed port, has no `http.status_code` attribute, and its metric has `status_code` `0`.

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

test('listing stores records one call and its request', function (): void {
    $spans = new InMemoryExporter();
    $tracerProvider = new TracerProvider(new SimpleSpanProcessor($spans));

    $client = new Client(
        url: getenv('FGA_API_URL') ?: 'http://localhost:8080',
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

    expect($names)->toBe(['http.request.sent', 'HTTP GET', 'http.response.received', 'openfga.listStores']);
});
```

## Event-driven telemetry

Events give you the same moments without OpenTelemetry. Listen to them to log requests, count failures, or feed a monitoring system you already run.

### Available events

The client fires two events for each call, even without a telemetry provider:

- **`OperationStartedEvent`**, when a client method starts. Helpers fire it for the client method they call, and `dsl()` doesn't fire it.
- **`OperationCompletedEvent`**, when the call returns or throws. A `streamedListObjects()` call completes when you read the stream to its end, reading it throws, or you drop it.

Inside each call, it fires two events for each API request it sends:

- **`HttpRequestSentEvent`**, before the request goes out.
- **`HttpResponseReceivedEvent`**, after a response arrives or the request fails.

Most calls send one request, but each chunk of a non-transactional write is its own request with its own pair of events. Retries happen in between and don't fire them again. All four events are in the `OpenFGA\Events` namespace.

The operation events have these methods:

| Method | Returns |
| ------ | ------- |
| `getOperation()` | The client method, such as `check`, `writeTuples`, `deleteStore`, or `authZenEvaluation` |
| `getStoreId()` | The store the call was given, or `null` |
| `getModelId()` | The model the call was given, or `null` when it uses the store's latest model |
| `getEventId()`, `getOccurredAt()` | A unique ID and the time the event fired |

`OperationCompletedEvent` adds:

| Method | Returns |
| ------ | ------- |
| `isSuccessful()` | `false` when the call returned a `Failure` or threw |
| `getException()` | What the call failed with, or `null` |
| `getResult()` | What the call returned, such as a `CheckResponse`, or `null` when it failed or streamed |

The request events have these methods:

| Method | Returns |
| ------ | ------- |
| `getOperation()` | The operation, from the request path under the client's base URL: for example `check`, `batchCheck`, `listObjects`, `writeTuples`, `readTuples`, `authorizationModels`, `assertions`, `stores`, or `authZenEvaluation`, and `unknown` for a path that isn't an OpenFGA endpoint. So `deleteStore()` sends `stores` requests |
| `getStoreId()` | The store ID in the path, or `null` when the path has none or it's empty |
| `getModelId()` | The model ID in the path, or `null`. Most calls send the model in the body, so this is set only for paths such as `/stores/{id}/authorization-models/{id}` and `/stores/{id}/assertions/{id}` |
| `getRequest()` | The PSR-7 request, with the `Authorization`, `Proxy-Authorization`, and `Cookie` headers shown as `[redacted]` |
| `getPayload()` | The same details as an array, with the URI's query string and user info left out |
| `getEventId()`, `getOccurredAt()` | A unique ID and the time the event fired |

`HttpResponseReceivedEvent` adds:

| Method | Returns |
| ------ | ------- |
| `getResponse()` | The PSR-7 response, or `null` when none arrived |
| `getException()` | What failed the request, such as a `NetworkException`, or `null` |
| `isSuccessful()` | `false` when the request failed without a response the SDK could use, such as a transport error or a body over its [size limit](Retries.md#response-limits). A `400` or `500` response counts as successful here, so read `getResponse()->getStatusCode()` |

### Listening to events

Create an `EventDispatcher`, add a listener for each event class, and pass the dispatcher to the client. This listener logs every call with the requests it sent, and counts the calls that failed:

```php
use OpenFGA\Client;
use OpenFGA\Events\{EventDispatcher, HttpRequestSentEvent, HttpResponseReceivedEvent, OperationCompletedEvent, OperationStartedEvent};

use function OpenFGA\{dsl, model, store, tuple, tuples, write};

final class AuthorizationCallLog
{
    private int $failures = 0;

    public function onOperationStarted(OperationStartedEvent $event): void
    {
        echo "{$event->getOperation()}\n";
    }

    public function onRequestSent(HttpRequestSentEvent $event): void
    {
        echo "  -> {$event->getRequest()->getMethod()} {$event->getOperation()}\n";
    }

    public function onResponseReceived(HttpResponseReceivedEvent $event): void
    {
        echo '  <- ' . ($event->getResponse()?->getStatusCode() ?? 'no response') . "\n";
    }

    public function onOperationCompleted(OperationCompletedEvent $event): void
    {
        if (! $event->isSuccessful()) {
            ++$this->failures;
            echo "  failed: {$event->getException()?->getMessage()}\n";
        }
    }

    public function failures(): int
    {
        return $this->failures;
    }
}

$log = new AuthorizationCallLog();

$events = new EventDispatcher();
$events->addListener(OperationStartedEvent::class, $log->onOperationStarted(...));
$events->addListener(HttpRequestSentEvent::class, $log->onRequestSent(...));
$events->addListener(HttpResponseReceivedEvent::class, $log->onResponseReceived(...));
$events->addListener(OperationCompletedEvent::class, $log->onOperationCompleted(...));

$client = new Client(
    url: getenv('FGA_API_URL') ?: 'http://localhost:8080',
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

It prints each call, then the requests it sent:

```text
createStore
  -> POST stores
  <- 201
createAuthorizationModel
  -> POST authorizationModels
  <- 201
writeTuples
  -> POST writeTuples
  <- 200
check
  -> POST check
  <- 200
Anne can view the roadmap
Failed calls: 0
deleteStore
  -> GET stores
  <- 200
  -> DELETE stores
  <- 204
```

`dsl()` parses the model locally, so it doesn't appear. `deleteStore()` reads the store before it deletes it, so its one call sends two requests.

Listeners run in the order you add them, inside the call, so keep them quick: send slow work, such as an HTTP call to an alerting service, to a queue. A request event listener that throws fails the call. What an operation event listener throws is dropped, so it can't change the call's result.

The client doesn't add listeners to your dispatcher, so clients can share one. With `telemetry`, each records spans for its own requests only.

## Span and metric reference

### Spans

| Span | Kind | Attributes |
| ---- | ---- | ---------- |
| `openfga.{operation}` | Client | `openfga.operation` (the client method), `openfga.sdk.name`, `openfga.sdk.version`, `openfga.store_id`, `openfga.model_id`, `result_type` (the response class) on success, and `error_class` and `error_message` on failure |
| `HTTP {METHOD}` | Client | `http.method`, `http.url`, `http.scheme`, `http.host`, `http.target`, `http.user_agent`, `net.peer.port` (when the URL has a port), `openfga.sdk.name`, `openfga.sdk.version`, and with a response `http.status_code` and `http.response.size` (from `Content-Length`, `0` without it) |
| `http.request.sent` | Internal | `http.method`, `http.url`, `http.request.body.size`, `openfga.operation`, `openfga.store_id`, `openfga.model_id` |
| `http.response.received` | Internal | `openfga.operation`, `openfga.store_id`, `openfga.model_id`, `http.status_code`, `http.response.body.size`, and on failure `exception.type` and `exception.message` |
| `openfga.auth.token_request` | Internal | `event`, `success`, `strategy` (`client_credentials`), `auth.duration` in seconds |
| `openfga.auth.auth_failure` | Internal | `event`, `success`, `strategy` (the authentication class), `error` (the error kind, such as `token_request_failed`), `auth.duration` |
| `openfga.retry_attempt` | Internal | `endpoint` (the request path, such as `/stores`), `attempt` (the send about to happen, `2` for the first retry), `outcome` (`retry`), `retry.delay_ms`, and after a transport failure the exception as a span event |

`http.url` and `http.target` leave out the query string and user info. An attribute without a value, such as `openfga.store_id` on `POST /stores` or `openfga.model_id` on a call that uses the store's latest model, is left out.

Operation and `HTTP {METHOD}` spans end with Ok or Error, as [Spotting failed calls](#spotting-failed-calls) describes. `http.request.sent` and `http.response.received` end with Ok even when the request failed, so read their `http.status_code`. Authentication spans end with Error when authentication fails, and retry spans have no status.

Client credentials authentication reuses its token until shortly before it expires, so `openfga.auth.token_request` appears only when it fetches a new one. A pre-shared key records no authentication spans or metrics.

### Metrics

| Metric | Type | Unit | Attributes |
| ------ | ---- | ---- | ---------- |
| `openfga.operations.total` | Counter | operations | `operation`, `success`, `store_id`, `model_id` |
| `openfga.operations.duration` | Histogram | seconds | `operation`, `store_id`, `model_id`, and on failure `error` (`true`) and `error_type` (the exception class) |
| `openfga.http.requests.total` | Counter | requests | `method`, `status_code` (`0` with no response), `success` (`true` below `400`) |
| `openfga.retries.total` | Counter | attempts | `endpoint`, `attempt`, `outcome` |
| `openfga.retries.delay` | Histogram | milliseconds | as `openfga.retries.total` |
| `openfga.auth.events.total` | Counter | events | `event`, `success`, `strategy`, and `error` on failure |
| `openfga.auth.duration` | Histogram | seconds | as `openfga.auth.events.total` |

`openfga.operations.*` count each call once, however many requests it sent. `store_id` and `model_id` are left out when the call has none. `openfga.http.requests.total` counts attempts, so a request retried once counts twice. Prometheus shows it as `openfga_http_requests_total`.

`openfga.retries.delay` records the wait before a resend after a refused response, and the time since the failed attempt after a transport failure. `openfga.circuit_breaker.state_changes.total` isn't emitted, because the client has no circuit breaker.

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

### Each call is its own trace

Nothing was active when the call started, so its `openfga.{operation}` span started a new trace. See [Grouping spans into one trace](#grouping-spans-into-one-trace).

### The span of a streamed call is missing

A `streamedListObjects()` span ends when you read the stream to its end, when reading it throws, or when you drop the stream. Stop reading early and keep the stream until the script ends, and PHP drops it during shutdown, after the shutdown functions have run. The OpenTelemetry SDK shuts its tracer provider down in one of those functions, so the span ends after the exporter has stopped, and it's lost without an error. Calling `shutdown()` on the tracer provider yourself while you still hold the stream loses it the same way. In a long-running worker, a stream you keep holds its span open until you drop it.

Read the stream to its end, or drop it before the tracer provider shuts down. Dropping it means letting go of every variable that holds it, including the `Success` that `streamedListObjects()` returned if you kept that too. The span then ends at once, with the status Ok:

```php
$stream = $client->streamedListObjects(
    store: $storeId,
    model: $modelId,
    type: 'document',
    relation: 'viewer',
    user: 'user:anne',
)->unwrap();

$canViewRoadmap = false;

foreach ($stream as $streamed) {
    if ('document:roadmap' === $streamed->getObject()) {
        $canViewRoadmap = true;

        break;
    }
}

unset($stream);
```

The `objects()` helper reads the stream to its end, or drops it once it has `maxItems` objects, before it returns, so its span always ends.

## Related topics

- [Installation](../Getting%20Started/Installation.md) lists the `telemetry` and `eventDispatcher` options on `Client`.
- [Exceptions](Exceptions.md) explains the `NetworkException` an event or span reports.
- [Concurrency](Concurrency.md) covers bulk writes, which send one request per chunk.
- The [OpenTelemetry PHP documentation](https://opentelemetry.io/docs/languages/php/) covers exporters, sampling, and the `OTEL_*` variables.
