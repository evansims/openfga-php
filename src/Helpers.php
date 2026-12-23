<?php

declare(strict_types=1);

namespace OpenFGA;

use const JSON_THROW_ON_ERROR;

use Closure;
use DateTimeImmutable;
use Generator;
use InvalidArgumentException;
use JsonException;
use OpenFGA\Context\{ClientResolver, Context};
use OpenFGA\Exceptions\{ClientError, ClientException, ClientThrowable, NetworkException};
use OpenFGA\Models\{
    AuthorizationModelInterface,
    BatchCheckItem,
    BatchCheckItemInterface,
    RelationshipConditionInterface,
    StoreInterface,
    TupleChangeInterface,
    TupleKey,
    TupleKeyInterface,
    UserObjectInterface,
    UserTypeFilter,
    UserTypeFilterInterface,
};
use OpenFGA\Models\Collections\{TupleKeys, TupleKeysInterface, UserTypeFilters, UserTypeFiltersInterface};
use OpenFGA\Models\Enums\{Consistency, OnDuplicateWrites, OnMissingDeletes};
use OpenFGA\Network\ContinuationTokens;
use OpenFGA\Responses\{WriteTuplesResponse, WriteTuplesResponseInterface};
use OpenFGA\Results\{Failure, FailureInterface, ResultInterface, Success, SuccessInterface};
use OpenFGA\{Translation\Translator};
use ReflectionException;
use Throwable;

use function array_slice;
use function count;
use function is_string;
use function max;
use function min;

// ==============================================================================
// Models Helpers
// ==============================================================================

/**
 * Helper for creating a TupleKey representing a relationship between a user and object.
 *
 * TupleKeys are fundamental to OpenFGA, representing specific relationships between
 * users and objects. This helper provides a convenient way to create these relationships
 * with optional conditional logic.
 *
 * To make the relationship conditional, pass a `RelationshipCondition` naming a condition of the
 * authorization model, with any context to store with the tuple:
 * `tuple('user:anne', 'viewer', 'document:1', new RelationshipCondition('in_region', ['allowed' => ['us']]))`.
 *
 * @param string                              $user      The user identifier (for example, 'user:alice',
 *                                                       'team:administrator')
 * @param string                              $relation  The relationship type (for example, 'viewer', 'owner',
 *                                                       'member')
 * @param string                              $object    The object identifier (for example, 'document:1',
 *                                                       'folder:shared')
 * @param RelationshipConditionInterface|null $condition Optional condition the relationship is written with,
 *                                                       for example `new RelationshipCondition('in_region')`
 *
 * @throws ClientException          If the user or object identifier format is invalid
 * @throws InvalidArgumentException If translation parameters are invalid
 * @throws ReflectionException      If exception location capture fails
 *
 * @return TupleKeyInterface The created tuple key
 *
 * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
 */
function tuple(
    string $user,
    string $relation,
    string $object,
    ?RelationshipConditionInterface $condition = null,
): TupleKeyInterface {
    return new TupleKey($user, $relation, $object, $condition);
}

/**
 * Helper for creating a TupleKeys collection from multiple TupleKey objects.
 *
 * This helper simplifies the creation of TupleKeys collections for batch operations
 * like writing multiple relationships or providing contextual tuples for authorization
 * checks.
 *
 * @param TupleKey ...$tuples Variable number of TupleKey objects to include in the collection
 *
 * @throws InvalidArgumentException If tuple validation fails
 * @throws ReflectionException      If exception location capture fails
 * @throws ClientThrowable          If collection creation fails
 *
 * @return TupleKeysInterface The created collection of tuple keys
 *
 * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
 */
function tuples(TupleKey ...$tuples): TupleKeysInterface
{
    return new TupleKeys($tuples);
}

/**
 * Helper for creating a BatchCheckItem for batch authorization checks.
 *
 * This helper simplifies the creation of BatchCheckItem instances for use with
 * the batchCheck API endpoint. It provides a convenient way to create individual
 * check items with optional context and contextual tuples. When no correlation ID
 * is provided, one is generated from the whole check (the tuple key, contextual
 * tuples, and context), so identical checks share an ID.
 *
 * You can pass either a TupleKey object or individual user, relation, and object parameters:
 *
 * @param ?string                         $correlation      Optional unique identifier for this check (max 36 chars,
 *                                                          alphanumeric + hyphens)
 * @param ?TupleKeyInterface              $tuple            Optional pre-built tuple key to check
 * @param ?string                         $user             Optional user identifier (required if $tuple not provided)
 * @param ?string                         $relation         Optional relation (required if $tuple not provided)
 * @param ?string                         $object           Optional object identifier (required if $tuple not provided)
 * @param ?RelationshipConditionInterface $condition        Not sent: a check takes no condition on the checked
 *                                                          tuple, so put the values a condition needs in `$context`
 * @param ?TupleKeysInterface             $contextualTuples Optional contextual tuples for this check
 * @param ?object                         $context          Optional context object for this check
 *
 * @throws ClientThrowable          If the correlation ID is invalid
 * @throws InvalidArgumentException If neither tuple nor user/relation/object parameters are provided
 * @throws JsonException            If the context cannot be encoded as JSON
 * @throws ReflectionException      If exception location capture fails
 *
 * @return BatchCheckItemInterface The created batch check item
 *
 * @example Using with a TupleKey object
 * check('correlation-id', $tuple, contextualTuples: $contextualTuples, context: $context)
 * @example Using with individual parameters
 * check('correlation-id', user: 'user:anne', relation: 'viewer', object: 'document:budget')
 * @example Using with auto-generated correlation
 * check(user: 'user:anne', relation: 'viewer', object: 'document:budget')
 *
 * @see https://openfga.dev/docs/getting-started/perform-check#02-calling-check-api Checking permissions
 */
function check(
    ?string $correlation = null,
    ?TupleKeyInterface $tuple = null,
    ?string $user = null,
    ?string $relation = null,
    ?string $object = null,
    ?RelationshipConditionInterface $condition = null,
    ?TupleKeysInterface $contextualTuples = null,
    ?object $context = null,
): BatchCheckItemInterface {
    // Determine the tuple to use
    if ($tuple instanceof TupleKeyInterface) {
        $tupleKey = $tuple;
    } else {
        // Build TupleKey from individual parameters
        if (null === $user || null === $relation || null === $object) {
            throw new InvalidArgumentException('Either $tuple must be provided, or all of $user, $relation, and $object must be provided');
        }

        $tupleKey = new TupleKey($user, $relation, $object, $condition);
    }

    // Auto-generate correlation ID if not provided
    if (null === $correlation) {
        $basis = $tupleKey->getUser() . ':' . $tupleKey->getRelation() . ':' . $tupleKey->getObject();

        if (null !== $contextualTuples || null !== $context) {
            $basis .= ':' . json_encode(
                ['contextual_tuples' => $contextualTuples?->jsonSerialize(), 'context' => $context],
                JSON_THROW_ON_ERROR,
            );
        }

        $correlation = substr(hash('sha256', $basis), 0, 36);
    }

    return new BatchCheckItem($tupleKey, $correlation, $contextualTuples, $context);
}

