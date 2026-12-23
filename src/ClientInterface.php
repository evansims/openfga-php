<?php

declare(strict_types=1);

namespace OpenFGA;

use DateTimeImmutable;
use OpenFGA\AuthZen\AuthZenInterface;
use OpenFGA\Models\{AuthorizationModelInterface, StoreInterface, TupleKeyInterface};
use OpenFGA\Models\Collections\{AssertionsInterface, ConditionsInterface, TupleKeysInterface, TypeDefinitionsInterface, UserTypeFiltersInterface};
use OpenFGA\Models\Collections\BatchCheckItemsInterface;
use OpenFGA\Models\Enums\{Consistency, OnDuplicateWrites, OnMissingDeletes, SchemaVersion};
use OpenFGA\Results\{FailureInterface, SuccessInterface};
use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface as HttpResponseInterface};

/**
 * OpenFGA Client Interface for relationship-based access control operations.
 *
 * This interface defines the complete API for interacting with OpenFGA services,
 * providing methods for managing stores, authorization models, relationship tuples,
 * and performing authorization checks. The client implements the Result pattern,
 * returning Success or Failure objects instead of throwing exceptions.
 *
 * All operations support OpenFGA's core concepts including stores for data isolation,
 * authorization models for defining permission structures, and relationship tuples
 * for expressing user-object relationships.
 *
 * @see https://openfga.dev/docs/concepts OpenFGA core concepts and authorization model
 * @see https://openfga.dev/docs/getting-started Getting started with OpenFGA
 */
interface ClientInterface
{
    /**
     * Get the client's AuthZEN calls: evaluations, searches and the PDP configuration in the OpenID AuthZEN shape.
     *
     * Use it when a gateway or service already speaks AuthZEN, or to search for the subjects, resources or actions
     * an access question allows. Its calls share this client's HTTP service, authentication, retries and language,
     * and `getLastRequest()` reports their requests as for any other call. The AuthZEN endpoints must be enabled on
     * the OpenFGA server.
     *
     * @return AuthZenInterface A new AuthZEN client on each call, holding no state of its own
     *
     * @example Checking access the AuthZEN way
     * $allowed = $client->authZen()->evaluate(
     *     store: $storeId,
     *     subject: new Subject('user', 'anne'),
     *     action: new Action('viewer'),
     *     resource: new Resource('document', 'roadmap'),
     * )->unwrap()->getDecision();
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     *
     * @see https://openfga.dev/docs/interacting/authzen OpenFGA AuthZEN support
     */
    public function authZen(): AuthZenInterface;

    /**
     * Performs multiple authorization checks in a single batch request.
     *
     * This method allows checking multiple user-object relationships simultaneously
     * for better performance when multiple authorization decisions are needed.
     * Each check in the batch has a correlation ID to map results back to the
     * original requests. The server accepts at most 50 checks per request by default.
     *
     * An empty collection returns a Failure and sends nothing. The server refuses a batch that uses one
     * correlation ID twice.
     *
     * The batch check operation supports the same features as individual checks:
     * contextual tuples, custom contexts, and detailed error information for each check.
     *
     * @param  StoreInterface|string                   $store       The store to check against
     * @param  AuthorizationModelInterface|string|null $model       The authorization model to use, or null for the
     *                                                              store's latest model
     * @param  BatchCheckItemsInterface                $checks      The batch check items; each item's tuple is sent without
     *                                                              its condition, so put the values a condition needs in its
     *                                                              context
     * @param  Consistency|null                        $consistency Override the default consistency level for every check in
     *                                                              the batch, for example Consistency::HIGHER_CONSISTENCY
     * @return FailureInterface|SuccessInterface       Success contains BatchCheckResponseInterface, Failure contains Throwable
     *
     * @example Batch checking multiple permissions efficiently
     * $checks = new BatchCheckItems([
     *     new BatchCheckItem(
     *         tupleKey: new TupleKey('user:anne', 'viewer', 'document:budget'),
     *         correlationId: 'check-anne-viewer'
     *     ),
     *     new BatchCheckItem(
     *         tupleKey: new TupleKey('user:bob', 'editor', 'document:budget'),
     *         correlationId: 'check-bob-editor'
     *     ),
     *     new BatchCheckItem(
     *         tupleKey: new TupleKey('user:charlie', 'owner', 'document:roadmap'),
     *         correlationId: 'check-charlie-owner'
     *     ),
     * ]);
     *
     * $result = $client->batchCheck(
     *     store: 'store-id',
     *     model: 'model-id',
     *     checks: $checks
     * );
     *
     * if ($result->succeeded()) {
     *     $responses = $result->unwrap()->getResult();
     *     foreach ($responses as $correlationId => $response) {
     *         $id = json_encode(substr((string) $correlationId, 0, 1_000), JSON_INVALID_UTF8_SUBSTITUTE);
     *         echo $id . ': ' . ($response->getAllowed() ? 'ALLOWED' : 'DENIED') . "\n";
     *     }
     * }
     *
     * @see https://openfga.dev/docs/api#/Relationship%20Queries/BatchCheck Batch check API reference
     */
    public function batchCheck(
        StoreInterface | string $store,
        AuthorizationModelInterface | string | null $model,
        BatchCheckItemsInterface $checks,
        ?Consistency $consistency = null,
    ): FailureInterface | SuccessInterface;

