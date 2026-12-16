<?php

declare(strict_types=1);

namespace OpenFGA\Services;

use const SORT_STRING;

use DateTimeImmutable;
use InvalidArgumentException;
use OpenFGA\Exceptions\{ClientError, ClientThrowable};
use OpenFGA\{Language, Messages};
use OpenFGA\Models\{AuthorizationModel, Store, TupleKey, TupleKeyInterface};
use OpenFGA\Models\{AuthorizationModelInterface, StoreInterface};
use OpenFGA\Models\Collections\{Conditions, TypeDefinitions};
use OpenFGA\Models\Collections\{TupleKeys, TupleKeysInterface, Tuples};
use OpenFGA\Models\Enums\{Consistency, OnDuplicateWrites, OnMissingDeletes, SchemaVersion};
use OpenFGA\Network\ContinuationTokens;
use OpenFGA\Repositories\TupleRepositoryInterface;
use OpenFGA\Responses\{ReadTuplesResponseInterface, WriteTuplesResponse};
use OpenFGA\Results\{Failure, FailureInterface, Success, SuccessInterface};
use OpenFGA\Translation\Translator;
use Override;
use ReflectionException;
use Throwable;

use function explode;
use function is_string;
use function ksort;
use function min;

/**
 * Service implementation for managing OpenFGA relationship tuples.
 *
 * Provides business-focused operations for working with relationship tuples,
 * which represent the core relationships in your authorization model. This service
 * abstracts the underlying repository implementation and adds value through
 * validation, duplicate filtering, and enhanced error handling.
 *
 * @see TupleServiceInterface Service interface
 * @see TupleRepositoryInterface Underlying repository
 */