/**
 * Helper for performing batch tuple write operations using a client.
 *
 * This helper provides a convenient way to perform large-scale tuple operations
 * that automatically handle chunking and provide detailed results about the
 * success or failure of each chunk. It's designed to work with the non-transaction
 * mode similar to the OpenFGA Go SDK.
 *
 * A chunk is sent again only when the server answers 409, 429, or 5xx, up to
 * `maxRetries` times (at most 10). The first retry waits `retryDelaySeconds`
 * and each later one twice as long, unless the answer carries a readable
 * `Retry-After`, whose wait replaces it. No wait is longer than 30 seconds. A
 * chunk is never sent again after a connection failure, because the server may
 * already have applied it.
 *
 * `maxParallelRequests` sends up to that many chunks at once only when the
 * PSR-18 client also implements HTTPlug's `HttpAsyncClient`, such as Guzzle 7
 * with `php-http/guzzle7-adapter`, or Symfony's `HttplugClient` with
 * `guzzlehttp/promises`. With any other client, chunks are sent one after
 * another. Results are reported in chunk order either way.
 *
 * Parameters can be omitted when using the context() helper, which provides
 * ambient values for client, store, and model.
 * Without a model here or in the context, the server uses the store's latest model.
 *
 * @param ?ClientInterface                        $client              The OpenFGA client (optional if in context)
 * @param StoreInterface|string|null              $store               The store to operate on (optional if in context)
 * @param AuthorizationModelInterface|string|null $model               The authorization model to use (optional; null
 *                                                                     for the store's latest model)
 * @param TupleKeysInterface|null                 $writes              Collection of tuples to write
 * @param TupleKeysInterface|null                 $deletes             Collection of tuples to delete, identified by
 *                                                                     user, relation and object; a condition on them
 *                                                                     is not sent
 * @param int                                     $maxParallelRequests Chunks sent at once when the HTTP client can send
 *                                                                     asynchronously, 1 to 20 (default: 1)
 * @param int                                     $maxTuplesPerChunk   Maximum tuples per chunk, 1 to 100 (default: 100)
 * @param int                                     $maxRetries          Chunk retries, 0 to 10 (default: 0)
 * @param float                                   $retryDelaySeconds   Retry wait in seconds, up to 30 (default: 1.0)
 * @param bool                                    $stopOnFirstError    Stop processing remaining chunks on first error (default: false)
 * @param OnDuplicateWrites|null                  $onDuplicateWrites   How the server treats a write of a tuple
 *                                                                     already stored; null or Error fails, Ignore
 *                                                                     skips it only when its condition matches
 * @param OnMissingDeletes|null                   $onMissingDeletes    How the server treats a delete of a tuple that
 *                                                                     does not exist; null or Error fails, Ignore
 *                                                                     skips it
 *
 * @throws ClientException If the client or store is missing and not available in context
 * @throws Throwable       If the batch operation fails completely
 *
 * @return WriteTuplesResponseInterface The result of the batch operation
 *
 * @example Processing a large batch of tuple operations with explicit parameters
 * $writeTuples = tuples(
 *     tuple('user:anne', 'viewer', 'document:1'),
 *     tuple('user:bob', 'viewer', 'document:2'),
 *     // ... hundreds more tuples
 * );
 *
 * $result = writes($client, $store, $model, writes: $writeTuples);
 * echo "Success rate: " . ($result->getSuccessRate() * 100) . "%\n";
 * @example Using with context (no explicit client/store/model needed)
 * context(function() {
 *     $writeTuples = tuples(
 *         tuple('user:anne', 'viewer', 'document:1'),
 *         tuple('user:bob', 'viewer', 'document:2')
 *     );
 *     return writes(writes: $writeTuples);
 * }, client: $client, store: $store, model: $model);
 *
 * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
 */
function writes(
    ?ClientInterface $client = null,
    StoreInterface | string | null $store = null,
    AuthorizationModelInterface | string | null $model = null,
    ?TupleKeysInterface $writes = null,
    ?TupleKeysInterface $deletes = null,
    int $maxParallelRequests = 1,
    int $maxTuplesPerChunk = 100,
    int $maxRetries = 0,
    float $retryDelaySeconds = 1.0,
    bool $stopOnFirstError = false,
    ?OnDuplicateWrites $onDuplicateWrites = null,
    ?OnMissingDeletes $onMissingDeletes = null,
): WriteTuplesResponseInterface {
    // Fall back to context if parameters not provided
    $client = ClientResolver::resolve($client);
    $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
    $model ??= Context::getModel();

    /** @var WriteTuplesResponse */
    return $client->writeTuples(
        store: $store,
        model: $model,
        writes: $writes,
        deletes: $deletes,
        transactional: false,
        maxParallelRequests: $maxParallelRequests,
        maxTuplesPerChunk: $maxTuplesPerChunk,
        maxRetries: $maxRetries,
        retryDelaySeconds: $retryDelaySeconds,
        stopOnFirstError: $stopOnFirstError,
        onDuplicateWrites: $onDuplicateWrites,
        onMissingDeletes: $onMissingDeletes,
    )->unwrap();
}

/**
 * Create a store and return its ID.
 *
 * Convenience helper for creating a new OpenFGA store. Stores provide data isolation
 * and are the top-level container for authorization models and relationship tuples.
 *
 * Parameters can be omitted when using the context() helper, which provides
 * ambient values for client.
 *
 * @param string           $name   The name of the store to create
 * @param ?ClientInterface $client An OpenFGA client instance (optional if in context)
 *
 * @throws ClientException If required parameters are missing and not available in context
 * @throws Throwable       If the store creation fails
 *
 * @return string The unique ID of the created store
 *
 * @example Creating a store with explicit client
 * $storeId = store('my-app-store', $client);
 * @example Using with context (no explicit client needed)
 * context(function() {
 *     return store('my-app-store');
 * }, client: $client);
 *
 * @see https://openfga.dev/docs/getting-started/create-store Creating and managing stores
 */
function store(string $name, ?ClientInterface $client = null): string
{
    // Fall back to context if parameters not provided
    $client = ClientResolver::resolve($client);

    /** @var StoreInterface $response */
    $response = $client->createStore(name: $name)
        ->unwrap();

    return $response->getId();
}

/**
 * Define an authorization model using the OpenFGA DSL.
 *
 * Parameters can be omitted when using the context() helper, which provides
 * ambient values for client.
 *
 * DSL over 262,144 bytes, or with more than 100 nested parentheses on a line, is rejected.
 *
 * @param string           $dsl    The authorization model DSL
 * @param ?ClientInterface $client An OpenFGA client (optional if in context)
 *
 * @throws ClientException If required parameters are missing and not available in context
 * @throws Throwable       If the authorization model creation fails
 *
 * @return AuthorizationModelInterface The authorization model
 *
 * @example Creating DSL model with explicit client
 * $model = dsl($dslString, $client);
 * @example Using with context (no explicit client needed)
 * context(function() use ($dslString) {
 *     return dsl($dslString);
 * }, client: $client);
 *
 * @see https://openfga.dev/docs/configuration-language
 */
function dsl(string $dsl, ?ClientInterface $client = null): AuthorizationModelInterface
{
    // Fall back to context if parameters not provided
    $client = ClientResolver::resolve($client);

    /** @var AuthorizationModelInterface */
    return $client->dsl($dsl)
        ->unwrap();
}

// ==============================================================================
// Results Helpers
// ==============================================================================

/**
 * Helper for executing a Closure safely or unwrapping a Result.
 *
 * This helper provides a unified way to work with both closures and Result objects,
 * implementing the Result pattern used throughout the OpenFGA SDK. When passed a
 * closure, it safely executes it and wraps the result. When passed a Result, it
 * unwraps successful values or throws failures.
 *
 * @param Closure(): mixed|ResultInterface $context The closure to execute or Result to unwrap
 *
 * @throws Throwable if a `Failure` ResultInterface is passed and needs to be unwrapped
 *
 * @return mixed The result value or wrapped Result
 */
function result(ResultInterface | Closure $context): mixed
{
    if ($context instanceof Closure) {
        try {
            /** @var mixed $out */
            $out = $context();

            return $out instanceof ResultInterface ? $out : new Success($out);
        } catch (Throwable $t) {
            return new Failure($t);
        }
    }

    if ($context->failed()) {
        throw $context->err();
    }

    return $context->val();
}

/**
 * Helper for unwrapping a `Success` or returning a default value.
 *
 * @param ResultInterface             $result
 * @param callable(mixed): mixed|null $fn
 *
 * @throws Throwable If result is a failure and no fallback is provided
 */
function unwrap(ResultInterface $result, ?callable $fn = null): mixed
{
    return $result->unwrap($fn);
}

/**
 * Helper for executing a callback on a `Success`.
 *
 * @param ResultInterface            $result
 * @param callable(mixed): void|null $fn
 *
 * @throws Throwable Any exception thrown by the callback or result access
 */
function success(ResultInterface $result, ?callable $fn = null): bool
{
    if ($result->succeeded()) {
        if (null !== $fn) {
            $fn($result->val());
        }

        return true;
    }

    return false;
}

/**
 * Helper for executing a callback on a `Failure`.
 *
 * @param ResultInterface                $result
 * @param callable(Throwable): void|null $fn
 *
 * @throws Throwable Any exception thrown by the callback or result access
 */