    /**
     * Checks if a user has a specific relationship with an object.
     *
     * Performs an authorization check to determine if a user has a particular
     * relationship with an object based on the configured authorization model.
     * This is the core operation for making authorization decisions in OpenFGA.
     *
     * @param  StoreInterface|string                   $store            The store to check against
     * @param  AuthorizationModelInterface|string|null $model            The authorization model to use, or null for the
     *                                                                   store's latest model
     * @param  TupleKeyInterface                       $tuple            The relationship to check; a condition on it is
     *                                                                   not sent, so put its values in `$context`
     * @param  bool|null                               $trace            Whether to include a trace in the response
     * @param  object|null                             $context          Additional context for the check
     * @param  TupleKeysInterface|null                 $contextualTuples Additional tuples for contextual evaluation
     * @param  Consistency|null                        $consistency      Override the default consistency level
     * @return FailureInterface|SuccessInterface       Success contains CheckResponseInterface, Failure contains Throwable
     *
     * @example Basic permission check
     * $result = $client->check(
     *     store: 'store-id',
     *     model: 'model-id',
     *     tuple: new TupleKey('user:anne', 'reader', 'document:budget')
     * );
     *
     * if ($result->succeeded()) {
     *     $allowed = $result->unwrap()->getAllowed();
     *     if ($allowed) {
     *         // User has permission
     *     }
     * }
     * @example Check with contextual tuples
     * $contextualTuples = new TupleKeys([
     *     new TupleKey('user:anne', 'member', 'team:finance')
     * ]);
     *
     * $result = $client->check(
     *     store: 'store-id',
     *     model: 'model-id',
     *     tuple: new TupleKey('user:anne', 'reader', 'document:budget'),
     *     contextualTuples: $contextualTuples
     * );
     *
     * @see https://openfga.dev/docs/getting-started/perform-check Performing authorization checks
     */
    public function check(
        StoreInterface | string $store,
        AuthorizationModelInterface | string | null $model,
        TupleKeyInterface $tuple,
        ?bool $trace = null,
        ?object $context = null,
        ?TupleKeysInterface $contextualTuples = null,
        ?Consistency $consistency = null,
    ): FailureInterface | SuccessInterface;

    /**
     * Creates a new authorization model with the given type definitions and conditions.
     *
     * Authorization models define the permission structure for your application,
     * including object types, relationships, and how permissions are computed.
     * Models are immutable once created and identified by a unique ID.
     *
     * @param  StoreInterface|string             $store           The store to create the model in
     * @param  TypeDefinitionsInterface          $typeDefinitions The type definitions for the model
     * @param  ConditionsInterface|null          $conditions      The conditions for the model
     * @param  SchemaVersion                     $schemaVersion   The schema version to use (default: 1.1)
     * @return FailureInterface|SuccessInterface Success contains CreateAuthorizationModelResponseInterface, Failure contains Throwable
     *
     * @example Creating a document authorization model with DSL (recommended)
     * // Using DSL is usually easier than manually building type definitions
     * $dsl = '
     *     model
     *       schema 1.1
     *
     *     type user
     *
     *     type document
     *       relations
     *         define owner: [user]
     *         define editor: [user] or owner
     *         define viewer: [user] or editor
     * ';
     *
     * $authModel = $client->dsl($dsl)->unwrap();
     * $result = $client->createAuthorizationModel(
     *     store: 'store-id',
     *     typeDefinitions: $authModel->getTypeDefinitions()
     * );
     *
     * if ($result->succeeded()) {
     *     $modelId = $result->unwrap()->getModel();
     *     echo "Created model: {$modelId}";
     * }
     *
     * @see https://openfga.dev/docs/getting-started/configure-model Configuring authorization models
     * @see https://openfga.dev/docs/getting-started/immutable-models Understanding model immutability
     */
    public function createAuthorizationModel(
        StoreInterface | string $store,
        TypeDefinitionsInterface $typeDefinitions,
        ?ConditionsInterface $conditions = null,
        SchemaVersion $schemaVersion = SchemaVersion::V1_1,
    ): FailureInterface | SuccessInterface;

    /**
     * Creates a new store with the given name.
     *
     * Stores provide data isolation for different applications or environments.
     * Each store maintains its own authorization models, relationship tuples,
     * and provides complete separation from other stores.
     *
     * Whitespace around the name is removed. A name that is then empty, or longer than
     * 256 characters, returns a Failure and sends nothing.
     *
     * @param  string                            $name The name for the new store, up to 256 characters
     * @return FailureInterface|SuccessInterface Success contains the new StoreInterface, Failure contains Throwable
     *
     * @see https://openfga.dev/docs/getting-started/create-store Creating and managing stores
     */
    public function createStore(
        string $name,
    ): FailureInterface | SuccessInterface;

