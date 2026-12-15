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
 * `write()`, `delete()`, `deleteBatch()`, `exists()`, and `getStatistics()` were never
 * implemented. They return a Failure with ClientError::NotImplemented, send nothing, and
 * will be removed in 2.0.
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
     * Delete a single relationship tuple. Never implemented.
     *
     * This method deletes nothing and sends nothing to the server. It always
     * returns a Failure holding a ClientException with ClientError::NotImplemented.
     * Call `Client::writeTuples()` with the tuple in `deletes` instead.
     *
     * @param  StoreInterface|string             $store         The store containing the tuple
     * @param  string                            $user          The user identifier
     * @param  string                            $relation      The relationship type
     * @param  string                            $object        The object identifier
     * @param  bool                              $confirmExists Ignored
     * @return FailureInterface|SuccessInterface Always a Failure with ClientError::NotImplemented
     *
     * @deprecated 1.7.0 Never implemented; removed in 2.0. Use Client::writeTuples() instead.
     */
    public function delete(
        StoreInterface | string $store,
        string $user,
        string $relation,
        string $object,
        bool $confirmExists = false,
    ): FailureInterface | SuccessInterface;

    /**
     * Delete multiple relationship tuples in a batch operation. Never implemented.
     *
     * This method deletes nothing and sends nothing to the server, whatever the
     * tuples. It always returns a Failure holding a ClientException with
     * ClientError::NotImplemented. Call `Client::writeTuples()` with the tuples
     * in `deletes` instead.
     *
     * @param  StoreInterface|string             $store         The store containing the tuples
     * @param  TupleKeysInterface                $tupleKeys     The tuples to delete
     * @param  bool                              $transactional Ignored
     * @param  bool                              $confirmExists Ignored
     * @return FailureInterface|SuccessInterface Always a Failure with ClientError::NotImplemented
     *
     * @deprecated 1.7.0 Never implemented; removed in 2.0. Use Client::writeTuples() instead.
     */
    public function deleteBatch(
        StoreInterface | string $store,
        TupleKeysInterface $tupleKeys,
        bool $transactional = true,
        bool $confirmExists = false,
    ): FailureInterface | SuccessInterface;

    /**
     * Check if a specific tuple exists in the store. Never implemented.
     *
     * This method checks nothing and sends nothing to the server. It always
     * returns a Failure holding a ClientException with ClientError::NotImplemented.
     * Call `Client::readTuples()` with the tuple as the filter instead.
     *
     * @param  StoreInterface|string             $store    The store to check
     * @param  string                            $user     The user identifier
     * @param  string                            $relation The relationship type
     * @param  string                            $object   The object identifier
     * @return FailureInterface|SuccessInterface Always a Failure with ClientError::NotImplemented
     *
     * @deprecated 1.7.0 Never implemented; removed in 2.0. Use Client::readTuples() instead.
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
     * Write a single relationship tuple. Never implemented.
     *
     * This method writes nothing and sends nothing to the server. It always
     * returns a Failure holding a ClientException with ClientError::NotImplemented.
     * Call `Client::writeTuples()` with the tuple in `writes` instead.
     *
     * @param  StoreInterface|string             $store    The store where the tuple would be written
     * @param  string                            $user     The user identifier (for example 'user:anne')
     * @param  string                            $relation The relationship type (for example 'reader', 'writer')
     * @param  string                            $object   The object identifier (for example 'document:budget-2024')
     * @return FailureInterface|SuccessInterface Always a Failure with ClientError::NotImplemented
     *
     * @deprecated 1.7.0 Never implemented; removed in 2.0. Use Client::writeTuples() instead.
     */
    public function write(
        StoreInterface | string $store,
        string $user,
        string $relation,
        string $object,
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
