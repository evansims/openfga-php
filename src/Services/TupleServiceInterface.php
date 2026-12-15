<?php

declare(strict_types=1);

namespace OpenFGA\Services;

use DateTimeImmutable;
use OpenFGA\Models\{AuthorizationModelInterface, StoreInterface, TupleKeyInterface};
use OpenFGA\Models\Collections\{TupleKeysInterface};
use OpenFGA\Models\Enums\Consistency;
use OpenFGA\Results\{FailureInterface, SuccessInterface};

/**
 * Service interface for managing OpenFGA relationship tuples.
 *
 * This service provides business-focused operations for working with relationship
 * tuples, which represent the core relationships in your authorization model.
 * Tuples define who has what relationship to which objects, forming the foundation
 * of your permission system.
 *
 * ## Core Operations
 *
 * The service supports tuple management with enhanced functionality:
 * - Write and delete tuples in batches with duplicate filtering
 * - Read tuples with flexible filtering and pagination
 * - Track tuple changes over time for auditing
 *
 * `getStatistics()` was never implemented. It returns a Failure with ClientError::NotImplemented,
 * sends nothing, and will be removed in 2.0.
 *
 * ## Batch Operations
 *
 * For high-throughput scenarios, the service provides:
 * - Batch writes for multiple tuples in a single operation
 * - Transaction support for atomicity guarantees
 * - Automatic chunking to respect API limits
 * - Duplicate filtering to optimize performance
 *
 * ## Usage Example
 *
 * ```php
 * $tupleService = new TupleService($tupleRepository);
 *
 * // Read tuples with filters
 * $tuples = $tupleService->read(
 *     $store,
 *     user: 'user:anne',
 *     relation: 'reader'
 * )->unwrap();
 *
 * // Write multiple tuples
 * $batch = $tupleService->writeBatch($store, $tupleKeys)->unwrap();
 * ```
 *
 * @see TupleRepositoryInterface Underlying repository for data access
 * @see TupleInterface Individual tuple representation
 */
interface TupleServiceInterface
{
    /**
     * Delete a single relationship tuple.
     *
     * Revoke one relationship, such as removing anne as a reader of a document. The tuple is
     * deleted in a transactional write against the model you pass. Without `$confirmExists`
     * this costs one request, and the server fails the call when the tuple does not exist.
     *
     * With `$confirmExists`, the service first checks the tuple with `exists()`, one more read,
     * and returns a ClientError::Validation failure without deleting anything when it is missing.
     * The check is not atomic with the delete: another writer can still remove the tuple between
     * the two requests, and the delete then fails as it would without the check.
     *
     * A call without a model, or with a blank user, relation or object, fails with
     * ClientError::Validation and sends nothing.
     *
     * ```php
     * $result = $tupleService->delete(
     *     store: $storeId,
     *     user: 'user:anne',
     *     relation: 'reader',
     *     object: 'document:budget-2024',
     *     confirmExists: true,
     *     model: $modelId,
     * );
     * ```
     *
     * @param  StoreInterface|string                   $store         The store, or its ID
     * @param  string                                  $user          The user identifier (for example 'user:anne')
     * @param  string                                  $relation      The relation (for example 'reader')
     * @param  string                                  $object        The object (for example 'document:budget-2024')
     * @param  bool                                    $confirmExists Read the tuple first and fail if it is missing
     * @param  AuthorizationModelInterface|string|null $model         The authorization model, or its ID; required
     * @return FailureInterface|SuccessInterface       Success with the WriteTuplesResponse, or Failure
     *
     * @see https://openfga.dev/docs/api#/Relationship%20Tuples/Write
     */
    public function delete(
        StoreInterface | string $store,
        string $user,
        string $relation,
        string $object,
        bool $confirmExists = false,
        AuthorizationModelInterface | string | null $model = null,
    ): FailureInterface | SuccessInterface;

