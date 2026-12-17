<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit;

use Closure;
use OpenFGA\Client;
use OpenFGA\Events\{EventDispatcher, HttpRequestSentEvent, HttpResponseReceivedEvent, OperationCompletedEvent, OperationStartedEvent};
use OpenFGA\Services\{AuthenticationService, TelemetryService};
use OpenFGA\Tests\Support\Http\RecordingHttpClient;
use OpenFGA\Tests\Support\Observability\MockTelemetry;

use function array_column;

describe('Client telemetry', function (): void {
    beforeEach(function (): void {
        $this->client = static fn (array $options): Client => (new RecordingHttpClient(
            static fn () => RecordingHttpClient::json(200, '{"stores":[],"continuation_token":""}'),
        ))->client(null, $options);
    });

    test('records the HTTP events of its own calls only, on a dispatcher it shares', function (): void {
        $shared = new EventDispatcher;
        $a = new MockTelemetry;
        $b = new MockTelemetry;
        $clientA = ($this->client)(['telemetry' => $a, 'eventDispatcher' => $shared]);
        $clientB = ($this->client)(['telemetry' => $b, 'eventDispatcher' => $shared]);

        $clientB->listStores();
        $clientA->listStores();

        expect(array_column($a->recordedSpans, 'name'))->toBe(['http.request.sent', 'http.response.received']);
        expect($b->recordedSpans)->toHaveCount(2);
    });

    test('records each HTTP event once when clients share a dispatcher and a provider', function (): void {
        $shared = new EventDispatcher;
        $telemetry = new MockTelemetry;

        ($this->client)(['telemetry' => $telemetry, 'eventDispatcher' => $shared])->listStores();
        ($this->client)(['telemetry' => $telemetry, 'eventDispatcher' => $shared])->listStores();

        expect($telemetry->recordedSpans)->toHaveCount(4);
    });

    test('adds no listener to the dispatcher you give it', function (): void {
        $shared = new EventDispatcher;

        ($this->client)(['telemetry' => new MockTelemetry, 'eventDispatcher' => $shared])->listStores();

        expect($shared->hasListeners(HttpRequestSentEvent::class))->toBeFalse();
        expect($shared->hasListeners(HttpResponseReceivedEvent::class))->toBeFalse();
        expect($shared->hasListeners(OperationStartedEvent::class))->toBeFalse();
        expect($shared->hasListeners(OperationCompletedEvent::class))->toBeFalse();
    });

    test('records HTTP event spans when a service is injected', function (Closure $service): void {
        $telemetry = new MockTelemetry;

        ($this->client)(['telemetry' => $telemetry] + $service())->listStores();

        expect(array_column($telemetry->recordedSpans, 'name'))->toBe(['http.request.sent', 'http.response.received']);
    })->with([
        'authenticationService' => [fn () => ['authenticationService' => new AuthenticationService]],
        'telemetryService' => [fn () => ['telemetryService' => new TelemetryService(new MockTelemetry)]],
    ]);

    test('a provider that throws while recording an HTTP event does not fail the call', function (): void {
        $client = ($this->client)(['telemetry' => new MockTelemetry(['recordSpan'])]);

        expect($client->listStores()->succeeded())->toBeTrue();
    });
});