    /**
     * Deletes a store.
     *
     * It reads the store first, so a store that does not exist returns a Failure that names its ID.
     *
     * @param  StoreInterface|string             $store The store to delete
     * @return FailureInterface|SuccessInterface Success contains null, Failure contains Throwable
     */
    public function deleteStore(
        StoreInterface | string $store,
    ): FailureInterface | SuccessInterface;

    /**
     * Parses a DSL string and returns an AuthorizationModel.
     *
     * The Domain Specific Language (DSL) provides a human-readable way to define
     * authorization models using intuitive syntax for relationships and permissions.
     * This method converts DSL text into a structured authorization model object.
     *
     * DSL over 262,144 bytes, or with more than 100 nested parentheses on a line, is rejected.
     *
     * @param  string                            $dsl The DSL string to parse
     * @return FailureInterface|SuccessInterface Success contains AuthorizationModelInterface, Failure contains Throwable,
     *                                           a SerializationException when the DSL syntax is invalid
     *
     * @example Parse a complete authorization model from DSL
     * $dsl = '
     *     model
     *       schema 1.1
     *
     *     type user
     *
     *     type organization
     *       relations
     *         define member: [user]
     *
     *     type document
     *       relations
     *         define owner: [user]
     *         define editor: [user, organization#member] or owner
     *         define viewer: [user, organization#member] or editor
     * ';
     *
     * $result = $client->dsl($dsl);
     *
     * if ($result->succeeded()) {
     *     $authModel = $result->unwrap();
     *     echo "Parsed model with " . count($authModel->getTypeDefinitions()) . " types";
     * }
     *
     * @see https://openfga.dev/docs/authorization-concepts OpenFGA authorization concepts
     */
    public function dsl(string $dsl): FailureInterface | SuccessInterface;

    /**
     * Runs assertions against an authorization model and reports which ones hold.
     *
     * Use it to test a model before you rely on it, for example in a deployment pipeline. Without
     * `$assertions` it reads the assertions stored for the model, with one request, and runs those, so
     * one call tests a model. Each assertion is checked with its contextual tuples and context, in batch
     * checks of at most 50 assertions per request, so 120 assertions cost three requests.
     *
     * The Success holds an array with `total`, `passed`, `failed`, `success_rate` (the percentage that
     * passed, rounded to two decimals) and `results`, keyed `assertion_0`, `assertion_1` and so on in
     * the order of the assertions. Each result holds `assertion`, `expected`, `actual` (the server's
     * answer, or null when it gave none), `passed` and `error`: the server's message when it could not
     * check that assertion (its error as JSON when it gave no message), a note that the server returned
     * no result for that assertion, or null. The server's text is cut to 8 KiB and its control characters
     * are escaped, so a line break reads `%0A`. An assertion passes only when it has no error and `actual`
     * equals `expected`. Test `failed === 0` to know that every assertion passed: `success_rate` is
     * rounded, so a large suite can read 100.0 while one failed.
     *
     * An empty store ID returns a Failure and sends nothing. An empty `$assertions` collection, and a model
     * with no stored assertions when `$assertions` is null, are each a ClientError::Validation Failure with
     * its own message, and send no check. A failed read of the stored assertions, or a failed batch check,
     * is returned as it is.
     *
     * @param  StoreInterface|string              $store      The store to check against, or its ID
     * @param  AuthorizationModelInterface|string $model      The model to test, or its ID (for example
     *                                                        '01HVMMBCMGZNT3SED4Z17ECXCA')
     * @param  AssertionsInterface|null           $assertions The assertions to run, or null to run the ones
     *                                                        stored for the model
     * @return FailureInterface|SuccessInterface  Success with the counts and each assertion's result, or Failure
     *                                            with error details
     *
     * @example Fail a deployment pipeline when a stored assertion fails
     * $report = $client->executeAssertions(store: $storeId, model: $modelId)->unwrap();
     *
     * foreach ($report['results'] as $result) {
     *     if (! $result['passed']) {
     *         $key = $result['assertion']->getTupleKey();
     *
     *         echo "Failed: {$key->getUser()} {$key->getRelation()} {$key->getObject()}\n";
     *     }
     * }
     *
     * if (0 !== $report['failed']) {
     *     exit(1);
     * }
     *
     * @see https://openfga.dev/docs/api#/Relationship%20Queries/BatchCheck Batch check API reference
     */
    public function executeAssertions(
        StoreInterface | string $store,
        AuthorizationModelInterface | string $model,
        ?AssertionsInterface $assertions = null,
    ): FailureInterface | SuccessInterface;

    /**
     * Expands a relationship on an object into the tree of usersets that grant it.
     *
     * Use it to see why a relationship holds: the tree has the users and usersets written
     * directly on the object, and the relations the model computes it from. It goes one level
     * deep. A userset such as 'group:finance#member' and a computed relation are named, not
     * resolved, so expand them in turn, or use listUsers() for the users themselves.
     *
     * @param  StoreInterface|string                   $store            The store containing the tuple
     * @param  TupleKeyInterface                       $tuple            The tuple to expand; only its relation and
     *                                                                   object are sent
     * @param  AuthorizationModelInterface|string|null $model            The authorization model to use, or null for the
     *                                                                   store's latest model
     * @param  TupleKeysInterface|null                 $contextualTuples Additional tuples for contextual evaluation
     * @param  Consistency|null                        $consistency      Override the default consistency level
     * @return FailureInterface|SuccessInterface       Success contains ExpandResponseInterface, Failure contains Throwable
     */
    public function expand(
        StoreInterface | string $store,
        TupleKeyInterface $tuple,
        AuthorizationModelInterface | string | null $model = null,
        ?TupleKeysInterface $contextualTuples = null,
        ?Consistency $consistency = null,
    ): FailureInterface | SuccessInterface;