    /**
     * Delete multiple relationship tuples in a batch operation.
     *
     * Revoke many relationships at once, such as every share of a document being archived. The
     * whole collection goes to the repository's delete, which removes duplicates and, when
     * `$transactional` is false, splits the tuples into chunks. A transactional batch holds at
     * most 100 tuples; a larger one fails with ClientError::Validation and sends nothing.
     *
     * With `$confirmExists`, the service checks each tuple in order with `exists()`, one read
     * per tuple, and stops at the first one that is missing or whose read fails: nothing is
     * deleted and the Failure names that tuple. The checks are not atomic with the delete, so
     * another writer can still remove a tuple between the checks and the delete.
     *
     * A call without a model fails with ClientError::Validation and sends nothing.
     *
     * @param  StoreInterface|string                   $store         The store, or its ID
     * @param  TupleKeysInterface                      $tupleKeys     The tuples to delete
     * @param  bool                                    $transactional Delete all or none (default: true)
     * @param  bool                                    $confirmExists Read each tuple first; fail if one is missing
     * @param  AuthorizationModelInterface|string|null $model         The authorization model, or its ID; required
     * @return FailureInterface|SuccessInterface       Success with the WriteTuplesResponse, or Failure
     *
     * @see https://openfga.dev/docs/api#/Relationship%20Tuples/Write
     */
    public function deleteBatch(
        StoreInterface | string $store,
        TupleKeysInterface $tupleKeys,
        bool $transactional = true,
        bool $confirmExists = false,
        AuthorizationModelInterface | string | null $model = null,
    ): FailureInterface | SuccessInterface;

    /**
     * Check whether a specific tuple exists in the store.
     *
     * Find out whether a relationship was written directly, such as whether anne was made a
     * reader of a document. This reads stored tuples; it does not evaluate the model, so a
     * relationship that only follows from other tuples is not found. Use a check for that.
     *
     * The answer costs one read with the tuple as the filter and a page size of 1. The match is
     * exact: a userset such as 'organization:acme#member' or a wildcard such as 'user:*' matches
     * only a tuple written with that same user. The answer is true only when the server returns a tuple whose
     * user, relation and object equal the ones you pass, so an object without an ID such as 'document:' is false.
     * A blank user, relation or object fails with ClientError::Validation and sends nothing.
     *
     * ```php
     * $isReader = $tupleService
     *     ->exists($storeId, 'user:anne', 'reader', 'document:budget-2024')
     *     ->unwrap();
     * ```
     *
     * @param  StoreInterface|string             $store    The store to check, or its ID
     * @param  string                            $user     The user identifier (for example 'user:anne')
     * @param  string                            $relation The relation (for example 'reader')
     * @param  string                            $object   The object identifier (for example 'document:budget-2024')
     * @return FailureInterface|SuccessInterface Success with true when the tuple exists and false when it does not,
     *                                           or Failure with error details
     *
     * @see https://openfga.dev/docs/api#/Relationship%20Tuples/Read
     */
    public function exists(
        StoreInterface | string $store,
        string $user,
        string $relation,
        string $object,
    ): FailureInterface | SuccessInterface;

    /**
     * Get statistics about tuples in the store. Never implemented.
     *
     * This method reads nothing and sends nothing to the server. It always
     * returns a Failure holding a ClientException with ClientError::NotImplemented.
     * The SDK has no replacement.
     *
     * @param  StoreInterface|string             $store The store to analyze
     * @return FailureInterface|SuccessInterface Always a Failure with ClientError::NotImplemented
     *
     * @deprecated 1.7.0 Never implemented; removed in 2.0.
     */
    public function getStatistics(
        StoreInterface | string $store,
    ): FailureInterface | SuccessInterface;

