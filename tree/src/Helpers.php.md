[evansims/openfga-php](../../README.md) / [src](README.md) / `Helpers.php`

# `src/Helpers.php`

**100.0%** of lines covered: 257 of 257.

[View on GitHub](https://github.com/evansims/openfga-php/blob/3e3e6b4db0466c6a253835d5cd7c16b6f6e3e693/src/Helpers.php) at `3e3e6b4`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-16 | no change | 100.0% | [#159 feat: request parity with OpenFGA v1.23.1](https://github.com/evansims/openfga-php/pull/159) |

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA;
      6
      7         use Closure;
      8         use DateTimeImmutable;
      9         use Generator;
     10         use InvalidArgumentException;
     11         use OpenFGA\Context\Context;
     12         use OpenFGA\Exceptions\{ClientError, ClientException, ClientThrowable, NetworkException};
     13         use OpenFGA\Models\{
     14             AuthorizationModelInterface,
     15             BatchCheckItem,
     16             BatchCheckItemInterface,
     17             RelationshipConditionInterface,
     18             StoreInterface,
     19             TupleChangeInterface,
     20             TupleKey,
     21             TupleKeyInterface,
     22             UserObjectInterface,
     23             UserTypeFilter,
     24             UserTypeFilterInterface,
     25         };
     26         use OpenFGA\Models\Collections\{TupleKeys, TupleKeysInterface, UserTypeFilters, UserTypeFiltersInterface};
     27         use OpenFGA\Models\Enums\{Consistency, OnDuplicateWrites, OnMissingDeletes};
     28         use OpenFGA\Network\ContinuationTokens;
     29         use OpenFGA\Responses\{WriteTuplesResponse, WriteTuplesResponseInterface};
     30         use OpenFGA\Results\{Failure, FailureInterface, ResultInterface, Success, SuccessInterface};
     31         use OpenFGA\{Translation\Translator};
     32         use ReflectionException;
     33         use Throwable;
     34
     35         use function is_string;
     36
     37         // ==============================================================================
     38         // Models Helpers
     39         // ==============================================================================
     40
     41         /**
     42          * Helper for creating a TupleKey representing a relationship between a user and object.
     43          *
     44          * TupleKeys are fundamental to OpenFGA, representing specific relationships between
     45          * users and objects. This helper provides a convenient way to create these relationships
     46          * with optional conditional logic.
     47          *
     48          * To make the relationship conditional, pass a `RelationshipCondition` naming a condition of the
     49          * authorization model, with any context to store with the tuple:
     50          * `tuple('user:anne', 'viewer', 'document:1', new RelationshipCondition('in_region', ['allowed' => ['us']]))`.
     51          *
     52          * @param string                              $user      The user identifier (for example, 'user:alice',
     53          *                                                       'team:administrator')
     54          * @param string                              $relation  The relationship type (for example, 'viewer', 'owner',
     55          *                                                       'member')
     56          * @param string                              $object    The object identifier (for example, 'document:1',
     57          *                                                       'folder:shared')
     58          * @param RelationshipConditionInterface|null $condition Optional condition the relationship is written with,
     59          *                                                       for example `new RelationshipCondition('in_region')`
     60          *
     61          * @throws ClientException          If the user or object identifier format is invalid
     62          * @throws InvalidArgumentException If translation parameters are invalid
     63          * @throws ReflectionException      If exception location capture fails
     64          *
     65          * @return TupleKeyInterface The created tuple key
     66          *
     67          * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
     68          */
     69         function tuple(
     70             string $user,
     71             string $relation,
     72             string $object,
     73             ?RelationshipConditionInterface $condition = null,
     74         ): TupleKeyInterface {
+    75   189x      return new TupleKey($user, $relation, $object, $condition);
     76         }
     77
     78         /**
     79          * Helper for creating a TupleKeys collection from multiple TupleKey objects.
     80          *
     81          * This helper simplifies the creation of TupleKeys collections for batch operations
     82          * like writing multiple relationships or providing contextual tuples for authorization
     83          * checks.
     84          *
     85          * @param TupleKey ...$tuples Variable number of TupleKey objects to include in the collection
     86          *
     87          * @throws InvalidArgumentException If tuple validation fails
     88          * @throws ReflectionException      If exception location capture fails
     89          * @throws ClientThrowable          If collection creation fails
     90          *
     91          * @return TupleKeysInterface The created collection of tuple keys
     92          *
     93          * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
     94          */
     95         function tuples(TupleKey ...$tuples): TupleKeysInterface
     96         {
+    97    98x      return new TupleKeys($tuples);
     98         }
     99
    100         /**
    101          * Helper for creating a BatchCheckItem for batch authorization checks.
    102          *
    103          * This helper simplifies the creation of BatchCheckItem instances for use with
    104          * the batchCheck API endpoint. It provides a convenient way to create individual
    105          * check items with optional context and contextual tuples. When no correlation ID
    106          * is provided, one is automatically generated based on the tuple key.
    107          *
    108          * You can pass either a TupleKey object or individual user, relation, and object parameters:
    109          *
    110          * @param ?string                         $correlation      Optional unique identifier for this check (max 36 chars,
    111          *                                                          alphanumeric + hyphens)
    112          * @param ?TupleKeyInterface              $tuple            Optional pre-built tuple key to check
    113          * @param ?string                         $user             Optional user identifier (required if $tuple not provided)
    114          * @param ?string                         $relation         Optional relation (required if $tuple not provided)
    115          * @param ?string                         $object           Optional object identifier (required if $tuple not provided)
    116          * @param ?RelationshipConditionInterface $condition        Not sent: a check takes no condition on the checked
    117          *                                                          tuple, so put the values a condition needs in `$context`
    118          * @param ?TupleKeysInterface             $contextualTuples Optional contextual tuples for this check
    119          * @param ?object                         $context          Optional context object for this check
    120          *
    121          * @throws ClientThrowable          If the correlation ID is invalid
    122          * @throws InvalidArgumentException If neither tuple nor user/relation/object parameters are provided
    123          * @throws ReflectionException      If exception location capture fails
    124          *
    125          * @return BatchCheckItemInterface The created batch check item
    126          *
    127          * @example Using with a TupleKey object
    128          * check('correlation-id', $tuple, contextualTuples: $contextualTuples, context: $context)
    129          * @example Using with individual parameters
    130          * check('correlation-id', user: 'user:anne', relation: 'viewer', object: 'document:budget')
    131          * @example Using with auto-generated correlation
    132          * check(user: 'user:anne', relation: 'viewer', object: 'document:budget')
    133          *
    134          * @see https://openfga.dev/docs/getting-started/perform-check#02-calling-check-api Checking permissions
    135          */
    136         function check(
    137             ?string $correlation = null,
    138             ?TupleKeyInterface $tuple = null,
    139             ?string $user = null,
    140             ?string $relation = null,
    141             ?string $object = null,
    142             ?RelationshipConditionInterface $condition = null,
    143             ?TupleKeysInterface $contextualTuples = null,
    144             ?object $context = null,
    145         ): BatchCheckItemInterface {
    146             // Determine the tuple to use
+   147    16x      if ($tuple instanceof TupleKeyInterface) {
+   148    11x          $tupleKey = $tuple;
    149             } else {
    150                 // Build TupleKey from individual parameters
+   151     5x          if (null === $user || null === $relation || null === $object) {
+   152     1x              throw new InvalidArgumentException('Either $tuple must be provided, or all of $user, $relation, and $object must be provided');
    153                 }
    154
+   155     4x          $tupleKey = new TupleKey($user, $relation, $object, $condition);
    156             }
    157
    158             // Auto-generate correlation ID if not provided
+   159    15x      if (null === $correlation) {
+   160     4x          $correlation = substr(hash('sha256', $tupleKey->getUser() . ':' . $tupleKey->getRelation() . ':' . $tupleKey->getObject()), 0, 36);
    161             }
    162
+   163    15x      return new BatchCheckItem($tupleKey, $correlation, $contextualTuples, $context);
    164         }
    165
    166         /**
    167          * Helper for performing batch tuple write operations using a client.
    168          *
    169          * This helper provides a convenient way to perform large-scale tuple operations
    170          * that automatically handle chunking and provide detailed results about the
    171          * success or failure of each chunk. It's designed to work with the non-transaction
    172          * mode similar to the OpenFGA Go SDK.
    173          *
    174          * A chunk is sent again only when the server answers 409, 429, or 5xx, up to
    175          * `maxRetries` times (at most 10). The first retry waits `retryDelaySeconds`
    176          * and each later one twice as long, unless the answer carries a readable
    177          * `Retry-After`, whose wait replaces it. No wait is longer than 30 seconds. A
    178          * chunk is never sent again after a connection failure, because the server may
    179          * already have applied it.
    180          *
    181          * `maxParallelRequests` sends up to that many chunks at once only when the
    182          * PSR-18 client also implements HTTPlug's `HttpAsyncClient`, such as Guzzle 7
    183          * with `php-http/guzzle7-adapter`, or Symfony's `HttplugClient` with
    184          * `guzzlehttp/promises`. With any other client, chunks are sent one after
    185          * another. Results are reported in chunk order either way.
    186          *
    187          * Parameters can be omitted when using the context() helper, which provides
    188          * ambient values for client, store, and model.
    189          * Without a model here or in the context, the server uses the store's latest model.
    190          *
    191          * @param ?ClientInterface                        $client              The OpenFGA client (optional if in context)
    192          * @param StoreInterface|string|null              $store               The store to operate on (optional if in context)
    193          * @param AuthorizationModelInterface|string|null $model               The authorization model to use (optional; null
    194          *                                                                     for the store's latest model)
    195          * @param TupleKeysInterface|null                 $writes              Collection of tuples to write
    196          * @param TupleKeysInterface|null                 $deletes             Collection of tuples to delete, identified by
    197          *                                                                     user, relation and object; a condition on them
    198          *                                                                     is not sent
    199          * @param int                                     $maxParallelRequests Chunks sent at once when the HTTP client can send
    200          *                                                                     asynchronously, 1 to 20 (default: 1)
    201          * @param int                                     $maxTuplesPerChunk   Maximum tuples per chunk (default: 100)
    202          * @param int                                     $maxRetries          Chunk retries, 0 to 10 (default: 0)
    203          * @param float                                   $retryDelaySeconds   Retry wait in seconds, up to 30 (default: 1.0)
    204          * @param bool                                    $stopOnFirstError    Stop processing remaining chunks on first error (default: false)
    205          * @param OnDuplicateWrites|null                  $onDuplicateWrites   How the server treats a write of a tuple
    206          *                                                                     already stored; null or Error fails, Ignore
    207          *                                                                     skips it only when its condition matches
    208          * @param OnMissingDeletes|null                   $onMissingDeletes    How the server treats a delete of a tuple that
    209          *                                                                     does not exist; null or Error fails, Ignore
    210          *                                                                     skips it
    211          *
    212          * @throws ClientException If the client or store is missing and not available in context
    213          * @throws Throwable       If the batch operation fails completely
    214          *
    215          * @return WriteTuplesResponseInterface The result of the batch operation
    216          *
    217          * @example Processing a large batch of tuple operations with explicit parameters
    218          * $writeTuples = tuples(
    219          *     tuple('user:anne', 'viewer', 'document:1'),
    220          *     tuple('user:bob', 'viewer', 'document:2'),
    221          *     // ... hundreds more tuples
    222          * );
    223          *
    224          * $result = writes($client, $store, $model, writes: $writeTuples);
    225          * echo "Success rate: " . ($result->getSuccessRate() * 100) . "%\n";
    226          * @example Using with context (no explicit client/store/model needed)
    227          * context(function() {
    228          *     $writeTuples = tuples(
    229          *         tuple('user:anne', 'viewer', 'document:1'),
    230          *         tuple('user:bob', 'viewer', 'document:2')
    231          *     );
    232          *     return writes(writes: $writeTuples);
    233          * }, client: $client, store: $store, model: $model);
    234          *
    235          * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
    236          */
    237         function writes(
    238             ?ClientInterface $client = null,
    239             StoreInterface | string | null $store = null,
    240             AuthorizationModelInterface | string | null $model = null,
    241             ?TupleKeysInterface $writes = null,
    242             ?TupleKeysInterface $deletes = null,
    243             int $maxParallelRequests = 1,
    244             int $maxTuplesPerChunk = 100,
    245             int $maxRetries = 0,
    246             float $retryDelaySeconds = 1.0,
    247             bool $stopOnFirstError = false,
    248             ?OnDuplicateWrites $onDuplicateWrites = null,
    249             ?OnMissingDeletes $onMissingDeletes = null,
    250         ): WriteTuplesResponseInterface {
    251             // Fall back to context if parameters not provided
+   252     4x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+   253     4x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+   254     4x      $model ??= Context::getModel();
    255
    256             /** @var WriteTuplesResponse */
+   257     4x      return $client->writeTuples(
+   258     4x          store: $store,
+   259     4x          model: $model,
+   260     4x          writes: $writes,
+   261     4x          deletes: $deletes,
+   262     4x          transactional: false,
+   263     4x          maxParallelRequests: $maxParallelRequests,
+   264     4x          maxTuplesPerChunk: $maxTuplesPerChunk,
+   265     4x          maxRetries: $maxRetries,
+   266     4x          retryDelaySeconds: $retryDelaySeconds,
+   267     4x          stopOnFirstError: $stopOnFirstError,
+   268     4x          onDuplicateWrites: $onDuplicateWrites,
+   269     4x          onMissingDeletes: $onMissingDeletes,
+   270     4x      )->unwrap();
    271         }
    272
    273         /**
    274          * Create a store and return its ID.
    275          *
    276          * Convenience helper for creating a new OpenFGA store. Stores provide data isolation
    277          * and are the top-level container for authorization models and relationship tuples.
    278          *
    279          * Parameters can be omitted when using the context() helper, which provides
    280          * ambient values for client.
    281          *
    282          * @param string           $name   The name of the store to create
    283          * @param ?ClientInterface $client An OpenFGA client instance (optional if in context)
    284          *
    285          * @throws ClientException If required parameters are missing and not available in context
    286          * @throws Throwable       If the store creation fails
    287          *
    288          * @return string The unique ID of the created store
    289          *
    290          * @example Creating a store with explicit client
    291          * $storeId = store('my-app-store', $client);
    292          * @example Using with context (no explicit client needed)
    293          * context(function() {
    294          *     return store('my-app-store');
    295          * }, client: $client);
    296          *
    297          * @see https://openfga.dev/docs/getting-started/create-store Creating and managing stores
    298          */
    299         function store(string $name, ?ClientInterface $client = null): string
    300         {
    301             // Fall back to context if parameters not provided
+   302     3x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
    303
    304             /** @var Responses\CreateStoreResponseInterface $response */
+   305     3x      $response = $client->createStore(name: $name)
+   306     3x          ->unwrap();
    307
+   308     2x      return $response->getId();
    309         }
    310
    311         /**
    312          * Define an authorization model using the OpenFGA DSL.
    313          *
    314          * Parameters can be omitted when using the context() helper, which provides
    315          * ambient values for client.
    316          *
    317          * DSL over 262,144 bytes, or with more than 100 nested parentheses on a line, is rejected.
    318          *
    319          * @param string           $dsl    The authorization model DSL
    320          * @param ?ClientInterface $client An OpenFGA client (optional if in context)
    321          *
    322          * @throws ClientException If required parameters are missing and not available in context
    323          * @throws Throwable       If the authorization model creation fails
    324          *
    325          * @return AuthorizationModelInterface The authorization model
    326          *
    327          * @example Creating DSL model with explicit client
    328          * $model = dsl($dslString, $client);
    329          * @example Using with context (no explicit client needed)
    330          * context(function() use ($dslString) {
    331          *     return dsl($dslString);
    332          * }, client: $client);
    333          *
    334          * @see https://openfga.dev/docs/configuration-language
    335          */
    336         function dsl(string $dsl, ?ClientInterface $client = null): AuthorizationModelInterface
    337         {
    338             // Fall back to context if parameters not provided
+   339     5x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
    340
    341             /** @var AuthorizationModelInterface */
+   342     5x      return $client->dsl($dsl)
+   343     5x          ->unwrap();
    344         }
    345
    346         // ==============================================================================
    347         // Results Helpers
    348         // ==============================================================================
    349
    350         /**
    351          * Helper for executing a Closure safely or unwrapping a Result.
    352          *
    353          * This helper provides a unified way to work with both closures and Result objects,
    354          * implementing the Result pattern used throughout the OpenFGA SDK. When passed a
    355          * closure, it safely executes it and wraps the result. When passed a Result, it
    356          * unwraps successful values or throws failures.
    357          *
    358          * @param Closure(): mixed|ResultInterface $context The closure to execute or Result to unwrap
    359          *
    360          * @throws Throwable if a `Failure` ResultInterface is passed and needs to be unwrapped
    361          *
    362          * @return mixed The result value or wrapped Result
    363          */
    364         function result(ResultInterface | Closure $context): mixed
    365         {
+   366     9x      if ($context instanceof Closure) {
    367                 try {
    368                     /** @var mixed $out */
+   369     7x              $out = $context();
    370
+   371     5x              return $out instanceof ResultInterface ? $out : new Success($out);
+   372     2x          } catch (Throwable $t) {
+   373     2x              return new Failure($t);
    374                 }
    375             }
    376
+   377     2x      if ($context->failed()) {
+   378     1x          throw $context->err();
    379             }
    380
+   381     1x      return $context->val();
    382         }
    383
    384         /**
    385          * Helper for unwrapping a `Success` or returning a default value.
    386          *
    387          * @param ResultInterface             $result
    388          * @param callable(mixed): mixed|null $fn
    389          *
    390          * @throws Throwable If result is a failure and no fallback is provided
    391          */
    392         function unwrap(ResultInterface $result, ?callable $fn = null): mixed
    393         {
+   394     6x      return $result->unwrap($fn);
    395         }
    396
    397         /**
    398          * Helper for executing a callback on a `Success`.
    399          *
    400          * @param ResultInterface            $result
    401          * @param callable(mixed): void|null $fn
    402          *
    403          * @throws Throwable Any exception thrown by the callback or result access
    404          */
    405         function success(ResultInterface $result, ?callable $fn = null): bool
    406         {
+   407     7x      if ($result->succeeded()) {
+   408     5x          if (null !== $fn) {
+   409     2x              $fn($result->val());
    410                 }
    411
+   412     5x          return true;
    413             }
    414
+   415     3x      return false;
    416         }
    417
    418         /**
    419          * Helper for executing a callback on a `Failure`.
    420          *
    421          * @param ResultInterface                $result
    422          * @param callable(Throwable): void|null $fn
    423          *
    424          * @throws Throwable Any exception thrown by the callback or result access
    425          */
    426         function failure(ResultInterface $result, ?callable $fn = null): bool
    427         {
+   428     6x      if ($result->failed()) {
+   429     3x          if (null !== $fn) {
+   430     1x              $fn($result->err());
    431                 }
    432
+   433     3x          return true;
    434             }
    435
+   436     4x      return false;
    437         }
    438
    439         /**
    440          * Helper for creating a `Success`.
    441          *
    442          * @param mixed $value
    443          */
    444         function ok(mixed $value): SuccessInterface
    445         {
+   446     4x      return new Success($value);
    447         }
    448
    449         /**
    450          * Helper for creating a `Failure`.
    451          *
    452          * @param Throwable $error
    453          */
    454         function err(Throwable $error): FailureInterface
    455         {
+   456     2x      return new Failure($error);
    457         }
    458
    459         // ==============================================================================
    460         // Requests Helpers
    461         // ==============================================================================
    462
    463         /**
    464          * Write relationship tuples in the simplest way possible.
    465          *
    466          * This helper provides the most straightforward way to write tuples to OpenFGA.
    467          * By default, it uses transactional mode (all-or-nothing). For bulk operations
    468          * with partial success handling, use the `writes()` helper instead.
    469          *
    470          * Parameters can be omitted when using the context() helper, which provides
    471          * ambient values for client, store, and model.
    472          * Without a model here or in the context, the server uses the store's latest model.
    473          *
    474          * @param TupleKeyInterface|TupleKeysInterface    $tuples            The tuple(s) to write
    475          * @param ?ClientInterface                        $client            The OpenFGA client (optional if in context)
    476          * @param StoreInterface|string|null              $store             The store to write to (optional if in context)
    477          * @param AuthorizationModelInterface|string|null $model             The authorization model to use (optional; null
    478          *                                                                   for the store's latest model)
    479          * @param bool                                    $transactional     Whether to use transactional mode (default: true)
    480          * @param OnDuplicateWrites|null                  $onDuplicateWrites How the server treats a tuple already stored;
    481          *                                                                   null or Error fails, Ignore skips it only when
    482          *                                                                   its condition matches
    483          *
    484          * @throws ClientException If the client or store is missing and not available in context
    485          * @throws Throwable       If the write operation fails, including any failed chunk of a non-transactional write
    486          *
    487          * @example Writing a single tuple with explicit parameters
    488          * write(tuple('user:anne', 'reader', 'document:budget'), $client, $store, $model);
    489          * @example Writing multiple tuples transactionally
    490          * write(tuples(
    491          *     tuple('user:anne', 'reader', 'document:budget'),
    492          *     tuple('user:anne', 'reader', 'document:forecast')
    493          * ), $client, $store, $model);
    494          * @example Using with context (no explicit client/store/model needed)
    495          * context(function() {
    496          *     write(tuple('user:bob', 'editor', 'document:proposal'));
    497          * }, client: $client, store: $store, model: $model);
    498          * @example Simple non-transactional write for resilience
    499          * write($tuples, $client, $store, $model, transactional: false);
    500          * @example Granting access again without failing when it is already stored with the same condition
    501          * write(tuple('user:anne', 'reader', 'document:budget'), onDuplicateWrites: OnDuplicateWrites::IGNORE);
    502          *
    503          * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
    504          */
    505         function write(
    506             TupleKeyInterface | TupleKeysInterface $tuples,
    507             ?ClientInterface $client = null,
    508             StoreInterface | string | null $store = null,
    509             AuthorizationModelInterface | string | null $model = null,
    510             bool $transactional = true,
    511             ?OnDuplicateWrites $onDuplicateWrites = null,
    512         ): void {
    513             // Fall back to context if parameters not provided
+   514    20x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+   515    20x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+   516    20x      $model ??= Context::getModel();
    517
+   518    20x      if ($tuples instanceof TupleKeyInterface) {
+   519    14x          $tuples = new TupleKeys([$tuples]);
    520             }
    521
+   522    20x      $client->writeTuples(
+   523    20x          store: $store,
+   524    20x          model: $model,
+   525    20x          writes: $tuples,
+   526    20x          transactional: $transactional,
+   527    20x          onDuplicateWrites: $onDuplicateWrites,
+   528    20x      )->success(static function (mixed $response): void {
+   529    15x          if ($response instanceof WriteTuplesResponseInterface) {
+   530    15x              $response->throwOnFailure();
    531                 }
+   532    20x      })->unwrap();
    533         }
    534
    535         /**
    536          * Grant permissions between users and objects.
    537          *
    538          * This helper provides a more intuitive way to grant permissions by adding
    539          * relationship tuples to OpenFGA. It's functionally equivalent to `write()`
    540          * but uses clearer terminology for permission management scenarios.
    541          *
    542          * By default, it uses transactional mode (all-or-nothing). For bulk operations
    543          * with partial success handling, use the `writes()` helper instead.
    544          *
    545          * Parameters can be omitted when using the context() helper, which provides
    546          * ambient values for client, store, and model.
    547          * Without a model here or in the context, the server uses the store's latest model.
    548          *
    549          * @param TupleKeyInterface|TupleKeysInterface    $tuples            The permission(s) to grant
    550          * @param ?ClientInterface                        $client            The OpenFGA client (optional if in context)
    551          * @param StoreInterface|string|null              $store             The store to grant permissions in (optional if in context)
    552          * @param AuthorizationModelInterface|string|null $model             The authorization model to use (optional; null
    553          *                                                                   for the store's latest model)
    554          * @param bool                                    $transactional     Whether to use transactional mode (default: true)
    555          * @param OnDuplicateWrites|null                  $onDuplicateWrites How the server treats a permission already
    556          *                                                                   stored; null or Error fails, Ignore skips it
    557          *                                                                   only when its condition matches
    558          *
    559          * @throws ClientException If the client or store is missing and not available in context
    560          * @throws Throwable       If the grant operation fails
    561          *
    562          * @example Granting a single permission with explicit parameters
    563          * grant(tuple('user:anne', 'viewer', 'document:budget'), $client, $store, $model);
    564          * @example Granting multiple permissions transactionally
    565          * grant(tuples(
    566          *     tuple('user:anne', 'viewer', 'document:budget'),
    567          *     tuple('user:anne', 'editor', 'document:forecast')
    568          * ), $client, $store, $model);
    569          * @example Using with context (no explicit client/store/model needed)
    570          * context(function() {
    571          *     grant(tuple('user:bob', 'editor', 'document:proposal'));
    572          * }, client: $client, store: $store, model: $model);
    573          * @example Granting permissions based on business logic
    574          * if ($user->hasSubscription()) {
    575          *     grant(tuple($user->getId(), 'premium_user', 'feature:advanced_analytics'));
    576          * }
    577          *
    578          * @see write() The underlying implementation
    579          * @see revoke() To remove permissions
    580          * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
    581          */
    582         function grant(
    583             TupleKeyInterface | TupleKeysInterface $tuples,
    584             ?ClientInterface $client = null,
    585             StoreInterface | string | null $store = null,
    586             AuthorizationModelInterface | string | null $model = null,
    587             bool $transactional = true,
    588             ?OnDuplicateWrites $onDuplicateWrites = null,
    589         ): void {
+   590     6x      write(
+   591     6x          tuples: $tuples,
+   592     6x          client: $client,
+   593     6x          store: $store,
+   594     6x          model: $model,
+   595     6x          transactional: $transactional,
+   596     6x          onDuplicateWrites: $onDuplicateWrites,
+   597     6x      );
    598         }
    599
    600         /**
    601          * Delete relationship tuples in the simplest way possible.
    602          *
    603          * This helper provides the most straightforward way to delete tuples from OpenFGA.
    604          * By default, it uses transactional mode (all-or-nothing). For bulk operations
    605          * with partial success handling, use the `writes()` helper instead.
    606          *
    607          * Parameters can be omitted when using the context() helper, which provides
    608          * ambient values for client, store, and model.
    609          * Without a model here or in the context, the server uses the store's latest model.
    610          *
    611          * @param TupleKeyInterface|TupleKeysInterface    $tuples           The tuple(s) to delete, identified by user, relation
    612          *                                                                  and object; a condition on them is not sent
    613          * @param ?ClientInterface                        $client           The OpenFGA client (optional if in context)
    614          * @param StoreInterface|string|null              $store            The store to delete from (optional if in context)
    615          * @param AuthorizationModelInterface|string|null $model            The authorization model to use (optional; null
    616          *                                                                  for the store's latest model)
    617          * @param bool                                    $transactional    Whether to use transactional mode (default: true)
    618          * @param OnMissingDeletes|null                   $onMissingDeletes How the server treats a tuple that does not exist;
    619          *                                                                  null or Error fails, Ignore skips it
    620          *
    621          * @throws ClientException If the client or store is missing and not available in context
    622          * @throws Throwable       If the delete operation fails, including any failed chunk of a non-transactional delete
    623          *
    624          * @example Deleting a single tuple with explicit parameters
    625          * delete(tuple('user:anne', 'reader', 'document:budget'), $client, $store, $model);
    626          * @example Deleting multiple tuples transactionally
    627          * delete(tuples(
    628          *     tuple('user:anne', 'reader', 'document:budget'),
    629          *     tuple('user:bob', 'editor', 'document:forecast')
    630          * ), $client, $store, $model);
    631          * @example Using with context (no explicit client/store/model needed)
    632          * context(function() {
    633          *     delete(tuple('user:bob', 'editor', 'document:proposal'));
    634          * }, client: $client, store: $store, model: $model);
    635          * @example Simple non-transactional delete for resilience
    636          * delete($tuples, $client, $store, $model, transactional: false);
    637          * @example Removing access that may already be gone
    638          * delete(tuple('user:anne', 'reader', 'document:budget'), onMissingDeletes: OnMissingDeletes::IGNORE);
    639          *
    640          * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
    641          */
    642         function delete(
    643             TupleKeyInterface | TupleKeysInterface $tuples,
    644             ?ClientInterface $client = null,
    645             StoreInterface | string | null $store = null,
    646             AuthorizationModelInterface | string | null $model = null,
    647             bool $transactional = true,
    648             ?OnMissingDeletes $onMissingDeletes = null,
    649         ): void {
    650             // Fall back to context if parameters not provided
+   651    17x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+   652    17x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+   653    17x      $model ??= Context::getModel();
    654
+   655    17x      if ($tuples instanceof TupleKeyInterface) {
+   656    13x          $tuples = new TupleKeys([$tuples]);
    657             }
    658
+   659    17x      $client->writeTuples(
+   660    17x          store: $store,
+   661    17x          model: $model,
+   662    17x          deletes: $tuples,
+   663    17x          transactional: $transactional,
+   664    17x          onMissingDeletes: $onMissingDeletes,
+   665    17x      )->success(static function (mixed $response): void {
+   666    14x          if ($response instanceof WriteTuplesResponseInterface) {
+   667    14x              $response->throwOnFailure();
    668                 }
+   669    17x      })->unwrap();
    670         }
    671
    672         /**
    673          * Revoke permissions between users and objects.
    674          *
    675          * This helper provides a more intuitive way to revoke permissions by removing
    676          * relationship tuples from OpenFGA. It's functionally equivalent to `delete()`
    677          * but uses clearer terminology for permission management scenarios.
    678          *
    679          * By default, it uses transactional mode (all-or-nothing). For bulk operations
    680          * with partial success handling, use the `writes()` helper instead.
    681          *
    682          * Parameters can be omitted when using the context() helper, which provides
    683          * ambient values for client, store, and model.
    684          * Without a model here or in the context, the server uses the store's latest model.
    685          *
    686          * @param TupleKeyInterface|TupleKeysInterface    $tuples           The permission(s) to revoke, identified by user,
    687          *                                                                  relation and object; a condition on them is not sent
    688          * @param ?ClientInterface                        $client           The OpenFGA client (optional if in context)
    689          * @param StoreInterface|string|null              $store            The store to revoke permissions from (optional if in context)
    690          * @param AuthorizationModelInterface|string|null $model            The authorization model to use (optional; null
    691          *                                                                  for the store's latest model)
    692          * @param bool                                    $transactional    Whether to use transactional mode (default: true)
    693          * @param OnMissingDeletes|null                   $onMissingDeletes How the server treats a permission that does not
    694          *                                                                  exist; null or Error fails, Ignore skips it
    695          *
    696          * @throws ClientException If the client or store is missing and not available in context
    697          * @throws Throwable       If the revoke operation fails
    698          *
    699          * @example Revoking a single permission with explicit parameters
    700          * revoke(tuple('user:anne', 'editor', 'document:budget'), $client, $store, $model);
    701          * @example Revoking multiple permissions transactionally
    702          * revoke(tuples(
    703          *     tuple('user:anne', 'viewer', 'document:budget'),
    704          *     tuple('user:anne', 'editor', 'document:forecast')
    705          * ), $client, $store, $model);
    706          * @example Using with context (no explicit client/store/model needed)
    707          * context(function() {
    708          *     revoke(tuple('user:bob', 'editor', 'document:proposal'));
    709          * }, client: $client, store: $store, model: $model);
    710          * @example Revoking permissions based on business logic
    711          * if ($user->subscriptionExpired()) {
    712          *     revoke(tuple($user->getId(), 'premium_user', 'feature:advanced_analytics'));
    713          * }
    714          *
    715          * @see delete() The underlying implementation
    716          * @see grant() To add permissions
    717          * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
    718          */
    719         function revoke(
    720             TupleKeyInterface | TupleKeysInterface $tuples,
    721             ?ClientInterface $client = null,
    722             StoreInterface | string | null $store = null,
    723             AuthorizationModelInterface | string | null $model = null,
    724             bool $transactional = true,
    725             ?OnMissingDeletes $onMissingDeletes = null,
    726         ): void {
+   727     6x      delete(
+   728     6x          tuples: $tuples,
+   729     6x          client: $client,
+   730     6x          store: $store,
+   731     6x          model: $model,
+   732     6x          transactional: $transactional,
+   733     6x          onMissingDeletes: $onMissingDeletes,
+   734     6x      );
    735         }
    736
    737         /**
    738          * Read relationship tuples with automatic pagination.
    739          *
    740          * This helper provides a simplified way to read tuples from OpenFGA with automatic
    741          * pagination to collect all results. It continues fetching pages until all tuples
    742          * matching the query are retrieved, making it easy to work with large datasets
    743          * without manual pagination handling.
    744          *
    745          * Parameters can be omitted when using the context() helper, which provides
    746          * ambient values for client and store.
    747          *
    748          * @param ?ClientInterface           $client      The OpenFGA client (optional if in context)
    749          * @param StoreInterface|string|null $store       The store to read from (optional if in context)
    750          * @param ?TupleKeyInterface         $tuple       Optional tuple key to filter results (null reads all tuples);
    751          *                                                a condition on it is not sent
    752          * @param int                        $pageSize    Number of tuples per page (default: 50, max: 1000)
    753          * @param ?Consistency               $consistency Optional consistency level for the query
    754          *
    755          * @throws ClientException  If required parameters are missing and not available in context
    756          * @throws NetworkException If the server returns a continuation token it already returned
    757          * @throws Throwable        If the read operation fails
    758          *
    759          * @return array<TupleKeyInterface> Array of all tuples matching the query
    760          *
    761          * @example Reading all tuples with explicit parameters
    762          * $allTuples = read($client, $store);
    763          * foreach ($allTuples as $tuple) {
    764          *     echo "{$tuple->getUser()} {$tuple->getRelation()} {$tuple->getObject()}\n";
    765          * }
    766          * @example Reading tuples with filtering
    767          * $userTuples = read($client, $store, tuple('user:anne', '', ''));
    768          * @example Using with context (no explicit client/store needed)
    769          * context(function() {
    770          *     $allTuples = read();
    771          *     return count($allTuples);
    772          * }, client: $client, store: $store);
    773          * @example Reading with specific page size and consistency
    774          * $tuples = read($client, $store, pageSize: 100, consistency: Consistency::HigherConsistency);
    775          *
    776          * @see https://openfga.dev/docs/getting-started/reading-tuples Reading relationship tuples
    777          */
    778         function read(
    779             ?ClientInterface $client = null,
    780             StoreInterface | string | null $store = null,
    781             ?TupleKeyInterface $tuple = null,
    782             int $pageSize = 50,
    783             ?Consistency $consistency = null,
    784         ): array {
    785             // Ensure pageSize is positive
+   786    13x      if (0 >= $pageSize) {
    787                 $pageSize = 50;
    788             }
    789             // Fall back to context if parameters not provided
+   790    13x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+   791    13x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
    792
+   793    13x      $allTuples = [];
+   794    13x      $continuationToken = null;
+   795    13x      $tokens = new ContinuationTokens;
    796
+   797    13x      while (true) {
    798                 /** @var Responses\ReadTuplesResponseInterface $response */
+   799    13x          $response = $client->readTuples(
+   800    13x              store: $store,
+   801    13x              tuple: $tuple,
+   802    13x              pageSize: $pageSize,
+   803    13x              continuationToken: $continuationToken,
+   804    13x              consistency: $consistency,
+   805    13x          )->unwrap();
    806
    807                 // Add tuples from this page to our collection
+   808    13x          foreach ($response->getTuples() as $responseTuple) {
+   809    10x              $allTuples[] = $responseTuple->getKey();
    810                 }
    811
+   812    13x          $continuationToken = $response->getContinuationToken();
    813
+   814    13x          if (null === $continuationToken || '' === $continuationToken) {
+   815     8x              break;
    816                 }
    817
+   818     9x          if ($tokens->repeated($continuationToken)) {
+   819     5x              throw ContinuationTokens::repeatedTokenException();
    820                 }
    821             }
    822
+   823     8x      return $allTuples;
    824         }
    825
    826         /**
    827          * List all tuple changes in a store with automatic pagination.
    828          *
    829          * This helper provides a simplified way to retrieve all tuple changes from a store,
    830          * automatically handling pagination to collect all available changes. Changes track
    831          * the history of relationship modifications (creates and deletes) in your authorization
    832          * store, essential for auditing, debugging, and maintaining consistency.
    833          *
    834          * Parameters can be omitted when using the context() helper, which provides
    835          * ambient values for client and store.
    836          *
    837          * @param ?ClientInterface           $client    The OpenFGA client (optional if in context)
    838          * @param StoreInterface|string|null $store     The store to list changes from (optional if in context)
    839          * @param int                        $pageSize  Number of changes per page (default: 50, must be positive)
    840          * @param ?string                    $type      Filter changes by object type (optional)
    841          * @param ?DateTimeImmutable         $startTime Only include changes at or after this time (optional)
    842          *
    843          * @throws ClientException          If required parameters are missing and not available in context
    844          * @throws InvalidArgumentException If pageSize is not positive
    845          * @throws NetworkException         If the server returns a continuation token it already returned on a page of changes
    846          * @throws Throwable                If the operation fails
    847          *
    848          * @return array<TupleChangeInterface> Array of all tuple changes in the store
    849          *
    850          * @example Get all changes in a store with explicit parameters
    851          * $allChanges = changes($client, $store);
    852          * foreach ($allChanges as $change) {
    853          *     echo "Change: {$change->getOperation()->value} at {$change->getTimestamp()->format('Y-m-d H:i:s')}\n";
    854          * }
    855          * @example Get changes for specific object type
    856          * $documentChanges = changes($client, $store, type: 'document');
    857          * @example Get recent changes since yesterday
    858          * $recentChanges = changes($client, $store, startTime: new DateTimeImmutable('-1 day'));
    859          * @example Using with context (no explicit client/store needed)
    860          * context(function() {
    861          *     $allChanges = changes();
    862          *     return count($allChanges); // Return total change count
    863          * }, client: $client, store: $store);
    864          * @example Custom page size for large datasets
    865          * $changes = changes($client, $store, pageSize: 100);
    866          *
    867          * @see https://openfga.dev/docs/interacting/read-tuple-changes Reading tuple changes
    868          */
    869         function changes(
    870             ?ClientInterface $client = null,
    871             StoreInterface | string | null $store = null,
    872             int $pageSize = 50,
    873             ?string $type = null,
    874             ?DateTimeImmutable $startTime = null,
    875         ): array {
    876             // Ensure pageSize is positive
+   877    14x      if (0 >= $pageSize) {
+   878     1x          $pageSize = 50;
    879             }
    880             // Fall back to context if parameters not provided
+   881    14x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+   882    14x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
    883
+   884    14x      $allChanges = [];
+   885    14x      $continuationToken = null;
+   886    14x      $tokens = new ContinuationTokens;
    887
+   888    14x      while (true) {
    889                 /** @var Responses\ListTupleChangesResponseInterface $response */
+   890    14x          $response = $client->listTupleChanges(
+   891    14x              store: $store,
+   892    14x              continuationToken: $continuationToken,
+   893    14x              pageSize: $pageSize,
+   894    14x              type: $type,
+   895    14x              startTime: $startTime,
+   896    14x          )->unwrap();
    897
    898                 // Add changes from this page to our collection
+   899    14x          foreach ($response->getChanges() as $change) {
+   900    10x              $allChanges[] = $change;
    901                 }
    902
+   903    14x          $continuationToken = $response->getContinuationToken();
    904
+   905    14x          if (null === $continuationToken || '' === $continuationToken || 0 === $response->getChanges()->count()) {
+   906    10x              break;
    907                 }
    908
+   909     7x          if ($tokens->repeated($continuationToken)) {
+   910     4x              throw ContinuationTokens::repeatedTokenException();
    911                 }
    912             }
    913
+   914    10x      return $allChanges;
    915         }
    916
    917         /**
    918          * Check for a relationship with guaranteed boolean result.
    919          *
    920          * This helper safely checks permissions and returns false for any error
    921          * condition (network failures, authentication issues, malformed requests, etc.).
    922          * Use the standard client->check() method if you need detailed error information.
    923          *
    924          * Parameters can be omitted when using the context() helper, which provides
    925          * ambient values for client, store, and model.
    926          * Without a model here or in the context, the server uses the store's latest model.
    927          *
    928          * You can pass either a TupleKey object or individual user, relation, and object parameters:
    929          *
    930          * @param  ?TupleKeyInterface                      $tuple            Optional pre-built tuple key to check
    931          * @param  ?string                                 $user             Optional user identifier (required if $tuple not provided)
    932          * @param  ?string                                 $relation         Optional relation (required if $tuple not provided)
    933          * @param  ?string                                 $object           Optional object identifier (required if $tuple not provided)
    934          * @param  ?RelationshipConditionInterface         $condition        Not sent: a check takes no condition on the
    935          *                                                                   checked tuple, so put the values a condition
    936          *                                                                   needs in `$context`
    937          * @param  ?ClientInterface                        $client           The OpenFGA client (optional if in context)
    938          * @param  StoreInterface|string|null              $store            The store to use (optional if in context)
    939          * @param  AuthorizationModelInterface|string|null $model            The authorization model to use (optional; null
    940          *                                                                   for the store's latest model)
    941          * @param  ?bool                                   $trace            Whether to trace the check
    942          * @param  ?object                                 $context          Context to use for the check
    943          * @param  ?TupleKeysInterface                     $contextualTuples Contextual tuples to use for the check
    944          * @param  ?Consistency                            $consistency      Consistency level to use for the check
    945          * @return bool                                    True if explicitly allowed, false for denied or any error
    946          *
    947          * @example Using with a TupleKey object and explicit parameters
    948          * allowed($tuple, client: $client, store: $store, model: $model)
    949          * @example Using with individual parameters
    950          * allowed(user: 'user:anne', relation: 'viewer', object: 'document:budget', client: $client, store: $store, model: $model)
    951          * @example Using with context (no explicit client/store/model needed)
    952          * context(function() {
    953          *     return allowed(tuple: tuple('user:anne', 'viewer', 'document:budget'));
    954          * }, client: $client, store: $store, model: $model);
    955          * @example Using with all options
    956          * allowed(user: 'user:anne', relation: 'viewer', object: 'document:budget', trace: true, client: $client, store: $store, model: $model)
    957          *
    958          * @see https://openfga.dev/docs/getting-started/perform-check#02-calling-check-api Checking permissions
    959          */
    960         function allowed(
    961             ?TupleKeyInterface $tuple = null,
    962             ?string $user = null,
    963             ?string $relation = null,
    964             ?string $object = null,
    965             ?RelationshipConditionInterface $condition = null,
    966             ?ClientInterface $client = null,
    967             StoreInterface | string | null $store = null,
    968             AuthorizationModelInterface | string | null $model = null,
    969             ?bool $trace = null,
    970             ?object $context = null,
    971             ?TupleKeysInterface $contextualTuples = null,
    972             ?Consistency $consistency = null,
    973         ): bool {
    974             try {
    975                 // Fall back to context if parameters not provided
+   976    15x          $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+   977    15x          $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+   978    15x          $model ??= Context::getModel();
    979
    980                 // Determine the tuple to use
+   981    15x          if ($tuple instanceof TupleKeyInterface) {
+   982     7x              $tupleKey = $tuple;
    983                 } else {
    984                     // Build TupleKey from individual parameters
+   985     8x              if (null === $user || null === $relation || null === $object) {
+   986     2x                  throw new InvalidArgumentException('Either $tuple must be provided, or all of $user, $relation, and $object must be provided');
    987                     }
    988
+   989     6x              $tupleKey = new TupleKey($user, $relation, $object, $condition);
    990                 }
    991
    992                 /** @var Responses\CheckResponseInterface $response */
+   993    13x          $response = $client->check(
+   994    13x              store: $store,
+   995    13x              model: $model,
+   996    13x              tuple: $tupleKey,
+   997    13x              trace: $trace,
+   998    13x              context: $context,
+   999    13x              contextualTuples: $contextualTuples,
+  1000    13x              consistency: $consistency,
+  1001    13x          )->unwrap();
   1002
+  1003    11x          return $response->getAllowed() ?? false;
+  1004     4x      } catch (Throwable) {
   1005                 // Return false for any error (network, auth, validation, etc.)
+  1006     4x          return false;
   1007             }
   1008         }
   1009
   1010         /**
   1011          * Create an authorization model.
   1012          *
   1013          * Parameters can be omitted when using the context() helper, which provides
   1014          * ambient values for client and store.
   1015          *
   1016          * @param AuthorizationModelInterface $model  The authorization model to create
   1017          * @param ?ClientInterface            $client An OpenFGA client (optional if in context)
   1018          * @param StoreInterface|string|null  $store  The store to use (optional if in context)
   1019          *
   1020          * @throws ClientException If required parameters are missing and not available in context
   1021          * @throws Throwable       If the model creation fails
   1022          *
   1023          * @return string The authorization model ID
   1024          *
   1025          * @example Creating a model with explicit parameters
   1026          * $modelId = model($authModel, $client, $store);
   1027          * @example Using with context (no explicit client/store needed)
   1028          * context(function() use ($authModel) {
   1029          *     return model($authModel);
   1030          * }, client: $client, store: $store);
   1031          *
   1032          * @see https://openfga.dev/docs/getting-started/configure-model#step-by-step Creating an authorization model
   1033          */
   1034         function model(AuthorizationModelInterface $model, ?ClientInterface $client = null, StoreInterface | string | null $store = null): string
   1035         {
   1036             // Fall back to context if parameters not provided
+  1037     5x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+  1038     5x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
   1039
   1040             /** @var Responses\CreateAuthorizationModelResponseInterface $response */
+  1041     5x      $response = $client->createAuthorizationModel(
+  1042     5x          store: $store,
+  1043     5x          typeDefinitions: $model->getTypeDefinitions(),
+  1044     5x          conditions: $model->getConditions(),
+  1045     5x          schemaVersion: $model->getSchemaVersion(),
+  1046     5x      )
+  1047     5x          ->unwrap();
   1048
+  1049     4x      return $response->getModel();
   1050         }
   1051
   1052         /**
   1053          * Stream all objects a user has a specific relation to and collect them into an array.
   1054          *
   1055          * This helper provides a simplified way to use the streamedListObjects method,
   1056          * which efficiently retrieves all objects of a given type that a user has access to
   1057          * through a specific relationship. Unlike the regular listObjects method, this streams
   1058          * results without pagination limitations. A failed request or a stream that breaks
   1059          * part-way throws, so an empty array always means the user has access to nothing.
   1060          *
   1061          * Parameters can be omitted when using the context() helper, which provides
   1062          * ambient values for client, store, and model.
   1063          * Without a model here or in the context, the server uses the store's latest model.
   1064          *
   1065          * @param string                                  $type             The object type to search for (for example, 'document', 'folder')
   1066          * @param string                                  $relation         The relation to check (for example, 'viewer', 'owner')
   1067          * @param string                                  $user             The user to check for (for example, 'user:anne')
   1068          * @param ?ClientInterface                        $client           The OpenFGA client (optional if in context)
   1069          * @param StoreInterface|string|null              $store            The store to query (optional if in context)
   1070          * @param AuthorizationModelInterface|string|null $model            The authorization model to use (optional; null
   1071          *                                                                  for the store's latest model)
   1072          * @param ?object                                 $context          Optional context for condition evaluation
   1073          * @param ?TupleKeysInterface                     $contextualTuples Optional contextual tuples for the query
   1074          * @param ?Consistency                            $consistency      Optional consistency level for the query
   1075          *
   1076          * @throws ClientException If the client or store is missing and not available in context
   1077          * @throws Throwable       If the request fails or the stream reports an error part-way through
   1078          *
   1079          * @return array<string> Array of object IDs the user has the specified relation to
   1080          *
   1081          * @example Find all documents a user can view with explicit parameters
   1082          * $documents = objects('document', 'viewer', 'user:anne', $client, $store, $model);
   1083          * // Returns: ['document:budget', 'document:forecast', 'document:report']
   1084          * @example Find all folders a user owns with contextual tuples
   1085          * $ownedFolders = objects('folder', 'owner', 'user:bob', $client, $store, $model,
   1086          *     contextualTuples: tuples(
   1087          *         tuple('user:bob', 'owner', 'folder:temp')
   1088          *     )
   1089          * );
   1090          * @example Using with context (no explicit client/store/model needed)
   1091          * context(function() {
   1092          *     return objects('document', 'viewer', 'user:anne');
   1093          * }, client: $client, store: $store, model: $model);
   1094          *
   1095          * @see https://openfga.dev/docs/getting-started/perform-list-objects Listing objects
   1096          */
   1097         function objects(
   1098             string $type,
   1099             string $relation,
   1100             string $user,
   1101             ?ClientInterface $client = null,
   1102             StoreInterface | string | null $store = null,
   1103             AuthorizationModelInterface | string | null $model = null,
   1104             ?object $context = null,
   1105             ?TupleKeysInterface $contextualTuples = null,
   1106             ?Consistency $consistency = null,
   1107         ): array {
+  1108     4x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+  1109     3x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+  1110     3x      $model ??= Context::getModel();
   1111
   1112             /** @var Generator<int, Responses\StreamedListObjectsResponseInterface> $generator */
+  1113     3x      $generator = $client->streamedListObjects(
+  1114     3x          store: $store,
+  1115     3x          model: $model,
+  1116     3x          type: $type,
+  1117     3x          relation: $relation,
+  1118     3x          user: $user,
+  1119     3x          context: $context,
+  1120     3x          contextualTuples: $contextualTuples,
+  1121     3x          consistency: $consistency,
+  1122     3x      )->unwrap();
   1123
+  1124     2x      $objects = [];
   1125
+  1126     2x      foreach ($generator as $streamedResponse) {
+  1127     2x          $objects[] = $streamedResponse->getObject();
   1128             }
   1129
+  1130     1x      return $objects;
   1131         }
   1132
   1133         /**
   1134          * List all authorization models in a store with automatic pagination.
   1135          *
   1136          * This helper provides a simplified way to retrieve all authorization models from a store,
   1137          * automatically handling pagination to collect all available models. Unlike the regular
   1138          * listAuthorizationModels method, this continues fetching until all models are retrieved.
   1139          *
   1140          * Parameters can be omitted when using the context() helper, which provides
   1141          * ambient values for client and store.
   1142          *
   1143          * @param ?ClientInterface           $client The OpenFGA client (optional if in context)
   1144          * @param StoreInterface|string|null $store  The store to list models from (optional if in context)
   1145          *
   1146          * @throws ClientException  If required parameters are missing and not available in context
   1147          * @throws NetworkException If the server returns a continuation token it already returned
   1148          * @throws Throwable        If the operation fails
   1149          *
   1150          * @return array<AuthorizationModelInterface> Array of all authorization models in the store
   1151          *
   1152          * @example Get all authorization models in a store with explicit parameters
   1153          * $allModels = models($client, $storeId);
   1154          * foreach ($allModels as $model) {
   1155          *     echo "Model: {$model->getId()}\n";
   1156          * }
   1157          * @example Using with context (no explicit client/store needed)
   1158          * context(function() {
   1159          *     $allModels = models();
   1160          *     return end($allModels); // Get latest model
   1161          * }, client: $client, store: $store);
   1162          * @example Find the latest authorization model
   1163          * $allModels = models($client, $store);
   1164          * $latestModel = end($allModels); // Models are typically returned in chronological order
   1165          *
   1166          * @see https://openfga.dev/docs/getting-started/immutable-models#viewing-all-the-authorization-models Listing models
   1167          */
   1168         function models(
   1169             ?ClientInterface $client = null,
   1170             StoreInterface | string | null $store = null,
   1171         ): array {
   1172             // Fall back to context if parameters not provided
+  1173     6x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+  1174     6x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
   1175
+  1176     6x      $allModels = [];
+  1177     6x      $continuationToken = null;
+  1178     6x      $tokens = new ContinuationTokens;
   1179
+  1180     6x      while (true) {
   1181                 /** @var Responses\ListAuthorizationModelsResponseInterface $response */
+  1182     6x          $response = $client->listAuthorizationModels(
+  1183     6x              store: $store,
+  1184     6x              continuationToken: $continuationToken,
+  1185     6x          )->unwrap();
   1186
   1187                 // Add models from current page to collection
+  1188     6x          foreach ($response->getModels() as $model) {
+  1189     5x              $allModels[] = $model;
   1190                 }
   1191
+  1192     6x          $continuationToken = $response->getContinuationToken();
   1193
+  1194     6x          if (null === $continuationToken || '' === $continuationToken) {
+  1195     1x              break;
   1196                 }
   1197
+  1198     6x          if ($tokens->repeated($continuationToken)) {
+  1199     5x              throw ContinuationTokens::repeatedTokenException();
   1200                 }
   1201             }
   1202
+  1203     1x      return $allModels;
   1204         }
   1205
   1206         /**
   1207          * Perform batch authorization checks with simplified syntax.
   1208          *
   1209          * This helper provides a simplified way to perform multiple authorization checks
   1210          * in a single request using BatchCheckItem instances. It automatically handles
   1211          * BatchCheckItems collection creation, making batch checks more approachable.
   1212          *
   1213          * Parameters can be omitted when using the context() helper, which provides
   1214          * ambient values for client, store, and model.
   1215          * Without a model here or in the context, the server uses the store's latest model.
   1216          *
   1217          * To choose a consistency level for the batch, call `$client->batchCheck(consistency: Consistency::HIGHER_CONSISTENCY)`
   1218          * directly; this helper uses the server's default.
   1219          *
   1220          * @param ?ClientInterface                        $client    The OpenFGA client (optional if in context)
   1221          * @param StoreInterface|string|null              $store     The store to check against (optional if in context)
   1222          * @param AuthorizationModelInterface|string|null $model     The authorization model to use (optional; null
   1223          *                                                           for the store's latest model)
   1224          * @param BatchCheckItemInterface                 ...$checks Variable number of BatchCheckItem instances; each item's
   1225          *                                                           tuple is sent without its condition, so put the values a
   1226          *                                                           condition needs in its context
   1227          *
   1228          * @throws ClientException          If the client or store is missing and not available in context
   1229          * @throws ClientThrowable          If batch item validation fails
   1230          * @throws InvalidArgumentException If check specification is invalid
   1231          * @throws ReflectionException      If schema reflection fails
   1232          * @throws Throwable                If the batch check operation fails
   1233          *
   1234          * @return array<string, bool> Map of correlation ID to allowed/denied result
   1235          *
   1236          * @example Simple batch check with explicit parameters
   1237          * $results = checks(
   1238          *     $client, $store, $model,
   1239          *     new BatchCheckItem(tuple('user:anne', 'viewer', 'document:budget'), 'anne-check'),
   1240          *     new BatchCheckItem(tuple('user:bob', 'editor', 'document:budget'), 'bob-check')
   1241          * );
   1242          * // Returns: ['anne-check' => true, 'bob-check' => false]
   1243          * @example Using with context (no explicit client/store/model needed)
   1244          * context(function() {
   1245          *     return checks(
   1246          *         null, null, null,
   1247          *         new BatchCheckItem(tuple('user:anne', 'viewer', 'document:budget'), 'anne-check'),
   1248          *         new BatchCheckItem(tuple('user:bob', 'editor', 'document:budget'), 'bob-check')
   1249          *     );
   1250          * }, client: $client, store: $store, model: $model);
   1251          *
   1252          * @see https://openfga.dev/docs/getting-started/perform-check#03-calling-batch-check-api Batch checking permissions
   1253          */
   1254         function checks(
   1255             ?ClientInterface $client = null,
   1256             StoreInterface | string | null $store = null,
   1257             AuthorizationModelInterface | string | null $model = null,
   1258             BatchCheckItemInterface ...$checks,
   1259         ): array {
   1260             // Fall back to context if parameters not provided
+  1261     1x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+  1262     1x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+  1263     1x      $model ??= Context::getModel();
   1264
+  1265     1x      $batchCheckItems = new Models\Collections\BatchCheckItems($checks);
   1266
   1267             /** @var Responses\BatchCheckResponseInterface $response */
+  1268     1x      $response = $client->batchCheck(
+  1269     1x          store: $store,
+  1270     1x          model: $model,
+  1271     1x          checks: $batchCheckItems,
+  1272     1x      )->unwrap();
   1273
+  1274     1x      $results = [];
   1275
+  1276     1x      foreach ($response->getResult() as $correlationId => $batchCheckSingleResult) {
+  1277     1x          $results[$correlationId] = $batchCheckSingleResult->getAllowed() ?? false;
   1278             }
   1279
+  1280     1x      return $results;
   1281         }
   1282
   1283         /**
   1284          * List all users who have a specific relationship with an object.
   1285          *
   1286          * This helper provides a simplified way to use the listUsers method, which finds
   1287          * all users (and optionally groups) that have a specific relationship with an object.
   1288          * It's the inverse of permission checking - instead of asking "can this user access
   1289          * this object?", it asks "which users can access this object?". Results are streamed
   1290          * automatically with pagination handled internally.
   1291          *
   1292          * Parameters can be omitted when using the context() helper, which provides
   1293          * ambient values for client, store, and model.
   1294          * Without a model here or in the context, the server uses the store's latest model.
   1295          *
   1296          * @param string                                           $object           The object to check relationships for (for example, 'document:budget')
   1297          * @param string                                           $relation         The relationship to check (for example, 'viewer', 'editor', 'owner')
   1298          * @param UserTypeFilterInterface|UserTypeFiltersInterface $filters          Filters for user types to include
   1299          * @param ?ClientInterface                                 $client           The OpenFGA client (optional if in context)
   1300          * @param StoreInterface|string|null                       $store            The store to query (optional if in context)
   1301          * @param AuthorizationModelInterface|string|null          $model            The authorization model to use (optional;
   1302          *                                                                           null for the store's latest model)
   1303          * @param ?object                                          $context          Optional additional context for evaluation
   1304          * @param ?TupleKeysInterface                              $contextualTuples Optional contextual tuples for the query
   1305          * @param ?Consistency                                     $consistency      Optional consistency level for the query
   1306          *
   1307          * @throws ClientException If the client or store is missing and not available in context
   1308          * @throws Throwable       If the request fails
   1309          *
   1310          * @return array<string> Array of user identifiers who have the specified relationship
   1311          *
   1312          * @example Find all users who can view a document with explicit parameters
   1313          * $viewers = users('document:budget', 'viewer', filter('user'), $client, $store, $model);
   1314          * // Returns: ['user:anne', 'user:bob', 'user:charlie']
   1315          * @example Find both users and groups with edit access
   1316          * $editors = users('document:budget', 'editor',
   1317          *     filters(filter('user'), filter('group')),
   1318          *     $client, $store, $model
   1319          * );
   1320          * // Returns: ['user:anne', 'group:engineering', 'user:david']
   1321          * @example Using with context (no explicit client/store/model needed)
   1322          * context(function() {
   1323          *     return users('document:budget', 'viewer', filter('user'));
   1324          * }, client: $client, store: $store, model: $model);
   1325          * @example Find users with contextual tuples
   1326          * $editors = users('document:technical-spec', 'editor', filter('user'),
   1327          *     $client, $store, $model,
   1328          *     contextualTuples: tuples(
   1329          *         tuple('user:anne', 'member', 'team:engineering')
   1330          *     )
   1331          * );
   1332          *
   1333          * @see https://openfga.dev/docs/getting-started/perform-list-users Listing users
   1334          */
   1335         function users(
   1336             string $object,
   1337             string $relation,
   1338             UserTypeFiltersInterface | UserTypeFilterInterface $filters,
   1339             ?ClientInterface $client = null,
   1340             StoreInterface | string | null $store = null,
   1341             AuthorizationModelInterface | string | null $model = null,
   1342             ?object $context = null,
   1343             ?TupleKeysInterface $contextualTuples = null,
   1344             ?Consistency $consistency = null,
   1345         ): array {
+  1346     9x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+  1347     8x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+  1348     8x      $model ??= Context::getModel();
   1349
+  1350     8x      if ($filters instanceof UserTypeFilterInterface) {
+  1351     2x          $filters = new UserTypeFilters([$filters]);
   1352             }
   1353
   1354             /** @var Responses\ListUsersResponseInterface $response */
+  1355     8x      $response = $client->listUsers(
+  1356     8x          store: $store,
+  1357     8x          model: $model,
+  1358     8x          object: $object,
+  1359     8x          relation: $relation,
+  1360     8x          userFilters: $filters,
+  1361     8x          context: $context,
+  1362     8x          contextualTuples: $contextualTuples,
+  1363     8x          consistency: $consistency,
+  1364     8x      )->unwrap();
   1365
+  1366     6x      $users = [];
   1367
+  1368     6x      foreach ($response->getUsers() as $user) {
+  1369     5x          $object = $user->getObject();
   1370
+  1371     5x          if (is_string($object)) {
+  1372     5x              $users[] = $object;
   1373                 } elseif ($object instanceof UserObjectInterface) {
   1374                     $users[] = (string) $object;
   1375                 }
   1376             }
   1377
+  1378     6x      return $users;
   1379         }
   1380
   1381         /**
   1382          * Helper for creating a UserTypeFilter for user type filtering.
   1383          *
   1384          * This helper provides a convenient way to create UserTypeFilter instances without
   1385          * needing to write the full class name. UserTypeFilter is used to specify which
   1386          * types of users should be included in authorization queries like listUsers.
   1387          *
   1388          * @param string      $type     The user type to filter by (for example, 'user', 'group', 'organization')
   1389          * @param string|null $relation Optional relation to filter by (for example, 'member', 'admin', 'owner')
   1390          *
   1391          * @throws InvalidArgumentException If filter parameters are invalid
   1392          * @throws ReflectionException      If exception location capture fails
   1393          *
   1394          * @return UserTypeFilterInterface The created user type filter
   1395          *
   1396          * @example Filter for direct users only
   1397          * $userFilter = filter('user');
   1398          * @example Filter for group members
   1399          * $groupMemberFilter = filter('group', 'member');
   1400          * @example Filter for organization admins
   1401          * $orgAdminFilter = filter('organization', 'admin');
   1402          * @example Using with users() helper
   1403          * $viewers = users($client, $store, $model, 'document:budget', 'viewer', filter('user'));
   1404          *
   1405          * @see https://openfga.dev/docs/getting-started/perform-list-users Listing users
   1406          */
   1407         function filter(string $type, ?string $relation = null): UserTypeFilterInterface
   1408         {
+  1409    13x      return new UserTypeFilter($type, $relation);
   1410         }
   1411
   1412         /**
   1413          * Helper for creating UserTypeFilters collection from multiple UserTypeFilter instances.
   1414          *
   1415          * This helper provides a convenient way to create UserTypeFilters collections for
   1416          * authorization queries. It accepts a variable number of UserTypeFilter instances
   1417          * and creates a properly typed collection that can be used with listUsers operations.
   1418          *
   1419          * @param UserTypeFilterInterface ...$filters Variable number of UserTypeFilter instances
   1420          *
   1421          * @throws InvalidArgumentException If filter validation fails
   1422          * @throws ReflectionException      If exception location capture fails
   1423          * @throws ClientThrowable          If collection creation fails
   1424          *
   1425          * @return UserTypeFiltersInterface The created collection of user type filters
   1426          *
   1427          * @example Simple user filter
   1428          * $userFilters = filters(filter('user'));
   1429          * @example Multiple user types
   1430          * $mixedFilters = filters(
   1431          *     filter('user'),
   1432          *     filter('group'),
   1433          *     filter('organization', 'admin')
   1434          * );
   1435          * @example Using with users() helper
   1436          * $editors = users($client, $store, $model, 'document:budget', 'editor',
   1437          *     filters(
   1438          *         filter('user'),
   1439          *         filter('group', 'member')
   1440          *     )
   1441          * );
   1442          * @example Complex authorization queries
   1443          * $contributors = users($client, $store, $model, 'project:website', 'contributor',
   1444          *     filters(
   1445          *         filter('user'),
   1446          *         filter('service_account'),
   1447          *         filter('team', 'member'),
   1448          *         filter('organization', 'developer')
   1449          *     )
   1450          * );
   1451          *
   1452          * @see https://openfga.dev/docs/getting-started/perform-list-users Listing users
   1453          */
   1454         function filters(UserTypeFilterInterface ...$filters): UserTypeFiltersInterface
   1455         {
+  1456     6x      return new UserTypeFilters($filters);
   1457         }
   1458
   1459         // ==============================================================================
   1460         // Language Helpers
   1461         // ==============================================================================
   1462
   1463         /**
   1464          * Helper for quickly obtaining a Language enum instance without extra boilerplate.
   1465          *
   1466          * This helper provides a convenient way to get Language enum instances either
   1467          * by locale code (string) or by returning the default language. It eliminates
   1468          * the need to write `Language::fromLocale()` or `Language::default()` in most cases.
   1469          *
   1470          * @param  string|null $locale Optional locale code (for example, 'en', 'de', 'pt_BR')
   1471          * @return Language    The matching Language enum or default if locale not provided/found
   1472          *
   1473          * @example Getting default language
   1474          * $defaultLang = lang(); // Returns Language::English
   1475          * @example Getting language by locale
   1476          * $portuguese = lang('pt_BR'); // Returns Language::PortugueseBrazilian
   1477          * $german = lang('de'); // Returns Language::German
   1478          * @example Using in client configuration
   1479          * $client = new Client($url, language: lang('de'));
   1480          */
   1481         function lang(?string $locale = null): Language
   1482         {
+  1483    11x      if (null === $locale) {
+  1484     4x          return Language::default();
   1485             }
   1486
+  1487     9x      return Language::fromLocale($locale) ?? Language::default();
   1488         }
   1489
   1490         /**
   1491          * Helper for translating messages without needing to call Translator::trans() directly.
   1492          *
   1493          * This helper provides a convenient shortcut for translating Messages enum values
   1494          * using the Translator class. It eliminates the need to write the full
   1495          * `Translator::trans()` static method call and provides a more fluent API.
   1496          *
   1497          * @param Messages             $message    The message enum case to translate
   1498          * @param array<string, mixed> $parameters Parameters to substitute in the message
   1499          * @param Language|null        $language   Optional language override for translation
   1500          *
   1501          * @throws InvalidArgumentException If message translation parameters are invalid
   1502          *
   1503          * @return string The translated message
   1504          *
   1505          * @example Basic translation
   1506          * $message = trans(Messages::NO_LAST_REQUEST_FOUND);
   1507          * @example Translation with parameters
   1508          * $message = trans(Messages::NETWORK_ERROR, ['message' => 'Connection timeout']);
   1509          * @example Translation with specific language
   1510          * $message = trans(Messages::AUTH_USER_MESSAGE_TOKEN_EXPIRED, [], Language::German);
   1511          * @example Using in service error handling
   1512          * throw new ClientException(trans(Messages::MODEL_NO_MODELS_IN_STORE, ['store_id' => $storeId]));
   1513          */
   1514         function trans(Messages $message, array $parameters = [], ?Language $language = null): string
   1515         {
+  1516    67x      return Translator::trans($message, $parameters, $language);
   1517         }
   1518
   1519         // ==============================================================================
   1520         // Context Helpers
   1521         // ==============================================================================
   1522
   1523         /**
   1524          * Execute a callable within an ambient context.
   1525          *
   1526          * This helper provides a convenient way to set client, store, and model values
   1527          * that can be used implicitly by other helper functions within the callable.
   1528          * Contexts support inheritance - child contexts automatically inherit values
   1529          * from their parent context unless explicitly overridden.
   1530          *
   1531          * Inside a context that sets a model, passing `null` as a helper's model does not select the
   1532          * store's latest model; pass the model ID explicitly.
   1533          *
   1534          * @param callable                                $fn     The callable to execute within the context
   1535          * @param ?ClientInterface                        $client Optional client for the context
   1536          * @param StoreInterface|string|null              $store  Optional store for the context
   1537          * @param AuthorizationModelInterface|string|null $model  Optional model for the context
   1538          *
   1539          * @throws Throwable Re-throws any exception from the callable
   1540          *
   1541          * @return mixed The result of the callable execution
   1542          *
   1543          * @example Basic usage with all parameters
   1544          * $result = context(function() {
   1545          *     // All helper functions can now omit client/store/model parameters
   1546          *     $allowed = allowed(tuple: tuple('user:anne', 'viewer', 'doc:1'));
   1547          *     $users = users('doc:1', 'viewer', filter('user'));
   1548          *     write(tuple('user:bob', 'editor', 'doc:1'));
   1549          *     return $allowed;
   1550          * }, client: $client, store: $store, model: $model);
   1551          * @example Nested contexts with inheritance
   1552          * context(function() {
   1553          *     // Uses outer context's client and store
   1554          *     $users1 = users('doc:1', 'viewer', filter('user')); // Uses model1
   1555          *
   1556          *     context(function() {
   1557          *         // Inherits client/store, but uses different model
   1558          *         $users2 = users('doc:2', 'editor', filter('user')); // Uses model2
   1559          *     }, model: $model2);
   1560          *
   1561          * }, client: $client, store: $store, model: $model1);
   1562          * @example Partial context override
   1563          * context(function() {
   1564          *     // Set base client and store
   1565          *     context(function() {
   1566          *         // Override just the store for this operation
   1567          *         $allowed = allowed(tuple: tuple('user:anne', 'admin', 'store:settings'));
   1568          *     }, store: $adminStore);
   1569          * }, client: $client, store: $userStore, model: $model);
   1570          */
   1571         /**
   1572          * @param callable(): mixed $fn
   1573          *
   1574          * @throws Throwable
   1575          */
   1576         function context(
   1577             callable $fn,
   1578             ?ClientInterface $client = null,
   1579             StoreInterface | string | null $store = null,
   1580             AuthorizationModelInterface | string | null $model = null,
   1581         ): mixed {
+  1582     9x      return Context::with(
+  1583     9x          fn: $fn,
+  1584     9x          client: $client,
+  1585     9x          store: $store,
+  1586     9x          model: $model,
+  1587     9x      );
   1588         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