    /**
     * Reports which types and relations a model's stored assertions cover.
     *
     * Use it to find the parts of an authorization model your assertions never test. It reads the
     * assertions stored for the model and lists the object types and relations they check, without
     * running them; use executeAssertions() to see whether they pass.
     *
     * The Success holds an array with `total_assertions`, `store_id`, `model_id`, `last_updated` and
     * `coverage_metrics`. `coverage_metrics` holds `types_covered` (such as `document`) and
     * `relations_covered` (each `<type>#<relation>`, such as `document#viewer`), both sorted and listed
     * once, and `coverage_percentage`: the share of the relations the model defines that the assertions
     * check, rounded to two decimals, or 0.0 for a model that defines none. `coverage_percentage` costs a
     * second request, to read the model. `last_updated` is always null, because OpenFGA does not report
     * when assertions were written.
     *
     * A model with no stored assertions reports `total_assertions` 0 and empty lists. An empty store ID
     * returns a Failure and sends nothing. A failed read of the assertions or of the model is returned as
     * it is.
     *
     * @param  StoreInterface|string              $store The store the model belongs to, or its ID
     * @param  AuthorizationModelInterface|string $model The model whose assertions to analyze, or its ID (for
     *                                                   example '01HVMMBCMGZNT3SED4Z17ECXCA')
     * @return FailureInterface|SuccessInterface  Success with the coverage statistics, or Failure with error
     *                                            details
     *
     * @example Report how much of a model its assertions cover
     * $statistics = $client->getAssertionStatistics(store: $storeId, model: $modelId)->unwrap();
     * $metrics = $statistics['coverage_metrics'];
     *
     * echo "{$statistics['total_assertions']} assertions cover {$metrics['coverage_percentage']}% of the model\n";
     *
     * @see https://openfga.dev/docs/api#/Assertions/ReadAssertions Read assertions API reference
     */
    public function getAssertionStatistics(
        StoreInterface | string $store,
        AuthorizationModelInterface | string $model,
    ): FailureInterface | SuccessInterface;

    /**
     * Retrieves an authorization model by ID.
     *
     * @param  StoreInterface|string              $store The store containing the model
     * @param  AuthorizationModelInterface|string $model The model to retrieve
     * @return FailureInterface|SuccessInterface  Success contains GetAuthorizationModelResponseInterface, Failure contains Throwable
     */
    public function getAuthorizationModel(
        StoreInterface | string $store,
        AuthorizationModelInterface | string $model,
    ): FailureInterface | SuccessInterface;

    /**
     * Retrieves the HTTP request the most recent call on the client sent.
     *
     * After a call that sent several requests, such as a non-transactional writeTuples() in
     * chunks, this is the last of them. After a call that sent nothing, such as one with
     * rejected arguments, one whose authentication failed, or dsl(), this is null; it never
     * describes an earlier call. The returned request shows `[redacted]` in place of
     * credential headers, so it is for inspection and not for sending again. A token request
     * to an identity provider is never recorded here.
     *
     * With an HTTP service of your own, passed to the constructor as `httpService`, this and
     * getLastResponse() rely on that service returning the same request instance from its
     * getLastRequest() until it sends another request. Before the client's first call, both
     * return what that service already holds.
     *
     * @return ?HttpRequestInterface The last request the most recent call sent, or null if it sent none
     */
    public function getLastRequest(): ?HttpRequestInterface;

    /**
     * Retrieves the HTTP response to the last request the most recent call on the client sent.
     *
     * This is the response to the request that getLastRequest() returns, so after a call that
     * sent several requests it answers the last of them. A response with an error status, or
     * with a body over the size limit, is still recorded. When that request got no response,
     * for example because the connection failed, this is null. After a call that sent
     * nothing, such as one with rejected arguments, one whose authentication failed, or
     * dsl(), both getLastRequest() and getLastResponse() are null; they never describe an
     * earlier call. A token request to an identity provider, and its response, are never
     * recorded here. With an HTTP service of your own, see getLastRequest() for what this relies on.
     *
     * @return ?HttpResponseInterface The response to the last request the most recent call sent, or null if
     *                                there is none
     */
    public function getLastResponse(): ?HttpResponseInterface;

    /**
     * Retrieves store details by ID.
     *
     * @param  StoreInterface|string             $store The store to retrieve
     * @return FailureInterface|SuccessInterface Success contains GetStoreResponseInterface, Failure contains Throwable
     */
    public function getStore(
        StoreInterface | string $store,
    ): FailureInterface | SuccessInterface;

