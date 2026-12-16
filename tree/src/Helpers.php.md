[evansims/openfga-php](../../README.md) / [src](README.md) / `Helpers.php`

# `src/Helpers.php`

**100.0%** of lines covered: 257 of 257.

[View on GitHub](https://github.com/evansims/openfga-php/blob/a1facae8b7c2b4e4a88c76ad9fb6703f5464a8f7/src/Helpers.php) at `a1facae`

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
+    75   182x      return new TupleKey($user, $relation, $object, $condition);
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
+    97    97x      return new TupleKeys($tuples);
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
    181          * Parameters can be omitted when using the context() helper, which provides
    182          * ambient values for client, store, and model.
    183          * Without a model here or in the context, the server uses the store's latest model.
    184          *
    185          * @param ?ClientInterface                        $client              The OpenFGA client (optional if in context)
    186          * @param StoreInterface|string|null              $store               The store to operate on (optional if in context)
    187          * @param AuthorizationModelInterface|string|null $model               The authorization model to use (optional; null
    188          *                                                                     for the store's latest model)
    189          * @param TupleKeysInterface|null                 $writes              Collection of tuples to write
    190          * @param TupleKeysInterface|null                 $deletes             Collection of tuples to delete, identified by
    191          *                                                                     user, relation and object; a condition on them
    192          *                                                                     is not sent
    193          * @param int                                     $maxParallelRequests Maximum concurrent requests (default: 1)
    194          * @param int                                     $maxTuplesPerChunk   Maximum tuples per chunk (default: 100)
    195          * @param int                                     $maxRetries          Chunk retries, 0 to 10 (default: 0)
    196          * @param float                                   $retryDelaySeconds   Retry wait in seconds, up to 30 (default: 1.0)
    197          * @param bool                                    $stopOnFirstError    Stop processing remaining chunks on first error (default: false)
    198          * @param OnDuplicateWrites|null                  $onDuplicateWrites   How the server treats a write of a tuple
    199          *                                                                     already stored; null or Error fails, Ignore
    200          *                                                                     skips it only when its condition matches
    201          * @param OnMissingDeletes|null                   $onMissingDeletes    How the server treats a delete of a tuple that
    202          *                                                                     does not exist; null or Error fails, Ignore
    203          *                                                                     skips it
    204          *
    205          * @throws ClientException If the client or store is missing and not available in context
    206          * @throws Throwable       If the batch operation fails completely
    207          *
    208          * @return WriteTuplesResponseInterface The result of the batch operation
    209          *
    210          * @example Processing a large batch of tuple operations with explicit parameters
    211          * $writeTuples = tuples(
    212          *     tuple('user:anne', 'viewer', 'document:1'),
    213          *     tuple('user:bob', 'viewer', 'document:2'),
    214          *     // ... hundreds more tuples
    215          * );
    216          *
    217          * $result = writes($client, $store, $model, writes: $writeTuples);
    218          * echo "Success rate: " . ($result->getSuccessRate() * 100) . "%\n";
    219          * @example Using with context (no explicit client/store/model needed)
    220          * context(function() {
    221          *     $writeTuples = tuples(
    222          *         tuple('user:anne', 'viewer', 'document:1'),
    223          *         tuple('user:bob', 'viewer', 'document:2')
    224          *     );
    225          *     return writes(writes: $writeTuples);
    226          * }, client: $client, store: $store, model: $model);
    227          *
    228          * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
    229          */
    230         function writes(
    231             ?ClientInterface $client = null,
    232             StoreInterface | string | null $store = null,
    233             AuthorizationModelInterface | string | null $model = null,
    234             ?TupleKeysInterface $writes = null,
    235             ?TupleKeysInterface $deletes = null,
    236             int $maxParallelRequests = 1,
    237             int $maxTuplesPerChunk = 100,
    238             int $maxRetries = 0,
    239             float $retryDelaySeconds = 1.0,
    240             bool $stopOnFirstError = false,
    241             ?OnDuplicateWrites $onDuplicateWrites = null,
    242             ?OnMissingDeletes $onMissingDeletes = null,
    243         ): WriteTuplesResponseInterface {
    244             // Fall back to context if parameters not provided
+   245     4x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+   246     4x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+   247     4x      $model ??= Context::getModel();
    248
    249             /** @var WriteTuplesResponse */
+   250     4x      return $client->writeTuples(
+   251     4x          store: $store,
+   252     4x          model: $model,
+   253     4x          writes: $writes,
+   254     4x          deletes: $deletes,
+   255     4x          transactional: false,
+   256     4x          maxParallelRequests: $maxParallelRequests,
+   257     4x          maxTuplesPerChunk: $maxTuplesPerChunk,
+   258     4x          maxRetries: $maxRetries,
+   259     4x          retryDelaySeconds: $retryDelaySeconds,
+   260     4x          stopOnFirstError: $stopOnFirstError,
+   261     4x          onDuplicateWrites: $onDuplicateWrites,
+   262     4x          onMissingDeletes: $onMissingDeletes,
+   263     4x      )->unwrap();
    264         }
    265
    266         /**
    267          * Create a store and return its ID.
    268          *
    269          * Convenience helper for creating a new OpenFGA store. Stores provide data isolation
    270          * and are the top-level container for authorization models and relationship tuples.
    271          *
    272          * Parameters can be omitted when using the context() helper, which provides
    273          * ambient values for client.
    274          *
    275          * @param string           $name   The name of the store to create
    276          * @param ?ClientInterface $client An OpenFGA client instance (optional if in context)
    277          *
    278          * @throws ClientException If required parameters are missing and not available in context
    279          * @throws Throwable       If the store creation fails
    280          *
    281          * @return string The unique ID of the created store
    282          *
    283          * @example Creating a store with explicit client
    284          * $storeId = store('my-app-store', $client);
    285          * @example Using with context (no explicit client needed)
    286          * context(function() {
    287          *     return store('my-app-store');
    288          * }, client: $client);
    289          *
    290          * @see https://openfga.dev/docs/getting-started/create-store Creating and managing stores
    291          */
    292         function store(string $name, ?ClientInterface $client = null): string
    293         {
    294             // Fall back to context if parameters not provided
+   295     3x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
    296
    297             /** @var Responses\CreateStoreResponseInterface $response */
+   298     3x      $response = $client->createStore(name: $name)
+   299     3x          ->unwrap();
    300
+   301     2x      return $response->getId();
    302         }
    303
    304         /**
    305          * Define an authorization model using the OpenFGA DSL.
    306          *
    307          * Parameters can be omitted when using the context() helper, which provides
    308          * ambient values for client.
    309          *
    310          * DSL over 262,144 bytes, or with more than 100 nested parentheses on a line, is rejected.
    311          *
    312          * @param string           $dsl    The authorization model DSL
    313          * @param ?ClientInterface $client An OpenFGA client (optional if in context)
    314          *
    315          * @throws ClientException If required parameters are missing and not available in context
    316          * @throws Throwable       If the authorization model creation fails
    317          *
    318          * @return AuthorizationModelInterface The authorization model
    319          *
    320          * @example Creating DSL model with explicit client
    321          * $model = dsl($dslString, $client);
    322          * @example Using with context (no explicit client needed)
    323          * context(function() use ($dslString) {
    324          *     return dsl($dslString);
    325          * }, client: $client);
    326          *
    327          * @see https://openfga.dev/docs/configuration-language
    328          */
    329         function dsl(string $dsl, ?ClientInterface $client = null): AuthorizationModelInterface
    330         {
    331             // Fall back to context if parameters not provided
+   332     5x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
    333
    334             /** @var AuthorizationModelInterface */
+   335     5x      return $client->dsl($dsl)
+   336     5x          ->unwrap();
    337         }
    338
    339         // ==============================================================================
    340         // Results Helpers
    341         // ==============================================================================
    342
    343         /**
    344          * Helper for executing a Closure safely or unwrapping a Result.
    345          *
    346          * This helper provides a unified way to work with both closures and Result objects,
    347          * implementing the Result pattern used throughout the OpenFGA SDK. When passed a
    348          * closure, it safely executes it and wraps the result. When passed a Result, it
    349          * unwraps successful values or throws failures.
    350          *
    351          * @param Closure(): mixed|ResultInterface $context The closure to execute or Result to unwrap
    352          *
    353          * @throws Throwable if a `Failure` ResultInterface is passed and needs to be unwrapped
    354          *
    355          * @return mixed The result value or wrapped Result
    356          */
    357         function result(ResultInterface | Closure $context): mixed
    358         {
+   359     9x      if ($context instanceof Closure) {
    360                 try {
    361                     /** @var mixed $out */
+   362     7x              $out = $context();
    363
+   364     5x              return $out instanceof ResultInterface ? $out : new Success($out);
+   365     2x          } catch (Throwable $t) {
+   366     2x              return new Failure($t);
    367                 }
    368             }
    369
+   370     2x      if ($context->failed()) {
+   371     1x          throw $context->err();
    372             }
    373
+   374     1x      return $context->val();
    375         }
    376
    377         /**
    378          * Helper for unwrapping a `Success` or returning a default value.
    379          *
    380          * @param ResultInterface             $result
    381          * @param callable(mixed): mixed|null $fn
    382          *
    383          * @throws Throwable If result is a failure and no fallback is provided
    384          */
    385         function unwrap(ResultInterface $result, ?callable $fn = null): mixed
    386         {
+   387     6x      return $result->unwrap($fn);
    388         }
    389
    390         /**
    391          * Helper for executing a callback on a `Success`.
    392          *
    393          * @param ResultInterface            $result
    394          * @param callable(mixed): void|null $fn
    395          *
    396          * @throws Throwable Any exception thrown by the callback or result access
    397          */
    398         function success(ResultInterface $result, ?callable $fn = null): bool
    399         {
+   400     7x      if ($result->succeeded()) {
+   401     5x          if (null !== $fn) {
+   402     2x              $fn($result->val());
    403                 }
    404
+   405     5x          return true;
    406             }
    407
+   408     3x      return false;
    409         }
    410
    411         /**
    412          * Helper for executing a callback on a `Failure`.
    413          *
    414          * @param ResultInterface                $result
    415          * @param callable(Throwable): void|null $fn
    416          *
    417          * @throws Throwable Any exception thrown by the callback or result access
    418          */
    419         function failure(ResultInterface $result, ?callable $fn = null): bool
    420         {
+   421     6x      if ($result->failed()) {
+   422     3x          if (null !== $fn) {
+   423     1x              $fn($result->err());
    424                 }
    425
+   426     3x          return true;
    427             }
    428
+   429     4x      return false;
    430         }
    431
    432         /**
    433          * Helper for creating a `Success`.
    434          *
    435          * @param mixed $value
    436          */
    437         function ok(mixed $value): SuccessInterface
    438         {
+   439     4x      return new Success($value);
    440         }
    441
    442         /**
    443          * Helper for creating a `Failure`.
    444          *
    445          * @param Throwable $error
    446          */
    447         function err(Throwable $error): FailureInterface
    448         {
+   449     2x      return new Failure($error);
    450         }
    451
    452         // ==============================================================================
    453         // Requests Helpers
    454         // ==============================================================================
    455
    456         /**
    457          * Write relationship tuples in the simplest way possible.
    458          *
    459          * This helper provides the most straightforward way to write tuples to OpenFGA.
    460          * By default, it uses transactional mode (all-or-nothing). For bulk operations
    461          * with partial success handling, use the `writes()` helper instead.
    462          *
    463          * Parameters can be omitted when using the context() helper, which provides
    464          * ambient values for client, store, and model.
    465          * Without a model here or in the context, the server uses the store's latest model.
    466          *
    467          * @param TupleKeyInterface|TupleKeysInterface    $tuples            The tuple(s) to write
    468          * @param ?ClientInterface                        $client            The OpenFGA client (optional if in context)
    469          * @param StoreInterface|string|null              $store             The store to write to (optional if in context)
    470          * @param AuthorizationModelInterface|string|null $model             The authorization model to use (optional; null
    471          *                                                                   for the store's latest model)
    472          * @param bool                                    $transactional     Whether to use transactional mode (default: true)
    473          * @param OnDuplicateWrites|null                  $onDuplicateWrites How the server treats a tuple already stored;
    474          *                                                                   null or Error fails, Ignore skips it only when
    475          *                                                                   its condition matches
    476          *
    477          * @throws ClientException If the client or store is missing and not available in context
    478          * @throws Throwable       If the write operation fails, including any failed chunk of a non-transactional write
    479          *
    480          * @example Writing a single tuple with explicit parameters
    481          * write(tuple('user:anne', 'reader', 'document:budget'), $client, $store, $model);
    482          * @example Writing multiple tuples transactionally
    483          * write(tuples(
    484          *     tuple('user:anne', 'reader', 'document:budget'),
    485          *     tuple('user:anne', 'reader', 'document:forecast')
    486          * ), $client, $store, $model);
    487          * @example Using with context (no explicit client/store/model needed)
    488          * context(function() {
    489          *     write(tuple('user:bob', 'editor', 'document:proposal'));
    490          * }, client: $client, store: $store, model: $model);
    491          * @example Simple non-transactional write for resilience
    492          * write($tuples, $client, $store, $model, transactional: false);
    493          * @example Granting access again without failing when it is already stored with the same condition
    494          * write(tuple('user:anne', 'reader', 'document:budget'), onDuplicateWrites: OnDuplicateWrites::IGNORE);
    495          *
    496          * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
    497          */
    498         function write(
    499             TupleKeyInterface | TupleKeysInterface $tuples,
    500             ?ClientInterface $client = null,
    501             StoreInterface | string | null $store = null,
    502             AuthorizationModelInterface | string | null $model = null,
    503             bool $transactional = true,
    504             ?OnDuplicateWrites $onDuplicateWrites = null,
    505         ): void {
    506             // Fall back to context if parameters not provided
+   507    20x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+   508    20x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+   509    20x      $model ??= Context::getModel();
    510
+   511    20x      if ($tuples instanceof TupleKeyInterface) {
+   512    14x          $tuples = new TupleKeys([$tuples]);
    513             }
    514
+   515    20x      $client->writeTuples(
+   516    20x          store: $store,
+   517    20x          model: $model,
+   518    20x          writes: $tuples,
+   519    20x          transactional: $transactional,
+   520    20x          onDuplicateWrites: $onDuplicateWrites,
+   521    20x      )->success(static function (mixed $response): void {
+   522    15x          if ($response instanceof WriteTuplesResponseInterface) {
+   523    15x              $response->throwOnFailure();
    524                 }
+   525    20x      })->unwrap();
    526         }
    527
    528         /**
    529          * Grant permissions between users and objects.
    530          *
    531          * This helper provides a more intuitive way to grant permissions by adding
    532          * relationship tuples to OpenFGA. It's functionally equivalent to `write()`
    533          * but uses clearer terminology for permission management scenarios.
    534          *
    535          * By default, it uses transactional mode (all-or-nothing). For bulk operations
    536          * with partial success handling, use the `writes()` helper instead.
    537          *
    538          * Parameters can be omitted when using the context() helper, which provides
    539          * ambient values for client, store, and model.
    540          * Without a model here or in the context, the server uses the store's latest model.
    541          *
    542          * @param TupleKeyInterface|TupleKeysInterface    $tuples            The permission(s) to grant
    543          * @param ?ClientInterface                        $client            The OpenFGA client (optional if in context)
    544          * @param StoreInterface|string|null              $store             The store to grant permissions in (optional if in context)
    545          * @param AuthorizationModelInterface|string|null $model             The authorization model to use (optional; null
    546          *                                                                   for the store's latest model)
    547          * @param bool                                    $transactional     Whether to use transactional mode (default: true)
    548          * @param OnDuplicateWrites|null                  $onDuplicateWrites How the server treats a permission already
    549          *                                                                   stored; null or Error fails, Ignore skips it
    550          *                                                                   only when its condition matches
    551          *
    552          * @throws ClientException If the client or store is missing and not available in context
    553          * @throws Throwable       If the grant operation fails
    554          *
    555          * @example Granting a single permission with explicit parameters
    556          * grant(tuple('user:anne', 'viewer', 'document:budget'), $client, $store, $model);
    557          * @example Granting multiple permissions transactionally
    558          * grant(tuples(
    559          *     tuple('user:anne', 'viewer', 'document:budget'),
    560          *     tuple('user:anne', 'editor', 'document:forecast')
    561          * ), $client, $store, $model);
    562          * @example Using with context (no explicit client/store/model needed)
    563          * context(function() {
    564          *     grant(tuple('user:bob', 'editor', 'document:proposal'));
    565          * }, client: $client, store: $store, model: $model);
    566          * @example Granting permissions based on business logic
    567          * if ($user->hasSubscription()) {
    568          *     grant(tuple($user->getId(), 'premium_user', 'feature:advanced_analytics'));
    569          * }
    570          *
    571          * @see write() The underlying implementation
    572          * @see revoke() To remove permissions
    573          * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
    574          */
    575         function grant(
    576             TupleKeyInterface | TupleKeysInterface $tuples,
    577             ?ClientInterface $client = null,
    578             StoreInterface | string | null $store = null,
    579             AuthorizationModelInterface | string | null $model = null,
    580             bool $transactional = true,
    581             ?OnDuplicateWrites $onDuplicateWrites = null,
    582         ): void {
+   583     6x      write(
+   584     6x          tuples: $tuples,
+   585     6x          client: $client,
+   586     6x          store: $store,
+   587     6x          model: $model,
+   588     6x          transactional: $transactional,
+   589     6x          onDuplicateWrites: $onDuplicateWrites,
+   590     6x      );
    591         }
    592
    593         /**
    594          * Delete relationship tuples in the simplest way possible.
    595          *
    596          * This helper provides the most straightforward way to delete tuples from OpenFGA.
    597          * By default, it uses transactional mode (all-or-nothing). For bulk operations
    598          * with partial success handling, use the `writes()` helper instead.
    599          *
    600          * Parameters can be omitted when using the context() helper, which provides
    601          * ambient values for client, store, and model.
    602          * Without a model here or in the context, the server uses the store's latest model.
    603          *
    604          * @param TupleKeyInterface|TupleKeysInterface    $tuples           The tuple(s) to delete, identified by user, relation
    605          *                                                                  and object; a condition on them is not sent
    606          * @param ?ClientInterface                        $client           The OpenFGA client (optional if in context)
    607          * @param StoreInterface|string|null              $store            The store to delete from (optional if in context)
    608          * @param AuthorizationModelInterface|string|null $model            The authorization model to use (optional; null
    609          *                                                                  for the store's latest model)
    610          * @param bool                                    $transactional    Whether to use transactional mode (default: true)
    611          * @param OnMissingDeletes|null                   $onMissingDeletes How the server treats a tuple that does not exist;
    612          *                                                                  null or Error fails, Ignore skips it
    613          *
    614          * @throws ClientException If the client or store is missing and not available in context
    615          * @throws Throwable       If the delete operation fails, including any failed chunk of a non-transactional delete
    616          *
    617          * @example Deleting a single tuple with explicit parameters
    618          * delete(tuple('user:anne', 'reader', 'document:budget'), $client, $store, $model);
    619          * @example Deleting multiple tuples transactionally
    620          * delete(tuples(
    621          *     tuple('user:anne', 'reader', 'document:budget'),
    622          *     tuple('user:bob', 'editor', 'document:forecast')
    623          * ), $client, $store, $model);
    624          * @example Using with context (no explicit client/store/model needed)
    625          * context(function() {
    626          *     delete(tuple('user:bob', 'editor', 'document:proposal'));
    627          * }, client: $client, store: $store, model: $model);
    628          * @example Simple non-transactional delete for resilience
    629          * delete($tuples, $client, $store, $model, transactional: false);
    630          * @example Removing access that may already be gone
    631          * delete(tuple('user:anne', 'reader', 'document:budget'), onMissingDeletes: OnMissingDeletes::IGNORE);
    632          *
    633          * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
    634          */
    635         function delete(
    636             TupleKeyInterface | TupleKeysInterface $tuples,
    637             ?ClientInterface $client = null,
    638             StoreInterface | string | null $store = null,
    639             AuthorizationModelInterface | string | null $model = null,
    640             bool $transactional = true,
    641             ?OnMissingDeletes $onMissingDeletes = null,
    642         ): void {
    643             // Fall back to context if parameters not provided
+   644    17x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+   645    17x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+   646    17x      $model ??= Context::getModel();
    647
+   648    17x      if ($tuples instanceof TupleKeyInterface) {
+   649    13x          $tuples = new TupleKeys([$tuples]);
    650             }
    651
+   652    17x      $client->writeTuples(
+   653    17x          store: $store,
+   654    17x          model: $model,
+   655    17x          deletes: $tuples,
+   656    17x          transactional: $transactional,
+   657    17x          onMissingDeletes: $onMissingDeletes,
+   658    17x      )->success(static function (mixed $response): void {
+   659    14x          if ($response instanceof WriteTuplesResponseInterface) {
+   660    14x              $response->throwOnFailure();
    661                 }
+   662    17x      })->unwrap();
    663         }
    664
    665         /**
    666          * Revoke permissions between users and objects.
    667          *
    668          * This helper provides a more intuitive way to revoke permissions by removing
    669          * relationship tuples from OpenFGA. It's functionally equivalent to `delete()`
    670          * but uses clearer terminology for permission management scenarios.
    671          *
    672          * By default, it uses transactional mode (all-or-nothing). For bulk operations
    673          * with partial success handling, use the `writes()` helper instead.
    674          *
    675          * Parameters can be omitted when using the context() helper, which provides
    676          * ambient values for client, store, and model.
    677          * Without a model here or in the context, the server uses the store's latest model.
    678          *
    679          * @param TupleKeyInterface|TupleKeysInterface    $tuples           The permission(s) to revoke, identified by user,
    680          *                                                                  relation and object; a condition on them is not sent
    681          * @param ?ClientInterface                        $client           The OpenFGA client (optional if in context)
    682          * @param StoreInterface|string|null              $store            The store to revoke permissions from (optional if in context)
    683          * @param AuthorizationModelInterface|string|null $model            The authorization model to use (optional; null
    684          *                                                                  for the store's latest model)
    685          * @param bool                                    $transactional    Whether to use transactional mode (default: true)
    686          * @param OnMissingDeletes|null                   $onMissingDeletes How the server treats a permission that does not
    687          *                                                                  exist; null or Error fails, Ignore skips it
    688          *
    689          * @throws ClientException If the client or store is missing and not available in context
    690          * @throws Throwable       If the revoke operation fails
    691          *
    692          * @example Revoking a single permission with explicit parameters
    693          * revoke(tuple('user:anne', 'editor', 'document:budget'), $client, $store, $model);
    694          * @example Revoking multiple permissions transactionally
    695          * revoke(tuples(
    696          *     tuple('user:anne', 'viewer', 'document:budget'),
    697          *     tuple('user:anne', 'editor', 'document:forecast')
    698          * ), $client, $store, $model);
    699          * @example Using with context (no explicit client/store/model needed)
    700          * context(function() {
    701          *     revoke(tuple('user:bob', 'editor', 'document:proposal'));
    702          * }, client: $client, store: $store, model: $model);
    703          * @example Revoking permissions based on business logic
    704          * if ($user->subscriptionExpired()) {
    705          *     revoke(tuple($user->getId(), 'premium_user', 'feature:advanced_analytics'));
    706          * }
    707          *
    708          * @see delete() The underlying implementation
    709          * @see grant() To add permissions
    710          * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
    711          */
    712         function revoke(
    713             TupleKeyInterface | TupleKeysInterface $tuples,
    714             ?ClientInterface $client = null,
    715             StoreInterface | string | null $store = null,
    716             AuthorizationModelInterface | string | null $model = null,
    717             bool $transactional = true,
    718             ?OnMissingDeletes $onMissingDeletes = null,
    719         ): void {
+   720     6x      delete(
+   721     6x          tuples: $tuples,
+   722     6x          client: $client,
+   723     6x          store: $store,
+   724     6x          model: $model,
+   725     6x          transactional: $transactional,
+   726     6x          onMissingDeletes: $onMissingDeletes,
+   727     6x      );
    728         }
    729
    730         /**
    731          * Read relationship tuples with automatic pagination.
    732          *
    733          * This helper provides a simplified way to read tuples from OpenFGA with automatic
    734          * pagination to collect all results. It continues fetching pages until all tuples
    735          * matching the query are retrieved, making it easy to work with large datasets
    736          * without manual pagination handling.
    737          *
    738          * Parameters can be omitted when using the context() helper, which provides
    739          * ambient values for client and store.
    740          *
    741          * @param ?ClientInterface           $client      The OpenFGA client (optional if in context)
    742          * @param StoreInterface|string|null $store       The store to read from (optional if in context)
    743          * @param ?TupleKeyInterface         $tuple       Optional tuple key to filter results (null reads all tuples);
    744          *                                                a condition on it is not sent
    745          * @param int                        $pageSize    Number of tuples per page (default: 50, max: 1000)
    746          * @param ?Consistency               $consistency Optional consistency level for the query
    747          *
    748          * @throws ClientException  If required parameters are missing and not available in context
    749          * @throws NetworkException If the server returns a continuation token it already returned
    750          * @throws Throwable        If the read operation fails
    751          *
    752          * @return array<TupleKeyInterface> Array of all tuples matching the query
    753          *
    754          * @example Reading all tuples with explicit parameters
    755          * $allTuples = read($client, $store);
    756          * foreach ($allTuples as $tuple) {
    757          *     echo "{$tuple->getUser()} {$tuple->getRelation()} {$tuple->getObject()}\n";
    758          * }
    759          * @example Reading tuples with filtering
    760          * $userTuples = read($client, $store, tuple('user:anne', '', ''));
    761          * @example Using with context (no explicit client/store needed)
    762          * context(function() {
    763          *     $allTuples = read();
    764          *     return count($allTuples);
    765          * }, client: $client, store: $store);
    766          * @example Reading with specific page size and consistency
    767          * $tuples = read($client, $store, pageSize: 100, consistency: Consistency::HigherConsistency);
    768          *
    769          * @see https://openfga.dev/docs/getting-started/reading-tuples Reading relationship tuples
    770          */
    771         function read(
    772             ?ClientInterface $client = null,
    773             StoreInterface | string | null $store = null,
    774             ?TupleKeyInterface $tuple = null,
    775             int $pageSize = 50,
    776             ?Consistency $consistency = null,
    777         ): array {
    778             // Ensure pageSize is positive
+   779    13x      if (0 >= $pageSize) {
    780                 $pageSize = 50;
    781             }
    782             // Fall back to context if parameters not provided
+   783    13x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+   784    13x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
    785
+   786    13x      $allTuples = [];
+   787    13x      $continuationToken = null;
+   788    13x      $tokens = new ContinuationTokens;
    789
+   790    13x      while (true) {
    791                 /** @var Responses\ReadTuplesResponseInterface $response */
+   792    13x          $response = $client->readTuples(
+   793    13x              store: $store,
+   794    13x              tuple: $tuple,
+   795    13x              pageSize: $pageSize,
+   796    13x              continuationToken: $continuationToken,
+   797    13x              consistency: $consistency,
+   798    13x          )->unwrap();
    799
    800                 // Add tuples from this page to our collection
+   801    13x          foreach ($response->getTuples() as $responseTuple) {
+   802    10x              $allTuples[] = $responseTuple->getKey();
    803                 }
    804
+   805    13x          $continuationToken = $response->getContinuationToken();
    806
+   807    13x          if (null === $continuationToken || '' === $continuationToken) {
+   808     8x              break;
    809                 }
    810
+   811     9x          if ($tokens->repeated($continuationToken)) {
+   812     5x              throw ContinuationTokens::repeatedTokenException();
    813                 }
    814             }
    815
+   816     8x      return $allTuples;
    817         }
    818
    819         /**
    820          * List all tuple changes in a store with automatic pagination.
    821          *
    822          * This helper provides a simplified way to retrieve all tuple changes from a store,
    823          * automatically handling pagination to collect all available changes. Changes track
    824          * the history of relationship modifications (creates and deletes) in your authorization
    825          * store, essential for auditing, debugging, and maintaining consistency.
    826          *
    827          * Parameters can be omitted when using the context() helper, which provides
    828          * ambient values for client and store.
    829          *
    830          * @param ?ClientInterface           $client    The OpenFGA client (optional if in context)
    831          * @param StoreInterface|string|null $store     The store to list changes from (optional if in context)
    832          * @param int                        $pageSize  Number of changes per page (default: 50, must be positive)
    833          * @param ?string                    $type      Filter changes by object type (optional)
    834          * @param ?DateTimeImmutable         $startTime Only include changes at or after this time (optional)
    835          *
    836          * @throws ClientException          If required parameters are missing and not available in context
    837          * @throws InvalidArgumentException If pageSize is not positive
    838          * @throws NetworkException         If the server returns a continuation token it already returned on a page of changes
    839          * @throws Throwable                If the operation fails
    840          *
    841          * @return array<TupleChangeInterface> Array of all tuple changes in the store
    842          *
    843          * @example Get all changes in a store with explicit parameters
    844          * $allChanges = changes($client, $store);
    845          * foreach ($allChanges as $change) {
    846          *     echo "Change: {$change->getOperation()->value} at {$change->getTimestamp()->format('Y-m-d H:i:s')}\n";
    847          * }
    848          * @example Get changes for specific object type
    849          * $documentChanges = changes($client, $store, type: 'document');
    850          * @example Get recent changes since yesterday
    851          * $recentChanges = changes($client, $store, startTime: new DateTimeImmutable('-1 day'));
    852          * @example Using with context (no explicit client/store needed)
    853          * context(function() {
    854          *     $allChanges = changes();
    855          *     return count($allChanges); // Return total change count
    856          * }, client: $client, store: $store);
    857          * @example Custom page size for large datasets
    858          * $changes = changes($client, $store, pageSize: 100);
    859          *
    860          * @see https://openfga.dev/docs/interacting/read-tuple-changes Reading tuple changes
    861          */
    862         function changes(
    863             ?ClientInterface $client = null,
    864             StoreInterface | string | null $store = null,
    865             int $pageSize = 50,
    866             ?string $type = null,
    867             ?DateTimeImmutable $startTime = null,
    868         ): array {
    869             // Ensure pageSize is positive
+   870    14x      if (0 >= $pageSize) {
+   871     1x          $pageSize = 50;
    872             }
    873             // Fall back to context if parameters not provided
+   874    14x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+   875    14x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
    876
+   877    14x      $allChanges = [];
+   878    14x      $continuationToken = null;
+   879    14x      $tokens = new ContinuationTokens;
    880
+   881    14x      while (true) {
    882                 /** @var Responses\ListTupleChangesResponseInterface $response */
+   883    14x          $response = $client->listTupleChanges(
+   884    14x              store: $store,
+   885    14x              continuationToken: $continuationToken,
+   886    14x              pageSize: $pageSize,
+   887    14x              type: $type,
+   888    14x              startTime: $startTime,
+   889    14x          )->unwrap();
    890
    891                 // Add changes from this page to our collection
+   892    14x          foreach ($response->getChanges() as $change) {
+   893    10x              $allChanges[] = $change;
    894                 }
    895
+   896    14x          $continuationToken = $response->getContinuationToken();
    897
+   898    14x          if (null === $continuationToken || '' === $continuationToken || 0 === $response->getChanges()->count()) {
+   899    10x              break;
    900                 }
    901
+   902     7x          if ($tokens->repeated($continuationToken)) {
+   903     4x              throw ContinuationTokens::repeatedTokenException();
    904                 }
    905             }
    906
+   907    10x      return $allChanges;
    908         }
    909
    910         /**
    911          * Check for a relationship with guaranteed boolean result.
    912          *
    913          * This helper safely checks permissions and returns false for any error
    914          * condition (network failures, authentication issues, malformed requests, etc.).
    915          * Use the standard client->check() method if you need detailed error information.
    916          *
    917          * Parameters can be omitted when using the context() helper, which provides
    918          * ambient values for client, store, and model.
    919          * Without a model here or in the context, the server uses the store's latest model.
    920          *
    921          * You can pass either a TupleKey object or individual user, relation, and object parameters:
    922          *
    923          * @param  ?TupleKeyInterface                      $tuple            Optional pre-built tuple key to check
    924          * @param  ?string                                 $user             Optional user identifier (required if $tuple not provided)
    925          * @param  ?string                                 $relation         Optional relation (required if $tuple not provided)
    926          * @param  ?string                                 $object           Optional object identifier (required if $tuple not provided)
    927          * @param  ?RelationshipConditionInterface         $condition        Not sent: a check takes no condition on the
    928          *                                                                   checked tuple, so put the values a condition
    929          *                                                                   needs in `$context`
    930          * @param  ?ClientInterface                        $client           The OpenFGA client (optional if in context)
    931          * @param  StoreInterface|string|null              $store            The store to use (optional if in context)
    932          * @param  AuthorizationModelInterface|string|null $model            The authorization model to use (optional; null
    933          *                                                                   for the store's latest model)
    934          * @param  ?bool                                   $trace            Whether to trace the check
    935          * @param  ?object                                 $context          Context to use for the check
    936          * @param  ?TupleKeysInterface                     $contextualTuples Contextual tuples to use for the check
    937          * @param  ?Consistency                            $consistency      Consistency level to use for the check
    938          * @return bool                                    True if explicitly allowed, false for denied or any error
    939          *
    940          * @example Using with a TupleKey object and explicit parameters
    941          * allowed($tuple, client: $client, store: $store, model: $model)
    942          * @example Using with individual parameters
    943          * allowed(user: 'user:anne', relation: 'viewer', object: 'document:budget', client: $client, store: $store, model: $model)
    944          * @example Using with context (no explicit client/store/model needed)
    945          * context(function() {
    946          *     return allowed(tuple: tuple('user:anne', 'viewer', 'document:budget'));
    947          * }, client: $client, store: $store, model: $model);
    948          * @example Using with all options
    949          * allowed(user: 'user:anne', relation: 'viewer', object: 'document:budget', trace: true, client: $client, store: $store, model: $model)
    950          *
    951          * @see https://openfga.dev/docs/getting-started/perform-check#02-calling-check-api Checking permissions
    952          */
    953         function allowed(
    954             ?TupleKeyInterface $tuple = null,
    955             ?string $user = null,
    956             ?string $relation = null,
    957             ?string $object = null,
    958             ?RelationshipConditionInterface $condition = null,
    959             ?ClientInterface $client = null,
    960             StoreInterface | string | null $store = null,
    961             AuthorizationModelInterface | string | null $model = null,
    962             ?bool $trace = null,
    963             ?object $context = null,
    964             ?TupleKeysInterface $contextualTuples = null,
    965             ?Consistency $consistency = null,
    966         ): bool {
    967             try {
    968                 // Fall back to context if parameters not provided
+   969    15x          $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+   970    15x          $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+   971    15x          $model ??= Context::getModel();
    972
    973                 // Determine the tuple to use
+   974    15x          if ($tuple instanceof TupleKeyInterface) {
+   975     7x              $tupleKey = $tuple;
    976                 } else {
    977                     // Build TupleKey from individual parameters
+   978     8x              if (null === $user || null === $relation || null === $object) {
+   979     2x                  throw new InvalidArgumentException('Either $tuple must be provided, or all of $user, $relation, and $object must be provided');
    980                     }
    981
+   982     6x              $tupleKey = new TupleKey($user, $relation, $object, $condition);
    983                 }
    984
    985                 /** @var Responses\CheckResponseInterface $response */
+   986    13x          $response = $client->check(
+   987    13x              store: $store,
+   988    13x              model: $model,
+   989    13x              tuple: $tupleKey,
+   990    13x              trace: $trace,
+   991    13x              context: $context,
+   992    13x              contextualTuples: $contextualTuples,
+   993    13x              consistency: $consistency,
+   994    13x          )->unwrap();
    995
+   996    11x          return $response->getAllowed() ?? false;
+   997     4x      } catch (Throwable) {
    998                 // Return false for any error (network, auth, validation, etc.)
+   999     4x          return false;
   1000             }
   1001         }
   1002
   1003         /**
   1004          * Create an authorization model.
   1005          *
   1006          * Parameters can be omitted when using the context() helper, which provides
   1007          * ambient values for client and store.
   1008          *
   1009          * @param AuthorizationModelInterface $model  The authorization model to create
   1010          * @param ?ClientInterface            $client An OpenFGA client (optional if in context)
   1011          * @param StoreInterface|string|null  $store  The store to use (optional if in context)
   1012          *
   1013          * @throws ClientException If required parameters are missing and not available in context
   1014          * @throws Throwable       If the model creation fails
   1015          *
   1016          * @return string The authorization model ID
   1017          *
   1018          * @example Creating a model with explicit parameters
   1019          * $modelId = model($authModel, $client, $store);
   1020          * @example Using with context (no explicit client/store needed)
   1021          * context(function() use ($authModel) {
   1022          *     return model($authModel);
   1023          * }, client: $client, store: $store);
   1024          *
   1025          * @see https://openfga.dev/docs/getting-started/configure-model#step-by-step Creating an authorization model
   1026          */
   1027         function model(AuthorizationModelInterface $model, ?ClientInterface $client = null, StoreInterface | string | null $store = null): string
   1028         {
   1029             // Fall back to context if parameters not provided
+  1030     5x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+  1031     5x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
   1032
   1033             /** @var Responses\CreateAuthorizationModelResponseInterface $response */
+  1034     5x      $response = $client->createAuthorizationModel(
+  1035     5x          store: $store,
+  1036     5x          typeDefinitions: $model->getTypeDefinitions(),
+  1037     5x          conditions: $model->getConditions(),
+  1038     5x          schemaVersion: $model->getSchemaVersion(),
+  1039     5x      )
+  1040     5x          ->unwrap();
   1041
+  1042     4x      return $response->getModel();
   1043         }
   1044
   1045         /**
   1046          * Stream all objects a user has a specific relation to and collect them into an array.
   1047          *
   1048          * This helper provides a simplified way to use the streamedListObjects method,
   1049          * which efficiently retrieves all objects of a given type that a user has access to
   1050          * through a specific relationship. Unlike the regular listObjects method, this streams
   1051          * results without pagination limitations. A failed request or a stream that breaks
   1052          * part-way throws, so an empty array always means the user has access to nothing.
   1053          *
   1054          * Parameters can be omitted when using the context() helper, which provides
   1055          * ambient values for client, store, and model.
   1056          * Without a model here or in the context, the server uses the store's latest model.
   1057          *
   1058          * @param string                                  $type             The object type to search for (for example, 'document', 'folder')
   1059          * @param string                                  $relation         The relation to check (for example, 'viewer', 'owner')
   1060          * @param string                                  $user             The user to check for (for example, 'user:anne')
   1061          * @param ?ClientInterface                        $client           The OpenFGA client (optional if in context)
   1062          * @param StoreInterface|string|null              $store            The store to query (optional if in context)
   1063          * @param AuthorizationModelInterface|string|null $model            The authorization model to use (optional; null
   1064          *                                                                  for the store's latest model)
   1065          * @param ?object                                 $context          Optional context for condition evaluation
   1066          * @param ?TupleKeysInterface                     $contextualTuples Optional contextual tuples for the query
   1067          * @param ?Consistency                            $consistency      Optional consistency level for the query
   1068          *
   1069          * @throws ClientException If the client or store is missing and not available in context
   1070          * @throws Throwable       If the request fails or the stream reports an error part-way through
   1071          *
   1072          * @return array<string> Array of object IDs the user has the specified relation to
   1073          *
   1074          * @example Find all documents a user can view with explicit parameters
   1075          * $documents = objects('document', 'viewer', 'user:anne', $client, $store, $model);
   1076          * // Returns: ['document:budget', 'document:forecast', 'document:report']
   1077          * @example Find all folders a user owns with contextual tuples
   1078          * $ownedFolders = objects('folder', 'owner', 'user:bob', $client, $store, $model,
   1079          *     contextualTuples: tuples(
   1080          *         tuple('user:bob', 'owner', 'folder:temp')
   1081          *     )
   1082          * );
   1083          * @example Using with context (no explicit client/store/model needed)
   1084          * context(function() {
   1085          *     return objects('document', 'viewer', 'user:anne');
   1086          * }, client: $client, store: $store, model: $model);
   1087          *
   1088          * @see https://openfga.dev/docs/getting-started/perform-list-objects Listing objects
   1089          */
   1090         function objects(
   1091             string $type,
   1092             string $relation,
   1093             string $user,
   1094             ?ClientInterface $client = null,
   1095             StoreInterface | string | null $store = null,
   1096             AuthorizationModelInterface | string | null $model = null,
   1097             ?object $context = null,
   1098             ?TupleKeysInterface $contextualTuples = null,
   1099             ?Consistency $consistency = null,
   1100         ): array {
+  1101     4x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+  1102     3x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+  1103     3x      $model ??= Context::getModel();
   1104
   1105             /** @var Generator<int, Responses\StreamedListObjectsResponseInterface> $generator */
+  1106     3x      $generator = $client->streamedListObjects(
+  1107     3x          store: $store,
+  1108     3x          model: $model,
+  1109     3x          type: $type,
+  1110     3x          relation: $relation,
+  1111     3x          user: $user,
+  1112     3x          context: $context,
+  1113     3x          contextualTuples: $contextualTuples,
+  1114     3x          consistency: $consistency,
+  1115     3x      )->unwrap();
   1116
+  1117     2x      $objects = [];
   1118
+  1119     2x      foreach ($generator as $streamedResponse) {
+  1120     2x          $objects[] = $streamedResponse->getObject();
   1121             }
   1122
+  1123     1x      return $objects;
   1124         }
   1125
   1126         /**
   1127          * List all authorization models in a store with automatic pagination.
   1128          *
   1129          * This helper provides a simplified way to retrieve all authorization models from a store,
   1130          * automatically handling pagination to collect all available models. Unlike the regular
   1131          * listAuthorizationModels method, this continues fetching until all models are retrieved.
   1132          *
   1133          * Parameters can be omitted when using the context() helper, which provides
   1134          * ambient values for client and store.
   1135          *
   1136          * @param ?ClientInterface           $client The OpenFGA client (optional if in context)
   1137          * @param StoreInterface|string|null $store  The store to list models from (optional if in context)
   1138          *
   1139          * @throws ClientException  If required parameters are missing and not available in context
   1140          * @throws NetworkException If the server returns a continuation token it already returned
   1141          * @throws Throwable        If the operation fails
   1142          *
   1143          * @return array<AuthorizationModelInterface> Array of all authorization models in the store
   1144          *
   1145          * @example Get all authorization models in a store with explicit parameters
   1146          * $allModels = models($client, $storeId);
   1147          * foreach ($allModels as $model) {
   1148          *     echo "Model: {$model->getId()}\n";
   1149          * }
   1150          * @example Using with context (no explicit client/store needed)
   1151          * context(function() {
   1152          *     $allModels = models();
   1153          *     return end($allModels); // Get latest model
   1154          * }, client: $client, store: $store);
   1155          * @example Find the latest authorization model
   1156          * $allModels = models($client, $store);
   1157          * $latestModel = end($allModels); // Models are typically returned in chronological order
   1158          *
   1159          * @see https://openfga.dev/docs/getting-started/immutable-models#viewing-all-the-authorization-models Listing models
   1160          */
   1161         function models(
   1162             ?ClientInterface $client = null,
   1163             StoreInterface | string | null $store = null,
   1164         ): array {
   1165             // Fall back to context if parameters not provided
+  1166     6x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+  1167     6x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
   1168
+  1169     6x      $allModels = [];
+  1170     6x      $continuationToken = null;
+  1171     6x      $tokens = new ContinuationTokens;
   1172
+  1173     6x      while (true) {
   1174                 /** @var Responses\ListAuthorizationModelsResponseInterface $response */
+  1175     6x          $response = $client->listAuthorizationModels(
+  1176     6x              store: $store,
+  1177     6x              continuationToken: $continuationToken,
+  1178     6x          )->unwrap();
   1179
   1180                 // Add models from current page to collection
+  1181     6x          foreach ($response->getModels() as $model) {
+  1182     5x              $allModels[] = $model;
   1183                 }
   1184
+  1185     6x          $continuationToken = $response->getContinuationToken();
   1186
+  1187     6x          if (null === $continuationToken || '' === $continuationToken) {
+  1188     1x              break;
   1189                 }
   1190
+  1191     6x          if ($tokens->repeated($continuationToken)) {
+  1192     5x              throw ContinuationTokens::repeatedTokenException();
   1193                 }
   1194             }
   1195
+  1196     1x      return $allModels;
   1197         }
   1198
   1199         /**
   1200          * Perform batch authorization checks with simplified syntax.
   1201          *
   1202          * This helper provides a simplified way to perform multiple authorization checks
   1203          * in a single request using BatchCheckItem instances. It automatically handles
   1204          * BatchCheckItems collection creation, making batch checks more approachable.
   1205          *
   1206          * Parameters can be omitted when using the context() helper, which provides
   1207          * ambient values for client, store, and model.
   1208          * Without a model here or in the context, the server uses the store's latest model.
   1209          *
   1210          * To choose a consistency level for the batch, call `$client->batchCheck(consistency: Consistency::HIGHER_CONSISTENCY)`
   1211          * directly; this helper uses the server's default.
   1212          *
   1213          * @param ?ClientInterface                        $client    The OpenFGA client (optional if in context)
   1214          * @param StoreInterface|string|null              $store     The store to check against (optional if in context)
   1215          * @param AuthorizationModelInterface|string|null $model     The authorization model to use (optional; null
   1216          *                                                           for the store's latest model)
   1217          * @param BatchCheckItemInterface                 ...$checks Variable number of BatchCheckItem instances; each item's
   1218          *                                                           tuple is sent without its condition, so put the values a
   1219          *                                                           condition needs in its context
   1220          *
   1221          * @throws ClientException          If the client or store is missing and not available in context
   1222          * @throws ClientThrowable          If batch item validation fails
   1223          * @throws InvalidArgumentException If check specification is invalid
   1224          * @throws ReflectionException      If schema reflection fails
   1225          * @throws Throwable                If the batch check operation fails
   1226          *
   1227          * @return array<string, bool> Map of correlation ID to allowed/denied result
   1228          *
   1229          * @example Simple batch check with explicit parameters
   1230          * $results = checks(
   1231          *     $client, $store, $model,
   1232          *     new BatchCheckItem(tuple('user:anne', 'viewer', 'document:budget'), 'anne-check'),
   1233          *     new BatchCheckItem(tuple('user:bob', 'editor', 'document:budget'), 'bob-check')
   1234          * );
   1235          * // Returns: ['anne-check' => true, 'bob-check' => false]
   1236          * @example Using with context (no explicit client/store/model needed)
   1237          * context(function() {
   1238          *     return checks(
   1239          *         null, null, null,
   1240          *         new BatchCheckItem(tuple('user:anne', 'viewer', 'document:budget'), 'anne-check'),
   1241          *         new BatchCheckItem(tuple('user:bob', 'editor', 'document:budget'), 'bob-check')
   1242          *     );
   1243          * }, client: $client, store: $store, model: $model);
   1244          *
   1245          * @see https://openfga.dev/docs/getting-started/perform-check#03-calling-batch-check-api Batch checking permissions
   1246          */
   1247         function checks(
   1248             ?ClientInterface $client = null,
   1249             StoreInterface | string | null $store = null,
   1250             AuthorizationModelInterface | string | null $model = null,
   1251             BatchCheckItemInterface ...$checks,
   1252         ): array {
   1253             // Fall back to context if parameters not provided
+  1254     1x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+  1255     1x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+  1256     1x      $model ??= Context::getModel();
   1257
+  1258     1x      $batchCheckItems = new Models\Collections\BatchCheckItems($checks);
   1259
   1260             /** @var Responses\BatchCheckResponseInterface $response */
+  1261     1x      $response = $client->batchCheck(
+  1262     1x          store: $store,
+  1263     1x          model: $model,
+  1264     1x          checks: $batchCheckItems,
+  1265     1x      )->unwrap();
   1266
+  1267     1x      $results = [];
   1268
+  1269     1x      foreach ($response->getResult() as $correlationId => $batchCheckSingleResult) {
+  1270     1x          $results[$correlationId] = $batchCheckSingleResult->getAllowed() ?? false;
   1271             }
   1272
+  1273     1x      return $results;
   1274         }
   1275
   1276         /**
   1277          * List all users who have a specific relationship with an object.
   1278          *
   1279          * This helper provides a simplified way to use the listUsers method, which finds
   1280          * all users (and optionally groups) that have a specific relationship with an object.
   1281          * It's the inverse of permission checking - instead of asking "can this user access
   1282          * this object?", it asks "which users can access this object?". Results are streamed
   1283          * automatically with pagination handled internally.
   1284          *
   1285          * Parameters can be omitted when using the context() helper, which provides
   1286          * ambient values for client, store, and model.
   1287          * Without a model here or in the context, the server uses the store's latest model.
   1288          *
   1289          * @param string                                           $object           The object to check relationships for (for example, 'document:budget')
   1290          * @param string                                           $relation         The relationship to check (for example, 'viewer', 'editor', 'owner')
   1291          * @param UserTypeFilterInterface|UserTypeFiltersInterface $filters          Filters for user types to include
   1292          * @param ?ClientInterface                                 $client           The OpenFGA client (optional if in context)
   1293          * @param StoreInterface|string|null                       $store            The store to query (optional if in context)
   1294          * @param AuthorizationModelInterface|string|null          $model            The authorization model to use (optional;
   1295          *                                                                           null for the store's latest model)
   1296          * @param ?object                                          $context          Optional additional context for evaluation
   1297          * @param ?TupleKeysInterface                              $contextualTuples Optional contextual tuples for the query
   1298          * @param ?Consistency                                     $consistency      Optional consistency level for the query
   1299          *
   1300          * @throws ClientException If the client or store is missing and not available in context
   1301          * @throws Throwable       If the request fails
   1302          *
   1303          * @return array<string> Array of user identifiers who have the specified relationship
   1304          *
   1305          * @example Find all users who can view a document with explicit parameters
   1306          * $viewers = users('document:budget', 'viewer', filter('user'), $client, $store, $model);
   1307          * // Returns: ['user:anne', 'user:bob', 'user:charlie']
   1308          * @example Find both users and groups with edit access
   1309          * $editors = users('document:budget', 'editor',
   1310          *     filters(filter('user'), filter('group')),
   1311          *     $client, $store, $model
   1312          * );
   1313          * // Returns: ['user:anne', 'group:engineering', 'user:david']
   1314          * @example Using with context (no explicit client/store/model needed)
   1315          * context(function() {
   1316          *     return users('document:budget', 'viewer', filter('user'));
   1317          * }, client: $client, store: $store, model: $model);
   1318          * @example Find users with contextual tuples
   1319          * $editors = users('document:technical-spec', 'editor', filter('user'),
   1320          *     $client, $store, $model,
   1321          *     contextualTuples: tuples(
   1322          *         tuple('user:anne', 'member', 'team:engineering')
   1323          *     )
   1324          * );
   1325          *
   1326          * @see https://openfga.dev/docs/getting-started/perform-list-users Listing users
   1327          */
   1328         function users(
   1329             string $object,
   1330             string $relation,
   1331             UserTypeFiltersInterface | UserTypeFilterInterface $filters,
   1332             ?ClientInterface $client = null,
   1333             StoreInterface | string | null $store = null,
   1334             AuthorizationModelInterface | string | null $model = null,
   1335             ?object $context = null,
   1336             ?TupleKeysInterface $contextualTuples = null,
   1337             ?Consistency $consistency = null,
   1338         ): array {
+  1339     9x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+  1340     8x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+  1341     8x      $model ??= Context::getModel();
   1342
+  1343     8x      if ($filters instanceof UserTypeFilterInterface) {
+  1344     2x          $filters = new UserTypeFilters([$filters]);
   1345             }
   1346
   1347             /** @var Responses\ListUsersResponseInterface $response */
+  1348     8x      $response = $client->listUsers(
+  1349     8x          store: $store,
+  1350     8x          model: $model,
+  1351     8x          object: $object,
+  1352     8x          relation: $relation,
+  1353     8x          userFilters: $filters,
+  1354     8x          context: $context,
+  1355     8x          contextualTuples: $contextualTuples,
+  1356     8x          consistency: $consistency,
+  1357     8x      )->unwrap();
   1358
+  1359     6x      $users = [];
   1360
+  1361     6x      foreach ($response->getUsers() as $user) {
+  1362     5x          $object = $user->getObject();
   1363
+  1364     5x          if (is_string($object)) {
+  1365     5x              $users[] = $object;
   1366                 } elseif ($object instanceof UserObjectInterface) {
   1367                     $users[] = (string) $object;
   1368                 }
   1369             }
   1370
+  1371     6x      return $users;
   1372         }
   1373
   1374         /**
   1375          * Helper for creating a UserTypeFilter for user type filtering.
   1376          *
   1377          * This helper provides a convenient way to create UserTypeFilter instances without
   1378          * needing to write the full class name. UserTypeFilter is used to specify which
   1379          * types of users should be included in authorization queries like listUsers.
   1380          *
   1381          * @param string      $type     The user type to filter by (for example, 'user', 'group', 'organization')
   1382          * @param string|null $relation Optional relation to filter by (for example, 'member', 'admin', 'owner')
   1383          *
   1384          * @throws InvalidArgumentException If filter parameters are invalid
   1385          * @throws ReflectionException      If exception location capture fails
   1386          *
   1387          * @return UserTypeFilterInterface The created user type filter
   1388          *
   1389          * @example Filter for direct users only
   1390          * $userFilter = filter('user');
   1391          * @example Filter for group members
   1392          * $groupMemberFilter = filter('group', 'member');
   1393          * @example Filter for organization admins
   1394          * $orgAdminFilter = filter('organization', 'admin');
   1395          * @example Using with users() helper
   1396          * $viewers = users($client, $store, $model, 'document:budget', 'viewer', filter('user'));
   1397          *
   1398          * @see https://openfga.dev/docs/getting-started/perform-list-users Listing users
   1399          */
   1400         function filter(string $type, ?string $relation = null): UserTypeFilterInterface
   1401         {
+  1402    13x      return new UserTypeFilter($type, $relation);
   1403         }
   1404
   1405         /**
   1406          * Helper for creating UserTypeFilters collection from multiple UserTypeFilter instances.
   1407          *
   1408          * This helper provides a convenient way to create UserTypeFilters collections for
   1409          * authorization queries. It accepts a variable number of UserTypeFilter instances
   1410          * and creates a properly typed collection that can be used with listUsers operations.
   1411          *
   1412          * @param UserTypeFilterInterface ...$filters Variable number of UserTypeFilter instances
   1413          *
   1414          * @throws InvalidArgumentException If filter validation fails
   1415          * @throws ReflectionException      If exception location capture fails
   1416          * @throws ClientThrowable          If collection creation fails
   1417          *
   1418          * @return UserTypeFiltersInterface The created collection of user type filters
   1419          *
   1420          * @example Simple user filter
   1421          * $userFilters = filters(filter('user'));
   1422          * @example Multiple user types
   1423          * $mixedFilters = filters(
   1424          *     filter('user'),
   1425          *     filter('group'),
   1426          *     filter('organization', 'admin')
   1427          * );
   1428          * @example Using with users() helper
   1429          * $editors = users($client, $store, $model, 'document:budget', 'editor',
   1430          *     filters(
   1431          *         filter('user'),
   1432          *         filter('group', 'member')
   1433          *     )
   1434          * );
   1435          * @example Complex authorization queries
   1436          * $contributors = users($client, $store, $model, 'project:website', 'contributor',
   1437          *     filters(
   1438          *         filter('user'),
   1439          *         filter('service_account'),
   1440          *         filter('team', 'member'),
   1441          *         filter('organization', 'developer')
   1442          *     )
   1443          * );
   1444          *
   1445          * @see https://openfga.dev/docs/getting-started/perform-list-users Listing users
   1446          */
   1447         function filters(UserTypeFilterInterface ...$filters): UserTypeFiltersInterface
   1448         {
+  1449     6x      return new UserTypeFilters($filters);
   1450         }
   1451
   1452         // ==============================================================================
   1453         // Language Helpers
   1454         // ==============================================================================
   1455
   1456         /**
   1457          * Helper for quickly obtaining a Language enum instance without extra boilerplate.
   1458          *
   1459          * This helper provides a convenient way to get Language enum instances either
   1460          * by locale code (string) or by returning the default language. It eliminates
   1461          * the need to write `Language::fromLocale()` or `Language::default()` in most cases.
   1462          *
   1463          * @param  string|null $locale Optional locale code (for example, 'en', 'de', 'pt_BR')
   1464          * @return Language    The matching Language enum or default if locale not provided/found
   1465          *
   1466          * @example Getting default language
   1467          * $defaultLang = lang(); // Returns Language::English
   1468          * @example Getting language by locale
   1469          * $portuguese = lang('pt_BR'); // Returns Language::PortugueseBrazilian
   1470          * $german = lang('de'); // Returns Language::German
   1471          * @example Using in client configuration
   1472          * $client = new Client($url, language: lang('de'));
   1473          */
   1474         function lang(?string $locale = null): Language
   1475         {
+  1476    11x      if (null === $locale) {
+  1477     4x          return Language::default();
   1478             }
   1479
+  1480     9x      return Language::fromLocale($locale) ?? Language::default();
   1481         }
   1482
   1483         /**
   1484          * Helper for translating messages without needing to call Translator::trans() directly.
   1485          *
   1486          * This helper provides a convenient shortcut for translating Messages enum values
   1487          * using the Translator class. It eliminates the need to write the full
   1488          * `Translator::trans()` static method call and provides a more fluent API.
   1489          *
   1490          * @param Messages             $message    The message enum case to translate
   1491          * @param array<string, mixed> $parameters Parameters to substitute in the message
   1492          * @param Language|null        $language   Optional language override for translation
   1493          *
   1494          * @throws InvalidArgumentException If message translation parameters are invalid
   1495          *
   1496          * @return string The translated message
   1497          *
   1498          * @example Basic translation
   1499          * $message = trans(Messages::NO_LAST_REQUEST_FOUND);
   1500          * @example Translation with parameters
   1501          * $message = trans(Messages::NETWORK_ERROR, ['message' => 'Connection timeout']);
   1502          * @example Translation with specific language
   1503          * $message = trans(Messages::AUTH_USER_MESSAGE_TOKEN_EXPIRED, [], Language::German);
   1504          * @example Using in service error handling
   1505          * throw new ClientException(trans(Messages::MODEL_NO_MODELS_IN_STORE, ['store_id' => $storeId]));
   1506          */
   1507         function trans(Messages $message, array $parameters = [], ?Language $language = null): string
   1508         {
+  1509    67x      return Translator::trans($message, $parameters, $language);
   1510         }
   1511
   1512         // ==============================================================================
   1513         // Context Helpers
   1514         // ==============================================================================
   1515
   1516         /**
   1517          * Execute a callable within an ambient context.
   1518          *
   1519          * This helper provides a convenient way to set client, store, and model values
   1520          * that can be used implicitly by other helper functions within the callable.
   1521          * Contexts support inheritance - child contexts automatically inherit values
   1522          * from their parent context unless explicitly overridden.
   1523          *
   1524          * Inside a context that sets a model, passing `null` as a helper's model does not select the
   1525          * store's latest model; pass the model ID explicitly.
   1526          *
   1527          * @param callable                                $fn     The callable to execute within the context
   1528          * @param ?ClientInterface                        $client Optional client for the context
   1529          * @param StoreInterface|string|null              $store  Optional store for the context
   1530          * @param AuthorizationModelInterface|string|null $model  Optional model for the context
   1531          *
   1532          * @throws Throwable Re-throws any exception from the callable
   1533          *
   1534          * @return mixed The result of the callable execution
   1535          *
   1536          * @example Basic usage with all parameters
   1537          * $result = context(function() {
   1538          *     // All helper functions can now omit client/store/model parameters
   1539          *     $allowed = allowed(tuple: tuple('user:anne', 'viewer', 'doc:1'));
   1540          *     $users = users('doc:1', 'viewer', filter('user'));
   1541          *     write(tuple('user:bob', 'editor', 'doc:1'));
   1542          *     return $allowed;
   1543          * }, client: $client, store: $store, model: $model);
   1544          * @example Nested contexts with inheritance
   1545          * context(function() {
   1546          *     // Uses outer context's client and store
   1547          *     $users1 = users('doc:1', 'viewer', filter('user')); // Uses model1
   1548          *
   1549          *     context(function() {
   1550          *         // Inherits client/store, but uses different model
   1551          *         $users2 = users('doc:2', 'editor', filter('user')); // Uses model2
   1552          *     }, model: $model2);
   1553          *
   1554          * }, client: $client, store: $store, model: $model1);
   1555          * @example Partial context override
   1556          * context(function() {
   1557          *     // Set base client and store
   1558          *     context(function() {
   1559          *         // Override just the store for this operation
   1560          *         $allowed = allowed(tuple: tuple('user:anne', 'admin', 'store:settings'));
   1561          *     }, store: $adminStore);
   1562          * }, client: $client, store: $userStore, model: $model);
   1563          */
   1564         /**
   1565          * @param callable(): mixed $fn
   1566          *
   1567          * @throws Throwable
   1568          */
   1569         function context(
   1570             callable $fn,
   1571             ?ClientInterface $client = null,
   1572             StoreInterface | string | null $store = null,
   1573             AuthorizationModelInterface | string | null $model = null,
   1574         ): mixed {
+  1575     9x      return Context::with(
+  1576     9x          fn: $fn,
+  1577     9x          client: $client,
+  1578     9x          store: $store,
+  1579     9x          model: $model,
+  1580     9x      );
   1581         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
