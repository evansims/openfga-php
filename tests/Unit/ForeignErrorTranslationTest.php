<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit;

use JsonException;
use OpenFGA\AuthZen\Models\{Action, Resource, Subject};
use OpenFGA\{Client, Messages};
use OpenFGA\Exceptions\{ClientError, ClientException, ClientThrowable, SerializationError, SerializationException};
use OpenFGA\Models\{AuthorizationModel, ObjectRelation, RelationshipCondition, TupleChange};
use OpenFGA\Results\{FailureInterface, ResultInterface};
use OpenFGA\Tests\Support\Http\{RecordingHttpClient};
use Psr\Http\Message\ResponseInterface;

use function iterator_to_array;
use function json_encode;
use function OpenFGA\{changes, trans, tuple, tuples};
use function preg_match;
use function str_repeat;
use function strlen;

function answering(string $body): RecordingHttpClient
{
    return new RecordingHttpClient(static fn (): ResponseInterface => RecordingHttpClient::json(200, $body));
}

dataset('unacceptable server values', [
    'an unknown operation in a tuple change' => [
        '{"changes":[{"tuple_key":{"user":"user:anne","relation":"viewer","object":"document:1"},'
            . '"operation":"TUPLE_OPERATION_ARCHIVE","timestamp":"2026-01-01T00:00:00Z"}]}',
        static fn (Client $client): ResultInterface => $client->listTupleChanges(store: 'store-1'),
        TupleChange::class,
        'TUPLE_OPERATION_ARCHIVE',
    ],
    'an unknown schema version' => [
        '{"authorization_model":{"id":"model-1","schema_version":"9.9","type_definitions":[{"type":"user"}]}}',
        static fn (Client $client): ResultInterface => $client->getAuthorizationModel('store-1', 'model-1'),
        AuthorizationModel::class,
        '9.9',
    ],
    'an empty relation' => [
        '{"authorization_model":{"id":"model-1","schema_version":"1.1","type_definitions":[{"type":"document",'
            . '"relations":{"viewer":{"computedUserset":{"relation":""}}}}]}}',
        static fn (Client $client): ResultInterface => $client->getAuthorizationModel('store-1', 'model-1'),
        ObjectRelation::class,
        'Relation cannot be empty.',
    ],
]);

test('a server value the SDK does not accept is a serialization failure', function (
    string $body,
    callable $call,
    string $className,
    string $reason,
): void {
    $result = $call(answering($body)->client());

    expect($result)->toBeInstanceOf(FailureInterface::class);

    $error = $result->err();

    expect($error)->toBeInstanceOf(SerializationException::class);
    expect($error->kind())->toBe(SerializationError::InvalidItemType);
    expect($error->getMessage())->toBe(trans(Messages::SCHEMA_VALUE_NOT_ACCEPTED, ['className' => $className]));
    expect($error->context()['className'])->toBe($className);
    expect($error->context()['error'])->toContain($reason);
    expect($error->getPrevious())->toBeNull();
})->with('unacceptable server values');

test('a server value the SDK does not accept is cut and escaped wherever the failure shows it', function (): void {
    $operation = "ARCHIVE\n\u{1B}[31m" . str_repeat('x', 100_000);
    $change = [
        'tuple_key' => ['user' => 'user:anne', 'relation' => 'viewer', 'object' => 'document:1'],
        'operation' => $operation,
        'timestamp' => '2026-01-01T00:00:00Z',
    ];
    $http = answering((string) json_encode(['changes' => [$change]]));
    $error = $http->client()->listTupleChanges(store: 'store-1')->err();

    expect($error)->toBeInstanceOf(SerializationException::class);
    expect($error->getPrevious())->toBeNull();
    expect($error->context()['error'])->toContain('ARCHIVE%0A%1B[31mxxx');
    expect(strlen($error->context()['error']))->toBe(8_192);
});

test('a key from the server is escaped in the failure that names it', function (): void {
    $http = answering((string) json_encode(['authorization_model' => [
        'id' => 'model-1',
        'schema_version' => '1.1',
        'type_definitions' => [['type' => 'document', 'relations' => ["viewer\nforged" => 7]]],
    ]]));
    $error = $http->client()->getAuthorizationModel('store-1', 'model-1')->err();

    expect($error)->toBeInstanceOf(SerializationException::class);
    expect($error->context()['property'])->toBe('[viewer%0Aforged]');
    expect($error->getMessage())->toContain('viewer%0Aforged')->not->toContain("\n");
});

test('a condition name the server repeats is escaped in the failure that names it', function (): void {
    $condition = ['name' => "open\nforged", 'expression' => 'true'];
    $http = answering((string) json_encode(['authorization_model' => [
        'id' => 'model-1',
        'schema_version' => '1.1',
        'type_definitions' => [['type' => 'user']],
        'conditions' => ['a' => $condition, 'b' => $condition],
    ]]));
    $error = $http->client()->getAuthorizationModel('store-1', 'model-1')->err();

    expect($error)->toBeInstanceOf(ClientException::class);
    expect($error->getMessage())->toContain('open%0Aforged')->not->toContain("\n");
});