    /**
     * Counts a store's tuples by object type, relation and user type.
     *
     * Use it to see what a store holds at a glance, such as how many documents have readers or how
     * many grants go to organization members rather than to individual users. It reads every tuple
     * in the store, 100 a page, so a large store costs one request per 100 tuples; pass `$maxItems`
     * to stop after that many tuples.
     *
     * The array holds `total_tuples`, and three maps of counts sorted by key: `types` by object type,
     * `relations` by `<object type>#<relation>` and `users` by user type. A type is the text before
     * the first ':', so 'organization:acme#member' counts as 'organization'. `complete` is true when
     * the counts cover the whole store, and false when `$maxItems` stopped the scan first or is below 1.
     * A page that fails fails the whole call. An empty store ID returns a Failure and sends nothing.
     *
     * @param  StoreInterface|string             $store    The store to count, or its ID (for example
     *                                                     '01HVMMBCMGZNT3SED4Z17ECXCA')
     * @param  int|null                          $maxItems The most tuples to read (for example 1000), or null for all
     * @return FailureInterface|SuccessInterface Success with the statistics array, or Failure with error details
     *
     * @example Count a store's tuples, stopping after 1000
     * $statistics = $client->getTupleStatistics(store: $storeId, maxItems: 1000)->unwrap();
     *
     * $documents = $statistics['types']['document'] ?? 0;
     *
     * echo "{$statistics['total_tuples']} tuples, {$documents} on documents\n";
     *
     * if (! $statistics['complete']) {
     *     echo "Stopped after 1000 tuples\n";
     * }
     *
     * @see https://openfga.dev/docs/api#/Relationship%20Tuples/Read Read tuples API reference
     */
    public function getTupleStatistics(
        StoreInterface | string $store,
        ?int $maxItems = null,
    ): FailureInterface | SuccessInterface;

    /**
     * Lists authorization models in a store with pagination.
     *
     * Each call returns one page, newest model first. A page size below 1 asks for 1, one above 100
     * asks for 100, and null leaves it to the server. An empty store ID returns a Failure and sends nothing.
     *
     * @param  StoreInterface|string             $store             The store to list models from
     * @param  string|null                       $continuationToken Token for pagination
     * @param  int|null                          $pageSize          Maximum number of models per page, from 1 to 100
     * @return FailureInterface|SuccessInterface Success contains ListAuthorizationModelsResponseInterface, Failure contains Throwable
     */
    public function listAuthorizationModels(
        StoreInterface | string $store,
        ?string $continuationToken = null,
        ?int $pageSize = null,
    ): FailureInterface | SuccessInterface;

    /**
     * Lists objects that have a specific relationship with a user.
     *
     * The server returns at most 1,000 objects by default, with nothing to say that it left some out.
     * Use streamedListObjects() when there can be more.
     *
     * @param  StoreInterface|string                   $store            The store to query
     * @param  AuthorizationModelInterface|string|null $model            The authorization model to use, or null for the
     *                                                                   store's latest model
     * @param  string                                  $type             The type of objects to list
     * @param  string                                  $relation         The relationship to check
     * @param  string                                  $user             The user to check relationships for
     * @param  object|null                             $context          Additional context for evaluation
     * @param  TupleKeysInterface|null                 $contextualTuples Additional tuples for contextual evaluation
     * @param  Consistency|null                        $consistency      Override the default consistency level
     * @return FailureInterface|SuccessInterface       Success contains ListObjectsResponseInterface, Failure contains Throwable
     *
     * @example List all documents a user can view
     * $result = $client->listObjects(
     *     store: 'store-id',
     *     model: 'model-id',
     *     type: 'document',
     *     relation: 'viewer',
     *     user: 'user:anne'
     * );
     *
     * if ($result->succeeded()) {
     *     $objects = $result->unwrap()->getObjects();
     *     echo "Anne can view " . count($objects) . " documents:\n";
     *     foreach ($objects as $object) {
     *         echo "- {$object}\n";
     *     }
     * }
     * @example List objects with contextual evaluation
     * // Check what documents anne can edit, considering her team membership
     * $contextualTuples = new TupleKeys([
     *     new TupleKey('user:anne', 'member', 'team:engineering')
     * ]);
     *
     * $result = $client->listObjects(
     *     store: 'store-id',
     *     model: 'model-id',
     *     type: 'document',
     *     relation: 'editor',
     *     user: 'user:anne',
     *     contextualTuples: $contextualTuples
     * );
     */
    public function listObjects(
        StoreInterface | string $store,
        AuthorizationModelInterface | string | null $model,
        string $type,
        string $relation,
        string $user,
        ?object $context = null,
        ?TupleKeysInterface $contextualTuples = null,
        ?Consistency $consistency = null,
    ): FailureInterface | SuccessInterface;

