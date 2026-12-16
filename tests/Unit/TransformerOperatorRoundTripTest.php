<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit;

use OpenFGA\Exceptions\ClientThrowable;
use OpenFGA\{Messages, Transformer};
use OpenFGA\Models\{AuthorizationModel, AuthorizationModelInterface, DifferenceV1, Metadata, ObjectRelation, RelationMetadata, RelationReference, TupleToUsersetV1, TypeDefinition, Userset, UsersetInterface};
use OpenFGA\Models\Collections\{RelationMetadataCollection, RelationReferences, TypeDefinitionRelations, TypeDefinitions, Usersets};
use OpenFGA\Models\Enums\SchemaVersion;
use OpenFGA\Schemas\{AuthorizationModelSchemas, SchemaValidator};
use OpenFGA\Translation\Translator;
use RuntimeException;
use stdClass;

function operatorRoundTripLeaf(string $relation, string $kind = 'computed'): Userset
{
    return match ($kind) {
        'computed' => new Userset(computedUserset: new ObjectRelation(relation: $relation)),
        'tuple-to-userset' => new Userset(tupleToUserset: new TupleToUsersetV1(
            tupleset: new ObjectRelation(relation: 'parent'),
            computedUserset: new ObjectRelation(relation: $relation),
        )),
        'this first' => 'a' === $relation ? new Userset(direct: new stdClass) : operatorRoundTripLeaf($relation),
    };
}

function operatorRoundTripNode(string $operator, UsersetInterface $left, UsersetInterface $right): Userset
{
    return match ($operator) {
        'or' => new Userset(union: new Usersets([$left, $right])),
        'and' => new Userset(intersection: new Usersets([$left, $right])),
        'but not' => new Userset(difference: new DifferenceV1(base: $left, subtract: $right)),
    };
}

function operatorRoundTripOperand(string $shape, string $first, string $second, string $kind = 'computed'): Userset
{
    if ('leaf' === $shape) {
        return operatorRoundTripLeaf($first, $kind);
    }

    return operatorRoundTripNode($shape, operatorRoundTripLeaf($first, $kind), operatorRoundTripLeaf($second, $kind));
}

function operatorRoundTripModel(UsersetInterface $viewer, string $kind = 'computed'): AuthorizationModelInterface
{
    $relations = [];
    $metadata = [];

    foreach (['a', 'b', 'c', 'd', 'parent'] as $relation) {
        $relations[$relation] = new Userset(direct: new stdClass);
        $metadata[$relation] = new RelationMetadata(directlyRelatedUserTypes: new RelationReferences([
            new RelationReference(type: 'parent' === $relation ? 'document' : 'user'),
        ]));
    }

    $relations['viewer'] = $viewer;
    $viewerTypes = 'this first' === $kind ? [
        new RelationReference(type: 'user'),
        new RelationReference(type: 'user', wildcard: new stdClass),
        new RelationReference(type: 'group', relation: 'member'),
    ] : [];
    $metadata['viewer'] = new RelationMetadata(directlyRelatedUserTypes: new RelationReferences($viewerTypes));

    return new AuthorizationModel(
        id: '01JFTE5ZQ4Y7X0V8G2K3M9N6PB',
        schemaVersion: SchemaVersion::V1_1,
        typeDefinitions: new TypeDefinitions([
            new TypeDefinition(type: 'user'),
            new TypeDefinition(
                type: 'group',
                relations: new TypeDefinitionRelations(['member' => new Userset(direct: new stdClass)]),
                metadata: new Metadata(relations: new RelationMetadataCollection([
                    'member' => new RelationMetadata(
                        directlyRelatedUserTypes: new RelationReferences([new RelationReference(type: 'user')]),
                    ),
                ])),
            ),
            new TypeDefinition(
                type: 'document',
                relations: new TypeDefinitionRelations($relations),
                metadata: new Metadata(relations: new RelationMetadataCollection($metadata)),
            ),
        ]),
    );
}

function operatorRoundTripSerialized(AuthorizationModelInterface $model): string
{
    $serialized = $model->jsonSerialize();
    unset($serialized['id']);

    return json_encode($serialized, JSON_THROW_ON_ERROR);
}

function operatorRoundTripRead(string $expression): AuthorizationModelInterface
{
    $dsl = "model\n  schema 1.1\n\ntype user\n\ntype document\n  relations\n    define a: [user]\n"
        . "    define b: [user]\n    define c: [user]\n    define d: [user]\n    define viewer: {$expression}";

    return Transformer::fromDsl($dsl, AuthorizationModelSchemas::register(new SchemaValidator));
}

function operatorRoundTripViewer(AuthorizationModelInterface $model): string
{
    return json_encode($model->getTypeDefinitions()->get(1)->getRelations()->get('viewer'), JSON_THROW_ON_ERROR);
}

function operatorRoundTripViewerLine(string $dsl): string
{
    if (1 !== preg_match('/^    define viewer: (.+)$/m', $dsl, $matches)) {
        throw new RuntimeException('toDsl() wrote no viewer line');
    }

    return $matches[1];
}

function operatorRoundTripLevels(string $expression): array
{
    preg_match_all('/\(|\)|but not|\bor\b|\band\b/', $expression, $tokens);
    $stack = [[]];
    $levels = [];

    foreach ($tokens[0] as $token) {
        if ('(' === $token) {
            $stack[] = [];
        } elseif (')' === $token) {
            $levels[] = array_pop($stack);
        } else {
            $stack[array_key_last($stack)][] = $token;
        }
    }

    $levels[] = array_pop($stack);

    return $levels;
}