function failure(ResultInterface $result, ?callable $fn = null): bool
{
    if ($result->failed()) {
        if (null !== $fn) {
            $fn($result->err());
        }

        return true;
    }

    return false;
}

/**
 * Helper for creating a `Success`.
 *
 * @param mixed $value
 */
function ok(mixed $value): SuccessInterface
{
    return new Success($value);
}

/**
 * Helper for creating a `Failure`.
 *
 * @param Throwable $error
 */
function err(Throwable $error): FailureInterface
{
    return new Failure($error);
}

// ==============================================================================
// Requests Helpers
// ==============================================================================

/**
 * Write relationship tuples in the simplest way possible.
 *
 * This helper provides the most straightforward way to write tuples to OpenFGA.
 * By default, it uses transactional mode (all-or-nothing). For bulk operations
 * with partial success handling, use the `writes()` helper instead.
 *
 * Parameters can be omitted when using the context() helper, which provides
 * ambient values for client, store, and model.
 * Without a model here or in the context, the server uses the store's latest model.
 *
 * @param TupleKeyInterface|TupleKeysInterface    $tuples            The tuple(s) to write
 * @param ?ClientInterface                        $client            The OpenFGA client (optional if in context)
 * @param StoreInterface|string|null              $store             The store to write to (optional if in context)
 * @param AuthorizationModelInterface|string|null $model             The authorization model to use (optional; null
 *                                                                   for the store's latest model)
 * @param bool                                    $transactional     Whether to use transactional mode (default: true)
 * @param OnDuplicateWrites|null                  $onDuplicateWrites How the server treats a tuple already stored;
 *                                                                   null or Error fails, Ignore skips it only when
 *                                                                   its condition matches
 *
 * @throws ClientException If the client or store is missing and not available in context
 * @throws Throwable       If the write operation fails, including any failed chunk of a non-transactional write
 *
 * @example Writing a single tuple with explicit parameters
 * write(tuple('user:anne', 'reader', 'document:budget'), $client, $store, $model);
 * @example Writing multiple tuples transactionally
 * write(tuples(
 *     tuple('user:anne', 'reader', 'document:budget'),
 *     tuple('user:anne', 'reader', 'document:forecast')
 * ), $client, $store, $model);
 * @example Using with context (no explicit client/store/model needed)
 * context(function() {
 *     write(tuple('user:bob', 'editor', 'document:proposal'));
 * }, client: $client, store: $store, model: $model);
 * @example Simple non-transactional write for resilience
 * write($tuples, $client, $store, $model, transactional: false);
 * @example Granting access again without failing when it is already stored with the same condition
 * write(tuple('user:anne', 'reader', 'document:budget'), onDuplicateWrites: OnDuplicateWrites::IGNORE);
 *
 * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
 */
function write(
    TupleKeyInterface | TupleKeysInterface $tuples,
    ?ClientInterface $client = null,
    StoreInterface | string | null $store = null,
    AuthorizationModelInterface | string | null $model = null,
    bool $transactional = true,
    ?OnDuplicateWrites $onDuplicateWrites = null,
): void {
    // Fall back to context if parameters not provided
    $client = ClientResolver::resolve($client);
    $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
    $model ??= Context::getModel();

    if ($tuples instanceof TupleKeyInterface) {
        $tuples = new TupleKeys([$tuples]);
    }

    $client->writeTuples(
        store: $store,
        model: $model,
        writes: $tuples,
        transactional: $transactional,
        onDuplicateWrites: $onDuplicateWrites,
    )->success(static function (mixed $response): void {
        if ($response instanceof WriteTuplesResponseInterface) {
            $response->throwOnFailure();
        }
    })->unwrap();
}

/**
 * Grant permissions between users and objects.
 *
 * This helper provides a more intuitive way to grant permissions by adding
 * relationship tuples to OpenFGA. It's functionally equivalent to `write()`
 * but uses clearer terminology for permission management scenarios.
 *
 * By default, it uses transactional mode (all-or-nothing). For bulk operations
 * with partial success handling, use the `writes()` helper instead.
 *
 * Parameters can be omitted when using the context() helper, which provides
 * ambient values for client, store, and model.
 * Without a model here or in the context, the server uses the store's latest model.
 *
 * @param TupleKeyInterface|TupleKeysInterface    $tuples            The permission(s) to grant
 * @param ?ClientInterface                        $client            The OpenFGA client (optional if in context)
 * @param StoreInterface|string|null              $store             The store to grant permissions in (optional if in context)
 * @param AuthorizationModelInterface|string|null $model             The authorization model to use (optional; null
 *                                                                   for the store's latest model)
 * @param bool                                    $transactional     Whether to use transactional mode (default: true)
 * @param OnDuplicateWrites|null                  $onDuplicateWrites How the server treats a permission already
 *                                                                   stored; null or Error fails, Ignore skips it
 *                                                                   only when its condition matches
 *
 * @throws ClientException If the client or store is missing and not available in context
 * @throws Throwable       If the grant operation fails
 *
 * @example Granting a single permission with explicit parameters
 * grant(tuple('user:anne', 'viewer', 'document:budget'), $client, $store, $model);
 * @example Granting multiple permissions transactionally
 * grant(tuples(
 *     tuple('user:anne', 'viewer', 'document:budget'),
 *     tuple('user:anne', 'editor', 'document:forecast')
 * ), $client, $store, $model);
 * @example Using with context (no explicit client/store/model needed)
 * context(function() {
 *     grant(tuple('user:bob', 'editor', 'document:proposal'));
 * }, client: $client, store: $store, model: $model);
 * @example Granting permissions based on business logic
 * if ($user->hasSubscription()) {
 *     grant(tuple($user->getId(), 'premium_user', 'feature:advanced_analytics'));
 * }
 *
 * @see write() The underlying implementation
 * @see revoke() To remove permissions
 * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
 */
function grant(
    TupleKeyInterface | TupleKeysInterface $tuples,
    ?ClientInterface $client = null,
    StoreInterface | string | null $store = null,
    AuthorizationModelInterface | string | null $model = null,
    bool $transactional = true,
    ?OnDuplicateWrites $onDuplicateWrites = null,
): void {
    write(
        tuples: $tuples,
        client: $client,
        store: $store,
        model: $model,
        transactional: $transactional,
        onDuplicateWrites: $onDuplicateWrites,
    );
}

/**
 * Delete relationship tuples in the simplest way possible.
 *
 * This helper provides the most straightforward way to delete tuples from OpenFGA.
 * By default, it uses transactional mode (all-or-nothing). For bulk operations
 * with partial success handling, use the `writes()` helper instead.
 *
 * Parameters can be omitted when using the context() helper, which provides
 * ambient values for client, store, and model.
 * Without a model here or in the context, the server uses the store's latest model.
 *
 * @param TupleKeyInterface|TupleKeysInterface    $tuples           The tuple(s) to delete, identified by user, relation
 *                                                                  and object; a condition on them is not sent
 * @param ?ClientInterface                        $client           The OpenFGA client (optional if in context)
 * @param StoreInterface|string|null              $store            The store to delete from (optional if in context)
 * @param AuthorizationModelInterface|string|null $model            The authorization model to use (optional; null
 *                                                                  for the store's latest model)
 * @param bool                                    $transactional    Whether to use transactional mode (default: true)
 * @param OnMissingDeletes|null                   $onMissingDeletes How the server treats a tuple that does not exist;
 *                                                                  null or Error fails, Ignore skips it
 *
 * @throws ClientException If the client or store is missing and not available in context
 * @throws Throwable       If the delete operation fails, including any failed chunk of a non-transactional delete
 *
 * @example Deleting a single tuple with explicit parameters
 * delete(tuple('user:anne', 'reader', 'document:budget'), $client, $store, $model);
 * @example Deleting multiple tuples transactionally
 * delete(tuples(
 *     tuple('user:anne', 'reader', 'document:budget'),
 *     tuple('user:bob', 'editor', 'document:forecast')
 * ), $client, $store, $model);
 * @example Using with context (no explicit client/store/model needed)
 * context(function() {
 *     delete(tuple('user:bob', 'editor', 'document:proposal'));
 * }, client: $client, store: $store, model: $model);
 * @example Simple non-transactional delete for resilience
 * delete($tuples, $client, $store, $model, transactional: false);
 * @example Removing access that may already be gone
 * delete(tuple('user:anne', 'reader', 'document:budget'), onMissingDeletes: OnMissingDeletes::IGNORE);
 *
 * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
 */
