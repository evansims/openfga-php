<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\AuthZen\Models\Collections;

use OpenFGA\AuthZen\Models\{Action, EvaluationItem, EvaluationResult, Resource, Subject};
use OpenFGA\AuthZen\Models\Collections\{
    Actions,
    ActionsInterface,
    EvaluationItems,
    EvaluationItemsInterface,
    EvaluationResults,
    EvaluationResultsInterface,
    Resources,
    ResourcesInterface,
    Subjects,
    SubjectsInterface,
};
use OpenFGA\Exceptions\ClientException;
use OpenFGA\Schemas\SchemaValidator;

dataset('authzen collections', static fn (): array => [
    'EvaluationItems' => [
        EvaluationItems::class,
        EvaluationItemsInterface::class,
        new EvaluationItem(action: new Action('can_read')),
        new Action('can_read'),
    ],
    'EvaluationResults' => [
        EvaluationResults::class,
        EvaluationResultsInterface::class,
        new EvaluationResult(true),
        new Subject('user', 'anne'),
    ],
    'Subjects' => [
        Subjects::class,
        SubjectsInterface::class,
        new Subject('user', 'anne'),
        new Resource('user', 'anne'),
    ],
    'Resources' => [
        Resources::class,
        ResourcesInterface::class,
        new Resource('document', 'roadmap'),
        new Subject('document', 'roadmap'),
    ],
    'Actions' => [
        Actions::class,
        ActionsInterface::class,
        new Action('can_read'),
        new EvaluationResult(true),
    ],
]);

describe('AuthZEN collections', function (): void {
    test('implement their interface', function (string $collection, string $interface): void {
        expect(new $collection)->toBeInstanceOf($interface);
    })->with('authzen collections');

    test('keep the items they are given in order', function (
        string $collection,
        string $interface,
        object $item,
    ): void {
        $first = $item;
        $second = clone $item;

        $items = new $collection([$first, $second]);

        expect($items->count())->toBe(2);
        expect($items->get(0))->toBe($first);
        expect($items->get(1))->toBe($second);
    })->with('authzen collections');

    test('refuse an item of another type', function (
        string $collection,
        string $interface,
        object $item,
        object $other,
    ): void {
        expect(fn () => (new $collection)->add($other))->toThrow(ClientException::class);
    })->with('authzen collections');

    test('their schema reads items of their type and may be empty', function (
        string $collection,
        string $interface,
        object $item,
    ): void {
        $schema = $collection::schema();

        expect($schema->getClassName())->toBe($collection);
        expect($schema->getItemType())->toBe($item::class);
        expect($schema->requiresItems())->toBeFalse();
    })->with('authzen collections');

    test('read a list of wire items back in order', function (): void {
        $validator = (new SchemaValidator)
            ->registerSchema(Subjects::schema())
            ->registerSchema(Subject::schema());

        $subjects = $validator->validateAndTransform(
            [
                ['type' => 'user', 'id' => 'anne'],
                ['type' => 'user', 'id' => 'beth', 'properties' => ['team' => 'sales']],
            ],
            Subjects::class,
        );

        expect($subjects)->toEqual(new Subjects([
            new Subject('user', 'anne'),
            new Subject('user', 'beth', ['team' => 'sales']),
        ]));
    });
});
