<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Observability;

use DateTimeImmutable;
use Exception;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use OpenFGA\Models\{AuthorizationModel, Store};
use OpenFGA\Models\Collections\TypeDefinitions;
use OpenFGA\Models\Enums\SchemaVersion;
use OpenFGA\Observability\OpenTelemetryProvider;
use OpenFGA\Tests\Support\Responses\SimpleResponse;
use OpenTelemetry\API\Trace\{NoopTracer, SpanKind, StatusCode};
use OpenTelemetry\Context\Context;
use OpenTelemetry\SDK\Metrics\MeterProviderBuilder;
use OpenTelemetry\SDK\Metrics\MetricExporter\InMemoryExporter as MetricInMemoryExporter;
use OpenTelemetry\SDK\Metrics\MetricReader\ExportingReader;
use OpenTelemetry\SDK\Trace\SpanExporter\InMemoryExporter;
use OpenTelemetry\SDK\Trace\SpanProcessor\SimpleSpanProcessor;
use OpenTelemetry\SDK\Trace\TracerProvider;
use Psr\Http\Message\{RequestInterface, UriInterface};
use RuntimeException;
use stdClass;
use Throwable;

use function is_array;

describe('OpenTelemetryProvider', function (): void {
    beforeEach(function (): void {
        // Create simple mock objects that implement the minimum needed methods
        $this->tracer = new class {
            public function spanBuilder(string $name): object
            {
                return new class {
                    public function setSpanKind(int $spanKind): static
                    {
                        return $this;
                    }

                    public function startSpan(): object
                    {
                        return new class {
                            public array $attributes = [];

                            public ?string $status = null;

                            public ?string $statusDescription = null;

                            public ?Throwable $recordedException = null;

                            public bool $ended = false;

                            public array $events = [];

                            public function setAttribute(string $key, mixed $value): static
                            {
                                $this->attributes[$key] = $value;

                                return $this;
                            }

                            public function setAttributes(mixed $attributes): static
                            {
                                if (is_array($attributes)) {
                                    $this->attributes = array_merge($this->attributes, $attributes);
                                }

                                return $this;
                            }

                            public function setStatus(string $status, string $description = ''): static
                            {
                                $this->status = $status;
                                $this->statusDescription = $description;

                                return $this;
                            }

                            public function recordException(Throwable $exception): static
                            {
                                $this->recordedException = $exception;

                                return $this;
                            }

                            public function addEvent(string $name, mixed $attributes = null): static
                            {
                                $this->events[] = ['name' => $name, 'attributes' => $attributes];

                                return $this;
                            }

                            public function getAttribute(string $key): mixed
                            {
                                return $this->attributes[$key] ?? null;
                            }

                            public function end(): void
                            {
                                $this->ended = true;
                            }
                        };
                    }
                };
            }
        };

        $this->meter = new class {
            public function createCounter(string $name, string $unit, string $description): object
            {
                return new class {
                    public function add(int $amount, mixed $attributes = null): void
                    {
                    }
                };
            }

            public function createHistogram(string $name, string $unit, string $description): object
            {
                return new class {
                    public function record(float $amount, mixed $attributes = null): void
                    {
                    }
                };
            }
        };

        $this->provider = new OpenTelemetryProvider($this->tracer, $this->meter);
    });

    test('constructs with tracer and meter', function (): void {
        $provider = new OpenTelemetryProvider($this->tracer, $this->meter);

        expect($provider)->toBeInstanceOf(OpenTelemetryProvider::class);
    });

    test('starts HTTP request span without throwing', function (): void {
        $uri = $this->createStub(UriInterface::class);
        $uri->method('__toString')->willReturn('https://api.openfga.example/stores/test');
        $uri->method('getScheme')->willReturn('https');
        $uri->method('getHost')->willReturn('api.openfga.example');
        $uri->method('getPath')->willReturn('/stores/test');
        $uri->method('getQuery')->willReturn('');
        $uri->method('getPort')->willReturn(null);

        $request = $this->createMock(RequestInterface::class);
        $request->method('getMethod')->willReturn('POST');
        $request->method('getUri')->willReturn($uri);
        $request->method('getHeaderLine')->with('User-Agent')->willReturn('');

        $span = $this->provider->startHttpRequest($request);

        expect($span)->toBeObject();
    });

    test('records the HTTP request URL without its query string', function (): void {
        $request = (new Psr17Factory)->createRequest(
            'GET',
            'https://user:pw@fga.example.test/stores?continuation_token=TOKEN',
        );

        $span = $this->provider->startHttpRequest($request);

        expect($span->attributes['http.url'])->toBe('https://fga.example.test/stores');
        expect($span->attributes['http.target'])->toBe('/stores');
    });

    test('starts operation span with store objects', function (): void {
        $store = new Store(
            id: 'store-123',
            name: 'Test Store',
            createdAt: new DateTimeImmutable,
            updatedAt: new DateTimeImmutable,
        );

        $model = new AuthorizationModel(
            id: 'model-456',
            schemaVersion: SchemaVersion::V1_1,
            typeDefinitions: new TypeDefinitions([]),
        );

        $span = $this->provider->startOperation('check', $store, $model);

        expect($span)->toBeObject();
    });

    test('starts operation span with string identifiers', function (): void {
        $span = $this->provider->startOperation('expand', 'store-789', 'model-101');

        expect($span)->toBeObject();
    });

    test('ends HTTP request span with response', function (): void {
        $response = new SimpleResponse(statusCode: 200);
        $span = new class {
            public function end(): void
            {
            }

            public function getAttribute(string $key): mixed
            {
                return 'GET';
            }

            public function setAttribute(string $key, mixed $value): static
            {
                return $this;
            }

            public function setStatus(string $status, string $description = ''): static
            {
                return $this;
            }
        };

        // Should not throw
        $this->provider->endHttpRequest($span, $response);

        expect(true)->toBeTrue();
    });

    test('ends HTTP request span with exception', function (): void {
        $exception = new Exception('Network error');
        $span = new class {
            public function end(): void
            {
            }

            public function getAttribute(string $key): mixed
            {
                return 'GET';
            }

            public function recordException(Throwable $exception): static
            {
                return $this;
            }

            public function setStatus(string $status, string $description = ''): static
            {
                return $this;
            }
        };

        // Should not throw
        $this->provider->endHttpRequest($span, null, $exception);

        expect(true)->toBeTrue();
    });

    test('ends operation span with success', function (): void {
        $span = new class {
            public function end(): void
            {
            }

            public function getAttribute(string $key): mixed
            {
                return match ($key) {
                    'openfga.operation' => 'check',
                    'openfga.store_id' => 'store-123',
                    default => null,
                };
            }

            public function setAttribute(string $key, mixed $value): static
            {
                return $this;
            }

            public function setStatus(string $status, string $description = ''): static
            {
                return $this;
            }
        };

        // Should not throw
        $this->provider->endOperation($span, true);

        expect(true)->toBeTrue();
    });

    test('records authentication event', function (): void {
        // Should not throw
        $this->provider->recordAuthenticationEvent('token_refresh', true, 0.5);

        expect(true)->toBeTrue();
    });

    test('records circuit breaker state', function (): void {
        // Should not throw
        $this->provider->recordCircuitBreakerState('https://api.example.com', 'open', 5, 0.8);

        expect(true)->toBeTrue();
    });

    test('records operation metrics', function (): void {
        $store = new Store(
            id: 'store-456',
            name: 'Test Store',
            createdAt: new DateTimeImmutable,
            updatedAt: new DateTimeImmutable,
        );

        // Should not throw
        $this->provider->recordOperationMetrics('check', 0.3, $store, 'model-789');

        expect(true)->toBeTrue();
    });

    test('records retry attempt', function (): void {
        // Should not throw
        $this->provider->recordRetryAttempt('https://api.example.com/check', 2, 1000, 'success');

        expect(true)->toBeTrue();
    });

    test('handles graceful degradation with no-op objects', function (): void {
        // Create provider with objects that don't have expected methods
        $badTracer = new class {};
        $badMeter = new class {};

        // Should not throw and should create no-op objects
        $provider = new OpenTelemetryProvider($badTracer, $badMeter);

        expect($provider)->toBeInstanceOf(OpenTelemetryProvider::class);

        // Should handle all operations gracefully without errors
        $provider->recordAuthenticationEvent('test', true, 0.1);
        $provider->recordCircuitBreakerState('test', 'closed', 0, 0.0);
        $provider->recordRetryAttempt('test', 1, 100, 'success');
        $provider->recordOperationMetrics('test', 0.1, 'test-store');

        expect(true)->toBeTrue();
    });

    test('handles null spans gracefully', function (): void {
        // Should not throw when passing null spans
        $this->provider->endHttpRequest(null);
        $this->provider->endOperation(null, true);

        expect(true)->toBeTrue();
    });

    test('handles different span objects gracefully', function (): void {
        // Should not throw when passing different object types or null
        $mockObject = new stdClass;
        $this->provider->endHttpRequest($mockObject);
        $this->provider->endOperation($mockObject, false);

        expect(true)->toBeTrue();
    });

    test('detaches the operation scope before anything in endOperation can throw', function (): void {
        $scope = new class {
            public int $detached = 0;

            public function detach(): int
            {
                ++$this->detached;

                return 0;
            }
        };

        $span = new class($scope) {
            public function __construct(private readonly object $scope)
            {
            }

            public function activate(): object
            {
                return $this->scope;
            }

            public function setAttribute(string $key, mixed $value): static
            {
                throw new RuntimeException('attribute refused');
            }

            public function setAttributes(mixed $attributes): static
            {
                return $this;
            }
        };

        $tracer = new class($span) {
            public function __construct(private readonly object $span)
            {
            }

            public function spanBuilder(string $name): object
            {
                return new class($this->span) {
                    public function __construct(private readonly object $span)
                    {
                    }

                    public function startSpan(): object
                    {
                        return $this->span;
                    }
                };
            }
        };

        $provider = new OpenTelemetryProvider($tracer, $this->meter);
        $provider->startOperation('check', 'store-1', 'model-1');

        expect(fn () => $provider->endOperation($span, true, null, ['k' => 'v']))->toThrow(RuntimeException::class);
        expect($scope->detached)->toBe(1);
    });

    test('ends the operation span even when detaching its scope throws', function (): void {
        $scope = new class {
            public function detach(): never
            {
                throw new RuntimeException('detached out of order');
            }
        };

        $span = new class($scope) {
            public int $ended = 0;

            public function __construct(private readonly object $scope)
            {
            }

            public function activate(): object
            {
                return $this->scope;
            }

            public function end(): void
            {
                ++$this->ended;
            }
        };

        $tracer = new class($span) {
            public function __construct(private readonly object $span)
            {
            }

            public function spanBuilder(string $name): object
            {
                return new class($this->span) {
                    public function __construct(private readonly object $span)
                    {
                    }

                    public function startSpan(): object
                    {
                        return $this->span;
                    }
                };
            }
        };

        $provider = new OpenTelemetryProvider($tracer, $this->meter);
        $provider->startOperation('streamedListObjects', 'store-1', 'model-1');

        expect(fn () => $provider->endOperation($span, true))
            ->toThrow(RuntimeException::class, 'detached out of order');
        expect($span->ended)->toBe(1);
    });

    describe('with the OpenTelemetry SDK', function (): void {
        beforeEach(function (): void {
            $this->spans = new InMemoryExporter;
            $this->metrics = new MetricInMemoryExporter;
            $this->reader = new ExportingReader($this->metrics);
            $tracer = (new TracerProvider(new SimpleSpanProcessor($this->spans)))->getTracer('test');
            $meter = (new MeterProviderBuilder)->addReader($this->reader)->build()->getMeter('test');
            $this->otel = new OpenTelemetryProvider($tracer, $meter);
            $this->request = (new Psr17Factory)->createRequest('POST', 'http://localhost/stores/s/check');
            $this->exported = fn (string $name) => array_values(array_filter(
                $this->spans->getSpans(),
                static fn ($s) => $s->getName() === $name,
            ));
            $this->points = fn (string $name) => array_merge(...array_map(
                static fn ($metric) => [...$metric->data->dataPoints],
                array_values(array_filter(
                    $this->metrics->collect(),
                    static fn ($metric) => $metric->name === $name,
                )),
            ));
        });

        afterEach(function (): void {
            $scope = Context::storage()->scope();
            $scope?->detach();

            expect($scope)->toBeNull();
        });

        test('exports a refused HTTP request as an Error Client span with its description', function (): void {
            $span = $this->otel->startHttpRequest($this->request);
            $this->otel->endHttpRequest($span, new Response(400));

            [$exported] = ($this->exported)('HTTP POST');

            expect($exported->getKind())->toBe(SpanKind::KIND_CLIENT);
            expect($exported->getStatus()->getCode())->toBe(StatusCode::STATUS_ERROR);
            expect($exported->getStatus()->getDescription())->toBe('HTTP 400');
        });

        test('exports an answered HTTP request with an Ok status', function (): void {
            $span = $this->otel->startHttpRequest($this->request);
            $this->otel->endHttpRequest($span, new Response(200));

            [$exported] = ($this->exported)('HTTP POST');

            expect($exported->getKind())->toBe(SpanKind::KIND_CLIENT);
            expect($exported->getStatus()->getCode())->toBe(StatusCode::STATUS_OK);
        });

        test('exports event, authentication and retry spans as Internal spans', function (): void {
            $this->otel->recordSpan('http.request.sent');
            $this->otel->recordAuthenticationEvent('token_request', false, 0.1);
            $this->otel->recordRetryAttempt('/stores/s/check', 2, 100, 'retry');

            [$event] = ($this->exported)('http.request.sent');
            [$authentication] = ($this->exported)('openfga.auth.token_request');
            [$retry] = ($this->exported)('openfga.retry_attempt');

            expect($event->getKind())->toBe(SpanKind::KIND_INTERNAL);
            expect($authentication->getKind())->toBe(SpanKind::KIND_INTERNAL);
            expect($retry->getKind())->toBe(SpanKind::KIND_INTERNAL);
            expect($authentication->getStatus()->getCode())->toBe(StatusCode::STATUS_ERROR);
        });

        test('leaves a resent attempt unset and marks a failed attempt as an error', function (): void {
            $this->otel->recordRetryAttempt('/stores/s/check', 2, 100, 'retry', new RuntimeException('refused'));
            $this->otel->recordRetryAttempt('/stores/s/check', 3, 0, 'failure');

            [$retry, $failure] = ($this->exported)('openfga.retry_attempt');

            expect($retry->getStatus()->getCode())->toBe(StatusCode::STATUS_UNSET);
            expect($retry->getEvents())->toHaveCount(1);
            expect($failure->getStatus()->getCode())->toBe(StatusCode::STATUS_ERROR);
        });

        test('marks a successful attempt Ok and a failed one an error described by its exception', function (): void {
            $this->otel->recordRetryAttempt('/stores/s/check', 2, 0, 'success');
            $this->otel->recordRetryAttempt('/stores/s/check', 3, 0, 'failure', new RuntimeException('refused'));

            [$success, $failure] = ($this->exported)('openfga.retry_attempt');

            expect($success->getStatus()->getCode())->toBe(StatusCode::STATUS_OK);
            expect($failure->getStatus()->getCode())->toBe(StatusCode::STATUS_ERROR);
            expect($failure->getStatus()->getDescription())->toBe('refused');
            expect($failure->getEvents())->toHaveCount(1);
        });

        test('leaves no scope active after a nested operation with the no-op tracer', function (): void {
            $provider = new OpenTelemetryProvider(NoopTracer::getInstance(), $this->meter);

            $outer = $provider->startOperation('streamedListObjects', 'store-1', 'model-1');
            $inner = $provider->startOperation('check', 'store-1', 'model-1');
            $provider->endOperation($inner, true);
            $provider->endOperation($outer, true);

            expect(Context::storage()->scope())->toBeNull();
        });

        test('exports an operation as a Client span that parents the spans started inside it', function (): void {
            $op = $this->otel->startOperation('check', 'store-1', 'model-1');
            $http = $this->otel->startHttpRequest($this->request);
            $this->otel->endHttpRequest($http, new Response(200));
            $this->otel->endOperation($op, true);
            $this->otel->recordSpan('after');

            [$operation] = ($this->exported)('openfga.check');
            [$request] = ($this->exported)('HTTP POST');
            [$after] = ($this->exported)('after');

            expect($operation->getKind())->toBe(SpanKind::KIND_CLIENT);
            expect($operation->getStatus()->getCode())->toBe(StatusCode::STATUS_OK);
            expect($request->getParentSpanId())->toBe($operation->getSpanId());
            expect($after->getParentContext()->isValid())->toBeFalse();
        });

        test('detaches an operation span without ending it', function (): void {
            $op = $this->otel->startOperation('streamedListObjects', 'store-1', 'model-1');
            $this->otel->detachOperation($op);
            $scope = Context::storage()->scope();
            $this->otel->recordSpan('while the stream is read');
            $exportedBeforeEnd = ($this->exported)('openfga.streamedListObjects');
            $this->otel->endOperation($op, true);

            [$operation] = ($this->exported)('openfga.streamedListObjects');
            [$between] = ($this->exported)('while the stream is read');

            expect($scope)->toBeNull();
            expect($exportedBeforeEnd)->toBe([]);
            expect($between->getParentContext()->isValid())->toBeFalse();
            expect($operation->getStatus()->getCode())->toBe(StatusCode::STATUS_OK);
            expect(($this->exported)('openfga.streamedListObjects'))->toHaveCount(1);
        });

        test('ends a failed operation with an Error status described by the exception', function (): void {
            $op = $this->otel->startOperation('check', 'store-1', 'model-1');
            $this->otel->endOperation($op, false, new RuntimeException('denied'));

            [$operation] = ($this->exported)('openfga.check');

            expect($operation->getStatus()->getCode())->toBe(StatusCode::STATUS_ERROR);
            expect($operation->getStatus()->getDescription())->toBe('denied');
        });

        test('leaves out an empty store and model', function (): void {
            $op = $this->otel->startOperation('listStores', '', '');
            $this->otel->recordOperationMetrics('listStores', 0.1, '', '');
            $this->otel->endOperation($op, true);
            $this->reader->collect();

            [$operation] = ($this->exported)('openfga.listStores');
            $points = [
                ...($this->points)('openfga.operations.total'),
                ...($this->points)('openfga.operations.duration'),
            ];

            expect($operation->getAttributes()->has('openfga.store_id'))->toBeFalse();
            expect($operation->getAttributes()->has('openfga.model_id'))->toBeFalse();
            expect($points)->toHaveCount(2);

            foreach ($points as $point) {
                expect($point->attributes->toArray())
                    ->not->toHaveKey('store_id')
                    ->not->toHaveKey('model_id')
                    ->toHaveKey('operation', 'listStores');
            }
        });

        test('keeps a non-empty store and model', function (): void {
            $op = $this->otel->startOperation('check', 'store-1', 'model-1');
            $this->otel->endOperation($op, true);
            $this->reader->collect();

            [$operation] = ($this->exported)('openfga.check');
            [$point] = ($this->points)('openfga.operations.total');

            expect($operation->getAttributes()->get('openfga.store_id'))->toBe('store-1');
            expect($operation->getAttributes()->get('openfga.model_id'))->toBe('model-1');
            expect($point->attributes->toArray())
                ->toHaveKey('store_id', 'store-1')
                ->toHaveKey('model_id', 'model-1');
        });
    });
});