final readonly class TupleService implements TupleServiceInterface
{
    /**
     * Create a new tuple service instance.
     *
     * @param TupleRepositoryInterface $tupleRepository Repository for tuple data access
     * @param Language                 $language        Language for error messages
     */
    public function __construct(
        private TupleRepositoryInterface $tupleRepository,
        private Language $language = Language::English,
    ) {
    }

    /**
     * @inheritDoc
     *
     * @throws ClientThrowable          If validation or serialization errors occur
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     */
    #[Override]
    public function delete(
        StoreInterface | string $store,
        string $user,
        string $relation,
        string $object,
        bool $confirmExists = false,
        AuthorizationModelInterface | string | null $model = null,
        ?OnMissingDeletes $onMissingDeletes = null,
    ): FailureInterface | SuccessInterface {
        try {
            $this->assertTupleParts($user, $relation, $object);

            return $this->deleteTuples(
                store: $store,
                tupleKeys: new TupleKeys([new TupleKey($user, $relation, $object)]),
                transactional: true,
                confirmExists: $confirmExists,
                model: $model,
                onMissingDeletes: $onMissingDeletes,
            );
        } catch (Throwable $throwable) {
            return new Failure($throwable);
        }
    }

    /**
     * @inheritDoc
     *
     * @throws ClientThrowable          If validation or serialization errors occur
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     */
    #[Override]
    public function deleteBatch(
        StoreInterface | string $store,
        TupleKeysInterface $tupleKeys,
        bool $transactional = true,
        bool $confirmExists = false,
        AuthorizationModelInterface | string | null $model = null,
    ): FailureInterface | SuccessInterface {
        return $this->deleteTuples($store, $tupleKeys, $transactional, $confirmExists, $model);
    }

    /**
     * @inheritDoc
     *
     * @throws ClientThrowable          If validation or serialization errors occur
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     */
    #[Override]
    public function exists(
        StoreInterface | string $store,
        string $user,
        string $relation,
        string $object,
    ): FailureInterface | SuccessInterface {
        try {
            $this->assertTupleParts($user, $relation, $object);

            $result = $this->tupleRepository->read(
                store: $this->resolveStore($store),
                filter: new TupleKey($user, $relation, $object),
                continuationToken: null,
                pageSize: 1,
            );

            if ($result instanceof FailureInterface) {
                return $result;
            }

            $response = $result->val();

            if (! $response instanceof ReadTuplesResponseInterface) {
                $message = Translator::trans(Messages::RESPONSE_UNEXPECTED_TYPE, [], $this->language);

                throw ClientError::Serialization->exception(context: ['message' => $message]);
            }

            foreach ($response->getTuples() as $tuple) {
                $key = $tuple->getKey();

                if ($user === $key->getUser() && $relation === $key->getRelation() && $object === $key->getObject()) {
                    return new Success(true);
                }
            }

            return new Success(false);
        } catch (Throwable $throwable) {
            return new Failure($throwable);
        }
    }

    /**
     * @inheritDoc
     *
     * @throws ClientThrowable          If validation or serialization errors occur
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     */
    #[Override]
    public function getStatistics(
        StoreInterface | string $store,
        ?int $maxItems = null,
    ): FailureInterface | SuccessInterface {
        try {
            $types = [];
            $relations = [];
            $users = [];
            $counted = 0;
            $storeObj = $this->resolveStore($store);

            if ('' === $storeObj->getId()) {
                $message = Translator::trans(Messages::REQUEST_STORE_ID_EMPTY, [], $this->language);

                throw ClientError::Validation->exception(context: ['message' => $message]);
            }

            if (null !== $maxItems && 1 > $maxItems) {
                return new Success($this->statistics($counted, $types, $relations, $users, false));
            }

            $filter = new TupleKey(user: '', relation: '', object: '');
            $tokens = new ContinuationTokens;
            $continuationToken = null;

            while (true) {
                $result = $this->tupleRepository->read(
                    store: $storeObj,
                    filter: $filter,
                    continuationToken: $continuationToken,
                    pageSize: null === $maxItems ? 100 : min(100, $maxItems - $counted),
                );

                if ($result instanceof FailureInterface) {
                    return $result;
                }

                $response = $result->val();

                if (! $response instanceof ReadTuplesResponseInterface) {
                    $message = Translator::trans(Messages::RESPONSE_UNEXPECTED_TYPE, [], $this->language);

                    throw ClientError::Serialization->exception(context: ['message' => $message]);
                }

                foreach ($response->getTuples() as $tuple) {
                    $key = $tuple->getKey();
                    $objectType = $this->typeOf($key->getObject());
                    $relation = $objectType . '#' . $key->getRelation();
                    $userType = $this->typeOf($key->getUser());

                    $types[$objectType] = ($types[$objectType] ?? 0) + 1;
                    $relations[$relation] = ($relations[$relation] ?? 0) + 1;
                    $users[$userType] = ($users[$userType] ?? 0) + 1;
                    ++$counted;
                }

                $continuationToken = $response->getContinuationToken();

                if (null === $continuationToken || '' === $continuationToken) {
                    return new Success($this->statistics($counted, $types, $relations, $users, true));
                }

                if (null !== $maxItems && $counted >= $maxItems) {
                    return new Success($this->statistics($counted, $types, $relations, $users, false));
                }

                if ($tokens->repeated($continuationToken)) {
                    return new Failure(ContinuationTokens::repeatedTokenException($this->language));
                }
            }
        } catch (Throwable $throwable) {
            return new Failure($throwable);
        }
    }

    /**
     * @inheritDoc
     *
     * @throws ClientThrowable          If validation or serialization errors occur
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     */
    #[Override]
    public function listChanges(
        StoreInterface | string $store,
        ?string $type = null,
        ?DateTimeImmutable $startTime = null,
        ?string $continuationToken = null,
        ?int $pageSize = null,
    ): FailureInterface | SuccessInterface {
        try {
            // Delegate to repository
            return $this->tupleRepository->listChanges(
                store: $this->resolveStore($store),
                type: $type,
                startTime: $startTime,
                continuationToken: $continuationToken,
                pageSize: $pageSize,
            );
        } catch (Throwable $throwable) {
            return new Failure($throwable);
        }
    }

    /**
     * @inheritDoc
     *
     * @throws ClientThrowable          If validation or serialization errors occur
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     */
    #[Override]
    public function read(
        StoreInterface | string $store,
        ?TupleKeyInterface $tupleKey = null,
        ?string $continuationToken = null,
        ?int $pageSize = null,
        ?Consistency $consistency = null,
    ): FailureInterface | SuccessInterface {
        try {
            // Create a default tuple key filter if none provided
            if (! $tupleKey instanceof TupleKeyInterface) {
                $tupleKey = new TupleKey(user: '', relation: '', object: '');
            }

            // Delegate to repository
            return $this->tupleRepository->read(
                store: $this->resolveStore($store),
                filter: $tupleKey,
                continuationToken: $continuationToken,
                pageSize: $pageSize,
                consistency: $consistency,
            );
        } catch (Throwable $throwable) {
            return new Failure($throwable);
        }
    }

    /**
     * @inheritDoc
     *
     * @throws ClientThrowable          If validation or serialization errors occur
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     */
    #[Override]
    public function write(
        StoreInterface | string $store,
        string $user,
        string $relation,
        string $object,
        AuthorizationModelInterface | string | null $model = null,
        ?OnDuplicateWrites $onDuplicateWrites = null,
    ): FailureInterface | SuccessInterface {
        try {
            $this->assertTupleParts($user, $relation, $object);

            return $this->tupleRepository->write(
                store: $this->resolveStore($store),
                model: $this->resolveModel($model),
                tuples: new TupleKeys([new TupleKey($user, $relation, $object)]),
                transactional: true,
                onDuplicateWrites: $onDuplicateWrites,
            );
        } catch (Throwable $throwable) {
            return new Failure($throwable);
        }
    }

    /**
     * @inheritDoc
     *
     * @throws ClientThrowable          If validation or serialization errors occur
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     */
    #[Override]
    public function writeBatch(
        StoreInterface | string $store,
        AuthorizationModelInterface | string | null $model = null,
        ?TupleKeysInterface $writes = null,
        ?TupleKeysInterface $deletes = null,
        bool $transactional = true,
        int $maxParallelRequests = 1,
        int $maxTuplesPerChunk = 100,
        int $maxRetries = 0,
        float $retryDelaySeconds = 1.0,
        bool $stopOnFirstError = false,
        ?OnDuplicateWrites $onDuplicateWrites = null,
        ?OnMissingDeletes $onMissingDeletes = null,
    ): FailureInterface | SuccessInterface {
        try {
            // Handle empty operations - check if there are any operations to perform
            $hasWrites = $writes instanceof TupleKeysInterface && 0 < $writes->count();
            $hasDeletes = $deletes instanceof TupleKeysInterface && 0 < $deletes->count();

            if (! $hasWrites && ! $hasDeletes) {
                return new Success(new WriteTuplesResponse(
                    transactional: $transactional,
                    totalOperations: 0,
                    totalChunks: 0,
                    successfulChunks: 0,
                    failedChunks: 0,
                ));
            }

            // Check transactional limits (OpenFGA has a 100 tuple limit for transactional writes)
            if ($transactional) {
                $totalTuples = 0;

                if ($writes instanceof TupleKeysInterface) {
                    $totalTuples += $writes->count();
                }

                if ($deletes instanceof TupleKeysInterface) {
                    $totalTuples += $deletes->count();
                }

                if (100 < $totalTuples) {
                    throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_TRANSACTIONAL_LIMIT_EXCEEDED, ['count' => $totalTuples], $this->language), ]);
                }
            }

            // The repository will handle duplicate filtering automatically

            // Use the repository to write the tuples
            return $this->tupleRepository->writeAndDelete(
                store: $this->resolveStore($store),
                model: $this->resolveModel($model),
                writes: $writes,
                deletes: $deletes,
                transactional: $transactional,
                options: [
                    'maxParallelRequests' => $maxParallelRequests,
                    'maxTuplesPerChunk' => $maxTuplesPerChunk,
                    'maxRetries' => $maxRetries,
                    'retryDelaySeconds' => $retryDelaySeconds,
                    'stopOnFirstError' => $stopOnFirstError,
                ],
                onDuplicateWrites: $onDuplicateWrites,
                onMissingDeletes: $onMissingDeletes,
            );
        } catch (Throwable $throwable) {
            return new Failure($throwable);
        }
    }

    /**
     * Reject a tuple whose user, relation or object is empty, before anything is sent.
     *
     * @param string $user     The user identifier, for example 'user:anne'
     * @param string $relation The relation, for example 'reader'
     * @param string $object   The object identifier, for example 'document:budget-2024'
     *
     * @throws ClientThrowable          A ClientError::Validation exception naming the first empty part
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     */
    private function assertTupleParts(string $user, string $relation, string $object): void
    {
        $empty = match (true) {
            '' === $user => Messages::REQUEST_USER_EMPTY,
            '' === $relation => Messages::REQUEST_RELATION_EMPTY,
            '' === $object => Messages::REQUEST_OBJECT_EMPTY,
            default => null,
        };

        if (null !== $empty) {
            $message = Translator::trans($empty, [], $this->language);

            throw ClientError::Validation->exception(context: ['message' => $message]);
        }
    }

    /**
     * Delete a collection of tuples, reading each one first when asked.
     *
     * The shared work of `delete()` and `deleteBatch()`: a transactional collection over 100 tuples
     * fails before anything is sent, `$confirmExists` reads each tuple and fails at the first missing
     * one, and the rest goes to the repository's delete.
     *
     * @param  StoreInterface|string                   $store            The store, or its ID
     * @param  TupleKeysInterface                      $tupleKeys        The tuples to delete
     * @param  bool                                    $transactional    Delete all or none
     * @param  bool                                    $confirmExists    Read each tuple first; fail if one is missing
     * @param  AuthorizationModelInterface|string|null $model            The authorization model, or its ID; null for
     *                                                                   the store's latest model
     * @param  OnMissingDeletes|null                   $onMissingDeletes How the server treats a tuple that does not
     *                                                                   exist; null or Error fails, Ignore skips it
     * @return FailureInterface|SuccessInterface       Success with the WriteTuplesResponse, or Failure
     */
    private function deleteTuples(
        StoreInterface | string $store,
        TupleKeysInterface $tupleKeys,
        bool $transactional,
        bool $confirmExists,
        AuthorizationModelInterface | string | null $model,
        ?OnMissingDeletes $onMissingDeletes = null,
    ): FailureInterface | SuccessInterface {
        try {
            if ($transactional && 100 < $tupleKeys->count()) {
                $message = Translator::trans(
                    Messages::REQUEST_TRANSACTIONAL_LIMIT_EXCEEDED,
                    ['count' => $tupleKeys->count()],
                    $this->language,
                );

                throw ClientError::Validation->exception(context: ['message' => $message]);
            }

            $storeObj = $this->resolveStore($store);
            $modelObj = $this->resolveModel($model);

            if ($confirmExists) {
                foreach ($tupleKeys as $tupleKey) {
                    $user = $tupleKey->getUser();
                    $relation = $tupleKey->getRelation();
                    $object = $tupleKey->getObject();
                    $exists = $this->exists($storeObj, $user, $relation, $object);

                    if ($exists instanceof FailureInterface) {
                        return $exists;
                    }

                    if (true !== $exists->val()) {
                        $message = Translator::trans(
                            Messages::TUPLE_NOT_FOUND,
                            ['user' => $user, 'relation' => $relation, 'object' => $object],
                            $this->language,
                        );

                        throw ClientError::Validation->exception(context: ['message' => $message]);
                    }
                }
            }

            return $this->tupleRepository->delete(
                store: $storeObj,
                model: $modelObj,
                tuples: $tupleKeys,
                transactional: $transactional,
                onMissingDeletes: $onMissingDeletes,
            );
        } catch (Throwable $throwable) {
            return new Failure($throwable);
        }
    }

    /**
     * Turn the model a caller passed into the model object the repository expects.
     *
     * An AuthorizationModelInterface is returned as it is. A model ID becomes an AuthorizationModel
     * carrying only that ID, which is all the repository sends. Null stays null, so the request leaves
     * the model out and the server uses the store's latest model. An empty ID, as a string or on a
     * model object, is rejected, so the call fails before anything is sent.
     *
     * @param AuthorizationModelInterface|string|null $model The model or its ID, for example '01HV...', or null
     *
     * @throws ClientThrowable          A ClientError::Validation exception when the model ID is ''
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return AuthorizationModelInterface|null The model to pass to the repository, or null for the latest model
     */
    private function resolveModel(AuthorizationModelInterface | string | null $model): ?AuthorizationModelInterface
    {
        if (null === $model) {
            return null;
        }

        $id = $model instanceof AuthorizationModelInterface ? $model->getId() : $model;

        if ('' === $id) {
            $message = Translator::trans(Messages::REQUEST_MODEL_ID_EMPTY, [], $this->language);

            throw ClientError::Validation->exception(context: ['message' => $message]);
        }

        return $model instanceof AuthorizationModelInterface
            ? $model
            : new AuthorizationModel($model, SchemaVersion::V1_1, new TypeDefinitions([]), new Conditions([]));
    }

    /**
     * Turn the store a caller passed into the store object the repository expects.
     *
     * A StoreInterface is returned as it is. A store ID becomes a Store carrying that ID, which is all
     * the repository sends.
     *
     * @param  StoreInterface|string $store The store or its ID, for example '01HV...'
     * @return StoreInterface        The store to pass to the repository
     */
    private function resolveStore(StoreInterface | string $store): StoreInterface
    {
        return is_string($store)
            ? new Store($store, $store, new DateTimeImmutable, new DateTimeImmutable)
            : $store;
    }

    /**
     * Build the statistics result, with every map sorted by key as a string.
     *
     * The keys are array-key rather than string because PHP stores a type named only with digits,
     * such as '10', as an int key; sorting as strings keeps the order the same for every name.
     *
     * @param int                   $total     The number of tuples counted
     * @param array<array-key, int> $types     Counts by object type, for example ['document' => 3]
     * @param array<array-key, int> $relations Counts by object type and relation, for example ['document#reader' => 2]
     * @param array<array-key, int> $users     Counts by user type, for example ['user' => 3]
     * @param bool                  $complete  Whether the whole store was counted
     * @return array{
     *     total_tuples: int,
     *     types: array<array-key, int>,
     *     relations: array<array-key, int>,
     *     users: array<array-key, int>,
     *     complete: bool,
     * }
     */
    private function statistics(int $total, array $types, array $relations, array $users, bool $complete): array
    {
        ksort($types, SORT_STRING);
        ksort($relations, SORT_STRING);
        ksort($users, SORT_STRING);

        return [
            'total_tuples' => $total,
            'types' => $types,
            'relations' => $relations,
            'users' => $users,
            'complete' => $complete,
        ];
    }

    /**
     * Find the type of an object or user identifier.
     *
     * The type is the text before the first ':', so 'organization:acme#member' is 'organization' and
     * 'user:*' is 'user'. An identifier without a ':' is its own type.
     *
     * @param  string $identifier The object or user, for example 'document:budget-2024'
     * @return string The type, for example 'document'
     */
    private function typeOf(string $identifier): string
    {
        return explode(':', $identifier, 2)[0];
    }
}