dataset('operator nestings', function (): array {
    $shapes = ['leaf', 'or', 'and', 'but not'];
    $nestings = [];

    foreach (['or', 'and', 'but not'] as $outer) {
        foreach ($shapes as $left) {
            foreach ($shapes as $right) {
                $nestings["{$outer} of {$left} and {$right}"] = [$outer, $left, $right];
            }
        }
    }

    return $nestings;
});

dataset('leaf kinds', [
    'computed leaves' => ['computed'],
    'tuple-to-userset leaves' => ['tuple-to-userset'],
    '[user, user:*, group#member] as the first leaf' => ['this first'],
]);

test('every nesting of or, and and but not two levels deep reads back as the same model', function (
    string $outer,
    string $left,
    string $right,
    string $kind,
): void {
    $model = operatorRoundTripModel(operatorRoundTripNode(
        $outer,
        operatorRoundTripOperand($left, 'a', 'b', $kind),
        operatorRoundTripOperand($right, 'c', 'd', $kind),
    ), $kind);

    $read = Transformer::fromDsl(Transformer::toDsl($model), AuthorizationModelSchemas::register(new SchemaValidator));

    expect(operatorRoundTripSerialized($read))->toBe(operatorRoundTripSerialized($model));
})->with('operator nestings')->with('leaf kinds');

test('every nesting is written with at most one operator kind per parenthesis level', function (
    string $outer,
    string $left,
    string $right,
    string $kind,
): void {
    $model = operatorRoundTripModel(operatorRoundTripNode(
        $outer,
        operatorRoundTripOperand($left, 'a', 'b', $kind),
        operatorRoundTripOperand($right, 'c', 'd', $kind),
    ), $kind);
    $levels = operatorRoundTripLevels(operatorRoundTripViewerLine(Transformer::toDsl($model)));

    expect($levels)->toHaveCount(1 + ('leaf' === $left ? 0 : 1) + ('leaf' === $right ? 0 : 1));

    foreach ($levels as $operators) {
        expect(array_unique($operators))->toHaveCount(1);
        expect(array_count_values($operators)['but not'] ?? 0)->toBeLessThanOrEqual(1);
    }
})->with('operator nestings')->with('leaf kinds');

test('a union nested in a union and an intersection nested in an intersection keep their parentheses', function (
    string $operator,
): void {
    $model = operatorRoundTripModel(operatorRoundTripNode(
        $operator,
        operatorRoundTripLeaf('a'),
        operatorRoundTripNode($operator, operatorRoundTripLeaf('b'), operatorRoundTripLeaf('c')),
    ));

    expect(operatorRoundTripViewerLine(Transformer::toDsl($model)))->toBe("a {$operator} (b {$operator} c)");
})->with(['or', 'and']);

test('reads parenthesised terms whose parentheses enclose them whole', function (
    string $expression,
    UsersetInterface $expected,
): void {
    expect(operatorRoundTripViewer(operatorRoundTripRead($expression)))
        ->toBe(json_encode($expected, JSON_THROW_ON_ERROR));
})->with([
    '(a) or (b)' => ['(a) or (b)', operatorRoundTripNode('or', operatorRoundTripLeaf('a'), operatorRoundTripLeaf('b'))],
    '(a or b) and (c or d)' => ['(a or b) and (c or d)', operatorRoundTripNode(
        'and',
        operatorRoundTripNode('or', operatorRoundTripLeaf('a'), operatorRoundTripLeaf('b')),
        operatorRoundTripNode('or', operatorRoundTripLeaf('c'), operatorRoundTripLeaf('d')),
    )],
    '((a))' => ['((a))', operatorRoundTripLeaf('a')],
    '(a) but not (b)' => [
        '(a) but not (b)',
        operatorRoundTripNode('but not', operatorRoundTripLeaf('a'), operatorRoundTripLeaf('b')),
    ],
    '((a) but not (b)) but not (c)' => ['((a) but not (b)) but not (c)', operatorRoundTripNode(
        'but not',
        operatorRoundTripNode('but not', operatorRoundTripLeaf('a'), operatorRoundTripLeaf('b')),
        operatorRoundTripLeaf('c'),
    )],
]);

test('refuses a term whose first parenthesis closes before its end, quoting the term', function (
    string $expression,
    string $term,
): void {
    try {
        operatorRoundTripRead($expression);
    } catch (ClientThrowable $exception) {
        expect($exception->context()['message'])
            ->toBe(Translator::trans(Messages::DSL_UNRECOGNIZED_TERM, ['term' => $term]));

        return;
    }

    throw new RuntimeException('the DSL was read without an error');
})->with([
    'a whole expression' => ['(a) (b)', '(a) (b)'],
    'the subtracted side of but not' => ['c but not (a) (b)', '(a) (b)'],
]);

test('refuses empty parentheses, quoting them', function (string $expression, string $term): void {
    try {
        operatorRoundTripRead($expression);
    } catch (ClientThrowable $exception) {
        expect($exception->context()['message'])
            ->toBe(Translator::trans(Messages::DSL_UNRECOGNIZED_TERM, ['term' => $term]));

        return;
    }

    throw new RuntimeException('the DSL was read without an error');
})->with([
    'a whole expression' => ['()', '()'],
    'a whole expression with a blank inside' => ['( )', '( )'],
    'a term of a union' => ['a or ()', '()'],
    'a term of an intersection' => ['a and ()', '()'],
    'the subtracted side of but not' => ['a but not ()', '()'],
    'nested parentheses' => ['(())', '()'],
]);