function delete(
    TupleKeyInterface | TupleKeysInterface $tuples,
    ?ClientInterface $client = null,
    StoreInterface | string | null $store = null,
    AuthorizationModelInterface | string | null $model = null,
    bool $transactional = true,
    ?OnMissingDeletes $onMissingDeletes = null,
): void {
    // Fall back to context if parameters not provided
    $client = ClientResolver::resolve($client);
    $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
    $model ??= Context::getModel();

    if ($tuples instanceof TupleKeyInterface) {
        $tuples = new TupleKeys([$tuples]);
    }

    $client->writeTuples(
        store: $store,
        model: $model,
        deletes: $tuples,
        transactional: $transactional,
        onMissingDeletes: $onMissingDeletes,
    )->success(static function (mixed $response): void {
        if ($response instanceof WriteTuplesResponseInterface) {
            $response->throwOnFailure();
        }
    })->unwrap();
}

/**
 * Revoke permissions between users and objects.
 *
 * This helper provides a more intuitive way to revoke permissions by removing
 * relationship tuples from OpenFGA. It's functionally equivalent to `delete()`
 * but uses clearer terminology for permission management scenarios.
 *
 * By default, it uses transactional mode (all-or-nothing). For bulk operations
 * with partial success handling, use the `writes()` helper instead.
 *
 * Parameters can be omitted when using the context() helper, which provides
 * ambient values for client, store, and model.
 * Without a model here or in the context, the server uses the store's latest model.
 *
 * @param TupleKeyInterface|TupleKeysInterface    $tuples           The permission(s) to revoke, identified by user,
 *                                                                  relation and object; a condition on them is not sent
 * @param ?ClientInterface                        $client           The OpenFGA client (optional if in context)
 * @param StoreInterface|string|null              $store            The store to revoke permissions from (optional if in context)
 * @param AuthorizationModelInterface|string|null $model            The authorization model to use (optional; null
 *                                                                  for the store's latest model)
 * @param bool                                    $transactional    Whether to use transactional mode (default: true)
 * @param OnMissingDeletes|null                   $onMissingDeletes How the server treats a permission that does not
 *                                                                  exist; null or Error fails, Ignore skips it
 *
 * @throws ClientException If the client or store is missing and not available in context
 * @throws Throwable       If the revoke operation fails
 *
 * @example Revoking a single permission with explicit parameters
 * revoke(tuple('user:anne', 'editor', 'document:budget'), $client, $store, $model);
 * @example Revoking multiple permissions transactionally
 * revoke(tuples(
 *     tuple('user:anne', 'viewer', 'document:budget'),
 *     tuple('user:anne', 'editor', 'document:forecast')
 * ), $client, $store, $model);
 * @example Using with context (no explicit client/store/model needed)
 * context(function() {
 *     revoke(tuple('user:bob', 'editor', 'document:proposal'));
 * }, client: $client, store: $store, model: $model);
 * @example Revoking permissions based on business logic
 * if ($user->subscriptionExpired()) {
 *     revoke(tuple($user->getId(), 'premium_user', 'feature:advanced_analytics'));
 * }
 *
 * @see delete() The underlying implementation
 * @see grant() To add permissions
 * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
 */
function revoke(
    TupleKeyInterface | TupleKeysInterface $tuples,
    ?ClientInterface $client = null,
    StoreInterface | string | null $store = null,
    AuthorizationModelInterface | string | null $model = null,
    bool $transactional = true,
    ?OnMissingDeletes $onMissingDeletes = null,
): void {
    delete(
        tuples: $tuples,
        client: $client,
        store: $store,
        model: $model,
        transactional: $transactional,
        onMissingDeletes: $onMissingDeletes,
    );
}

/**
 * Read relationship tuples with automatic pagination.
 *
 * This helper provides a simplified way to read tuples from OpenFGA with automatic
 * pagination to collect all results. It continues fetching pages until all tuples
 * matching the query are retrieved, making it easy to work with large datasets
 * without manual pagination handling.
 *
 * Everything it reads is held in memory. For a large store, set `$maxItems`, or page with the client's own
 * readTuples().
 *
 * Parameters can be omitted when using the context() helper, which provides
 * ambient values for client and store.
 *
 * @param ?ClientInterface           $client      The OpenFGA client (optional if in context)
 * @param StoreInterface|string|null $store       The store to read from (optional if in context)
 * @param ?TupleKeyInterface         $tuple       Optional tuple key to filter results (null reads all tuples);
 *                                                a condition on it is not sent. A filter needs an object type, and
 *                                                with it an object ID, a user, or both
 * @param int                        $pageSize    Number of tuples per page (default: 50); a value above 100 asks for 100,
 *                                                and one below 1 asks for 50
 * @param ?Consistency               $consistency Optional consistency level for the query
 * @param ?int                       $maxItems    The most tuples to return (for example 1000), or null for all; it stops
 *                                                once it has them, and a value below 1 returns none and sends nothing
 *
 * @throws ClientException  If required parameters are missing and not available in context
 * @throws NetworkException If the server returns a continuation token it already returned, or 100 pages in a row
 *                          that carry a token but no results
 * @throws Throwable        If the read operation fails
 *
 * @return array<TupleKeyInterface> Array of all tuples matching the query, or the first $maxItems of them
 *
 * @example Reading all tuples with explicit parameters
 * $allTuples = read($client, $store);
 * foreach ($allTuples as $tuple) {
 *     echo "{$tuple->getUser()} {$tuple->getRelation()} {$tuple->getObject()}\n";
 * }
 * @example Reading one user's tuples on documents
 * $annesTuples = read($client, $store, tuple('user:anne', '', 'document:'));
 * @example Using with context (no explicit client/store needed)
 * context(function() {
 *     $allTuples = read();
 *     return count($allTuples);
 * }, client: $client, store: $store);
 * @example Reading with specific page size and consistency
 * $tuples = read($client, $store, pageSize: 100, consistency: Consistency::HIGHER_CONSISTENCY);
 * @example Reading at most 1000 tuples from a large store
 * $tuples = read($client, $store, maxItems: 1000);
 *
 * @see https://openfga.dev/docs/getting-started/reading-tuples Reading relationship tuples
 */
function read(
    ?ClientInterface $client = null,
    StoreInterface | string | null $store = null,
    ?TupleKeyInterface $tuple = null,
    int $pageSize = 50,
    ?Consistency $consistency = null,
    ?int $maxItems = null,
): array {
    // Ensure pageSize is positive
    if (0 >= $pageSize) {
        $pageSize = 50;
    }
    // Fall back to context if parameters not provided
    $client = ClientResolver::resolve($client);
    $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);

    if (null !== $maxItems && 1 > $maxItems) {
        return [];
    }

    $allTuples = [];
    $continuationToken = null;
    $tokens = new ContinuationTokens;

    while (true) {
        /** @var Responses\ReadTuplesResponseInterface $response */
        $response = $client->readTuples(
            store: $store,
            tuple: $tuple,
            pageSize: null === $maxItems ? $pageSize : max(1, min($pageSize, $maxItems - count($allTuples))),
            continuationToken: $continuationToken,
            consistency: $consistency,
        )->unwrap();

        // Add tuples from this page to our collection
        foreach ($response->getTuples() as $responseTuple) {
            $allTuples[] = $responseTuple->getKey();
        }

        if (null !== $maxItems && count($allTuples) >= $maxItems) {
            return array_slice($allTuples, 0, $maxItems);
        }

        $continuationToken = $response->getContinuationToken();

        if (null === $continuationToken || '' === $continuationToken) {
            break;
        }

        if ($tokens->repeated($continuationToken)) {
            throw ContinuationTokens::repeatedTokenException();
        }

        if ($tokens->tooManyWithoutResults($response->getTuples()->count())) {
            throw ContinuationTokens::withoutResultsException();
        }
    }

    return $allTuples;
}

