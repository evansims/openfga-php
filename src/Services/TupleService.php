<?php

declare(strict_types=1);

namespace OpenFGA\Services;

use DateTimeImmutable;
use InvalidArgumentException;
use OpenFGA\Exceptions\{ClientError, ClientThrowable};
use OpenFGA\{Language, Messages};
use OpenFGA\Models\{AuthorizationModel, Store, TupleKey, TupleKeyInterface};
use OpenFGA\Models\{AuthorizationModelInterface, StoreInterface};
use OpenFGA\Models\Collections\{Conditions, TypeDefinitions};
use OpenFGA\Models\Collections\{TupleKeys, TupleKeysInterface, Tuples};
use OpenFGA\Models\Enums\{Consistency, SchemaVersion};
use OpenFGA\Repositories\TupleRepositoryInterface;
use OpenFGA\Responses\{ReadTuplesResponseInterface, WriteTuplesResponse};
use OpenFGA\Results\{Failure, FailureInterface, Success, SuccessInterface};
use OpenFGA\Translation\Translator;
use Override;
use ReflectionException;
use Throwable;

use function is_string;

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
    ): FailureInterface | SuccessInterface {
        try {
            $this->assertTupleParts($user, $relation, $object);

            return $this->deleteBatch(
                store: $store,
                tupleKeys: new TupleKeys([new TupleKey($user, $relation, $object)]),
                transactional: true,
                confirmExists: $confirmExists,
                model: $model,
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
     * @deprecated 1.7.0 Never implemented; removed in 2.0.
     *
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     */
    #[Override]
    public function getStatistics(
        StoreInterface | string $store,
    ): FailureInterface | SuccessInterface {
        return $this->notImplemented('TupleService::getStatistics');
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
    ): FailureInterface | SuccessInterface {
        try {
            $this->assertTupleParts($user, $relation, $object);

            return $this->tupleRepository->write(
                store: $this->resolveStore($store),
                model: $this->resolveModel($model),
                tuples: new TupleKeys([new TupleKey($user, $relation, $object)]),
                transactional: true,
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
        AuthorizationModelInterface | string $model,
        ?TupleKeysInterface $writes = null,
        ?TupleKeysInterface $deletes = null,
        bool $transactional = true,
        int $maxParallelRequests = 1,
        int $maxTuplesPerChunk = 100,
        int $maxRetries = 0,
        float $retryDelaySeconds = 1.0,
        bool $stopOnFirstError = false,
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

            $modelObj = is_string($model)
                ? new AuthorizationModel($model, SchemaVersion::V1_1, new TypeDefinitions([]), new Conditions([]))
                : $model;

            // Use the repository to write the tuples
            return $this->tupleRepository->writeAndDelete(
                store: $this->resolveStore($store),
                model: $modelObj,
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
     * Build the failure that every method this service never implemented returns.
     *
     * The failure carries a ClientException of kind ClientError::NotImplemented whose message names
     * the method and, when there is one, the method to call instead. Nothing is sent to the server.
     *
     * @param string      $method      The method that was called, for example 'TupleService::write'
     * @param string|null $alternative The method to call instead, for example 'Client::writeTuples()', or null
     *
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return Failure A Failure holding a ClientError::NotImplemented exception
     */
    private function notImplemented(string $method, ?string $alternative = null): Failure
    {
        $message = null === $alternative
            ? Translator::trans(Messages::SERVICE_METHOD_NOT_IMPLEMENTED, ['method' => $method], $this->language)
            : Translator::trans(
                Messages::SERVICE_METHOD_NOT_IMPLEMENTED_USE,
                ['method' => $method, 'alternative' => $alternative],
                $this->language,
            );

        return new Failure(ClientError::NotImplemented->exception(context: [
            'message' => $message,
            'method' => $method,
        ]));
    }

    /**
     * Turn the model a caller passed into the model object the repository expects.
     *
     * An AuthorizationModelInterface is returned as it is. A model ID becomes an AuthorizationModel
     * carrying only that ID, which is all the repository sends. A missing model is rejected, so a
     * call without one fails before anything is sent.
     *
     * @param AuthorizationModelInterface|string|null $model The model or its ID, for example '01HV...'
     *
     * @throws ClientThrowable          A ClientError::Validation exception when the model is null or ''
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return AuthorizationModelInterface The model to pass to the repository
     */
    private function resolveModel(AuthorizationModelInterface | string | null $model): AuthorizationModelInterface
    {
        if ($model instanceof AuthorizationModelInterface) {
            return $model;
        }

        if (null === $model || '' === $model) {
            $message = Translator::trans(Messages::REQUEST_MODEL_ID_EMPTY, [], $this->language);

            throw ClientError::Validation->exception(context: ['message' => $message]);
        }

        return new AuthorizationModel($model, SchemaVersion::V1_1, new TypeDefinitions([]), new Conditions([]));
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
}
