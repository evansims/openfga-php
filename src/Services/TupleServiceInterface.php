<?php

declare(strict_types=1);

namespace OpenFGA\Services;

use DateTimeImmutable;
use OpenFGA\Models\{AuthorizationModelInterface, StoreInterface, TupleKeyInterface};
use OpenFGA\Models\Collections\{TupleKeysInterface};
use OpenFGA\Models\Enums\{Consistency, OnDuplicateWrites, OnMissingDeletes};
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
 * - Check whether a specific tuple exists
 * - Read tuples with flexible filtering and pagination
 * - Count a store's tuples by object type, relation and user type
 * - Track tuple changes over time for auditing
 *
 * ## Batch Operations
 *
 * For high-throughput scenarios, the service provides:
 * - Transactional writes of at most 100 tuples, applied all or none
 * - Non-transactional writes of any size, split into chunks of at most 100 tuples
 * - Duplicate filtering, so a tuple given twice is sent once
 *
 * ## Usage Example
 *
 * ```php
 * $tupleService = new TupleService($tupleRepository);
 *
 * // Read the tuples that make anne a reader
 * $tuples = $tupleService->read(
 *     $store,
 *     tupleKey: new TupleKey('user:anne', 'reader', 'document:'),
 * )->unwrap()->getTuples();
 *
 * // Write multiple tuples
 * $batch = $tupleService->writeBatch($store, $modelId, writes: $tupleKeys)->unwrap();
 *
 * // Check one tuple, then count the store
 * $isReader = $tupleService->exists($store, 'user:anne', 'reader', 'document:budget-2024')->unwrap();
 * $statistics = $tupleService->getStatistics($store)->unwrap();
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
     * deleted in a transactional write against the model you pass, or against the store's latest
     * model when you pass none. Without `$confirmExists` this costs one request, and the server
     * fails the call when the tuple does not exist.
     *
     * With `$confirmExists`, the service first checks the tuple with `exists()`, one more read,
     * and returns a ClientError::Validation failure without deleting anything when it is missing.
     * The check is not atomic with the delete: another writer can still remove the tuple between
     * the two requests, and the delete then fails as it would without the check.
     *
     * With `$onMissingDeletes` set to OnMissingDeletes::IGNORE, the server skips a tuple that does
     * not exist instead of failing, so the delete is safe to repeat. `$confirmExists` still reads
     * first and fails when the tuple is missing, so leave it off when you ignore missing tuples.
     *
     * An empty model ID, or an empty user, relation or object, fails with ClientError::Validation
     * and sends nothing.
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
     * @param  StoreInterface|string                   $store            The store, or its ID
     * @param  string                                  $user             The user identifier (for example 'user:anne')
     * @param  string                                  $relation         The relation (for example 'reader')
     * @param  string                                  $object           The object (for example 'document:budget-2024')
     * @param  bool                                    $confirmExists    Read the tuple first and fail if it is missing
     * @param  AuthorizationModelInterface|string|null $model            The authorization model, or its ID; null for
     *                                                                   the store's latest model
     * @param  OnMissingDeletes|null                   $onMissingDeletes How the server treats the tuple when it does
     *                                                                   not exist; null or Error fails, Ignore skips it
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
        ?OnMissingDeletes $onMissingDeletes = null,
    ): FailureInterface | SuccessInterface;

    /**
     * Delete multiple relationship tuples in a batch operation.
     *
     * Revoke many relationships at once, such as every share of a document being archived. The
     * whole collection goes to the repository's delete, which removes duplicates and, when
     * `$transactional` is false, splits the tuples into chunks. A transactional batch holds at
     * most 100 tuples; a larger one fails with ClientError::Validation and sends nothing.
     *
     * With `$transactional` false, a Success can hold chunks that failed: the call succeeds when
     * the server confirmed at least one chunk, and fails with the first error only when no chunk
     * was confirmed or a chunk failed authentication. Check `isCompleteSuccess()` on the response,
     * and read `getErrors()` for the chunks that failed.
     *
     * An empty collection is a Success with no operations and sends nothing; `isCompleteSuccess()`
     * is false for it, because it has no chunks.
     *
     * With `$confirmExists`, the service checks each tuple in order with `exists()`, one read
     * per tuple, and stops at the first one that is missing or whose read fails, deleting nothing.
     * For a missing tuple the Failure is a ClientError::Validation that names that tuple; a read
     * that fails returns the repository's failure unchanged. The checks are not atomic with the
     * delete, so another writer can still remove a tuple between the checks and the delete.
     *
     * An empty user, relation or object is checked only with `$confirmExists`, where it fails with
     * ClientError::Validation before anything is deleted; without it, the tuple goes to the server
     * as it is.
     *
     * With `$onMissingDeletes` set to OnMissingDeletes::IGNORE, the server skips tuples that do not
     * exist instead of failing, so the batch is safe to repeat. `$confirmExists` still reads first
     * and fails at the first missing tuple, so leave it off when you ignore missing tuples.
     *
     * Without a model, the server uses the store's latest model. An empty model ID fails with
     * ClientError::Validation and sends nothing.
     *
     * @param  StoreInterface|string                   $store            The store, or its ID
     * @param  TupleKeysInterface                      $tupleKeys        The tuples to delete
     * @param  bool                                    $transactional    Delete all or none (default: true)
     * @param  bool                                    $confirmExists    Read each tuple first; fail if one is missing
     * @param  AuthorizationModelInterface|string|null $model            The authorization model, or its ID; null for
     *                                                                   the store's latest model
     * @param  OnMissingDeletes|null                   $onMissingDeletes How the server treats a tuple that does not
     *                                                                   exist; null or Error fails, Ignore skips it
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
        ?OnMissingDeletes $onMissingDeletes = null,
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
     * An empty user, relation or object fails with ClientError::Validation and sends nothing.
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
     * Count the tuples in a store by object type, relation and user type.
     *
     * See what a store holds at a glance, such as how many documents have readers or how many
     * grants go to organization members rather than to individual users. The service reads
     * every tuple in the store with an empty filter, 100 tuples a page, so the call costs one
     * request per 100 tuples. Pass `$maxItems` to stop after that many tuples; each page then
     * asks only for what the cap leaves.
     *
     * Each tuple is counted once in each map: under its object type in `types`, under
     * `<object type>#<relation>` in `relations` and under its user type in `users`. A type is the
     * text before the first ':', so 'organization:acme#member' counts as 'organization' and
     * 'user:*' as 'user'; an identifier without a ':' is its own type. Every map is sorted by key,
     * compared as strings, and is an `array<array-key, int>` because PHP turns a type named only
     * with digits, such as '10', into an int key.
     *
     * `complete` is true when every tuple up to the end of the last page was counted, so the counts
     * cover the whole store. It is false when `$maxItems` stopped the scan first, even if no tuples
     * were left, and when `$maxItems` is below 1, which reads nothing and returns zero counts.
     *
     * An empty store ID fails with ClientError::Validation and sends nothing, whatever `$maxItems` is.
     * A page that fails fails the whole call, and the counts so far are discarded. A capped scan
     * counts the first `$maxItems` tuples in the order the server returns them. The scan is not a
     * snapshot: tuples written or deleted while it runs may or may not be counted.
     *
     * A server that repeats a continuation token, or returns 100 pages in a row that carry a token but no
     * tuples, fails the call with NetworkError::Unexpected.
     *
     * ```php
     * $statistics = $tupleService->getStatistics($storeId)->unwrap();
     *
     * // [
     * //     'total_tuples' => 4,
     * //     'types' => ['document' => 3, 'folder' => 1],
     * //     'relations' => ['document#owner' => 1, 'document#reader' => 2, 'folder#reader' => 1],
     * //     'users' => ['organization' => 1, 'user' => 3],
     * //     'complete' => true,
     * // ]
     * ```
     *
     * @param  StoreInterface|string             $store    The store to count, or its ID
     * @param  int|null                          $maxItems The most tuples to read (for example 1000), or null for all
     * @return FailureInterface|SuccessInterface Success with the statistics array shown above, or Failure
     *
     * @see https://openfga.dev/docs/api#/Relationship%20Tuples/Read
     */
    public function getStatistics(
        StoreInterface | string $store,
        ?int $maxItems = null,
    ): FailureInterface | SuccessInterface;

    /**
     * List changes to tuples over time for auditing purposes.
     *
     * Follow who gained and lost access, for compliance or debugging. Each call returns one page of
     * writes and deletes, oldest first. To get the next page, call it again with the continuation
     * token of the response, until a page holds no changes.
     *
     * A page size below 1 asks for 1, one above 100 asks for 100, and null leaves it to the server,
     * which returns 50 by default.
     *
     * @param  StoreInterface|string             $store             The store to list changes from
     * @param  string|null                       $type              Filter by object type (for example 'document')
     * @param  DateTimeImmutable|null            $startTime         Only include changes at or after this time
     * @param  string|null                       $continuationToken Token from the previous page, or null for the first
     * @param  int|null                          $pageSize          Maximum number of changes per page, from 1 to 100
     * @return FailureInterface|SuccessInterface Success with the ListTupleChangesResponse, or Failure with error details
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
     * See which relationships are stored, such as everyone who was made a reader of a document. Each
     * call returns one page. To get the next one, call it again with the continuation token of the
     * response, until that token is null or empty.
     *
     * A page size below 1 asks for 1, one above 100 asks for 100, and null leaves it to the server,
     * which returns 50 by default.
     *
     * @param  StoreInterface|string             $store             The store to read from
     * @param  TupleKeyInterface|null            $tupleKey          The tuple key to filter by (optional)
     * @param  string|null                       $continuationToken Token from the previous page, or null for the first
     * @param  int|null                          $pageSize          Maximum number of tuples per page, from 1 to 100
     * @param  Consistency|null                  $consistency       Read consistency level (optional)
     * @return FailureInterface|SuccessInterface Success with the ReadTuplesResponse, or Failure with error details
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
     * against that model, or against the store's latest model when you pass none. The server
     * fails the call when the tuple already exists. With `$onDuplicateWrites` as
     * OnDuplicateWrites::IGNORE, it skips a tuple already stored with the same condition; one
     * stored with a different condition still fails.
     *
     * An empty model ID, or an empty user, relation or object, fails with ClientError::Validation
     * and sends nothing.
     *
     * ```php
     * $tupleService
     *     ->write($storeId, 'user:anne', 'reader', 'document:budget-2024', model: $modelId)
     *     ->unwrap();
     * ```
     *
     * @param  StoreInterface|string                   $store             The store to write to, or its ID
     * @param  string                                  $user              The user identifier (for example
     *                                                                    'user:anne')
     * @param  string                                  $relation          The relation (for example 'reader')
     * @param  string                                  $object            The object (for example
     *                                                                    'document:budget-2024')
     * @param  AuthorizationModelInterface|string|null $model             The authorization model, or its ID; null for
     *                                                                    the store's latest model
     * @param  OnDuplicateWrites|null                  $onDuplicateWrites How the server treats the tuple when it is
     *                                                                    already stored; null or Error fails, Ignore
     *                                                                    skips it only when its condition matches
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
        ?OnDuplicateWrites $onDuplicateWrites = null,
    ): FailureInterface | SuccessInterface;

    /**
     * Write multiple relationship tuples in a batch operation.
     *
     * Grant and revoke many relationships at once. A tuple given twice is sent once. A transactional
     * batch applies all of its writes and deletes or none, and holds at most 100 of them together; a
     * larger one fails with ClientError::Validation and sends nothing. With `$transactional` false,
     * the batch is split into chunks, and each chunk is applied or refused as a whole.
     *
     * With `$transactional` false, a Success can hold chunks that failed: the call succeeds when the
     * server confirmed at least one chunk. Check `isCompleteSuccess()` on the response, and read
     * `getErrors()` for the chunks that failed. `$maxParallelRequests`, `$maxTuplesPerChunk`,
     * `$maxRetries`, `$retryDelaySeconds` and `$stopOnFirstError` apply only to such a batch.
     *
     * Without a model, the server uses the store's latest model; an empty model
     * ID fails with ClientError::Validation and sends nothing.
     *
     * @param  StoreInterface|string                   $store               The store where tuples will be written
     * @param  AuthorizationModelInterface|string|null $model               The authorization model, or its ID; null
     *                                                                      for the store's latest model
     * @param  TupleKeysInterface|null                 $writes              The tuples to write (optional)
     * @param  TupleKeysInterface|null                 $deletes             The tuples to delete (optional)
     * @param  bool                                    $transactional       Whether to use transactional writes
     *                                                                      (default: true)
     * @param  int                                     $maxParallelRequests Chunks sent at once when the HTTP client
     *                                                                      also implements HTTPlug's HttpAsyncClient
     *                                                                      (Guzzle 7 with php-http/guzzle7-adapter,
     *                                                                      or Symfony's HttplugClient with
     *                                                                      guzzlehttp/promises); otherwise chunks
     *                                                                      are sent one after another, 1 to 20 (default: 1)
     * @param  int                                     $maxTuplesPerChunk   Maximum tuples per chunk, 1 to 100 (default: 100)
     * @param  int                                     $maxRetries          Chunk retries, 0 to 10 (default: 0)
     * @param  float                                   $retryDelaySeconds   Retry wait in seconds, up to 30 (default: 1.0)
     * @param  bool                                    $stopOnFirstError    Whether to stop on first error
     *                                                                      (default: false)
     * @param  OnDuplicateWrites|null                  $onDuplicateWrites   How the server treats a write of a tuple
     *                                                                      already stored; null or Error fails, Ignore
     *                                                                      skips it only when its condition matches
     * @param  OnMissingDeletes|null                   $onMissingDeletes    How the server treats a delete of a tuple
     *                                                                      that does not exist; null or Error fails,
     *                                                                      Ignore skips it
     * @return FailureInterface|SuccessInterface       Success with the WriteTuplesResponse, or Failure
     */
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
    ): FailureInterface | SuccessInterface;
}