/**
 * List all tuple changes in a store with automatic pagination.
 *
 * This helper provides a simplified way to retrieve all tuple changes from a store,
 * automatically handling pagination to collect all available changes. Changes track
 * the history of relationship modifications (creates and deletes) in your authorization
 * store, essential for auditing, debugging, and maintaining consistency.
 *
 * Everything it reads is held in memory. For a large store, set `$maxItems`, or page with the client's own
 * listTupleChanges().
 *
 * Parameters can be omitted when using the context() helper, which provides
 * ambient values for client and store.
 *
 * @param ?ClientInterface           $client    The OpenFGA client (optional if in context)
 * @param StoreInterface|string|null $store     The store to list changes from (optional if in context)
 * @param int                        $pageSize  Number of changes per page (default: 50); a value above 100 asks for 100,
 *                                              and one below 1 asks for 50
 * @param ?string                    $type      Filter changes by object type (optional)
 * @param ?DateTimeImmutable         $startTime Only include changes at or after this time (optional)
 * @param ?int                       $maxItems  The most changes to return (for example 1000), or null for all; it stops
 *                                              once it has them, and a value below 1 returns none and sends nothing
 *
 * @throws ClientException  If required parameters are missing and not available in context
 * @throws NetworkException If the server returns a continuation token it already returned on a page of changes
 * @throws Throwable        If the operation fails
 *
 * @return array<TupleChangeInterface> Array of all tuple changes in the store, or the first $maxItems of them
 *
 * @example Get all changes in a store with explicit parameters
 * $allChanges = changes($client, $store);
 * foreach ($allChanges as $change) {
 *     echo "Change: {$change->getOperation()->value} at {$change->getTimestamp()->format('Y-m-d H:i:s')}\n";
 * }
 * @example Get changes for specific object type
 * $documentChanges = changes($client, $store, type: 'document');
 * @example Get recent changes since yesterday
 * $recentChanges = changes($client, $store, startTime: new DateTimeImmutable('-1 day'));
 * @example Using with context (no explicit client/store needed)
 * context(function() {
 *     $allChanges = changes();
 *     return count($allChanges); // Return total change count
 * }, client: $client, store: $store);
 * @example Custom page size for large datasets
 * $changes = changes($client, $store, pageSize: 100);
 * @example Get at most 500 changes since yesterday
 * $changes = changes($client, $store, startTime: new DateTimeImmutable('-1 day'), maxItems: 500);
 *
 * @see https://openfga.dev/docs/interacting/read-tuple-changes Reading tuple changes
 */
function changes(
    ?ClientInterface $client = null,
    StoreInterface | string | null $store = null,
    int $pageSize = 50,
    ?string $type = null,
    ?DateTimeImmutable $startTime = null,
    ?int $maxItems = null,
): array {
    // Ensure pageSize is positive
    if (0 >= $pageSize) {
        $pageSize = 50;
    }
    // Fall back to context if parameters not provided
    $client = ClientResolver::resolve($client);
    $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);

    if (null !== $maxItems && 1 > $maxItems) {
        return [];
    }

    $allChanges = [];
    $continuationToken = null;
    $tokens = new ContinuationTokens;

    while (true) {
        /** @var Responses\ListTupleChangesResponseInterface $response */
        $response = $client->listTupleChanges(
            store: $store,
            continuationToken: $continuationToken,
            pageSize: null === $maxItems ? $pageSize : max(1, min($pageSize, $maxItems - count($allChanges))),
            type: $type,
            startTime: $startTime,
        )->unwrap();

        // Add changes from this page to our collection
        foreach ($response->getChanges() as $change) {
            $allChanges[] = $change;
        }

        if (null !== $maxItems && count($allChanges) >= $maxItems) {
            return array_slice($allChanges, 0, $maxItems);
        }

        $continuationToken = $response->getContinuationToken();

        if (null === $continuationToken || '' === $continuationToken || 0 === $response->getChanges()->count()) {
            break;
        }

        if ($tokens->repeated($continuationToken)) {
            throw ContinuationTokens::repeatedTokenException();
        }
    }

    return $allChanges;
}

/**
 * Check for a relationship with guaranteed boolean result.
 *
 * This helper safely checks permissions and returns false for any error
 * condition (network failures, authentication issues, malformed requests, etc.).
 * Use the standard client->check() method if you need detailed error information.
 *
 * Parameters can be omitted when using the context() helper, which provides
 * ambient values for client, store, and model.
 * Without a model here or in the context, the server uses the store's latest model.
 *
 * You can pass either a TupleKey object or individual user, relation, and object parameters:
 *
 * @param  ?TupleKeyInterface                      $tuple            Optional pre-built tuple key to check
 * @param  ?string                                 $user             Optional user identifier (required if $tuple not provided)
 * @param  ?string                                 $relation         Optional relation (required if $tuple not provided)
 * @param  ?string                                 $object           Optional object identifier (required if $tuple not provided)
 * @param  ?RelationshipConditionInterface         $condition        Not sent: a check takes no condition on the
 *                                                                   checked tuple, so put the values a condition
 *                                                                   needs in `$context`
 * @param  ?ClientInterface                        $client           The OpenFGA client (optional if in context)
 * @param  StoreInterface|string|null              $store            The store to use (optional if in context)
 * @param  AuthorizationModelInterface|string|null $model            The authorization model to use (optional; null
 *                                                                   for the store's latest model)
 * @param  ?bool                                   $trace            Whether to trace the check
 * @param  ?object                                 $context          Context to use for the check
 * @param  ?TupleKeysInterface                     $contextualTuples Contextual tuples to use for the check
 * @param  ?Consistency                            $consistency      Consistency level to use for the check
 * @return bool                                    True if explicitly allowed, false for denied or any error
 *
 * @example Using with a TupleKey object and explicit parameters
 * allowed($tuple, client: $client, store: $store, model: $model)
 * @example Using with individual parameters
 * allowed(user: 'user:anne', relation: 'viewer', object: 'document:budget', client: $client, store: $store, model: $model)
 * @example Using with context (no explicit client/store/model needed)
 * context(function() {
 *     return allowed(tuple: tuple('user:anne', 'viewer', 'document:budget'));
 * }, client: $client, store: $store, model: $model);
 * @example Using with all options
 * allowed(user: 'user:anne', relation: 'viewer', object: 'document:budget', trace: true, client: $client, store: $store, model: $model)
 *
 * @see https://openfga.dev/docs/getting-started/perform-check#02-calling-check-api Checking permissions
 */
function allowed(
    ?TupleKeyInterface $tuple = null,
    ?string $user = null,
    ?string $relation = null,
    ?string $object = null,
    ?RelationshipConditionInterface $condition = null,
    ?ClientInterface $client = null,
    StoreInterface | string | null $store = null,
    AuthorizationModelInterface | string | null $model = null,
    ?bool $trace = null,
    ?object $context = null,
    ?TupleKeysInterface $contextualTuples = null,
    ?Consistency $consistency = null,
): bool {
    try {
        // Fall back to context if parameters not provided
        $client = ClientResolver::resolve($client);
        $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
        $model ??= Context::getModel();

        // Determine the tuple to use
        if ($tuple instanceof TupleKeyInterface) {
            $tupleKey = $tuple;
        } else {
            // Build TupleKey from individual parameters
            if (null === $user || null === $relation || null === $object) {
                throw new InvalidArgumentException('Either $tuple must be provided, or all of $user, $relation, and $object must be provided');
            }

            $tupleKey = new TupleKey($user, $relation, $object, $condition);
        }

        /** @var Responses\CheckResponseInterface $response */
        $response = $client->check(
            store: $store,
            model: $model,
            tuple: $tupleKey,
            trace: $trace,
            context: $context,
            contextualTuples: $contextualTuples,
            consistency: $consistency,
        )->unwrap();

        return $response->getAllowed() ?? false;
    } catch (Throwable) {
        // Return false for any error (network, auth, validation, etc.)
        return false;
    }
}