    /**
     * Lists all stores with pagination.
     *
     * Pass a name to find the stores with exactly that name instead of paging through every store.
     *
     * A page size below 1 asks for 1, one above 100 asks for 100, and null leaves it to the server.
     *
     * @param  string|null                       $continuationToken Token for pagination
     * @param  positive-int|null                 $pageSize          Maximum number of stores per page, from 1 to 100
     * @param  string|null                       $name              Return only the stores with exactly this name, for example 'acme'
     * @return FailureInterface|SuccessInterface Success contains ListStoresResponseInterface, Failure contains Throwable
     */
    public function listStores(
        ?string $continuationToken = null,
        ?int $pageSize = null,
        ?string $name = null,
    ): FailureInterface | SuccessInterface;

    /**
     * Lists changes to relationship tuples in a store.
     *
     * A page size below 1 asks for 1, one above 100 asks for 100, and null leaves it to the server.
     *
     * @param  StoreInterface|string             $store             The store to list changes for
     * @param  string|null                       $continuationToken Token for pagination
     * @param  positive-int|null                 $pageSize          Maximum number of changes per page, from 1 to 100
     * @param  string|null                       $type              Filter changes by type
     * @param  DateTimeImmutable|null            $startTime         Only include changes at or after this time (inclusive)
     * @return FailureInterface|SuccessInterface Success contains ListTupleChangesResponseInterface, Failure contains Throwable
     */
    public function listTupleChanges(
        StoreInterface | string $store,
        ?string $continuationToken = null,
        ?int $pageSize = null,
        ?string $type = null,
        ?DateTimeImmutable $startTime = null,
    ): FailureInterface | SuccessInterface;

    /**
     * Lists users that have a specific relationship with an object.
     *
     * The server returns at most 1,000 users by default, with nothing to say that it left some out.
     *
     * @param  StoreInterface|string                   $store            The store to query
     * @param  AuthorizationModelInterface|string|null $model            The authorization model to use, or null for the
     *                                                                   store's latest model
     * @param  string                                  $object           The object to check relationships for
     * @param  string                                  $relation         The relationship to check
     * @param  UserTypeFiltersInterface                $userFilters      The type of user to include; OpenFGA v1.23.1 accepts
     *                                                                   exactly one filter per request
     * @param  object|null                             $context          Additional context for evaluation
     * @param  TupleKeysInterface|null                 $contextualTuples Additional tuples for contextual evaluation
     * @param  Consistency|null                        $consistency      Override the default consistency level
     * @return FailureInterface|SuccessInterface       Success contains ListUsersResponseInterface, Failure contains Throwable
     *
     * @example List all users who can view a document
     * $userFilters = new UserTypeFilters([
     *     new UserTypeFilter('user') // Includes users who have access through a group
     * ]);
     *
     * $result = $client->listUsers(
     *     store: 'store-id',
     *     model: 'model-id',
     *     object: 'document:budget',
     *     relation: 'viewer',
     *     userFilters: $userFilters
     * );
     *
     * if ($result->succeeded()) {
     *     $users = $result->unwrap()->getUsers();
     *     echo "Users who can view the budget document:\n";
     *     foreach ($users as $user) {
     *         echo "- {$user->getObject()}\n";
     *     }
     * }
     * @example Find both users and groups with access, with one call per type
     * $editors = [];
     *
     * foreach ([new UserTypeFilter('user'), new UserTypeFilter('group', 'member')] as $filter) {
     *     $editors[$filter->getType()] = $client->listUsers(
     *         store: 'store-id',
     *         model: 'model-id',
     *         object: 'document:sensitive',
     *         relation: 'editor',
     *         userFilters: new UserTypeFilters([$filter])
     *     )->unwrap()->getUsers();
     * }
     */
    public function listUsers(
        StoreInterface | string $store,
        AuthorizationModelInterface | string | null $model,
        string $object,
        string $relation,
        UserTypeFiltersInterface $userFilters,
        ?object $context = null,
        ?TupleKeysInterface $contextualTuples = null,
        ?Consistency $consistency = null,
    ): FailureInterface | SuccessInterface;

    /**
     * Retrieves assertions for an authorization model.
     *
     * @param  StoreInterface|string              $store The store containing the model
     * @param  AuthorizationModelInterface|string $model The model to get assertions for
     * @return FailureInterface|SuccessInterface  Success contains ReadAssertionsResponseInterface, Failure contains Throwable
     */
    public function readAssertions(
        StoreInterface | string $store,
        AuthorizationModelInterface | string $model,
    ): FailureInterface | SuccessInterface;

    /**
     * Reads relationship tuples from a store with optional filtering and pagination.
     *
     * A page size below 1 asks for 1, one above 100 asks for 100, and null leaves it to the server.
     *
     * @param  StoreInterface|string             $store             The store to read from
     * @param  ?TupleKeyInterface                $tuple             Filter tuples by this key (return all if null); a condition
     *                                                              on it is not sent
     * @param  string|null                       $continuationToken Token for pagination
     * @param  positive-int|null                 $pageSize          Maximum number of tuples per page, from 1 to 100
     * @param  Consistency|null                  $consistency       Override the default consistency level
     * @return FailureInterface|SuccessInterface Success contains ReadTuplesResponseInterface, Failure contains Throwable
     */
    public function readTuples(
        StoreInterface | string $store,
        ?TupleKeyInterface $tuple = null,
        ?string $continuationToken = null,
        ?int $pageSize = null,
        ?Consistency $consistency = null,
    ): FailureInterface | SuccessInterface;

