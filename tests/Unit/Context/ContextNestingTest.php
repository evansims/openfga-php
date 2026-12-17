<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Context;

use DateTimeImmutable;
use OpenFGA\Context\Context;
use OpenFGA\Models\Store;

function nestingStore(string $id): Store
{
    return new Store(id: $id, name: 'A', createdAt: new DateTimeImmutable, updatedAt: new DateTimeImmutable);
}

test('an inner context with a different store and no model drops the outer model', function (): void {
    $seen = Context::with(function (): array {
        $inner = Context::with(
            static fn (): array => [Context::getStore(), Context::getModel()],
            store: 'store-b',
        );

        return [$inner, [Context::getStore(), Context::getModel()]];
    }, store: 'store-a', model: 'model-a');

    expect($seen)->toBe([['store-b', null], ['store-a', 'model-a']]);
});

test('an inner context with the same store ID keeps the outer model', function (): void {
    $outerStore = nestingStore('store-a');

    $seen = Context::with(function (): array {
        $inner = Context::with(
            static fn (): array => [Context::getStore(), Context::getModel()],
            store: 'store-a',
        );

        return [$inner, [Context::getStore(), Context::getModel()]];
    }, store: $outerStore, model: 'model-a');

    expect($seen)->toBe([['store-a', 'model-a'], [$outerStore, 'model-a']]);

    $innerStore = nestingStore('store-a');

    $seen = Context::with(function () use ($innerStore): array {
        $inner = Context::with(
            static fn (): array => [Context::getStore(), Context::getModel()],
            store: $innerStore,
        );

        return [$inner, [Context::getStore(), Context::getModel()]];
    }, store: 'store-a', model: 'model-a');

    expect($seen)->toBe([[$innerStore, 'model-a'], ['store-a', 'model-a']]);
});

test('an inner context with a different store and a model uses that model', function (): void {
    $seen = Context::with(function (): array {
        $inner = Context::with(
            static fn (): array => [Context::getStore(), Context::getModel()],
            store: 'store-b',
            model: 'model-b',
        );

        return [$inner, [Context::getStore(), Context::getModel()]];
    }, store: 'store-a', model: 'model-a');

    expect($seen)->toBe([['store-b', 'model-b'], ['store-a', 'model-a']]);
});

test('an inner context that sets only a model keeps the store', function (): void {
    $seen = Context::with(function (): array {
        $inner = Context::with(
            static fn (): array => [Context::getStore(), Context::getModel()],
            model: 'model-b',
        );

        return [$inner, [Context::getStore(), Context::getModel()]];
    }, store: 'store-a', model: 'model-a');

    expect($seen)->toBe([['store-a', 'model-b'], ['store-a', 'model-a']]);
});

test('an inner context that sets a store under an outer context without one keeps the outer model', function (): void {
    $seen = Context::with(function (): array {
        $inner = Context::with(
            static fn (): array => [Context::getStore(), Context::getModel()],
            store: 'store-b',
        );

        return [$inner, [Context::getStore(), Context::getModel()]];
    }, model: 'model-a');

    expect($seen)->toBe([['store-b', 'model-a'], [null, 'model-a']]);
});