/**
 * Create an authorization model.
 *
 * Parameters can be omitted when using the context() helper, which provides
 * ambient values for client and store.
 *
 * @param AuthorizationModelInterface $model  The authorization model to create
 * @param ?ClientInterface            $client An OpenFGA client (optional if in context)
 * @param StoreInterface|string|null  $store  The store to use (optional if in context)
 *
 * @throws ClientException If required parameters are missing and not available in context
 * @throws Throwable       If the model creation fails
 *
 * @return string The authorization model ID
 *
 * @example Creating a model with explicit parameters
 * $modelId = model($authModel, $client, $store);
 * @example Using with context (no explicit client/store needed)
 * context(function() use ($authModel) {
 *     return model($authModel);
 * }, client: $client, store: $store);
 *
 * @see https://openfga.dev/docs/getting-started/configure-model#step-by-step Creating an authorization model
 */
function model(AuthorizationModelInterface $model, ?ClientInterface $client = null, StoreInterface | string | null $store = null): string
{
    // Fall back to context if parameters not provided
    $client = ClientResolver::resolve($client);
    $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);

    /** @var Responses\CreateAuthorizationModelResponseInterface $response */
    $response = $client->createAuthorizationModel(
        store: $store,
        typeDefinitions: $model->getTypeDefinitions(),
        conditions: $model->getConditions(),
        schemaVersion: $model->getSchemaVersion(),
    )
        ->unwrap();

    return $response->getModel();
}

/**
 * Stream all objects a user has a specific relation to and collect them into an array.
 *
 * This helper provides a simplified way to use the streamedListObjects method,
 * which efficiently retrieves all objects of a given type that a user has access to
 * through a specific relationship. The regular listObjects method returns at most 1,000 objects
 * by default; that limit does not apply to the stream. A failed request or a stream that breaks
 * part-way throws, so an empty array always means the user has access to nothing,
 * unless `$maxItems` is below 1.
 *
 * Everything it reads is held in memory. For a large result, set `$maxItems`, or read the stream yourself with
 * the client's own streamedListObjects().
 *
 * Parameters can be omitted when using the context() helper, which provides
 * ambient values for client, store, and model.
 * Without a model here or in the context, the server uses the store's latest model.
 *
 * @param string                                  $type             The object type to search for (for example, 'document', 'folder')
 * @param string                                  $relation         The relation to check (for example, 'viewer', 'owner')
 * @param string                                  $user             The user to check for (for example, 'user:anne')
 * @param ?ClientInterface                        $client           The OpenFGA client (optional if in context)
 * @param StoreInterface|string|null              $store            The store to query (optional if in context)
 * @param AuthorizationModelInterface|string|null $model            The authorization model to use (optional; null
 *                                                                  for the store's latest model)
 * @param ?object                                 $context          Optional context for condition evaluation
 * @param ?TupleKeysInterface                     $contextualTuples Optional contextual tuples for the query
 * @param ?Consistency                            $consistency      Optional consistency level for the query
 * @param ?int                                    $maxItems         The most objects to return (for example 1000), or null
 *                                                                  for all; it closes the stream once it has them, and a
 *                                                                  value below 1 returns none and sends nothing
 *
 * @throws ClientException If the client or store is missing and not available in context
 * @throws Throwable       If the request fails or the stream reports an error part-way through
 *
 * @return array<string> Array of object IDs the user has the specified relation to, or the first $maxItems of them
 *
 * @example Find all documents a user can view with explicit parameters
 * $documents = objects('document', 'viewer', 'user:anne', $client, $store, $model);
 * // Returns: ['document:budget', 'document:forecast', 'document:report']
 * @example Find all folders a user owns with contextual tuples
 * $ownedFolders = objects('folder', 'owner', 'user:bob', $client, $store, $model,
 *     contextualTuples: tuples(
 *         tuple('user:bob', 'owner', 'folder:temp')
 *     )
 * );
 * @example Using with context (no explicit client/store/model needed)
 * context(function() {
 *     return objects('document', 'viewer', 'user:anne');
 * }, client: $client, store: $store, model: $model);
 * @example Find at most 100 documents a user can view
 * $documents = objects('document', 'viewer', 'user:anne', $client, $store, $model, maxItems: 100);
 *
 * @see https://openfga.dev/docs/getting-started/perform-list-objects Listing objects
 */
function objects(
    string $type,
    string $relation,
    string $user,
    ?ClientInterface $client = null,
    StoreInterface | string | null $store = null,
    AuthorizationModelInterface | string | null $model = null,
    ?object $context = null,
    ?TupleKeysInterface $contextualTuples = null,
    ?Consistency $consistency = null,
    ?int $maxItems = null,
): array {
    $client = ClientResolver::resolve($client);
    $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
    $model ??= Context::getModel();

    if (null !== $maxItems && 1 > $maxItems) {
        return [];
    }

    /** @var Generator<int, Responses\StreamedListObjectsResponseInterface> $generator */
    $generator = $client->streamedListObjects(
        store: $store,
        model: $model,
        type: $type,
        relation: $relation,
        user: $user,
        context: $context,
        contextualTuples: $contextualTuples,
        consistency: $consistency,
    )->unwrap();

    $objects = [];

    foreach ($generator as $streamedResponse) {
        $objects[] = $streamedResponse->getObject();

        if (null !== $maxItems && count($objects) >= $maxItems) {
            break;
        }
    }

    return $objects;
}

/**
 * List all authorization models in a store with automatic pagination.
 *
 * This helper provides a simplified way to retrieve all authorization models from a store,
 * automatically handling pagination to collect all available models. Unlike the regular
 * listAuthorizationModels method, this continues fetching until all models are retrieved.
 * The models come newest first.
 *
 * Everything it reads is held in memory. For a large store, set `$maxItems`, or page with the client's own
 * listAuthorizationModels(). With `$maxItems`, it asks for at most 50 models per page, which is the server's
 * default page size.
 *
 * Parameters can be omitted when using the context() helper, which provides
 * ambient values for client and store.
 *
 * @param ?ClientInterface           $client   The OpenFGA client (optional if in context)
 * @param StoreInterface|string|null $store    The store to list models from (optional if in context)
 * @param ?int                       $maxItems The most models to return (for example 10), or null for all; it stops
 *                                             once it has them, and a value below 1 returns none and sends nothing
 *
 * @throws ClientException  If required parameters are missing and not available in context
 * @throws NetworkException If the server returns a continuation token it already returned, or 100 pages in a row
 *                          that carry a token but no results
 * @throws Throwable        If the operation fails
 *
 * @return array<AuthorizationModelInterface> Array of all authorization models in the store, newest first, or the
 *                                            newest $maxItems of them
 *
 * @example Get all authorization models in a store with explicit parameters
 * $allModels = models($client, $storeId);
 * foreach ($allModels as $model) {
 *     echo "Model: {$model->getId()}\n";
 * }
 * @example Using with context (no explicit client/store needed)
 * context(function() {
 *     $allModels = models();
 *     return count($allModels);
 * }, client: $client, store: $store);
 * @example Find the latest authorization model
 * $latestModel = models($client, $store, maxItems: 1)[0] ?? null; // Null when the store has no models
 * @example Get the 10 newest authorization models
 * $models = models($client, $store, maxItems: 10);
 *
 * @see https://openfga.dev/docs/getting-started/immutable-models#viewing-all-the-authorization-models Listing models
 */
function models(
    ?ClientInterface $client = null,
    StoreInterface | string | null $store = null,
    ?int $maxItems = null,
): array {
    // Fall back to context if parameters not provided
    $client = ClientResolver::resolve($client);
    $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);

    if (null !== $maxItems && 1 > $maxItems) {
        return [];
    }

    $allModels = [];
    $continuationToken = null;
    $tokens = new ContinuationTokens;

    while (true) {
        /** @var Responses\ListAuthorizationModelsResponseInterface $response */
        $response = $client->listAuthorizationModels(
            store: $store,
            continuationToken: $continuationToken,
            pageSize: null === $maxItems ? null : min(50, $maxItems - count($allModels)),
        )->unwrap();

        // Add models from current page to collection
        foreach ($response->getModels() as $model) {
            $allModels[] = $model;
        }

        if (null !== $maxItems && count($allModels) >= $maxItems) {
            return array_slice($allModels, 0, $maxItems);
        }

        $continuationToken = $response->getContinuationToken();

        if (null === $continuationToken || '' === $continuationToken) {
            break;
        }

        if ($tokens->repeated($continuationToken)) {
            throw ContinuationTokens::repeatedTokenException();
        }

        if ($tokens->tooManyWithoutResults($response->getModels()->count())) {
            throw ContinuationTokens::withoutResultsException();
        }
    }

    return $allModels;
}

