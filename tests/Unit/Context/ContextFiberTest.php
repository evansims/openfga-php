<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Context;

use Fiber;
use OpenFGA\Context\Context;
use RuntimeException;
use WeakReference;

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

test('nested contexts inside a Fiber unwind in order', function (): void {
    $fiber = new Fiber(function (): array {
        $seen = [];
        $read = static fn (): array => [Context::getStore(), Context::getModel(), Context::depth()];

        Context::with(function () use (&$seen, $read): void {
            Context::with(function () use (&$seen, $read): void {
                $seen[] = $read();
            }, store: 'store-inner', model: 'model-inner');
            $seen[] = $read();
        }, store: 'store-outer');
        $seen[] = $read();

        return $seen;
    });
    $fiber->start();

    expect($fiber->getReturn())->toBe([
        ['store-inner', 'model-inner', 2],
        ['store-outer', null, 1],
        [null, null, 0],
    ]);
});

test('a Fiber reads the surrounding context again after its own context returns', function (): void {
    Context::with(function (): void {
        $fiber = new Fiber(fn (): array => [
            Context::with(static fn (): string | null => Context::getStore(), store: 'store-inner'),
            Context::getStore(),
            Context::depth(),
        ]);
        $fiber->start();

        expect($fiber->getReturn())->toBe(['store-inner', 'outer', 1]);
    }, store: 'outer');
});

test('a Fiber has no context again after its own context returns when none surrounds it', function (): void {
    $fiber = new Fiber(fn (): array => [
        Context::with(static fn (): string | null => Context::getStore(), store: 'store-inner'),
        Context::hasContext(),
        Context::depth(),
    ]);
    $fiber->start();

    expect($fiber->getReturn())->toBe(['store-inner', false, 0]);
});

test('a Fiber dropped while suspended inside a context is destroyed without a collector run', function (): void {
    gc_disable();

    try {
        $fiber = new Fiber(fn (): mixed => Context::with(static fn (): mixed => Fiber::suspend(), store: 'store-a'));
        $fiber->start();
        $reference = WeakReference::create($fiber);
        unset($fiber);

        expect($reference->get())->toBeNull();
        expect(Context::hasContext())->toBeFalse();
    } finally {
        gc_enable();
    }
});

test('a Fiber started inside another Fiber\'s context reads the context outside any Fiber', function (): void {
    Context::with(function (): void {
        $parent = new Fiber(fn (): mixed => Context::with(function (): mixed {
            $child = new Fiber(static fn (): mixed => Context::getStore());
            $child->start();

            return $child->getReturn();
        }, store: 'tenant-b'));
        $parent->start();

        expect($parent->getReturn())->toBe('default');
    }, store: 'default');
});

test('a Fiber started inside another Fiber\'s context has no context when none is set outside', function (): void {
    $parent = new Fiber(fn (): mixed => Context::with(function (): mixed {
        $child = new Fiber(static fn (): bool => Context::hasContext());
        $child->start();

        return $child->getReturn();
    }, store: 'tenant-b'));
    $parent->start();

    expect($parent->getReturn())->toBeFalse();
});

test('a Fiber that left its own context reads the outside context current when it resumes', function (): void {
    $fiber = null;

    Context::with(function () use (&$fiber): void {
        $fiber = new Fiber(function (): array {
            Context::with(static fn (): null => null, store: 'store-inner');
            Fiber::suspend();
            $first = [Context::getStore(), Context::depth()];
            Fiber::suspend();

            return [$first, [Context::hasContext(), Context::depth()]];
        });
        $fiber->start();
    }, store: 'tenant-a');

    Context::with(static fn () => $fiber->resume(), store: 'tenant-b');
    $fiber->resume();

    expect($fiber->getReturn())->toBe([['tenant-b', 1], [false, 0]]);
});