    /**
     * Streams objects that a user has a specific relationship with.
     *
     * Returns all objects of a given type that the specified user has a relationship
     * with, using a streaming response for memory-efficient processing of large result sets.
     * This is ideal for handling thousands of objects without loading them all into memory.
     *
     * An error status from the server, such as 401 or 500, returns a Failure before anything
     * is iterated. While you iterate, the generator delivers each object as it arrives and then
     * throws a NetworkException when the stream carries an error, fails while it is read, or
     * stops sending without ending: at once when the stream reports a read timeout, otherwise
     * after 100 empty reads in a row. Objects delivered before the exception stay valid.
     * A line longer than 1 MiB throws a SerializationException. Dropping the generator after you started
     * reading it, but before its end, closes the response's body.
     *
     * @param  StoreInterface|string                   $store            The store to query
     * @param  AuthorizationModelInterface|string|null $model            The authorization model to use, or null for the
     *                                                                   store's latest model
     * @param  string                                  $type             The object type to find
     * @param  string                                  $relation         The relationship to check
     * @param  string                                  $user             The user to check relationships for
     * @param  object|null                             $context          Additional context for evaluation
     * @param  TupleKeysInterface|null                 $contextualTuples Additional tuples for contextual evaluation
     * @param  Consistency|null                        $consistency      Override the default consistency level
     * @return FailureInterface|SuccessInterface       Success contains Generator<StreamedListObjectsResponseInterface>, Failure contains Throwable
     */
    public function streamedListObjects(
        StoreInterface | string $store,
        AuthorizationModelInterface | string | null $model,
        string $type,
        string $relation,
        string $user,
        ?object $context = null,
        ?TupleKeysInterface $contextualTuples = null,
        ?Consistency $consistency = null,
    ): FailureInterface | SuccessInterface;

    /**
     * Checks whether a specific tuple is stored.
     *
     * Use it to find out whether a relationship was written directly, such as whether anne was made
     * a reader of a document. It reads stored tuples only and does not evaluate the model, so a
     * relationship that only follows from other tuples is not found; use check() for that.
     *
     * The answer costs one read, with the tuple's user, relation and object as the filter. The match
     * is exact: a userset such as 'organization:acme#member' or a wildcard such as 'user:*' matches
     * only a tuple written with that same user. A condition on the key is neither sent nor compared.
     * An empty user, relation or object, or an empty store ID, returns a Failure and sends nothing.
     *
     * @param  StoreInterface|string             $store The store to look in, or its ID (for example
     *                                                  '01HVMMBCMGZNT3SED4Z17ECXCA')
     * @param  TupleKeyInterface                 $tuple The tuple (for example user:anne reader document:roadmap)
     * @return FailureInterface|SuccessInterface Success with true when the tuple is stored and false when it is not,
     *                                           or Failure with error details
     *
     * @example Check whether a reader tuple was written
     * $isReader = $client
     *     ->tupleExists(store: $storeId, tuple: tuple('user:anne', 'reader', 'document:roadmap'))
     *     ->unwrap();
     *
     * if (! $isReader) {
     *     echo "No reader tuple was written for anne\n";
     * }
     *
     * @see https://openfga.dev/docs/api#/Relationship%20Tuples/Read Read tuples API reference
     */
    public function tupleExists(
        StoreInterface | string $store,
        TupleKeyInterface $tuple,
    ): FailureInterface | SuccessInterface;

    /**
     * Replaces the assertions stored for an authorization model.
     *
     * To add one, read the stored assertions first and write them all. An empty collection, or an empty
     * store ID, returns a Failure and sends nothing.
     *
     * @param  StoreInterface|string              $store      The store containing the model
     * @param  AuthorizationModelInterface|string $model      The model whose assertions to replace
     * @param  AssertionsInterface                $assertions The assertions to store
     * @return FailureInterface|SuccessInterface  Success contains true, Failure contains Throwable
     */
    public function writeAssertions(
        StoreInterface | string $store,
        AuthorizationModelInterface | string $model,
        AssertionsInterface $assertions,
    ): FailureInterface | SuccessInterface;