/**
 * Perform batch authorization checks with simplified syntax.
 *
 * This helper provides a simplified way to perform multiple authorization checks
 * in a single request using BatchCheckItem instances. It automatically handles
 * BatchCheckItems collection creation, making batch checks more approachable.
 *
 * Identical items, with the same correlation ID and the same check, are sent once
 * and appear once in the result. Give each different check its own correlation ID:
 * one ID given to two different checks throws before anything is sent.
 *
 * Parameters can be omitted when using the context() helper, which provides
 * ambient values for client, store, and model.
 * Without a model here or in the context, the server uses the store's latest model.
 *
 * To choose a consistency level for the batch, call `$client->batchCheck(consistency: Consistency::HIGHER_CONSISTENCY)`
 * directly; this helper uses the server's default.
 *
 * @param ?ClientInterface                        $client    The OpenFGA client (optional if in context)
 * @param StoreInterface|string|null              $store     The store to check against (optional if in context)
 * @param AuthorizationModelInterface|string|null $model     The authorization model to use (optional; null
 *                                                           for the store's latest model)
 * @param BatchCheckItemInterface                 ...$checks Variable number of BatchCheckItem instances; each item's
 *                                                           tuple is sent without its condition, so put the values a
 *                                                           condition needs in its context
 *
 * @throws ClientException          If the client or store is missing and not available in context, or one
 *                                  correlation ID is given to two different checks
 * @throws ClientThrowable          If batch item validation fails
 * @throws InvalidArgumentException If check specification is invalid
 * @throws JsonException            If a check's context cannot be encoded as JSON
 * @throws ReflectionException      If schema reflection fails
 * @throws Throwable                If the batch check operation fails
 *
 * @return array<array-key, bool> Map of correlation ID to allowed/denied result; PHP turns a correlation ID that is a
 *                                decimal integer, such as '42', into an int key, and `$results['42']` still finds it
 *
 * @example Simple batch check with explicit parameters
 * $results = checks(
 *     $client, $store, $model,
 *     new BatchCheckItem(tuple('user:anne', 'viewer', 'document:budget'), 'anne-check'),
 *     new BatchCheckItem(tuple('user:bob', 'editor', 'document:budget'), 'bob-check')
 * );
 * // Returns: ['anne-check' => true, 'bob-check' => false]
 * @example Using with context (no explicit client/store/model needed)
 * context(function() {
 *     return checks(
 *         null, null, null,
 *         new BatchCheckItem(tuple('user:anne', 'viewer', 'document:budget'), 'anne-check'),
 *         new BatchCheckItem(tuple('user:bob', 'editor', 'document:budget'), 'bob-check')
 *     );
 * }, client: $client, store: $store, model: $model);
 *
 * @see https://openfga.dev/docs/getting-started/perform-check#03-calling-batch-check-api Batch checking permissions
 */
function checks(
    ?ClientInterface $client = null,
    StoreInterface | string | null $store = null,
    AuthorizationModelInterface | string | null $model = null,
    BatchCheckItemInterface ...$checks,
): array {
    // Fall back to context if parameters not provided
    $client = ClientResolver::resolve($client);
    $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
    $model ??= Context::getModel();

    $unique = [];

    foreach ($checks as $check) {
        $id = $check->getCorrelationId();

        if (! isset($unique[$id])) {
            $unique[$id] = $check;

            continue;
        }

        $encoded = json_encode($check->jsonSerialize(), JSON_THROW_ON_ERROR);

        if ($encoded !== json_encode($unique[$id]->jsonSerialize(), JSON_THROW_ON_ERROR)) {
            $message = trans(Messages::INVALID_CORRELATION_ID_DUPLICATE, ['correlationId' => $id]);

            throw new ClientException(ClientError::Validation, context: ['message' => $message]);
        }
    }

    $batchCheckItems = new Models\Collections\BatchCheckItems(array_values($unique));

    /** @var Responses\BatchCheckResponseInterface $response */
    $response = $client->batchCheck(
        store: $store,
        model: $model,
        checks: $batchCheckItems,
    )->unwrap();

    $results = [];

    foreach ($response->getResult() as $correlationId => $batchCheckSingleResult) {
        $results[$correlationId] = $batchCheckSingleResult->getAllowed() ?? false;
    }

    return $results;
}

/**
 * List the users who have a specific relationship with an object.
 *
 * This helper provides a simplified way to use the listUsers method, which finds
 * the users, or the groups, that have a specific relationship with an object.
 * It's the inverse of permission checking - instead of asking "can this user access
 * this object?", it asks "which users can access this object?".
 *
 * It makes one listUsers() call, which has no pages. The server returns at most 1,000 users
 * by default, with nothing to say that it left some out.
 *
 * Parameters can be omitted when using the context() helper, which provides
 * ambient values for client, store, and model.
 * Without a model here or in the context, the server uses the store's latest model.
 *
 * @param string                                           $object           The object to check relationships for (for example, 'document:budget')
 * @param string                                           $relation         The relationship to check (for example, 'viewer', 'editor', 'owner')
 * @param UserTypeFilterInterface|UserTypeFiltersInterface $filters          The type of user to include; OpenFGA v1.23.1 accepts
 *                                                                           exactly one filter per request
 * @param ?ClientInterface                                 $client           The OpenFGA client (optional if in context)
 * @param StoreInterface|string|null                       $store            The store to query (optional if in context)
 * @param AuthorizationModelInterface|string|null          $model            The authorization model to use (optional;
 *                                                                           null for the store's latest model)
 * @param ?object                                          $context          Optional additional context for evaluation
 * @param ?TupleKeysInterface                              $contextualTuples Optional contextual tuples for the query
 * @param ?Consistency                                     $consistency      Optional consistency level for the query
 *
 * @throws ClientException If the client or store is missing and not available in context
 * @throws Throwable       If the request fails
 *
 * @return array<string> The users who have the relationship, in the server's order: 'type:id' for an object,
 *                       'type:*' for a wildcard, and 'type:id#relation' for a userset
 *
 * @example Find all users who can view a document with explicit parameters
 * $viewers = users('document:budget', 'viewer', filter('user'), $client, $store, $model);
 * // Returns: ['user:anne', 'user:bob', 'user:charlie']
 * @example Find both users and groups with edit access, with one call per type
 * $editors = [];
 *
 * foreach ([filter('user'), filter('group', 'member')] as $filter) {
 *     $editors[$filter->getType()] = users('document:budget', 'editor', $filter, $client, $store, $model);
 * }
 * // $editors['user']: ['user:*', 'user:anne'], $editors['group']: ['group:engineering#member']
 * @example Using with context (no explicit client/store/model needed)
 * context(function() {
 *     return users('document:budget', 'viewer', filter('user'));
 * }, client: $client, store: $store, model: $model);
 * @example Find users with contextual tuples
 * $editors = users('document:technical-spec', 'editor', filter('user'),
 *     $client, $store, $model,
 *     contextualTuples: tuples(
 *         tuple('user:anne', 'member', 'team:engineering')
 *     )
 * );
 *
 * @see https://openfga.dev/docs/getting-started/perform-list-users Listing users
 */
function users(
    string $object,
    string $relation,
    UserTypeFiltersInterface | UserTypeFilterInterface $filters,
    ?ClientInterface $client = null,
    StoreInterface | string | null $store = null,
    AuthorizationModelInterface | string | null $model = null,
    ?object $context = null,
    ?TupleKeysInterface $contextualTuples = null,
    ?Consistency $consistency = null,
): array {
    $client = ClientResolver::resolve($client);
    $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
    $model ??= Context::getModel();

    if ($filters instanceof UserTypeFilterInterface) {
        $filters = new UserTypeFilters([$filters]);
    }

    /** @var Responses\ListUsersResponseInterface $response */
    $response = $client->listUsers(
        store: $store,
        model: $model,
        object: $object,
        relation: $relation,
        userFilters: $filters,
        context: $context,
        contextualTuples: $contextualTuples,
        consistency: $consistency,
    )->unwrap();

    $users = [];

    foreach ($response->getUsers() as $user) {
        $object = $user->getObject();
        $wildcard = $user->getWildcard();
        $userset = $user->getUserset();

        if (is_string($object)) {
            $users[] = $object;
        } elseif ($object instanceof UserObjectInterface) {
            $users[] = (string) $object;
        } elseif (null !== $wildcard) {
            $users[] = $wildcard->getType() . ':*';
        } elseif (null !== $userset) {
            $users[] = $userset->getType() . ':' . $userset->getId() . '#' . $userset->getRelation();
        }
    }

    return $users;
}

