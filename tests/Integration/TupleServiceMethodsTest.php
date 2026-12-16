<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Integration;

use OpenFGA\{Client, Messages};
use OpenFGA\Exceptions\{ClientError, ClientException};
use OpenFGA\Models\Collections\TupleKeys;
use OpenFGA\Models\TupleKeyInterface;
use OpenFGA\Results\{Failure, Success};

use function OpenFGA\tuple;

describe('TupleService methods', function (): void {
    beforeEach(function (): void {
        $this->client = new Client(url: getOpenFgaUrl());

        $name = 'tuple-service-test-' . bin2hex(random_bytes(5));
        $this->store = $this->client->createStore(name: $name)
            ->rethrow()
            ->unwrap();
        $this->storeId = $this->store->getId();
        $dsl = <<<'DSL'
            model
              schema 1.1
            type user
            type organization
              relations
                define member: [user]
            type document
              relations
                define reader: [user, user:*, organization#member]
                define owner: [user]
            DSL;

        $model = $this->client->dsl($dsl)->rethrow()->unwrap();
        $this->modelId = $this->client->createAuthorizationModel(
            store: $this->storeId,
            typeDefinitions: $model->getTypeDefinitions(),
        )->rethrow()->unwrap()->getModel();

        $this->tuples = tupleServiceOf($this->client);
    });

    afterEach(function (): void {
        if (isset($this->storeId)) {
            $this->client->deleteStore(store: $this->storeId);
        }
    });

    test('exists answers false, then true once the tuple is written', function (): void {
        expect($this->tuples->exists($this->storeId, 'user:anne', 'reader', 'document:budget-2024')->unwrap())
            ->toBeFalse();

        $written = $this->tuples->write(
            $this->store,
            'user:anne',
            'reader',
            'document:budget-2024',
            model: $this->modelId,
        );

        expect($written)->toBeInstanceOf(Success::class);
        expect($this->tuples->exists($this->store, 'user:anne', 'reader', 'document:budget-2024')->unwrap())
            ->toBeTrue();
    });

    test('write and delete without a model use the store\'s latest model', function (): void {
        $written = $this->tuples->write($this->storeId, 'user:anne', 'reader', 'document:budget-2024');

        expect($written)->toBeInstanceOf(Success::class);
        expect($this->tuples->exists($this->storeId, 'user:anne', 'reader', 'document:budget-2024')->unwrap())
            ->toBeTrue();

        $deleted = $this->tuples->delete($this->storeId, 'user:anne', 'reader', 'document:budget-2024');

        expect($deleted)->toBeInstanceOf(Success::class);
        expect($this->tuples->exists($this->storeId, 'user:anne', 'reader', 'document:budget-2024')->unwrap())
            ->toBeFalse();
    });

    test('write with an empty model fails validation and writes nothing', function (): void {
        $error = $this->tuples->write($this->storeId, 'user:anne', 'reader', 'document:budget-2024', model: '')->err();

        expect($error)->toBeInstanceOf(ClientException::class);
        expect($error->kind())->toBe(ClientError::Validation);
        expect($error->getMessage())->toBe(trans(Messages::REQUEST_MODEL_ID_EMPTY));
        expect($this->tuples->exists($this->storeId, 'user:anne', 'reader', 'document:budget-2024')->unwrap())
            ->toBeFalse();
    });

    test('exists matches a userset exactly', function (): void {
        $this->tuples->write(
            $this->storeId,
            'organization:acme#member',
            'reader',
            'document:roadmap',
            model: $this->modelId,
        )->rethrow();

        $userset = $this->tuples->exists($this->storeId, 'organization:acme#member', 'reader', 'document:roadmap');

        expect($userset->unwrap())->toBeTrue();
        expect($this->tuples->exists($this->storeId, 'user:anne', 'reader', 'document:roadmap')->unwrap())
            ->toBeFalse();
    });

    test('exists matches a stored wildcard tuple and only that tuple', function (): void {
        $this->tuples->write($this->storeId, 'user:*', 'reader', 'document:public', model: $this->modelId)
            ->rethrow();

        $wildcard = $this->tuples->exists($this->storeId, 'user:*', 'reader', 'document:public');
        $anne = $this->tuples->exists($this->storeId, 'user:anne', 'reader', 'document:public');

        expect($wildcard)->toBeInstanceOf(Success::class);
        expect($wildcard->unwrap())->toBeTrue();
        expect($anne)->toBeInstanceOf(Success::class);
        expect($anne->unwrap())->toBeFalse();
    });

    test('exists does not treat an object without an ID as a match', function (): void {
        $this->tuples->write($this->storeId, 'user:anne', 'reader', 'document:roadmap', model: $this->modelId)
            ->rethrow();

        $result = $this->tuples->exists($this->storeId, 'user:anne', 'reader', 'document:');

        expect($result)->toBeInstanceOf(Success::class);
        expect($result->unwrap())->toBeFalse();
    });

    test('delete removes a tuple', function (): void {
        $this->tuples->write($this->storeId, 'user:anne', 'owner', 'document:budget-2024', model: $this->modelId)
            ->rethrow();

        $deleted = $this->tuples->delete(
            $this->storeId,
            'user:anne',
            'owner',
            'document:budget-2024',
            model: $this->modelId,
        );

        expect($deleted)->toBeInstanceOf(Success::class);
        expect($this->tuples->exists($this->storeId, 'user:anne', 'owner', 'document:budget-2024')->unwrap())
            ->toBeFalse();
    });

    test('delete with confirmExists fails validation for a missing tuple', function (): void {
        $error = $this->tuples->delete(
            $this->storeId,
            'user:anne',
            'owner',
            'document:budget-2024',
            confirmExists: true,
            model: $this->modelId,
        )->err();

        expect($error)->toBeInstanceOf(ClientException::class);
        expect($error->kind())->toBe(ClientError::Validation);
        expect($error->getMessage())->toBe(trans(Messages::TUPLE_NOT_FOUND, [
            'user' => 'user:anne',
            'relation' => 'owner',
            'object' => 'document:budget-2024',
        ]));
    });

    test('delete with confirmExists removes a tuple that exists', function (): void {
        $this->tuples->write($this->storeId, 'user:anne', 'owner', 'document:budget-2024', model: $this->modelId)
            ->rethrow();

        $deleted = $this->tuples->delete(
            $this->storeId,
            'user:anne',
            'owner',
            'document:budget-2024',
            confirmExists: true,
            model: $this->modelId,
        );

        expect($deleted)->toBeInstanceOf(Success::class);

        $exists = $this->tuples->exists($this->storeId, 'user:anne', 'owner', 'document:budget-2024');

        expect($exists)->toBeInstanceOf(Success::class);
        expect($exists->unwrap())->toBeFalse();
    });

    test('delete without confirmExists fails for a missing tuple', function (): void {
        $result = $this->tuples->delete(
            $this->storeId,
            'user:anne',
            'owner',
            'document:budget-2024',
            model: $this->modelId,
        );

        expect($result)->toBeInstanceOf(Failure::class);
    });

    test('deleteBatch removes two tuples', function (): void {
        $this->tuples->write($this->storeId, 'user:anne', 'reader', 'document:budget-2024', model: $this->modelId)
            ->rethrow();
        $this->tuples->write($this->storeId, 'user:bob', 'owner', 'document:budget-2024', model: $this->modelId)
            ->rethrow();

        $deleted = $this->tuples->deleteBatch(
            $this->storeId,
            new TupleKeys([
                tuple('user:anne', 'reader', 'document:budget-2024'),
                tuple('user:bob', 'owner', 'document:budget-2024'),
            ]),
            model: $this->modelId,
        );

        expect($deleted)->toBeInstanceOf(Success::class);
        expect($this->tuples->exists($this->storeId, 'user:anne', 'reader', 'document:budget-2024')->unwrap())
            ->toBeFalse();
        expect($this->tuples->exists($this->storeId, 'user:bob', 'owner', 'document:budget-2024')->unwrap())
            ->toBeFalse();
    });

    test('deleteBatch with confirmExists deletes nothing when one tuple is missing', function (): void {
        $this->tuples->write($this->storeId, 'user:anne', 'reader', 'document:budget-2024', model: $this->modelId)
            ->rethrow();

        $result = $this->tuples->deleteBatch(
            $this->storeId,
            new TupleKeys([
                tuple('user:anne', 'reader', 'document:budget-2024'),
                tuple('user:bob', 'owner', 'document:budget-2024'),
            ]),
            confirmExists: true,
            model: $this->modelId,
        );

        $error = $result->err();

        expect($error)->toBeInstanceOf(ClientException::class);
        expect($error->kind())->toBe(ClientError::Validation);
        expect($error->getMessage())->toBe(trans(Messages::TUPLE_NOT_FOUND, [
            'user' => 'user:bob',
            'relation' => 'owner',
            'object' => 'document:budget-2024',
        ]));
        expect($this->tuples->exists($this->storeId, 'user:anne', 'reader', 'document:budget-2024')->unwrap())
            ->toBeTrue();
    });

    test('getStatistics counts every tuple in the store across pages', function (): void {
        foreach ([1, 61] as $first) {
            $this->client->writeTuples(
                store: $this->storeId,
                model: $this->modelId,
                writes: new TupleKeys(array_map(
                    static fn (int $n): TupleKeyInterface => tuple("user:{$n}", 'reader', "document:{$n}"),
                    range($first, $first + 59),
                )),
            )->rethrow();
        }

        $this->tuples->write(
            $this->storeId,
            'organization:acme#member',
            'reader',
            'document:shared',
            model: $this->modelId,
        )->rethrow();

        expect($this->tuples->getStatistics($this->storeId)->unwrap())->toBe([
            'total_tuples' => 121,
            'types' => ['document' => 121],
            'relations' => ['document#reader' => 121],
            'users' => ['organization' => 1, 'user' => 120],
            'complete' => true,
        ]);

        $capped = $this->tuples->getStatistics($this->store, maxItems: 10)->unwrap();

        expect($capped['total_tuples'])->toBe(10);
        expect($capped['complete'])->toBeFalse();
    });
});
