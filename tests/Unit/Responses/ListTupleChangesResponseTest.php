<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Responses;

use DateTimeImmutable;
use OpenFGA\Exceptions\NetworkException;
use OpenFGA\Models\Collections\TupleChanges;
use OpenFGA\Models\Enums\TupleOperation;
use OpenFGA\Models\{RelationshipCondition, TupleChange, TupleKey};
use OpenFGA\Responses\{ListTupleChangesResponse, ListTupleChangesResponseInterface};
use OpenFGA\Schemas\{SchemaInterface, SchemaValidator};
use OpenFGA\Tests\Support\Responses\SimpleResponse;
use Psr\Http\Message\RequestInterface;

use function strlen;

describe('ListTupleChangesResponse', function (): void {
    test('implements ListTupleChangesResponseInterface', function (): void {
        $changes = new TupleChanges([]);
        $response = new ListTupleChangesResponse($changes, null);

        expect($response)->toBeInstanceOf(ListTupleChangesResponseInterface::class);
    });

    test('constructs with changes and continuation token', function (): void {
        $tupleKey = new TupleKey(user: 'user:alice', relation: 'viewer', object: 'document:readme');
        $tupleChange = new TupleChange(
            tupleKey: $tupleKey,
            operation: TupleOperation::TUPLE_OPERATION_WRITE,
            timestamp: new DateTimeImmutable('2024-01-01T10:00:00Z'),
        );
        $changes = new TupleChanges([$tupleChange]);
        $continuationToken = 'token-123';

        $response = new ListTupleChangesResponse($changes, $continuationToken);

        expect($response->getChanges())->toBe($changes);
        expect($response->getContinuationToken())->toBe($continuationToken);
    });

    test('constructs with null continuation token', function (): void {
        $changes = new TupleChanges([]);
        $response = new ListTupleChangesResponse($changes, null);

        expect($response->getChanges())->toBe($changes);
        expect($response->getContinuationToken())->toBeNull();
    });

    test('constructs with empty changes collection', function (): void {
        $changes = new TupleChanges([]);
        $response = new ListTupleChangesResponse($changes, null);

        expect($response->getChanges())->toHaveCount(0);
    });

    test('schema returns correct structure', function (): void {
        $schema = ListTupleChangesResponse::schema();

        expect($schema)->toBeInstanceOf(SchemaInterface::class);
        expect($schema->getClassName())->toBe(ListTupleChangesResponse::class);

        $properties = $schema->getProperties();
        expect($properties)->toHaveCount(2);
        expect($properties)->toHaveKeys(['changes', 'continuation_token']);

        expect($properties['changes']->name)->toBe('changes');
        expect($properties['changes']->type)->toBe('object');
        expect($properties['changes']->required)->toBeTrue();

        expect($properties['continuation_token']->name)->toBe('continuation_token');
        expect($properties['continuation_token']->type)->toBe('string');
        expect($properties['continuation_token']->required)->toBeFalse();
    });

    test('schema is cached', function (): void {
        $schema1 = ListTupleChangesResponse::schema();
        $schema2 = ListTupleChangesResponse::schema();

        expect($schema1)->toBe($schema2);
    });

    // Note: fromResponse method testing would require integration tests due to SchemaValidator complexity
    // These tests focus on the model's direct functionality

    test('handles response data without continuation token', function (): void {
        $changes = new TupleChanges([]);
        $response = new ListTupleChangesResponse($changes, null);

        expect($response)->toBeInstanceOf(ListTupleChangesResponseInterface::class);
        expect($response->getContinuationToken())->toBeNull();
    });

    // Removed fromResponse error handling test - handled in integration tests

    // Removed fromResponse validation error test - handled in integration tests

    test('handles large continuation tokens', function (): void {
        $largeToken = str_repeat('a', 1000);
        $changes = new TupleChanges([]);
        $response = new ListTupleChangesResponse($changes, $largeToken);

        expect($response->getContinuationToken())->toBe($largeToken);
        expect(strlen($response->getContinuationToken()))->toBe(1000);
    });

    test('handles special characters in continuation token', function (): void {
        $specialToken = 'token+with/special=chars&more%encoded';
        $changes = new TupleChanges([]);
        $response = new ListTupleChangesResponse($changes, $specialToken);

        expect($response->getContinuationToken())->toBe($specialToken);
    });

    test('handles empty string continuation token', function (): void {
        $changes = new TupleChanges([]);
        $response = new ListTupleChangesResponse($changes, '');

        expect($response->getContinuationToken())->toBeNull();
    });

    test('a tuple change with a condition is read', function (): void {
        $change = static fn (string $user, string $condition): string => '{"tuple_key":{"user":"' . $user . '",'
            . '"relation":"viewer","object":"document:1","condition":' . $condition . '},'
            . '"operation":"TUPLE_OPERATION_WRITE","timestamp":"2026-01-01T00:00:00Z"}';
        $body = '{"changes":['
            . $change('user:anne', '{"name":"in_region","context":{}}') . ','
            . $change('user:bob', '{"name":"in_region","context":{"0":"us","1":"ca"}}') . ','
            . $change('user:carol', 'null')
            . '],"continuation_token":""}';
        $request = $this->createStub(RequestInterface::class);

        $read = ListTupleChangesResponse::fromResponse(new SimpleResponse(200, $body), $request, new SchemaValidator);
        $keys = [];

        foreach ($read->getChanges() as $tupleChange) {
            $keys[] = $tupleChange->getTupleKey();
        }

        expect($keys)->toHaveCount(3);
        expect($keys[0]->getCondition())->toBeInstanceOf(RelationshipCondition::class);
        expect($keys[0]->getCondition()->getName())->toBe('in_region');
        expect($keys[0]->getCondition()->getContext())->toBe([]);
        expect(json_encode($keys[0]))->toContain('"condition":{"name":"in_region","context":{}}');
        expect($keys[1]->getCondition()->getContext())->toBe(['us', 'ca']);
        expect(json_encode($keys[1]))->toContain('"condition":{"name":"in_region","context":{"0":"us","1":"ca"}}');
        expect($keys[2]->getCondition())->toBeNull();
        expect($read->getContinuationToken())->toBeNull();
    });

    test('fromResponse handles error responses with non-200 status', function (): void {
        $httpResponse = new SimpleResponse(400, json_encode(['code' => 'invalid_request', 'message' => 'Bad request']));
        $request = $this->createStub(RequestInterface::class);
        $validator = new SchemaValidator;

        ListTupleChangesResponse::fromResponse($httpResponse, $request, $validator);
    })->throws(NetworkException::class);

    test('fromResponse handles 401 unauthorized error', function (): void {
        $httpResponse = new SimpleResponse(
            401,
            json_encode(['code' => 'unauthenticated', 'message' => 'Unauthorized']),
        );
        $request = $this->createStub(RequestInterface::class);
        $validator = new SchemaValidator;

        ListTupleChangesResponse::fromResponse($httpResponse, $request, $validator);
    })->throws(NetworkException::class);

    test('fromResponse handles 500 internal server error', function (): void {
        $httpResponse = new SimpleResponse(
            500,
            json_encode(['code' => 'internal_error', 'message' => 'Internal server error']),
        );
        $request = $this->createStub(RequestInterface::class);
        $validator = new SchemaValidator;

        ListTupleChangesResponse::fromResponse($httpResponse, $request, $validator);
    })->throws(NetworkException::class);
});
