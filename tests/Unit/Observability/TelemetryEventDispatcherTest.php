<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Observability;

use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use OpenFGA\Events\{EventDispatcher, HttpRequestSentEvent, HttpResponseReceivedEvent, OperationCompletedEvent, OperationStartedEvent};
use OpenFGA\Observability\{TelemetryEventDispatcher, TelemetryEventListenerInterface};
use RuntimeException;

describe('TelemetryEventDispatcher', function (): void {
    beforeEach(function (): void {
        $this->request = (new Psr17Factory)->createRequest('GET', 'https://fga.example.test/stores');
    });

    test('passes every event to the dispatcher it wraps', function (): void {
        $seen = [];
        $inner = new EventDispatcher;
        $inner->addListener(HttpRequestSentEvent::class, static function (HttpRequestSentEvent $event) use (&$seen): void {
            $seen[] = $event::class;
        });
        $inner->addListener(OperationStartedEvent::class, static function (OperationStartedEvent $event) use (&$seen): void {
            $seen[] = $event::class;
        });

        $dispatcher = new TelemetryEventDispatcher($inner, $this->createStub(TelemetryEventListenerInterface::class));
        $dispatcher->dispatch(new HttpRequestSentEvent($this->request, 'listStores'));
        $dispatcher->dispatch(new OperationStartedEvent('listStores'));

        expect($seen)->toBe([HttpRequestSentEvent::class, OperationStartedEvent::class]);
    });

    test('gives the telemetry listener HTTP and operation events', function (): void {
        $sent = new HttpRequestSentEvent($this->request, 'listStores');
        $received = new HttpResponseReceivedEvent($this->request, new Response(200), operation: 'listStores');
        $started = new OperationStartedEvent('listStores');
        $completed = new OperationCompletedEvent('listStores', true);

        $listener = $this->createMock(TelemetryEventListenerInterface::class);
        $listener->expects($this->once())->method('onHttpRequestSent')->with($sent);
        $listener->expects($this->once())->method('onHttpResponseReceived')->with($received);
        $listener->expects($this->once())->method('onOperationStarted')->with($started);
        $listener->expects($this->once())->method('onOperationCompleted')->with($completed);

        $dispatcher = new TelemetryEventDispatcher(new EventDispatcher, $listener);
        $dispatcher->dispatch($sent);
        $dispatcher->dispatch($received);
        $dispatcher->dispatch($started);
        $dispatcher->dispatch($completed);
    });

    test('gives the telemetry listener the event even when a listener stops its propagation', function (): void {
        $inner = new EventDispatcher;
        $inner->addListener(HttpRequestSentEvent::class, static function (HttpRequestSentEvent $event): void {
            $event->stopPropagation();
        });

        $listener = $this->createMock(TelemetryEventListenerInterface::class);
        $listener->expects($this->once())->method('onHttpRequestSent');

        $event = new HttpRequestSentEvent($this->request, 'listStores');
        (new TelemetryEventDispatcher($inner, $listener))->dispatch($event);

        expect($event->isPropagationStopped())->toBeTrue();
    });

    test('drops what the telemetry listener throws', function (): void {
        $ran = false;
        $inner = new EventDispatcher;
        $inner->addListener(HttpRequestSentEvent::class, static function () use (&$ran): void {
            $ran = true;
        });

        $listener = $this->createStub(TelemetryEventListenerInterface::class);
        $listener->method('onHttpRequestSent')->willThrowException(new RuntimeException('telemetry failed'));

        (new TelemetryEventDispatcher($inner, $listener))->dispatch(new HttpRequestSentEvent($this->request, 'listStores'));

        expect($ran)->toBeTrue();
    });

    test('delegates listener management to the dispatcher it wraps', function (): void {
        $inner = new EventDispatcher;
        $dispatcher = new TelemetryEventDispatcher($inner, $this->createStub(TelemetryEventListenerInterface::class));

        $dispatcher->addListener(HttpRequestSentEvent::class, static function (): void {
        });

        expect($inner->hasListeners(HttpRequestSentEvent::class))->toBeTrue();
        expect($inner->getListeners(HttpRequestSentEvent::class))->toHaveCount(1);
        expect($dispatcher->hasListeners(HttpRequestSentEvent::class))->toBeTrue();
        expect($dispatcher->getListeners(HttpRequestSentEvent::class))->toHaveCount(1);

        $dispatcher->removeListeners(HttpRequestSentEvent::class);

        expect($inner->hasListeners(HttpRequestSentEvent::class))->toBeFalse();
        expect($inner->getListeners(HttpRequestSentEvent::class))->toBe([]);
    });
});
