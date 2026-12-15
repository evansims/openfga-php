<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Context;

use Fiber;
use OpenFGA\Context\Context;
use RuntimeException;

test('each Fiber keeps its own context', function (): void {
    $seen = [];
    $enter = function (string $store) use (&$seen): Fiber {
        return new Fiber(function () use ($store, &$seen): void {
            Context::with(function () use ($store, &$seen): void {
                Fiber::suspend();
                $seen[$store] = Context::getStore();
            }, store: $store);
        });
    };
    $a = $enter('store-a');
    $b = $enter('store-b');

    $a->start();
    $b->start();
    expect(Context::hasContext())->toBeFalse();
    $a->resume();
    expect(Context::hasContext())->toBeFalse();
    $b->resume();

    expect($seen)->toBe(['store-a' => 'store-a', 'store-b' => 'store-b']);
    expect(Context::hasContext())->toBeFalse();
    expect(Context::depth())->toBe(0);
});

test('a Fiber without a context of its own reads the surrounding one', function (): void {
    Context::with(function (): void {
        $fiber = new Fiber(fn (): string | null => Context::getStore());
        $fiber->start();

        expect($fiber->getReturn())->toBe('outer');
    }, store: 'outer');
});

test('a context entered inside a Fiber inherits the surrounding values', function (): void {
    Context::with(function (): void {
        $fiber = new Fiber(fn (): array => Context::with(
            fn (): array => [Context::getStore(), Context::getModel(), Context::depth()],
            model: 'model-inner',
        ));
        $fiber->start();

        expect($fiber->getReturn())->toBe(['outer', 'model-inner', 2]);
        expect(Context::getModel())->toBeNull();
        expect(Context::depth())->toBe(1);
    }, store: 'outer');
});

test('an exception inside a Fiber context leaves nothing behind', function (): void {
    $fiber = new Fiber(fn () => Context::with(fn () => throw new RuntimeException('boom'), store: 'store-a'));

    expect(fn () => $fiber->start())->toThrow(RuntimeException::class, 'boom');
    expect(Context::hasContext())->toBeFalse();
    expect(Context::depth())->toBe(0);
});