    /**
     * Writes or deletes relationship tuples in a store.
     *
     * This method supports both transactional (all-or-nothing) and non-transactional
     * (independent chunks) modes. In transactional mode, all operations must succeed
     * or the entire request fails, and one call holds at most 100 writes and deletes
     * together; a larger one returns a Failure and sends nothing. In non-transactional
     * mode, the operations are split into chunks, and each chunk is applied or refused
     * as a whole. The call is then a Success when the server confirmed at least one
     * chunk, so check `isCompleteSuccess()` on the response.
     *
     * In non-transactional mode, a chunk is sent again only when the server
     * answers 409, 429, or 5xx, up to `maxRetries` times (at most 10). The
     * first retry waits `retryDelaySeconds` and each later one twice as long,
     * unless the answer carries a readable `Retry-After`, whose wait replaces it.
     * No wait is longer than 30 seconds. A chunk is never sent again after a
     * connection failure, because the server may already have applied it.
     *
     * `maxParallelRequests` sends up to that many chunks at once only when the
     * PSR-18 client also implements HTTPlug's `HttpAsyncClient`, such as Guzzle 7
     * with `php-http/guzzle7-adapter`, or Symfony's `HttplugClient` with
     * `guzzlehttp/promises`. With any other client, chunks are sent one after
     * another. Results are reported in chunk order either way.
     *
     * Without a model, the server uses the store's latest model. An empty model
     * ID fails with ClientError::Validation and sends nothing.
     *
     * The server fails a write of a tuple that already exists and a delete of a
     * tuple that does not. `onDuplicateWrites: OnDuplicateWrites::IGNORE` skips a
     * tuple already stored with the same condition; one stored with a different
     * condition still fails. `onMissingDeletes: OnMissingDeletes::IGNORE` skips a
     * tuple that does not exist. Every chunk of a non-transactional write carries
     * the same settings.
     *
     * @param  StoreInterface|string                   $store               The store to modify
     * @param  AuthorizationModelInterface|string|null $model               The authorization model to use; null for
     *                                                                      the store's latest model
     * @param  TupleKeysInterface|null                 $writes              Tuples to write; one that is already stored fails
     *                                                                      the write unless `$onDuplicateWrites` skips it
     * @param  TupleKeysInterface|null                 $deletes             Tuples to delete, identified by user, relation
     *                                                                      and object; a condition on them is not sent
     * @param  bool                                    $transactional       Whether to use transactional mode (default: true)
     * @param  int                                     $maxParallelRequests Chunks sent at once when the HTTP client can send
     *                                                                      asynchronously, 1 to 20 (non-transactional only, default: 1)
     * @param  int                                     $maxTuplesPerChunk   Maximum tuples per chunk, 1 to 100 (non-transactional
     *                                                                      only, default: 100)
     * @param  int                                     $maxRetries          Chunk retries, 0 to 10 (default: 0)
     * @param  float                                   $retryDelaySeconds   Retry wait in seconds, up to 30 (default: 1.0)
     * @param  bool                                    $stopOnFirstError    Stop on first error (non-transactional only, default: false)
     * @param  OnDuplicateWrites|null                  $onDuplicateWrites   How the server treats a write of a tuple
     *                                                                      already stored; null or Error fails, Ignore
     *                                                                      skips it only when its condition matches
     * @param  OnMissingDeletes|null                   $onMissingDeletes    How the server treats a delete of a tuple that
     *                                                                      does not exist; null or Error fails, Ignore
     *                                                                      skips it
     * @return FailureInterface|SuccessInterface       Success contains WriteTuplesResponseInterface, Failure contains Throwable
     *
     * @example Transactional write (all-or-nothing)
     * // Create relationships - all succeed or all fail together
     * $writes = new TupleKeys([
     *     new TupleKey('user:anne', 'owner', 'document:budget'),
     *     new TupleKey('user:bob', 'viewer', 'document:budget'),
     *     new TupleKey('user:charlie', 'editor', 'document:roadmap'),
     * ]);
     *
     * $result = $client->writeTuples(
     *     store: 'store-id',
     *     model: 'model-id',
     *     writes: $writes
     * );
     *
     * if ($result->succeeded()) {
     *     echo "Successfully wrote " . count($writes) . " relationships";
     * }
     * @example Non-transactional batch processing
     * // Process large datasets with parallel execution and partial success handling
     * $writes = new TupleKeys([
     *     // ... hundreds or thousands of tuples
     * ]);
     *
     * $result = $client->writeTuples(
     *     store: 'store-id',
     *     model: 'model-id',
     *     writes: $writes,
     *     transactional: false,
     *     maxParallelRequests: 5,
     *     maxTuplesPerChunk: 50,
     *     maxRetries: 2
     * );
     *
     * $result->success(function($response) {
     *     if ($response->isCompleteSuccess()) {
     *         echo "All operations succeeded\n";
     *     } elseif ($response->isPartialSuccess()) {
     *         echo "Partial success: {$response->getSuccessfulChunks()}/{$response->getTotalChunks()} chunks\n";
     *         foreach ($response->getErrors() as $error) {
     *             echo "Error: " . $error->getMessage() . "\n";
     *         }
     *     }
     * });
     * @example Updating permissions by adding and removing tuples
     * $writes = new TupleKeys([
     *     new TupleKey('user:anne', 'editor', 'document:budget'), // Promote anne to editor
     * ]);
     *
     * $deletes = new TupleKeys([
     *     new TupleKey('user:bob', 'viewer', 'document:budget'), // Remove bob's access
     * ]);
     *
     * $client->writeTuples(
     *     store: 'store-id',
     *     model: 'model-id',
     *     writes: $writes,
     *     deletes: $deletes
     * );
     * @example Replaying a sync that may have partly reached the server
     * $client->writeTuples(
     *     store: 'store-id',
     *     writes: $writes,
     *     deletes: $deletes,
     *     onDuplicateWrites: OnDuplicateWrites::IGNORE,
     *     onMissingDeletes: OnMissingDeletes::IGNORE,
     * );
     */
    public function writeTuples(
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