/**
 * Helper for creating a UserTypeFilter for user type filtering.
 *
 * This helper provides a convenient way to create UserTypeFilter instances without
 * needing to write the full class name. UserTypeFilter is used to specify which
 * types of users should be included in authorization queries like listUsers.
 *
 * @param string      $type     The user type to filter by (for example, 'user', 'group', 'organization')
 * @param string|null $relation Optional relation to filter by (for example, 'member', 'admin', 'owner')
 *
 * @throws InvalidArgumentException If filter parameters are invalid
 * @throws ReflectionException      If exception location capture fails
 *
 * @return UserTypeFilterInterface The created user type filter
 *
 * @example Filter for users, including those who have access through a group
 * $userFilter = filter('user');
 * @example Filter for group members
 * $groupMemberFilter = filter('group', 'member');
 * @example Filter for organization admins
 * $orgAdminFilter = filter('organization', 'admin');
 * @example Using with users() helper
 * $viewers = users('document:budget', 'viewer', filter('user'), $client, $store, $model);
 *
 * @see https://openfga.dev/docs/getting-started/perform-list-users Listing users
 */
function filter(string $type, ?string $relation = null): UserTypeFilterInterface
{
    return new UserTypeFilter($type, $relation);
}

/**
 * Helper for creating a UserTypeFilters collection from UserTypeFilter instances.
 *
 * This helper provides a convenient way to create the collection that the client's
 * listUsers() takes. OpenFGA v1.23.1 accepts exactly one filter per request, so pass
 * one filter here and make one call for each type of user.
 *
 * @param UserTypeFilterInterface ...$filters The filters to collect, one for a listUsers() request
 *
 * @throws InvalidArgumentException If filter validation fails
 * @throws ReflectionException      If exception location capture fails
 * @throws ClientThrowable          If collection creation fails
 *
 * @return UserTypeFiltersInterface The created collection of user type filters
 *
 * @example Simple user filter
 * $userFilters = filters(filter('user'));
 * @example Listing users with the client
 * $result = $client->listUsers(
 *     store: $store,
 *     model: $model,
 *     object: 'document:budget',
 *     relation: 'editor',
 *     userFilters: filters(filter('user'))
 * );
 * @example Several types of user, with one call per type
 * $contributors = [];
 *
 * foreach ([filter('user'), filter('service_account'), filter('team', 'member')] as $filter) {
 *     $contributors = [
 *         ...$contributors,
 *         ...users('project:website', 'contributor', filters($filter), $client, $store, $model),
 *     ];
 * }
 *
 * @see https://openfga.dev/docs/getting-started/perform-list-users Listing users
 */
function filters(UserTypeFilterInterface ...$filters): UserTypeFiltersInterface
{
    return new UserTypeFilters($filters);
}

// ==============================================================================
// Language Helpers
// ==============================================================================

/**
 * Helper for quickly obtaining a Language enum instance without extra boilerplate.
 *
 * This helper provides a convenient way to get Language enum instances either
 * by locale code (string) or by returning the default language. It eliminates
 * the need to write `Language::fromLocale()` or `Language::default()` in most cases.
 *
 * @param  string|null $locale Optional locale code (for example, 'en', 'de', 'pt_BR')
 * @return Language    The matching Language enum or default if locale not provided/found
 *
 * @example Getting default language
 * $defaultLang = lang(); // Returns Language::English
 * @example Getting language by locale
 * $portuguese = lang('pt_BR'); // Returns Language::PortugueseBrazilian
 * $german = lang('de'); // Returns Language::German
 * @example Using in client configuration
 * $client = new Client($url, language: lang('de'));
 */
function lang(?string $locale = null): Language
{
    if (null === $locale) {
        return Language::default();
    }

    return Language::fromLocale($locale) ?? Language::default();
}

/**
 * Helper for translating messages without needing to call Translator::trans() directly.
 *
 * This helper provides a convenient shortcut for translating Messages enum values
 * using the Translator class. It eliminates the need to write the full
 * `Translator::trans()` static method call and provides a more fluent API.
 *
 * @param Messages             $message    The message enum case to translate
 * @param array<string, mixed> $parameters Parameters to substitute in the message
 * @param Language|null        $language   Optional language override for translation
 *
 * @throws InvalidArgumentException If message translation parameters are invalid
 *
 * @return string The translated message
 *
 * @example Basic translation
 * $message = trans(Messages::NO_LAST_REQUEST_FOUND);
 * @example Translation with parameters
 * $message = trans(Messages::NETWORK_ERROR, ['message' => 'Connection timeout']);
 * @example Translation with specific language
 * $message = trans(Messages::AUTH_USER_MESSAGE_TOKEN_EXPIRED, [], Language::German);
 * @example Using in service error handling
 * throw ClientError::Validation->exception(context: [
 *     'message' => trans(Messages::MODEL_NO_MODELS_IN_STORE, ['store_id' => $storeId]),
 * ]);
 */
function trans(Messages $message, array $parameters = [], ?Language $language = null): string
{
    return Translator::trans($message, $parameters, $language);
}

// ==============================================================================
// Context Helpers
// ==============================================================================

/**
 * Execute a callable within an ambient context.
 *
 * This helper provides a convenient way to set client, store, and model values
 * that can be used implicitly by other helper functions within the callable.
 * Contexts support inheritance - child contexts automatically inherit values
 * from their parent context unless explicitly overridden. An inner context that
 * sets a different store (compared by ID) and no model does not inherit the outer
 * model, so the server uses that store's latest model.
 *
 * Inside a context that sets a model, passing `null` as a helper's model does not select the
 * store's latest model; pass the model ID explicitly.
 *
 * @param callable(): mixed                       $fn     The callable to execute within the context
 * @param ?ClientInterface                        $client Optional client for the context
 * @param StoreInterface|string|null              $store  Optional store for the context
 * @param AuthorizationModelInterface|string|null $model  Optional model for the context
 *
 * @throws Throwable Re-throws any exception from the callable
 *
 * @return mixed The result of the callable execution
 *
 * @example Basic usage with all parameters
 * $result = context(function() {
 *     // All helper functions can now omit client/store/model parameters
 *     $allowed = allowed(tuple: tuple('user:anne', 'viewer', 'doc:1'));
 *     $users = users('doc:1', 'viewer', filter('user'));
 *     write(tuple('user:bob', 'editor', 'doc:1'));
 *     return $allowed;
 * }, client: $client, store: $store, model: $model);
 * @example Nested contexts with inheritance
 * context(function() {
 *     // Uses outer context's client and store
 *     $users1 = users('doc:1', 'viewer', filter('user')); // Uses model1
 *
 *     context(function() {
 *         // Inherits client/store, but uses different model
 *         $users2 = users('doc:2', 'editor', filter('user')); // Uses model2
 *     }, model: $model2);
 *
 * }, client: $client, store: $store, model: $model1);
 * @example Switching store in a nested context
 * context(function() {
 *     context(function() {
 *         // A different store and no model: uses $adminStore's latest model
 *         $allowed = allowed(tuple: tuple('user:anne', 'admin', 'store:settings'));
 *     }, store: $adminStore);
 *
 *     context(function() {
 *         // A different store with a model: uses $adminModel
 *         $allowed = allowed(tuple: tuple('user:anne', 'admin', 'store:settings'));
 *     }, store: $adminStore, model: $adminModel);
 * }, client: $client, store: $userStore, model: $model);
 */
function context(
    callable $fn,
    ?ClientInterface $client = null,
    StoreInterface | string | null $store = null,
    AuthorizationModelInterface | string | null $model = null,
): mixed {
    return Context::with(
        fn: $fn,
        client: $client,
        store: $store,
        model: $model,
    );
}