test('server error text shows its control characters escaped', function (string $body, array $context): void {
    $http = new RecordingHttpClient(static fn (): ResponseInterface => RecordingHttpClient::json(400, $body));

    expect($http->client()->listStores()->err()->context())->toBe($context);
})->with([
    'a message and a code' => [
        '{"code":"x\ty","message":"bad\nforged \u001b[31m"}',
        ['error' => 'bad%0Aforged %1B[31m', 'code' => 'x%09y'],
    ],
    'a JSON string' => ['"bad\r\nforged"', ['error' => 'bad%0D%0Aforged']],
    'a JSON object without either' => ["{\n\"detail\": \"bad\"}", ['error' => '{%0A"detail": "bad"}']],
    'text that is not JSON' => ["bad\nforged \u{9B}31m", ['error' => 'bad%0Aforged %C2%9B31m']],
]);

test('server text in a stream shows its control characters escaped', function (string $line, array $context): void {
    $stream = answering($line)->client()->streamedListObjects(
        store: 'store-1',
        model: 'model-1',
        type: 'document',
        relation: 'viewer',
        user: 'user:anne',
    )->unwrap();

    try {
        iterator_to_array($stream, false);
    } catch (ClientThrowable $error) {
    }

    expect($error ?? null)->toBeInstanceOf(ClientThrowable::class);
    expect($error->context())->toMatchArray($context);
    expect(preg_match('/[\x00-\x1F\x7F]/', $error->getMessage()))->toBe(0);

    if (isset($context['message'])) {
        expect($error->getMessage())->toBe($context['message']);
    }
})->with([
    'an error frame' => [
        '{"error":{"code":"x\ty","message":"bad\nforged \u001b[31m"}}',
        ['message' => 'bad%0Aforged %1B[31m', 'code' => 'x%09y'],
    ],
    'a line that is not JSON' => ["bad\t\x1B[31mforged", ['line' => 'bad%09%1B[31mforged']],
]);

test('changes() throws the SDK exception for an unknown operation', function (): void {
    $http = answering('{"changes":[{"tuple_key":{"user":"user:anne","relation":"viewer","object":"document:1"},'
        . '"operation":"TUPLE_OPERATION_ARCHIVE","timestamp":"2026-01-01T00:00:00Z"}]}');

    expect(static fn (): array => changes($http->client(), 'store-1'))->toThrow(SerializationException::class);
});

dataset('requests holding invalid UTF-8', [
    'the user of a check' => [
        static fn (Client $client): ResultInterface => $client->check(
            store: 'store-1',
            model: 'model-1',
            tuple: tuple("user:\xffsecret", 'viewer', 'document:1'),
        ),
    ],
    'the context of a check' => [
        static fn (Client $client): ResultInterface => $client->check(
            store: 'store-1',
            model: 'model-1',
            tuple: tuple('user:anne', 'viewer', 'document:1'),
            context: (object) ['region' => ['name' => "\xffsecret"]],
        ),
    ],
    'a contextual tuple' => [
        static fn (Client $client): ResultInterface => $client->check(
            store: 'store-1',
            model: 'model-1',
            tuple: tuple('user:anne', 'viewer', 'document:1'),
            contextualTuples: tuples(tuple('user:anne', 'member', "team:\xffsecret")),
        ),
    ],
    'a tuple to write' => [
        static fn (Client $client): ResultInterface => $client->writeTuples(
            store: 'store-1',
            model: 'model-1',
            writes: tuples(tuple("user:\xffsecret", 'viewer', 'document:1')),
        ),
    ],
    'the condition context of a tuple to write' => [
        static fn (Client $client): ResultInterface => $client->writeTuples(
            store: 'store-1',
            model: 'model-1',
            writes: tuples(tuple('user:anne', 'viewer', 'document:1', new RelationshipCondition('in_region', [
                'region' => "\xffsecret",
            ]))),
        ),
    ],
    'a tuple in a chunked write' => [
        static fn (Client $client): ResultInterface => $client->writeTuples(
            store: 'store-1',
            model: 'model-1',
            writes: tuples(tuple("user:\xffsecret", 'viewer', 'document:1')),
            transactional: false,
        ),
    ],
    'a store name' => [
        static fn (Client $client): ResultInterface => $client->createStore("\xffsecret"),
    ],
    'an AuthZEN subject' => [
        static fn (Client $client): ResultInterface => $client->authZen()->evaluate(
            store: 'store-1',
            subject: new Subject('user', "\xffsecret"),
            action: new Action('viewer'),
            resource: new Resource('document', '1'),
        ),
    ],
]);

test('a request value that is not valid UTF-8 is a validation failure that sends nothing', function (
    callable $call,
): void {
    $http = answering('{}');
    $result = $call($http->client());

    expect($result)->toBeInstanceOf(FailureInterface::class);

    $error = $result->err();

    expect($error)->toBeInstanceOf(ClientException::class);
    expect($error->kind())->toBe(ClientError::Validation);
    expect($error->getMessage())->toBe(trans(Messages::REQUEST_INVALID_ENCODING));
    expect($error->getMessage())->toContain('UTF-8')->not->toContain('secret');
    expect((string) json_encode($error->context()))->not->toContain('secret');
    expect($error->getPrevious())->toBeNull();
    expect($http->requests)->toBe([]);
})->with('requests holding invalid UTF-8');

test('a request value that cannot be encoded for another reason still raises JsonException', function (): void {
    $http = answering('{}');
    $result = $http->client()->check(
        store: 'store-1',
        model: 'model-1',
        tuple: tuple('user:anne', 'viewer', 'document:1'),
        context: (object) ['ratio' => NAN],
    );

    expect($result->err())->toBeInstanceOf(JsonException::class);
    expect($http->requests)->toBe([]);
});