    /**
     * List changes to tuples over time for auditing purposes.
     *
     * Retrieves a chronological log of tuple changes (writes and deletes)
     * within the specified time range, useful for compliance and debugging.
     *
     * @param  StoreInterface|string             $store             The store to list changes from
     * @param  string|null                       $type              Filter by object type (optional)
     * @param  DateTimeImmutable|null            $startTime         Start time for changes (optional)
     * @param  string|null                       $continuationToken Token for pagination (optional)
     * @param  int|null                          $pageSize          Maximum number of changes to retrieve (default: 100)
     * @return FailureInterface|SuccessInterface Success with changes collection, or Failure with error details
     */
    public function listChanges(
        StoreInterface | string $store,
        ?string $type = null,
        ?DateTimeImmutable $startTime = null,
        ?string $continuationToken = null,
        ?int $pageSize = null,
    ): FailureInterface | SuccessInterface;

    /**
     * Read relationship tuples with optional filtering.
     *
     * Retrieves tuples matching the specified criteria, with automatic pagination
     * handling for large result sets.
     *
     * @param  StoreInterface|string             $store             The store to read from
     * @param  TupleKeyInterface|null            $tupleKey          The tuple key to filter by (optional)
     * @param  string|null                       $continuationToken Token for pagination (optional)
     * @param  int|null                          $pageSize          Maximum number of tuples to retrieve (null for all)
     * @param  Consistency|null                  $consistency       Read consistency level (optional)
     * @return FailureInterface|SuccessInterface Success with tuples collection, or Failure with error details
     */
    public function read(
        StoreInterface | string $store,
        ?TupleKeyInterface $tupleKey = null,
        ?string $continuationToken = null,
        ?int $pageSize = null,
        ?Consistency $consistency = null,
    ): FailureInterface | SuccessInterface;

    /**
     * Write a single relationship tuple.
     *
     * Grant one relationship, such as making anne a reader of a document. The tuple is written
     * in one transactional request against the model you pass, and the server validates it
     * against that model.
     *
     * A call without a model, or with a blank user, relation or object, fails with
     * ClientError::Validation and sends nothing.
     *
     * ```php
     * $tupleService
     *     ->write($storeId, 'user:anne', 'reader', 'document:budget-2024', model: $modelId)
     *     ->unwrap();
     * ```
     *
     * @param  StoreInterface|string                   $store    The store to write to, or its ID
     * @param  string                                  $user     The user identifier (for example 'user:anne')
     * @param  string                                  $relation The relation (for example 'reader', 'writer')
     * @param  string                                  $object   The object (for example 'document:budget-2024')
     * @param  AuthorizationModelInterface|string|null $model    The authorization model, or its ID; required
     * @return FailureInterface|SuccessInterface       Success with the WriteTuplesResponse, or Failure
     *
     * @see https://openfga.dev/docs/api#/Relationship%20Tuples/Write
     */
    public function write(
        StoreInterface | string $store,
        string $user,
        string $relation,
        string $object,
        AuthorizationModelInterface | string | null $model = null,
    ): FailureInterface | SuccessInterface;

    /**
     * Write multiple relationship tuples in a batch operation.
     *
     * Efficiently writes multiple tuples, with automatic chunking to respect
     * API limits and optional duplicate filtering for performance optimization.
     *
     * @param  StoreInterface|string              $store               The store where tuples will be written
     * @param  AuthorizationModelInterface|string $model               The authorization model to use
     * @param  TupleKeysInterface|null            $writes              The tuples to write (optional)
     * @param  TupleKeysInterface|null            $deletes             The tuples to delete (optional)
     * @param  bool                               $transactional       Whether to use transactional writes (default: true)
     * @param  int                                $maxParallelRequests Maximum parallel requests (default: 1)
     * @param  int                                $maxTuplesPerChunk   Maximum tuples per chunk (default: 100)
     * @param  int                                $maxRetries          Maximum retries (default: 0)
     * @param  float                              $retryDelaySeconds   Retry delay in seconds (default: 1.0)
     * @param  bool                               $stopOnFirstError    Whether to stop on first error (default: false)
     * @return FailureInterface|SuccessInterface  Success if all written, or Failure with error details
     */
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
    ): FailureInterface | SuccessInterface;
}
