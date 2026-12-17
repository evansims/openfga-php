<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Observability;

use Nyholm\Psr7\Factory\Psr17Factory;
use OpenFGA\Events\{HttpRequestSentEvent, OperationCompletedEvent, OperationStartedEvent};
use OpenFGA\Observability\TelemetryEventListener;
use OpenFGA\Tests\Support\Http\MockRequest;
use OpenFGA\Tests\Support\Observability\MockTelemetry;
use stdClass;

describe('TelemetryEventListener', function (): void {
    test('onHttpRequestSent records request telemetry', function (): void {
        $telemetry = new MockTelemetry;
        $listener = new TelemetryEventListener($telemetry);

        $request = new MockRequest('POST', 'https://api.openfga.example/stores/store-123/check', 1024);

        $event = new HttpRequestSentEvent(
            request: $request,
            operation: 'check',
            storeId: 'store-123',
            modelId: 'model-456',
        );

        $listener->onHttpRequestSent($event);

        expect($telemetry->recordedSpans)->toHaveCount(1);
        expect($telemetry->recordedSpans[0]['name'])->toBe('http.request.sent');
        expect($telemetry->recordedSpans[0]['attributes']['http.method'])->toBe('POST');
        expect($telemetry->recordedSpans[0]['attributes']['openfga.operation'])->toBe('check');
        expect($telemetry->recordedSpans[0]['attributes']['openfga.store_id'])->toBe('store-123');
    });

    test('onHttpRequestSent records the URL without its query string', function (): void {
        $telemetry = new MockTelemetry;
        $request = (new Psr17Factory)->createRequest('GET', 'https://fga.example.test/stores?continuation_token=TOKEN');

        (new TelemetryEventListener($telemetry))->onHttpRequestSent(new HttpRequestSentEvent($request, 'listStores'));

        expect($telemetry->recordedSpans[0]['attributes']['http.url'])->toBe('https://fga.example.test/stores');
    });

    test('onOperationStarted records nothing', function (): void {
        $telemetry = new MockTelemetry;

        (new TelemetryEventListener($telemetry))->onOperationStarted(new OperationStartedEvent(
            operation: 'check',
            storeId: 'store-123',
            modelId: 'model-456',
            context: ['trace' => true],
        ));

        expect($telemetry->recordedSpans)->toBe([]);
    });

    test('onOperationCompleted records nothing', function (): void {
        $telemetry = new MockTelemetry;

        (new TelemetryEventListener($telemetry))->onOperationCompleted(new OperationCompletedEvent(
            operation: 'expand',
            success: true,
            storeId: 'store-123',
            context: ['consistency' => 'eventual'],
            result: new stdClass,
        ));

        expect($telemetry->recordedSpans)->toBe([]);
    });
});
