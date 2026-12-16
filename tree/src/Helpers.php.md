[evansims/openfga-php](../../README.md) / [src](README.md) / `Helpers.php`

# `src/Helpers.php`

**100.0%** of lines covered: 257 of 257.

[View on GitHub](https://github.com/evansims/openfga-php/blob/471fa586f6f3ec67442b803b95db5960ee285ec2/src/Helpers.php) at `471fa58`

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
+    75   178x      return new TupleKey($user, $relation, $object, $condition);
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
+    97    93x      return new TupleKeys($tuples);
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
    176          * and each later one twice as long, never more than 30 seconds. A chunk is never
    177          * sent again after a connection failure, because the server may already have
    178          * applied it.
    179          *
    180          * Parameters can be omitted when using the context() helper, which provides
    181          * ambient values for client, store, and model.
    182          * Without a model here or in the context, the server uses the store's latest model.
    183          *
    184          * @param ?ClientInterface                        $client              The OpenFGA client (optional if in context)
    185          * @param StoreInterface|string|null              $store               The store to operate on (optional if in context)
    186          * @param AuthorizationModelInterface|string|null $model               The authorization model to use (optional; null
    187          *                                                                     for the store's latest model)
    188          * @param TupleKeysInterface|null                 $writes              Collection of tuples to write
    189          * @param TupleKeysInterface|null                 $deletes             Collection of tuples to delete, identified by
    190          *                                                                     user, relation and object; a condition on them
    191          *                                                                     is not sent
    192          * @param int                                     $maxParallelRequests Maximum concurrent requests (default: 1)
    193          * @param int                                     $maxTuplesPerChunk   Maximum tuples per chunk (default: 100)
    194          * @param int                                     $maxRetries          Chunk retries, 0 to 10 (default: 0)
    195          * @param float                                   $retryDelaySeconds   Retry wait in seconds, up to 30 (default: 1.0)
    196          * @param bool                                    $stopOnFirstError    Stop processing remaining chunks on first error (default: false)
    197          * @param OnDuplicateWrites|null                  $onDuplicateWrites   How the server treats a write of a tuple
    198          *                                                                     already stored; null or Error fails, Ignore
    199          *                                                                     skips it only when its condition matches
    200          * @param OnMissingDeletes|null                   $onMissingDeletes    How the server treats a delete of a tuple that
    201          *                                                                     does not exist; null or Error fails, Ignore
    202          *                                                                     skips it
    203          *
    204          * @throws ClientException If the client or store is missing and not available in context
    205          * @throws Throwable       If the batch operation fails completely
    206          *
    207          * @return WriteTuplesResponseInterface The result of the batch operation
    208          *
    209          * @example Processing a large batch of tuple operations with explicit parameters
    210          * $writeTuples = tuples(
    211          *     tuple('user:anne', 'viewer', 'document:1'),
    212          *     tuple('user:bob', 'viewer', 'document:2'),
    213          *     // ... hundreds more tuples
    214          * );
    215          *
    216          * $result = writes($client, $store, $model, writes: $writeTuples);
    217          * echo "Success rate: " . ($result->getSuccessRate() * 100) . "%\n";
    218          * @example Using with context (no explicit client/store/model needed)
    219          * context(function() {
    220          *     $writeTuples = tuples(
    221          *         tuple('user:anne', 'viewer', 'document:1'),
    222          *         tuple('user:bob', 'viewer', 'document:2')
    223          *     );
    224          *     return writes(writes: $writeTuples);
    225          * }, client: $client, store: $store, model: $model);
    226          *
    227          * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
    228          */
    229         function writes(
    230             ?ClientInterface $client = null,
    231             StoreInterface | string | null $store = null,
    232             AuthorizationModelInterface | string | null $model = null,
    233             ?TupleKeysInterface $writes = null,
    234             ?TupleKeysInterface $deletes = null,
    235             int $maxParallelRequests = 1,
    236             int $maxTuplesPerChunk = 100,
    237             int $maxRetries = 0,
    238             float $retryDelaySeconds = 1.0,
    239             bool $stopOnFirstError = false,
    240             ?OnDuplicateWrites $onDuplicateWrites = null,
    241             ?OnMissingDeletes $onMissingDeletes = null,
    242         ): WriteTuplesResponseInterface {
    243             // Fall back to context if parameters not provided
+   244     4x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+   245     4x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+   246     4x      $model ??= Context::getModel();
    247
    248             /** @var WriteTuplesResponse */
+   249     4x      return $client->writeTuples(
+   250     4x          store: $store,
+   251     4x          model: $model,
+   252     4x          writes: $writes,
+   253     4x          deletes: $deletes,
+   254     4x          transactional: false,
+   255     4x          maxParallelRequests: $maxParallelRequests,
+   256     4x          maxTuplesPerChunk: $maxTuplesPerChunk,
+   257     4x          maxRetries: $maxRetries,
+   258     4x          retryDelaySeconds: $retryDelaySeconds,
+   259     4x          stopOnFirstError: $stopOnFirstError,
+   260     4x          onDuplicateWrites: $onDuplicateWrites,
+   261     4x          onMissingDeletes: $onMissingDeletes,
+   262     4x      )->unwrap();
    263         }
    264
    265         /**
    266          * Create a store and return its ID.
    267          *
    268          * Convenience helper for creating a new OpenFGA store. Stores provide data isolation
    269          * and are the top-level container for authorization models and relationship tuples.
    270          *
    271          * Parameters can be omitted when using the context() helper, which provides
    272          * ambient values for client.
    273          *
    274          * @param string           $name   The name of the store to create
    275          * @param ?ClientInterface $client An OpenFGA client instance (optional if in context)
    276          *
    277          * @throws ClientException If required parameters are missing and not available in context
    278          * @throws Throwable       If the store creation fails
    279          *
    280          * @return string The unique ID of the created store
    281          *
    282          * @example Creating a store with explicit client
    283          * $storeId = store('my-app-store', $client);
    284          * @example Using with context (no explicit client needed)
    285          * context(function() {
    286          *     return store('my-app-store');
    287          * }, client: $client);
    288          *
    289          * @see https://openfga.dev/docs/getting-started/create-store Creating and managing stores
    290          */
    291         function store(string $name, ?ClientInterface $client = null): string
    292         {
    293             // Fall back to context if parameters not provided
+   294     3x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
    295
    296             /** @var Responses\CreateStoreResponseInterface $response */
+   297     3x      $response = $client->createStore(name: $name)
+   298     3x          ->unwrap();
    299
+   300     2x      return $response->getId();
    301         }
    302
    303         /**
    304          * Define an authorization model using the OpenFGA DSL.
    305          *
    306          * Parameters can be omitted when using the context() helper, which provides
    307          * ambient values for client.
    308          *
    309          * DSL over 262,144 bytes, or with more than 100 nested parentheses on a line, is rejected.
    310          *
    311          * @param string           $dsl    The authorization model DSL
    312          * @param ?ClientInterface $client An OpenFGA client (optional if in context)
    313          *
    314          * @throws ClientException If required parameters are missing and not available in context
    315          * @throws Throwable       If the authorization model creation fails
    316          *
    317          * @return AuthorizationModelInterface The authorization model
    318          *
    319          * @example Creating DSL model with explicit client
    320          * $model = dsl($dslString, $client);
    321          * @example Using with context (no explicit client needed)
    322          * context(function() use ($dslString) {
    323          *     return dsl($dslString);
    324          * }, client: $client);
    325          *
    326          * @see https://openfga.dev/docs/configuration-language
    327          */
    328         function dsl(string $dsl, ?ClientInterface $client = null): AuthorizationModelInterface
    329         {
    330             // Fall back to context if parameters not provided
+   331     5x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
    332
    333             /** @var AuthorizationModelInterface */
+   334     5x      return $client->dsl($dsl)
+   335     5x          ->unwrap();
    336         }
    337
    338         // ==============================================================================
    339         // Results Helpers
    340         // ==============================================================================
    341
    342         /**
    343          * Helper for executing a Closure safely or unwrapping a Result.
    344          *
    345          * This helper provides a unified way to work with both closures and Result objects,
    346          * implementing the Result pattern used throughout the OpenFGA SDK. When passed a
    347          * closure, it safely executes it and wraps the result. When passed a Result, it
    348          * unwraps successful values or throws failures.
    349          *
    350          * @param Closure(): mixed|ResultInterface $context The closure to execute or Result to unwrap
    351          *
    352          * @throws Throwable if a `Failure` ResultInterface is passed and needs to be unwrapped
    353          *
    354          * @return mixed The result value or wrapped Result
    355          */
    356         function result(ResultInterface | Closure $context): mixed
    357         {
+   358     9x      if ($context instanceof Closure) {
    359                 try {
    360                     /** @var mixed $out */
+   361     7x              $out = $context();
    362
+   363     5x              return $out instanceof ResultInterface ? $out : new Success($out);
+   364     2x          } catch (Throwable $t) {
+   365     2x              return new Failure($t);
    366                 }
    367             }
    368
+   369     2x      if ($context->failed()) {
+   370     1x          throw $context->err();
    371             }
    372
+   373     1x      return $context->val();
    374         }
    375
    376         /**
    377          * Helper for unwrapping a `Success` or returning a default value.
    378          *
    379          * @param ResultInterface             $result
    380          * @param callable(mixed): mixed|null $fn
    381          *
    382          * @throws Throwable If result is a failure and no fallback is provided
    383          */
    384         function unwrap(ResultInterface $result, ?callable $fn = null): mixed
    385         {
+   386     6x      return $result->unwrap($fn);
    387         }
    388
    389         /**
    390          * Helper for executing a callback on a `Success`.
    391          *
    392          * @param ResultInterface            $result
    393          * @param callable(mixed): void|null $fn
    394          *
    395          * @throws Throwable Any exception thrown by the callback or result access
    396          */
    397         function success(ResultInterface $result, ?callable $fn = null): bool
    398         {
+   399     7x      if ($result->succeeded()) {
+   400     5x          if (null !== $fn) {
+   401     2x              $fn($result->val());
    402                 }
    403
+   404     5x          return true;
    405             }
    406
+   407     3x      return false;
    408         }
    409
    410         /**
    411          * Helper for executing a callback on a `Failure`.
    412          *
    413          * @param ResultInterface                $result
    414          * @param callable(Throwable): void|null $fn
    415          *
    416          * @throws Throwable Any exception thrown by the callback or result access
    417          */
    418         function failure(ResultInterface $result, ?callable $fn = null): bool
    419         {
+   420     6x      if ($result->failed()) {
+   421     3x          if (null !== $fn) {
+   422     1x              $fn($result->err());
    423                 }
    424
+   425     3x          return true;
    426             }
    427
+   428     4x      return false;
    429         }
    430
    431         /**
    432          * Helper for creating a `Success`.
    433          *
    434          * @param mixed $value
    435          */
    436         function ok(mixed $value): SuccessInterface
    437         {
+   438     4x      return new Success($value);
    439         }
    440
    441         /**
    442          * Helper for creating a `Failure`.
    443          *
    444          * @param Throwable $error
    445          */
    446         function err(Throwable $error): FailureInterface
    447         {
+   448     2x      return new Failure($error);
    449         }
    450
    451         // ==============================================================================
    452         // Requests Helpers
    453         // ==============================================================================
    454
    455         /**
    456          * Write relationship tuples in the simplest way possible.
    457          *
    458          * This helper provides the most straightforward way to write tuples to OpenFGA.
    459          * By default, it uses transactional mode (all-or-nothing). For bulk operations
    460          * with partial success handling, use the `writes()` helper instead.
    461          *
    462          * Parameters can be omitted when using the context() helper, which provides
    463          * ambient values for client, store, and model.
    464          * Without a model here or in the context, the server uses the store's latest model.
    465          *
    466          * @param TupleKeyInterface|TupleKeysInterface    $tuples            The tuple(s) to write
    467          * @param ?ClientInterface                        $client            The OpenFGA client (optional if in context)
    468          * @param StoreInterface|string|null              $store             The store to write to (optional if in context)
    469          * @param AuthorizationModelInterface|string|null $model             The authorization model to use (optional; null
    470          *                                                                   for the store's latest model)
    471          * @param bool                                    $transactional     Whether to use transactional mode (default: true)
    472          * @param OnDuplicateWrites|null                  $onDuplicateWrites How the server treats a tuple already stored;
    473          *                                                                   null or Error fails, Ignore skips it only when
    474          *                                                                   its condition matches
    475          *
    476          * @throws ClientException If the client or store is missing and not available in context
    477          * @throws Throwable       If the write operation fails, including any failed chunk of a non-transactional write
    478          *
    479          * @example Writing a single tuple with explicit parameters
    480          * write(tuple('user:anne', 'reader', 'document:budget'), $client, $store, $model);
    481          * @example Writing multiple tuples transactionally
    482          * write(tuples(
    483          *     tuple('user:anne', 'reader', 'document:budget'),
    484          *     tuple('user:anne', 'reader', 'document:forecast')
    485          * ), $client, $store, $model);
    486          * @example Using with context (no explicit client/store/model needed)
    487          * context(function() {
    488          *     write(tuple('user:bob', 'editor', 'document:proposal'));
    489          * }, client: $client, store: $store, model: $model);
    490          * @example Simple non-transactional write for resilience
    491          * write($tuples, $client, $store, $model, transactional: false);
    492          * @example Granting access again without failing when it is already stored with the same condition
    493          * write(tuple('user:anne', 'reader', 'document:budget'), onDuplicateWrites: OnDuplicateWrites::IGNORE);
    494          *
    495          * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
    496          */
    497         function write(
    498             TupleKeyInterface | TupleKeysInterface $tuples,
    499             ?ClientInterface $client = null,
    500             StoreInterface | string | null $store = null,
    501             AuthorizationModelInterface | string | null $model = null,
    502             bool $transactional = true,
    503             ?OnDuplicateWrites $onDuplicateWrites = null,
    504         ): void {
    505             // Fall back to context if parameters not provided
+   506    20x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+   507    20x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+   508    20x      $model ??= Context::getModel();
    509
+   510    20x      if ($tuples instanceof TupleKeyInterface) {
+   511    14x          $tuples = new TupleKeys([$tuples]);
    512             }
    513
+   514    20x      $client->writeTuples(
+   515    20x          store: $store,
+   516    20x          model: $model,
+   517    20x          writes: $tuples,
+   518    20x          transactional: $transactional,
+   519    20x          onDuplicateWrites: $onDuplicateWrites,
+   520    20x      )->success(static function (mixed $response): void {
+   521    15x          if ($response instanceof WriteTuplesResponseInterface) {
+   522    15x              $response->throwOnFailure();
    523                 }
+   524    20x      })->unwrap();
    525         }
    526
    527         /**
    528          * Grant permissions between users and objects.
    529          *
    530          * This helper provides a more intuitive way to grant permissions by adding
    531          * relationship tuples to OpenFGA. It's functionally equivalent to `write()`
    532          * but uses clearer terminology for permission management scenarios.
    533          *
    534          * By default, it uses transactional mode (all-or-nothing). For bulk operations
    535          * with partial success handling, use the `writes()` helper instead.
    536          *
    537          * Parameters can be omitted when using the context() helper, which provides
    538          * ambient values for client, store, and model.
    539          * Without a model here or in the context, the server uses the store's latest model.
    540          *
    541          * @param TupleKeyInterface|TupleKeysInterface    $tuples            The permission(s) to grant
    542          * @param ?ClientInterface                        $client            The OpenFGA client (optional if in context)
    543          * @param StoreInterface|string|null              $store             The store to grant permissions in (optional if in context)
    544          * @param AuthorizationModelInterface|string|null $model             The authorization model to use (optional; null
    545          *                                                                   for the store's latest model)
    546          * @param bool                                    $transactional     Whether to use transactional mode (default: true)
    547          * @param OnDuplicateWrites|null                  $onDuplicateWrites How the server treats a permission already
    548          *                                                                   stored; null or Error fails, Ignore skips it
    549          *                                                                   only when its condition matches
    550          *
    551          * @throws ClientException If the client or store is missing and not available in context
    552          * @throws Throwable       If the grant operation fails
    553          *
    554          * @example Granting a single permission with explicit parameters
    555          * grant(tuple('user:anne', 'viewer', 'document:budget'), $client, $store, $model);
    556          * @example Granting multiple permissions transactionally
    557          * grant(tuples(
    558          *     tuple('user:anne', 'viewer', 'document:budget'),
    559          *     tuple('user:anne', 'editor', 'document:forecast')
    560          * ), $client, $store, $model);
    561          * @example Using with context (no explicit client/store/model needed)
    562          * context(function() {
    563          *     grant(tuple('user:bob', 'editor', 'document:proposal'));
    564          * }, client: $client, store: $store, model: $model);
    565          * @example Granting permissions based on business logic
    566          * if ($user->hasSubscription()) {
    567          *     grant(tuple($user->getId(), 'premium_user', 'feature:advanced_analytics'));
    568          * }
    569          *
    570          * @see write() The underlying implementation
    571          * @see revoke() To remove permissions
    572          * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
    573          */
    574         function grant(
    575             TupleKeyInterface | TupleKeysInterface $tuples,
    576             ?ClientInterface $client = null,
    577             StoreInterface | string | null $store = null,
    578             AuthorizationModelInterface | string | null $model = null,
    579             bool $transactional = true,
    580             ?OnDuplicateWrites $onDuplicateWrites = null,
    581         ): void {
+   582     6x      write(
+   583     6x          tuples: $tuples,
+   584     6x          client: $client,
+   585     6x          store: $store,
+   586     6x          model: $model,
+   587     6x          transactional: $transactional,
+   588     6x          onDuplicateWrites: $onDuplicateWrites,
+   589     6x      );
    590         }
    591
    592         /**
    593          * Delete relationship tuples in the simplest way possible.
    594          *
    595          * This helper provides the most straightforward way to delete tuples from OpenFGA.
    596          * By default, it uses transactional mode (all-or-nothing). For bulk operations
    597          * with partial success handling, use the `writes()` helper instead.
    598          *
    599          * Parameters can be omitted when using the context() helper, which provides
    600          * ambient values for client, store, and model.
    601          * Without a model here or in the context, the server uses the store's latest model.
    602          *
    603          * @param TupleKeyInterface|TupleKeysInterface    $tuples           The tuple(s) to delete, identified by user, relation
    604          *                                                                  and object; a condition on them is not sent
    605          * @param ?ClientInterface                        $client           The OpenFGA client (optional if in context)
    606          * @param StoreInterface|string|null              $store            The store to delete from (optional if in context)
    607          * @param AuthorizationModelInterface|string|null $model            The authorization model to use (optional; null
    608          *                                                                  for the store's latest model)
    609          * @param bool                                    $transactional    Whether to use transactional mode (default: true)
    610          * @param OnMissingDeletes|null                   $onMissingDeletes How the server treats a tuple that does not exist;
    611          *                                                                  null or Error fails, Ignore skips it
    612          *
    613          * @throws ClientException If the client or store is missing and not available in context
    614          * @throws Throwable       If the delete operation fails, including any failed chunk of a non-transactional delete
    615          *
    616          * @example Deleting a single tuple with explicit parameters
    617          * delete(tuple('user:anne', 'reader', 'document:budget'), $client, $store, $model);
    618          * @example Deleting multiple tuples transactionally
    619          * delete(tuples(
    620          *     tuple('user:anne', 'reader', 'document:budget'),
    621          *     tuple('user:bob', 'editor', 'document:forecast')
    622          * ), $client, $store, $model);
    623          * @example Using with context (no explicit client/store/model needed)
    624          * context(function() {
    625          *     delete(tuple('user:bob', 'editor', 'document:proposal'));
    626          * }, client: $client, store: $store, model: $model);
    627          * @example Simple non-transactional delete for resilience
    628          * delete($tuples, $client, $store, $model, transactional: false);
    629          * @example Removing access that may already be gone
    630          * delete(tuple('user:anne', 'reader', 'document:budget'), onMissingDeletes: OnMissingDeletes::IGNORE);
    631          *
    632          * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
    633          */
    634         function delete(
    635             TupleKeyInterface | TupleKeysInterface $tuples,
    636             ?ClientInterface $client = null,
    637             StoreInterface | string | null $store = null,
    638             AuthorizationModelInterface | string | null $model = null,
    639             bool $transactional = true,
    640             ?OnMissingDeletes $onMissingDeletes = null,
    641         ): void {
    642             // Fall back to context if parameters not provided
+   643    17x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+   644    17x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+   645    17x      $model ??= Context::getModel();
    646
+   647    17x      if ($tuples instanceof TupleKeyInterface) {
+   648    13x          $tuples = new TupleKeys([$tuples]);
    649             }
    650
+   651    17x      $client->writeTuples(
+   652    17x          store: $store,
+   653    17x          model: $model,
+   654    17x          deletes: $tuples,
+   655    17x          transactional: $transactional,
+   656    17x          onMissingDeletes: $onMissingDeletes,
+   657    17x      )->success(static function (mixed $response): void {
+   658    14x          if ($response instanceof WriteTuplesResponseInterface) {
+   659    14x              $response->throwOnFailure();
    660                 }
+   661    17x      })->unwrap();
    662         }
    663
    664         /**
    665          * Revoke permissions between users and objects.
    666          *
    667          * This helper provides a more intuitive way to revoke permissions by removing
    668          * relationship tuples from OpenFGA. It's functionally equivalent to `delete()`
    669          * but uses clearer terminology for permission management scenarios.
    670          *
    671          * By default, it uses transactional mode (all-or-nothing). For bulk operations
    672          * with partial success handling, use the `writes()` helper instead.
    673          *
    674          * Parameters can be omitted when using the context() helper, which provides
    675          * ambient values for client, store, and model.
    676          * Without a model here or in the context, the server uses the store's latest model.
    677          *
    678          * @param TupleKeyInterface|TupleKeysInterface    $tuples           The permission(s) to revoke, identified by user,
    679          *                                                                  relation and object; a condition on them is not sent
    680          * @param ?ClientInterface                        $client           The OpenFGA client (optional if in context)
    681          * @param StoreInterface|string|null              $store            The store to revoke permissions from (optional if in context)
    682          * @param AuthorizationModelInterface|string|null $model            The authorization model to use (optional; null
    683          *                                                                  for the store's latest model)
    684          * @param bool                                    $transactional    Whether to use transactional mode (default: true)
    685          * @param OnMissingDeletes|null                   $onMissingDeletes How the server treats a permission that does not
    686          *                                                                  exist; null or Error fails, Ignore skips it
    687          *
    688          * @throws ClientException If the client or store is missing and not available in context
    689          * @throws Throwable       If the revoke operation fails
    690          *
    691          * @example Revoking a single permission with explicit parameters
    692          * revoke(tuple('user:anne', 'editor', 'document:budget'), $client, $store, $model);
    693          * @example Revoking multiple permissions transactionally
    694          * revoke(tuples(
    695          *     tuple('user:anne', 'viewer', 'document:budget'),
    696          *     tuple('user:anne', 'editor', 'document:forecast')
    697          * ), $client, $store, $model);
    698          * @example Using with context (no explicit client/store/model needed)
    699          * context(function() {
    700          *     revoke(tuple('user:bob', 'editor', 'document:proposal'));
    701          * }, client: $client, store: $store, model: $model);
    702          * @example Revoking permissions based on business logic
    703          * if ($user->subscriptionExpired()) {
    704          *     revoke(tuple($user->getId(), 'premium_user', 'feature:advanced_analytics'));
    705          * }
    706          *
    707          * @see delete() The underlying implementation
    708          * @see grant() To add permissions
    709          * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
    710          */
    711         function revoke(
    712             TupleKeyInterface | TupleKeysInterface $tuples,
    713             ?ClientInterface $client = null,
    714             StoreInterface | string | null $store = null,
    715             AuthorizationModelInterface | string | null $model = null,
    716             bool $transactional = true,
    717             ?OnMissingDeletes $onMissingDeletes = null,
    718         ): void {
+   719     6x      delete(
+   720     6x          tuples: $tuples,
+   721     6x          client: $client,
+   722     6x          store: $store,
+   723     6x          model: $model,
+   724     6x          transactional: $transactional,
+   725     6x          onMissingDeletes: $onMissingDeletes,
+   726     6x      );
    727         }
    728
    729         /**
    730          * Read relationship tuples with automatic pagination.
    731          *
    732          * This helper provides a simplified way to read tuples from OpenFGA with automatic
    733          * pagination to collect all results. It continues fetching pages until all tuples
    734          * matching the query are retrieved, making it easy to work with large datasets
    735          * without manual pagination handling.
    736          *
    737          * Parameters can be omitted when using the context() helper, which provides
    738          * ambient values for client and store.
    739          *
    740          * @param ?ClientInterface           $client      The OpenFGA client (optional if in context)
    741          * @param StoreInterface|string|null $store       The store to read from (optional if in context)
    742          * @param ?TupleKeyInterface         $tuple       Optional tuple key to filter results (null reads all tuples);
    743          *                                                a condition on it is not sent
    744          * @param int                        $pageSize    Number of tuples per page (default: 50, max: 1000)
    745          * @param ?Consistency               $consistency Optional consistency level for the query
    746          *
    747          * @throws ClientException  If required parameters are missing and not available in context
    748          * @throws NetworkException If the server returns a continuation token it already returned
    749          * @throws Throwable        If the read operation fails
    750          *
    751          * @return array<TupleKeyInterface> Array of all tuples matching the query
    752          *
    753          * @example Reading all tuples with explicit parameters
    754          * $allTuples = read($client, $store);
    755          * foreach ($allTuples as $tuple) {
    756          *     echo "{$tuple->getUser()} {$tuple->getRelation()} {$tuple->getObject()}\n";
    757          * }
    758          * @example Reading tuples with filtering
    759          * $userTuples = read($client, $store, tuple('user:anne', '', ''));
    760          * @example Using with context (no explicit client/store needed)
    761          * context(function() {
    762          *     $allTuples = read();
    763          *     return count($allTuples);
    764          * }, client: $client, store: $store);
    765          * @example Reading with specific page size and consistency
    766          * $tuples = read($client, $store, pageSize: 100, consistency: Consistency::HigherConsistency);
    767          *
    768          * @see https://openfga.dev/docs/getting-started/reading-tuples Reading relationship tuples
    769          */
    770         function read(
    771             ?ClientInterface $client = null,
    772             StoreInterface | string | null $store = null,
    773             ?TupleKeyInterface $tuple = null,
    774             int $pageSize = 50,
    775             ?Consistency $consistency = null,
    776         ): array {
    777             // Ensure pageSize is positive
+   778    13x      if (0 >= $pageSize) {
    779                 $pageSize = 50;
    780             }
    781             // Fall back to context if parameters not provided
+   782    13x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+   783    13x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
    784
+   785    13x      $allTuples = [];
+   786    13x      $continuationToken = null;
+   787    13x      $tokens = new ContinuationTokens;
    788
+   789    13x      while (true) {
    790                 /** @var Responses\ReadTuplesResponseInterface $response */
+   791    13x          $response = $client->readTuples(
+   792    13x              store: $store,
+   793    13x              tuple: $tuple,
+   794    13x              pageSize: $pageSize,
+   795    13x              continuationToken: $continuationToken,
+   796    13x              consistency: $consistency,
+   797    13x          )->unwrap();
    798
    799                 // Add tuples from this page to our collection
+   800    13x          foreach ($response->getTuples() as $responseTuple) {
+   801    10x              $allTuples[] = $responseTuple->getKey();
    802                 }
    803
+   804    13x          $continuationToken = $response->getContinuationToken();
    805
+   806    13x          if (null === $continuationToken || '' === $continuationToken) {
+   807     8x              break;
    808                 }
    809
+   810     9x          if ($tokens->repeated($continuationToken)) {
+   811     5x              throw ContinuationTokens::repeatedTokenException();
    812                 }
    813             }
    814
+   815     8x      return $allTuples;
    816         }
    817
    818         /**
    819          * List all tuple changes in a store with automatic pagination.
    820          *
    821          * This helper provides a simplified way to retrieve all tuple changes from a store,
    822          * automatically handling pagination to collect all available changes. Changes track
    823          * the history of relationship modifications (creates and deletes) in your authorization
    824          * store, essential for auditing, debugging, and maintaining consistency.
    825          *
    826          * Parameters can be omitted when using the context() helper, which provides
    827          * ambient values for client and store.
    828          *
    829          * @param ?ClientInterface           $client    The OpenFGA client (optional if in context)
    830          * @param StoreInterface|string|null $store     The store to list changes from (optional if in context)
    831          * @param int                        $pageSize  Number of changes per page (default: 50, must be positive)
    832          * @param ?string                    $type      Filter changes by object type (optional)
    833          * @param ?DateTimeImmutable         $startTime Only include changes at or after this time (optional)
    834          *
    835          * @throws ClientException          If required parameters are missing and not available in context
    836          * @throws InvalidArgumentException If pageSize is not positive
    837          * @throws NetworkException         If the server returns a continuation token it already returned on a page of changes
    838          * @throws Throwable                If the operation fails
    839          *
    840          * @return array<TupleChangeInterface> Array of all tuple changes in the store
    841          *
    842          * @example Get all changes in a store with explicit parameters
    843          * $allChanges = changes($client, $store);
    844          * foreach ($allChanges as $change) {
    845          *     echo "Change: {$change->getOperation()->value} at {$change->getTimestamp()->format('Y-m-d H:i:s')}\n";
    846          * }
    847          * @example Get changes for specific object type
    848          * $documentChanges = changes($client, $store, type: 'document');
    849          * @example Get recent changes since yesterday
    850          * $recentChanges = changes($client, $store, startTime: new DateTimeImmutable('-1 day'));
    851          * @example Using with context (no explicit client/store needed)
    852          * context(function() {
    853          *     $allChanges = changes();
    854          *     return count($allChanges); // Return total change count
    855          * }, client: $client, store: $store);
    856          * @example Custom page size for large datasets
    857          * $changes = changes($client, $store, pageSize: 100);
    858          *
    859          * @see https://openfga.dev/docs/interacting/read-tuple-changes Reading tuple changes
    860          */
    861         function changes(
    862             ?ClientInterface $client = null,
    863             StoreInterface | string | null $store = null,
    864             int $pageSize = 50,
    865             ?string $type = null,
    866             ?DateTimeImmutable $startTime = null,
    867         ): array {
    868             // Ensure pageSize is positive
+   869    14x      if (0 >= $pageSize) {
+   870     1x          $pageSize = 50;
    871             }
    872             // Fall back to context if parameters not provided
+   873    14x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+   874    14x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
    875
+   876    14x      $allChanges = [];
+   877    14x      $continuationToken = null;
+   878    14x      $tokens = new ContinuationTokens;
    879
+   880    14x      while (true) {
    881                 /** @var Responses\ListTupleChangesResponseInterface $response */
+   882    14x          $response = $client->listTupleChanges(
+   883    14x              store: $store,
+   884    14x              continuationToken: $continuationToken,
+   885    14x              pageSize: $pageSize,
+   886    14x              type: $type,
+   887    14x              startTime: $startTime,
+   888    14x          )->unwrap();
    889
    890                 // Add changes from this page to our collection
+   891    14x          foreach ($response->getChanges() as $change) {
+   892    10x              $allChanges[] = $change;
    893                 }
    894
+   895    14x          $continuationToken = $response->getContinuationToken();
    896
+   897    14x          if (null === $continuationToken || '' === $continuationToken || 0 === $response->getChanges()->count()) {
+   898    10x              break;
    899                 }
    900
+   901     7x          if ($tokens->repeated($continuationToken)) {
+   902     4x              throw ContinuationTokens::repeatedTokenException();
    903                 }
    904             }
    905
+   906    10x      return $allChanges;
    907         }
    908
    909         /**
    910          * Check for a relationship with guaranteed boolean result.
    911          *
    912          * This helper safely checks permissions and returns false for any error
    913          * condition (network failures, authentication issues, malformed requests, etc.).
    914          * Use the standard client->check() method if you need detailed error information.
    915          *
    916          * Parameters can be omitted when using the context() helper, which provides
    917          * ambient values for client, store, and model.
    918          * Without a model here or in the context, the server uses the store's latest model.
    919          *
    920          * You can pass either a TupleKey object or individual user, relation, and object parameters:
    921          *
    922          * @param  ?TupleKeyInterface                      $tuple            Optional pre-built tuple key to check
    923          * @param  ?string                                 $user             Optional user identifier (required if $tuple not provided)
    924          * @param  ?string                                 $relation         Optional relation (required if $tuple not provided)
    925          * @param  ?string                                 $object           Optional object identifier (required if $tuple not provided)
    926          * @param  ?RelationshipConditionInterface         $condition        Not sent: a check takes no condition on the
    927          *                                                                   checked tuple, so put the values a condition
    928          *                                                                   needs in `$context`
    929          * @param  ?ClientInterface                        $client           The OpenFGA client (optional if in context)
    930          * @param  StoreInterface|string|null              $store            The store to use (optional if in context)
    931          * @param  AuthorizationModelInterface|string|null $model            The authorization model to use (optional; null
    932          *                                                                   for the store's latest model)
    933          * @param  ?bool                                   $trace            Whether to trace the check
    934          * @param  ?object                                 $context          Context to use for the check
    935          * @param  ?TupleKeysInterface                     $contextualTuples Contextual tuples to use for the check
    936          * @param  ?Consistency                            $consistency      Consistency level to use for the check
    937          * @return bool                                    True if explicitly allowed, false for denied or any error
    938          *
    939          * @example Using with a TupleKey object and explicit parameters
    940          * allowed($tuple, client: $client, store: $store, model: $model)
    941          * @example Using with individual parameters
    942          * allowed(user: 'user:anne', relation: 'viewer', object: 'document:budget', client: $client, store: $store, model: $model)
    943          * @example Using with context (no explicit client/store/model needed)
    944          * context(function() {
    945          *     return allowed(tuple: tuple('user:anne', 'viewer', 'document:budget'));
    946          * }, client: $client, store: $store, model: $model);
    947          * @example Using with all options
    948          * allowed(user: 'user:anne', relation: 'viewer', object: 'document:budget', trace: true, client: $client, store: $store, model: $model)
    949          *
    950          * @see https://openfga.dev/docs/getting-started/perform-check#02-calling-check-api Checking permissions
    951          */
    952         function allowed(
    953             ?TupleKeyInterface $tuple = null,
    954             ?string $user = null,
    955             ?string $relation = null,
    956             ?string $object = null,
    957             ?RelationshipConditionInterface $condition = null,
    958             ?ClientInterface $client = null,
    959             StoreInterface | string | null $store = null,
    960             AuthorizationModelInterface | string | null $model = null,
    961             ?bool $trace = null,
    962             ?object $context = null,
    963             ?TupleKeysInterface $contextualTuples = null,
    964             ?Consistency $consistency = null,
    965         ): bool {
    966             try {
    967                 // Fall back to context if parameters not provided
+   968    15x          $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+   969    15x          $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+   970    15x          $model ??= Context::getModel();
    971
    972                 // Determine the tuple to use
+   973    15x          if ($tuple instanceof TupleKeyInterface) {
+   974     7x              $tupleKey = $tuple;
    975                 } else {
    976                     // Build TupleKey from individual parameters
+   977     8x              if (null === $user || null === $relation || null === $object) {
+   978     2x                  throw new InvalidArgumentException('Either $tuple must be provided, or all of $user, $relation, and $object must be provided');
    979                     }
    980
+   981     6x              $tupleKey = new TupleKey($user, $relation, $object, $condition);
    982                 }
    983
    984                 /** @var Responses\CheckResponseInterface $response */
+   985    13x          $response = $client->check(
+   986    13x              store: $store,
+   987    13x              model: $model,
+   988    13x              tuple: $tupleKey,
+   989    13x              trace: $trace,
+   990    13x              context: $context,
+   991    13x              contextualTuples: $contextualTuples,
+   992    13x              consistency: $consistency,
+   993    13x          )->unwrap();
    994
+   995    11x          return $response->getAllowed() ?? false;
+   996     4x      } catch (Throwable) {
    997                 // Return false for any error (network, auth, validation, etc.)
+   998     4x          return false;
    999             }
   1000         }
   1001
   1002         /**
   1003          * Create an authorization model.
   1004          *
   1005          * Parameters can be omitted when using the context() helper, which provides
   1006          * ambient values for client and store.
   1007          *
   1008          * @param AuthorizationModelInterface $model  The authorization model to create
   1009          * @param ?ClientInterface            $client An OpenFGA client (optional if in context)
   1010          * @param StoreInterface|string|null  $store  The store to use (optional if in context)
   1011          *
   1012          * @throws ClientException If required parameters are missing and not available in context
   1013          * @throws Throwable       If the model creation fails
   1014          *
   1015          * @return string The authorization model ID
   1016          *
   1017          * @example Creating a model with explicit parameters
   1018          * $modelId = model($authModel, $client, $store);
   1019          * @example Using with context (no explicit client/store needed)
   1020          * context(function() use ($authModel) {
   1021          *     return model($authModel);
   1022          * }, client: $client, store: $store);
   1023          *
   1024          * @see https://openfga.dev/docs/getting-started/configure-model#step-by-step Creating an authorization model
   1025          */
   1026         function model(AuthorizationModelInterface $model, ?ClientInterface $client = null, StoreInterface | string | null $store = null): string
   1027         {
   1028             // Fall back to context if parameters not provided
+  1029     5x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+  1030     5x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
   1031
   1032             /** @var Responses\CreateAuthorizationModelResponseInterface $response */
+  1033     5x      $response = $client->createAuthorizationModel(
+  1034     5x          store: $store,
+  1035     5x          typeDefinitions: $model->getTypeDefinitions(),
+  1036     5x          conditions: $model->getConditions(),
+  1037     5x          schemaVersion: $model->getSchemaVersion(),
+  1038     5x      )
+  1039     5x          ->unwrap();
   1040
+  1041     4x      return $response->getModel();
   1042         }
   1043
   1044         /**
   1045          * Stream all objects a user has a specific relation to and collect them into an array.
   1046          *
   1047          * This helper provides a simplified way to use the streamedListObjects method,
   1048          * which efficiently retrieves all objects of a given type that a user has access to
   1049          * through a specific relationship. Unlike the regular listObjects method, this streams
   1050          * results without pagination limitations. A failed request or a stream that breaks
   1051          * part-way throws, so an empty array always means the user has access to nothing.
   1052          *
   1053          * Parameters can be omitted when using the context() helper, which provides
   1054          * ambient values for client, store, and model.
   1055          * Without a model here or in the context, the server uses the store's latest model.
   1056          *
   1057          * @param string                                  $type             The object type to search for (for example, 'document', 'folder')
   1058          * @param string                                  $relation         The relation to check (for example, 'viewer', 'owner')
   1059          * @param string                                  $user             The user to check for (for example, 'user:anne')
   1060          * @param ?ClientInterface                        $client           The OpenFGA client (optional if in context)
   1061          * @param StoreInterface|string|null              $store            The store to query (optional if in context)
   1062          * @param AuthorizationModelInterface|string|null $model            The authorization model to use (optional; null
   1063          *                                                                  for the store's latest model)
   1064          * @param ?object                                 $context          Optional context for condition evaluation
   1065          * @param ?TupleKeysInterface                     $contextualTuples Optional contextual tuples for the query
   1066          * @param ?Consistency                            $consistency      Optional consistency level for the query
   1067          *
   1068          * @throws ClientException If the client or store is missing and not available in context
   1069          * @throws Throwable       If the request fails or the stream reports an error part-way through
   1070          *
   1071          * @return array<string> Array of object IDs the user has the specified relation to
   1072          *
   1073          * @example Find all documents a user can view with explicit parameters
   1074          * $documents = objects('document', 'viewer', 'user:anne', $client, $store, $model);
   1075          * // Returns: ['document:budget', 'document:forecast', 'document:report']
   1076          * @example Find all folders a user owns with contextual tuples
   1077          * $ownedFolders = objects('folder', 'owner', 'user:bob', $client, $store, $model,
   1078          *     contextualTuples: tuples(
   1079          *         tuple('user:bob', 'owner', 'folder:temp')
   1080          *     )
   1081          * );
   1082          * @example Using with context (no explicit client/store/model needed)
   1083          * context(function() {
   1084          *     return objects('document', 'viewer', 'user:anne');
   1085          * }, client: $client, store: $store, model: $model);
   1086          *
   1087          * @see https://openfga.dev/docs/getting-started/perform-list-objects Listing objects
   1088          */
   1089         function objects(
   1090             string $type,
   1091             string $relation,
   1092             string $user,
   1093             ?ClientInterface $client = null,
   1094             StoreInterface | string | null $store = null,
   1095             AuthorizationModelInterface | string | null $model = null,
   1096             ?object $context = null,
   1097             ?TupleKeysInterface $contextualTuples = null,
   1098             ?Consistency $consistency = null,
   1099         ): array {
+  1100     4x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+  1101     3x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+  1102     3x      $model ??= Context::getModel();
   1103
   1104             /** @var Generator<int, Responses\StreamedListObjectsResponseInterface> $generator */
+  1105     3x      $generator = $client->streamedListObjects(
+  1106     3x          store: $store,
+  1107     3x          model: $model,
+  1108     3x          type: $type,
+  1109     3x          relation: $relation,
+  1110     3x          user: $user,
+  1111     3x          context: $context,
+  1112     3x          contextualTuples: $contextualTuples,
+  1113     3x          consistency: $consistency,
+  1114     3x      )->unwrap();
   1115
+  1116     2x      $objects = [];
   1117
+  1118     2x      foreach ($generator as $streamedResponse) {
+  1119     2x          $objects[] = $streamedResponse->getObject();
   1120             }
   1121
+  1122     1x      return $objects;
   1123         }
   1124
   1125         /**
   1126          * List all authorization models in a store with automatic pagination.
   1127          *
   1128          * This helper provides a simplified way to retrieve all authorization models from a store,
   1129          * automatically handling pagination to collect all available models. Unlike the regular
   1130          * listAuthorizationModels method, this continues fetching until all models are retrieved.
   1131          *
   1132          * Parameters can be omitted when using the context() helper, which provides
   1133          * ambient values for client and store.
   1134          *
   1135          * @param ?ClientInterface           $client The OpenFGA client (optional if in context)
   1136          * @param StoreInterface|string|null $store  The store to list models from (optional if in context)
   1137          *
   1138          * @throws ClientException  If required parameters are missing and not available in context
   1139          * @throws NetworkException If the server returns a continuation token it already returned
   1140          * @throws Throwable        If the operation fails
   1141          *
   1142          * @return array<AuthorizationModelInterface> Array of all authorization models in the store
   1143          *
   1144          * @example Get all authorization models in a store with explicit parameters
   1145          * $allModels = models($client, $storeId);
   1146          * foreach ($allModels as $model) {
   1147          *     echo "Model: {$model->getId()}\n";
   1148          * }
   1149          * @example Using with context (no explicit client/store needed)
   1150          * context(function() {
   1151          *     $allModels = models();
   1152          *     return end($allModels); // Get latest model
   1153          * }, client: $client, store: $store);
   1154          * @example Find the latest authorization model
   1155          * $allModels = models($client, $store);
   1156          * $latestModel = end($allModels); // Models are typically returned in chronological order
   1157          *
   1158          * @see https://openfga.dev/docs/getting-started/immutable-models#viewing-all-the-authorization-models Listing models
   1159          */
   1160         function models(
   1161             ?ClientInterface $client = null,
   1162             StoreInterface | string | null $store = null,
   1163         ): array {
   1164             // Fall back to context if parameters not provided
+  1165     6x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+  1166     6x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
   1167
+  1168     6x      $allModels = [];
+  1169     6x      $continuationToken = null;
+  1170     6x      $tokens = new ContinuationTokens;
   1171
+  1172     6x      while (true) {
   1173                 /** @var Responses\ListAuthorizationModelsResponseInterface $response */
+  1174     6x          $response = $client->listAuthorizationModels(
+  1175     6x              store: $store,
+  1176     6x              continuationToken: $continuationToken,
+  1177     6x          )->unwrap();
   1178
   1179                 // Add models from current page to collection
+  1180     6x          foreach ($response->getModels() as $model) {
+  1181     5x              $allModels[] = $model;
   1182                 }
   1183
+  1184     6x          $continuationToken = $response->getContinuationToken();
   1185
+  1186     6x          if (null === $continuationToken || '' === $continuationToken) {
+  1187     1x              break;
   1188                 }
   1189
+  1190     6x          if ($tokens->repeated($continuationToken)) {
+  1191     5x              throw ContinuationTokens::repeatedTokenException();
   1192                 }
   1193             }
   1194
+  1195     1x      return $allModels;
   1196         }
   1197
   1198         /**
   1199          * Perform batch authorization checks with simplified syntax.
   1200          *
   1201          * This helper provides a simplified way to perform multiple authorization checks
   1202          * in a single request using BatchCheckItem instances. It automatically handles
   1203          * BatchCheckItems collection creation, making batch checks more approachable.
   1204          *
   1205          * Parameters can be omitted when using the context() helper, which provides
   1206          * ambient values for client, store, and model.
   1207          * Without a model here or in the context, the server uses the store's latest model.
   1208          *
   1209          * To choose a consistency level for the batch, call `$client->batchCheck(consistency: Consistency::HIGHER_CONSISTENCY)`
   1210          * directly; this helper uses the server's default.
   1211          *
   1212          * @param ?ClientInterface                        $client    The OpenFGA client (optional if in context)
   1213          * @param StoreInterface|string|null              $store     The store to check against (optional if in context)
   1214          * @param AuthorizationModelInterface|string|null $model     The authorization model to use (optional; null
   1215          *                                                           for the store's latest model)
   1216          * @param BatchCheckItemInterface                 ...$checks Variable number of BatchCheckItem instances; each item's
   1217          *                                                           tuple is sent without its condition, so put the values a
   1218          *                                                           condition needs in its context
   1219          *
   1220          * @throws ClientException          If the client or store is missing and not available in context
   1221          * @throws ClientThrowable          If batch item validation fails
   1222          * @throws InvalidArgumentException If check specification is invalid
   1223          * @throws ReflectionException      If schema reflection fails
   1224          * @throws Throwable                If the batch check operation fails
   1225          *
   1226          * @return array<string, bool> Map of correlation ID to allowed/denied result
   1227          *
   1228          * @example Simple batch check with explicit parameters
   1229          * $results = checks(
   1230          *     $client, $store, $model,
   1231          *     new BatchCheckItem(tuple('user:anne', 'viewer', 'document:budget'), 'anne-check'),
   1232          *     new BatchCheckItem(tuple('user:bob', 'editor', 'document:budget'), 'bob-check')
   1233          * );
   1234          * // Returns: ['anne-check' => true, 'bob-check' => false]
   1235          * @example Using with context (no explicit client/store/model needed)
   1236          * context(function() {
   1237          *     return checks(
   1238          *         null, null, null,
   1239          *         new BatchCheckItem(tuple('user:anne', 'viewer', 'document:budget'), 'anne-check'),
   1240          *         new BatchCheckItem(tuple('user:bob', 'editor', 'document:budget'), 'bob-check')
   1241          *     );
   1242          * }, client: $client, store: $store, model: $model);
   1243          *
   1244          * @see https://openfga.dev/docs/getting-started/perform-check#03-calling-batch-check-api Batch checking permissions
   1245          */
   1246         function checks(
   1247             ?ClientInterface $client = null,
   1248             StoreInterface | string | null $store = null,
   1249             AuthorizationModelInterface | string | null $model = null,
   1250             BatchCheckItemInterface ...$checks,
   1251         ): array {
   1252             // Fall back to context if parameters not provided
+  1253     1x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+  1254     1x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+  1255     1x      $model ??= Context::getModel();
   1256
+  1257     1x      $batchCheckItems = new Models\Collections\BatchCheckItems($checks);
   1258
   1259             /** @var Responses\BatchCheckResponseInterface $response */
+  1260     1x      $response = $client->batchCheck(
+  1261     1x          store: $store,
+  1262     1x          model: $model,
+  1263     1x          checks: $batchCheckItems,
+  1264     1x      )->unwrap();
   1265
+  1266     1x      $results = [];
   1267
+  1268     1x      foreach ($response->getResult() as $correlationId => $batchCheckSingleResult) {
+  1269     1x          $results[$correlationId] = $batchCheckSingleResult->getAllowed() ?? false;
   1270             }
   1271
+  1272     1x      return $results;
   1273         }
   1274
   1275         /**
   1276          * List all users who have a specific relationship with an object.
   1277          *
   1278          * This helper provides a simplified way to use the listUsers method, which finds
   1279          * all users (and optionally groups) that have a specific relationship with an object.
   1280          * It's the inverse of permission checking - instead of asking "can this user access
   1281          * this object?", it asks "which users can access this object?". Results are streamed
   1282          * automatically with pagination handled internally.
   1283          *
   1284          * Parameters can be omitted when using the context() helper, which provides
   1285          * ambient values for client, store, and model.
   1286          * Without a model here or in the context, the server uses the store's latest model.
   1287          *
   1288          * @param string                                           $object           The object to check relationships for (for example, 'document:budget')
   1289          * @param string                                           $relation         The relationship to check (for example, 'viewer', 'editor', 'owner')
   1290          * @param UserTypeFilterInterface|UserTypeFiltersInterface $filters          Filters for user types to include
   1291          * @param ?ClientInterface                                 $client           The OpenFGA client (optional if in context)
   1292          * @param StoreInterface|string|null                       $store            The store to query (optional if in context)
   1293          * @param AuthorizationModelInterface|string|null          $model            The authorization model to use (optional;
   1294          *                                                                           null for the store's latest model)
   1295          * @param ?object                                          $context          Optional additional context for evaluation
   1296          * @param ?TupleKeysInterface                              $contextualTuples Optional contextual tuples for the query
   1297          * @param ?Consistency                                     $consistency      Optional consistency level for the query
   1298          *
   1299          * @throws ClientException If the client or store is missing and not available in context
   1300          * @throws Throwable       If the request fails
   1301          *
   1302          * @return array<string> Array of user identifiers who have the specified relationship
   1303          *
   1304          * @example Find all users who can view a document with explicit parameters
   1305          * $viewers = users('document:budget', 'viewer', filter('user'), $client, $store, $model);
   1306          * // Returns: ['user:anne', 'user:bob', 'user:charlie']
   1307          * @example Find both users and groups with edit access
   1308          * $editors = users('document:budget', 'editor',
   1309          *     filters(filter('user'), filter('group')),
   1310          *     $client, $store, $model
   1311          * );
   1312          * // Returns: ['user:anne', 'group:engineering', 'user:david']
   1313          * @example Using with context (no explicit client/store/model needed)
   1314          * context(function() {
   1315          *     return users('document:budget', 'viewer', filter('user'));
   1316          * }, client: $client, store: $store, model: $model);
   1317          * @example Find users with contextual tuples
   1318          * $editors = users('document:technical-spec', 'editor', filter('user'),
   1319          *     $client, $store, $model,
   1320          *     contextualTuples: tuples(
   1321          *         tuple('user:anne', 'member', 'team:engineering')
   1322          *     )
   1323          * );
   1324          *
   1325          * @see https://openfga.dev/docs/getting-started/perform-list-users Listing users
   1326          */
   1327         function users(
   1328             string $object,
   1329             string $relation,
   1330             UserTypeFiltersInterface | UserTypeFilterInterface $filters,
   1331             ?ClientInterface $client = null,
   1332             StoreInterface | string | null $store = null,
   1333             AuthorizationModelInterface | string | null $model = null,
   1334             ?object $context = null,
   1335             ?TupleKeysInterface $contextualTuples = null,
   1336             ?Consistency $consistency = null,
   1337         ): array {
+  1338     9x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+  1339     8x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+  1340     8x      $model ??= Context::getModel();
   1341
+  1342     8x      if ($filters instanceof UserTypeFilterInterface) {
+  1343     2x          $filters = new UserTypeFilters([$filters]);
   1344             }
   1345
   1346             /** @var Responses\ListUsersResponseInterface $response */
+  1347     8x      $response = $client->listUsers(
+  1348     8x          store: $store,
+  1349     8x          model: $model,
+  1350     8x          object: $object,
+  1351     8x          relation: $relation,
+  1352     8x          userFilters: $filters,
+  1353     8x          context: $context,
+  1354     8x          contextualTuples: $contextualTuples,
+  1355     8x          consistency: $consistency,
+  1356     8x      )->unwrap();
   1357
+  1358     6x      $users = [];
   1359
+  1360     6x      foreach ($response->getUsers() as $user) {
+  1361     5x          $object = $user->getObject();
   1362
+  1363     5x          if (is_string($object)) {
+  1364     5x              $users[] = $object;
   1365                 } elseif ($object instanceof UserObjectInterface) {
   1366                     $users[] = (string) $object;
   1367                 }
   1368             }
   1369
+  1370     6x      return $users;
   1371         }
   1372
   1373         /**
   1374          * Helper for creating a UserTypeFilter for user type filtering.
   1375          *
   1376          * This helper provides a convenient way to create UserTypeFilter instances without
   1377          * needing to write the full class name. UserTypeFilter is used to specify which
   1378          * types of users should be included in authorization queries like listUsers.
   1379          *
   1380          * @param string      $type     The user type to filter by (for example, 'user', 'group', 'organization')
   1381          * @param string|null $relation Optional relation to filter by (for example, 'member', 'admin', 'owner')
   1382          *
   1383          * @throws InvalidArgumentException If filter parameters are invalid
   1384          * @throws ReflectionException      If exception location capture fails
   1385          *
   1386          * @return UserTypeFilterInterface The created user type filter
   1387          *
   1388          * @example Filter for direct users only
   1389          * $userFilter = filter('user');
   1390          * @example Filter for group members
   1391          * $groupMemberFilter = filter('group', 'member');
   1392          * @example Filter for organization admins
   1393          * $orgAdminFilter = filter('organization', 'admin');
   1394          * @example Using with users() helper
   1395          * $viewers = users($client, $store, $model, 'document:budget', 'viewer', filter('user'));
   1396          *
   1397          * @see https://openfga.dev/docs/getting-started/perform-list-users Listing users
   1398          */
   1399         function filter(string $type, ?string $relation = null): UserTypeFilterInterface
   1400         {
+  1401    13x      return new UserTypeFilter($type, $relation);
   1402         }
   1403
   1404         /**
   1405          * Helper for creating UserTypeFilters collection from multiple UserTypeFilter instances.
   1406          *
   1407          * This helper provides a convenient way to create UserTypeFilters collections for
   1408          * authorization queries. It accepts a variable number of UserTypeFilter instances
   1409          * and creates a properly typed collection that can be used with listUsers operations.
   1410          *
   1411          * @param UserTypeFilterInterface ...$filters Variable number of UserTypeFilter instances
   1412          *
   1413          * @throws InvalidArgumentException If filter validation fails
   1414          * @throws ReflectionException      If exception location capture fails
   1415          * @throws ClientThrowable          If collection creation fails
   1416          *
   1417          * @return UserTypeFiltersInterface The created collection of user type filters
   1418          *
   1419          * @example Simple user filter
   1420          * $userFilters = filters(filter('user'));
   1421          * @example Multiple user types
   1422          * $mixedFilters = filters(
   1423          *     filter('user'),
   1424          *     filter('group'),
   1425          *     filter('organization', 'admin')
   1426          * );
   1427          * @example Using with users() helper
   1428          * $editors = users($client, $store, $model, 'document:budget', 'editor',
   1429          *     filters(
   1430          *         filter('user'),
   1431          *         filter('group', 'member')
   1432          *     )
   1433          * );
   1434          * @example Complex authorization queries
   1435          * $contributors = users($client, $store, $model, 'project:website', 'contributor',
   1436          *     filters(
   1437          *         filter('user'),
   1438          *         filter('service_account'),
   1439          *         filter('team', 'member'),
   1440          *         filter('organization', 'developer')
   1441          *     )
   1442          * );
   1443          *
   1444          * @see https://openfga.dev/docs/getting-started/perform-list-users Listing users
   1445          */
   1446         function filters(UserTypeFilterInterface ...$filters): UserTypeFiltersInterface
   1447         {
+  1448     6x      return new UserTypeFilters($filters);
   1449         }
   1450
   1451         // ==============================================================================
   1452         // Language Helpers
   1453         // ==============================================================================
   1454
   1455         /**
   1456          * Helper for quickly obtaining a Language enum instance without extra boilerplate.
   1457          *
   1458          * This helper provides a convenient way to get Language enum instances either
   1459          * by locale code (string) or by returning the default language. It eliminates
   1460          * the need to write `Language::fromLocale()` or `Language::default()` in most cases.
   1461          *
   1462          * @param  string|null $locale Optional locale code (for example, 'en', 'de', 'pt_BR')
   1463          * @return Language    The matching Language enum or default if locale not provided/found
   1464          *
   1465          * @example Getting default language
   1466          * $defaultLang = lang(); // Returns Language::English
   1467          * @example Getting language by locale
   1468          * $portuguese = lang('pt_BR'); // Returns Language::PortugueseBrazilian
   1469          * $german = lang('de'); // Returns Language::German
   1470          * @example Using in client configuration
   1471          * $client = new Client($url, language: lang('de'));
   1472          */
   1473         function lang(?string $locale = null): Language
   1474         {
+  1475    11x      if (null === $locale) {
+  1476     4x          return Language::default();
   1477             }
   1478
+  1479     9x      return Language::fromLocale($locale) ?? Language::default();
   1480         }
   1481
   1482         /**
   1483          * Helper for translating messages without needing to call Translator::trans() directly.
   1484          *
   1485          * This helper provides a convenient shortcut for translating Messages enum values
   1486          * using the Translator class. It eliminates the need to write the full
   1487          * `Translator::trans()` static method call and provides a more fluent API.
   1488          *
   1489          * @param Messages             $message    The message enum case to translate
   1490          * @param array<string, mixed> $parameters Parameters to substitute in the message
   1491          * @param Language|null        $language   Optional language override for translation
   1492          *
   1493          * @throws InvalidArgumentException If message translation parameters are invalid
   1494          *
   1495          * @return string The translated message
   1496          *
   1497          * @example Basic translation
   1498          * $message = trans(Messages::NO_LAST_REQUEST_FOUND);
   1499          * @example Translation with parameters
   1500          * $message = trans(Messages::NETWORK_ERROR, ['message' => 'Connection timeout']);
   1501          * @example Translation with specific language
   1502          * $message = trans(Messages::AUTH_USER_MESSAGE_TOKEN_EXPIRED, [], Language::German);
   1503          * @example Using in service error handling
   1504          * throw new ClientException(trans(Messages::MODEL_NO_MODELS_IN_STORE, ['store_id' => $storeId]));
   1505          */
   1506         function trans(Messages $message, array $parameters = [], ?Language $language = null): string
   1507         {
+  1508    67x      return Translator::trans($message, $parameters, $language);
   1509         }
   1510
   1511         // ==============================================================================
   1512         // Context Helpers
   1513         // ==============================================================================
   1514
   1515         /**
   1516          * Execute a callable within an ambient context.
   1517          *
   1518          * This helper provides a convenient way to set client, store, and model values
   1519          * that can be used implicitly by other helper functions within the callable.
   1520          * Contexts support inheritance - child contexts automatically inherit values
   1521          * from their parent context unless explicitly overridden.
   1522          *
   1523          * Inside a context that sets a model, passing `null` as a helper's model does not select the
   1524          * store's latest model; pass the model ID explicitly.
   1525          *
   1526          * @param callable                                $fn     The callable to execute within the context
   1527          * @param ?ClientInterface                        $client Optional client for the context
   1528          * @param StoreInterface|string|null              $store  Optional store for the context
   1529          * @param AuthorizationModelInterface|string|null $model  Optional model for the context
   1530          *
   1531          * @throws Throwable Re-throws any exception from the callable
   1532          *
   1533          * @return mixed The result of the callable execution
   1534          *
   1535          * @example Basic usage with all parameters
   1536          * $result = context(function() {
   1537          *     // All helper functions can now omit client/store/model parameters
   1538          *     $allowed = allowed(tuple: tuple('user:anne', 'viewer', 'doc:1'));
   1539          *     $users = users('doc:1', 'viewer', filter('user'));
   1540          *     write(tuple('user:bob', 'editor', 'doc:1'));
   1541          *     return $allowed;
   1542          * }, client: $client, store: $store, model: $model);
   1543          * @example Nested contexts with inheritance
   1544          * context(function() {
   1545          *     // Uses outer context's client and store
   1546          *     $users1 = users('doc:1', 'viewer', filter('user')); // Uses model1
   1547          *
   1548          *     context(function() {
   1549          *         // Inherits client/store, but uses different model
   1550          *         $users2 = users('doc:2', 'editor', filter('user')); // Uses model2
   1551          *     }, model: $model2);
   1552          *
   1553          * }, client: $client, store: $store, model: $model1);
   1554          * @example Partial context override
   1555          * context(function() {
   1556          *     // Set base client and store
   1557          *     context(function() {
   1558          *         // Override just the store for this operation
   1559          *         $allowed = allowed(tuple: tuple('user:anne', 'admin', 'store:settings'));
   1560          *     }, store: $adminStore);
   1561          * }, client: $client, store: $userStore, model: $model);
   1562          */
   1563         /**
   1564          * @param callable(): mixed $fn
   1565          *
   1566          * @throws Throwable
   1567          */
   1568         function context(
   1569             callable $fn,
   1570             ?ClientInterface $client = null,
   1571             StoreInterface | string | null $store = null,
   1572             AuthorizationModelInterface | string | null $model = null,
   1573         ): mixed {
+  1574     9x      return Context::with(
+  1575     9x          fn: $fn,
+  1576     9x          client: $client,
+  1577     9x          store: $store,
+  1578     9x          model: $model,
+  1579     9x      );
   1580         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
