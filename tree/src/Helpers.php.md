[evansims/openfga-php](../../README.md) / [src](README.md) / `Helpers.php`

# `src/Helpers.php`

**100.0%** of lines covered: 231 of 231.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Helpers.php) at `47f6198`

## Uncovered lines

None.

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
     27         use OpenFGA\Models\Enums\Consistency;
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
+    75   164x      return new TupleKey($user, $relation, $object, $condition);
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
+    97    91x      return new TupleKeys($tuples);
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
    182          *
    183          * @param ?ClientInterface                        $client              The OpenFGA client (optional if in context)
    184          * @param StoreInterface|string|null              $store               The store to operate on (optional if in context)
    185          * @param AuthorizationModelInterface|string|null $model               The authorization model to use (optional if in context)
    186          * @param TupleKeysInterface|null                 $writes              Collection of tuples to write
    187          * @param TupleKeysInterface|null                 $deletes             Collection of tuples to delete, identified by
    188          *                                                                     user, relation and object; a condition on them
    189          *                                                                     is not sent
    190          * @param int                                     $maxParallelRequests Maximum concurrent requests (default: 1)
    191          * @param int                                     $maxTuplesPerChunk   Maximum tuples per chunk (default: 100)
    192          * @param int                                     $maxRetries          Chunk retries, 0 to 10 (default: 0)
    193          * @param float                                   $retryDelaySeconds   Retry wait in seconds, up to 30 (default: 1.0)
    194          * @param bool                                    $stopOnFirstError    Stop processing remaining chunks on first error (default: false)
    195          *
    196          * @throws ClientException If required parameters are missing and not available in context
    197          * @throws Throwable       If the batch operation fails completely
    198          *
    199          * @return WriteTuplesResponseInterface The result of the batch operation
    200          *
    201          * @example Processing a large batch of tuple operations with explicit parameters
    202          * $writeTuples = tuples(
    203          *     tuple('user:anne', 'viewer', 'document:1'),
    204          *     tuple('user:bob', 'viewer', 'document:2'),
    205          *     // ... hundreds more tuples
    206          * );
    207          *
    208          * $result = writes($client, $store, $model, writes: $writeTuples);
    209          * echo "Success rate: " . ($result->getSuccessRate() * 100) . "%\n";
    210          * @example Using with context (no explicit client/store/model needed)
    211          * context(function() {
    212          *     $writeTuples = tuples(
    213          *         tuple('user:anne', 'viewer', 'document:1'),
    214          *         tuple('user:bob', 'viewer', 'document:2')
    215          *     );
    216          *     return writes(writes: $writeTuples);
    217          * }, client: $client, store: $store, model: $model);
    218          *
    219          * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
    220          */
    221         function writes(
    222             ?ClientInterface $client = null,
    223             StoreInterface | string | null $store = null,
    224             AuthorizationModelInterface | string | null $model = null,
    225             ?TupleKeysInterface $writes = null,
    226             ?TupleKeysInterface $deletes = null,
    227             int $maxParallelRequests = 1,
    228             int $maxTuplesPerChunk = 100,
    229             int $maxRetries = 0,
    230             float $retryDelaySeconds = 1.0,
    231             bool $stopOnFirstError = false,
    232         ): WriteTuplesResponseInterface {
    233             // Fall back to context if parameters not provided
+   234     2x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+   235     2x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+   236     2x      $model ??= Context::getModel() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_MODEL_ID_EMPTY)]);
    237
    238             /** @var WriteTuplesResponse */
+   239     2x      return $client->writeTuples(
+   240     2x          store: $store,
+   241     2x          model: $model,
+   242     2x          writes: $writes,
+   243     2x          deletes: $deletes,
+   244     2x          transactional: false,
+   245     2x          maxParallelRequests: $maxParallelRequests,
+   246     2x          maxTuplesPerChunk: $maxTuplesPerChunk,
+   247     2x          maxRetries: $maxRetries,
+   248     2x          retryDelaySeconds: $retryDelaySeconds,
+   249     2x          stopOnFirstError: $stopOnFirstError,
+   250     2x      )->unwrap();
    251         }
    252
    253         /**
    254          * Create a store and return its ID.
    255          *
    256          * Convenience helper for creating a new OpenFGA store. Stores provide data isolation
    257          * and are the top-level container for authorization models and relationship tuples.
    258          *
    259          * Parameters can be omitted when using the context() helper, which provides
    260          * ambient values for client.
    261          *
    262          * @param string           $name   The name of the store to create
    263          * @param ?ClientInterface $client An OpenFGA client instance (optional if in context)
    264          *
    265          * @throws ClientException If required parameters are missing and not available in context
    266          * @throws Throwable       If the store creation fails
    267          *
    268          * @return string The unique ID of the created store
    269          *
    270          * @example Creating a store with explicit client
    271          * $storeId = store('my-app-store', $client);
    272          * @example Using with context (no explicit client needed)
    273          * context(function() {
    274          *     return store('my-app-store');
    275          * }, client: $client);
    276          *
    277          * @see https://openfga.dev/docs/getting-started/create-store Creating and managing stores
    278          */
    279         function store(string $name, ?ClientInterface $client = null): string
    280         {
    281             // Fall back to context if parameters not provided
+   282     3x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
    283
    284             /** @var Responses\CreateStoreResponseInterface $response */
+   285     3x      $response = $client->createStore(name: $name)
+   286     3x          ->unwrap();
    287
+   288     2x      return $response->getId();
    289         }
    290
    291         /**
    292          * Define an authorization model using the OpenFGA DSL.
    293          *
    294          * Parameters can be omitted when using the context() helper, which provides
    295          * ambient values for client.
    296          *
    297          * DSL over 262,144 bytes, or with more than 100 nested parentheses on a line, is rejected.
    298          *
    299          * @param string           $dsl    The authorization model DSL
    300          * @param ?ClientInterface $client An OpenFGA client (optional if in context)
    301          *
    302          * @throws ClientException If required parameters are missing and not available in context
    303          * @throws Throwable       If the authorization model creation fails
    304          *
    305          * @return AuthorizationModelInterface The authorization model
    306          *
    307          * @example Creating DSL model with explicit client
    308          * $model = dsl($dslString, $client);
    309          * @example Using with context (no explicit client needed)
    310          * context(function() use ($dslString) {
    311          *     return dsl($dslString);
    312          * }, client: $client);
    313          *
    314          * @see https://openfga.dev/docs/configuration-language
    315          */
    316         function dsl(string $dsl, ?ClientInterface $client = null): AuthorizationModelInterface
    317         {
    318             // Fall back to context if parameters not provided
+   319     5x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
    320
    321             /** @var AuthorizationModelInterface */
+   322     5x      return $client->dsl($dsl)
+   323     5x          ->unwrap();
    324         }
    325
    326         // ==============================================================================
    327         // Results Helpers
    328         // ==============================================================================
    329
    330         /**
    331          * Helper for executing a Closure safely or unwrapping a Result.
    332          *
    333          * This helper provides a unified way to work with both closures and Result objects,
    334          * implementing the Result pattern used throughout the OpenFGA SDK. When passed a
    335          * closure, it safely executes it and wraps the result. When passed a Result, it
    336          * unwraps successful values or throws failures.
    337          *
    338          * @param Closure(): mixed|ResultInterface $context The closure to execute or Result to unwrap
    339          *
    340          * @throws Throwable if a `Failure` ResultInterface is passed and needs to be unwrapped
    341          *
    342          * @return mixed The result value or wrapped Result
    343          */
    344         function result(ResultInterface | Closure $context): mixed
    345         {
+   346     9x      if ($context instanceof Closure) {
    347                 try {
    348                     /** @var mixed $out */
+   349     7x              $out = $context();
    350
+   351     5x              return $out instanceof ResultInterface ? $out : new Success($out);
+   352     2x          } catch (Throwable $t) {
+   353     2x              return new Failure($t);
    354                 }
    355             }
    356
+   357     2x      if ($context->failed()) {
+   358     1x          throw $context->err();
    359             }
    360
+   361     1x      return $context->val();
    362         }
    363
    364         /**
    365          * Helper for unwrapping a `Success` or returning a default value.
    366          *
    367          * @param ResultInterface             $result
    368          * @param callable(mixed): mixed|null $fn
    369          *
    370          * @throws Throwable If result is a failure and no fallback is provided
    371          */
    372         function unwrap(ResultInterface $result, ?callable $fn = null): mixed
    373         {
+   374     6x      return $result->unwrap($fn);
    375         }
    376
    377         /**
    378          * Helper for executing a callback on a `Success`.
    379          *
    380          * @param ResultInterface            $result
    381          * @param callable(mixed): void|null $fn
    382          *
    383          * @throws Throwable Any exception thrown by the callback or result access
    384          */
    385         function success(ResultInterface $result, ?callable $fn = null): bool
    386         {
+   387     7x      if ($result->succeeded()) {
+   388     5x          if (null !== $fn) {
+   389     2x              $fn($result->val());
    390                 }
    391
+   392     5x          return true;
    393             }
    394
+   395     3x      return false;
    396         }
    397
    398         /**
    399          * Helper for executing a callback on a `Failure`.
    400          *
    401          * @param ResultInterface                $result
    402          * @param callable(Throwable): void|null $fn
    403          *
    404          * @throws Throwable Any exception thrown by the callback or result access
    405          */
    406         function failure(ResultInterface $result, ?callable $fn = null): bool
    407         {
+   408     6x      if ($result->failed()) {
+   409     3x          if (null !== $fn) {
+   410     1x              $fn($result->err());
    411                 }
    412
+   413     3x          return true;
    414             }
    415
+   416     4x      return false;
    417         }
    418
    419         /**
    420          * Helper for creating a `Success`.
    421          *
    422          * @param mixed $value
    423          */
    424         function ok(mixed $value): SuccessInterface
    425         {
+   426     4x      return new Success($value);
    427         }
    428
    429         /**
    430          * Helper for creating a `Failure`.
    431          *
    432          * @param Throwable $error
    433          */
    434         function err(Throwable $error): FailureInterface
    435         {
+   436     2x      return new Failure($error);
    437         }
    438
    439         // ==============================================================================
    440         // Requests Helpers
    441         // ==============================================================================
    442
    443         /**
    444          * Write relationship tuples in the simplest way possible.
    445          *
    446          * This helper provides the most straightforward way to write tuples to OpenFGA.
    447          * By default, it uses transactional mode (all-or-nothing). For bulk operations
    448          * with partial success handling, use the `writes()` helper instead.
    449          *
    450          * Parameters can be omitted when using the context() helper, which provides
    451          * ambient values for client, store, and model.
    452          *
    453          * @param TupleKeyInterface|TupleKeysInterface    $tuples        The tuple(s) to write
    454          * @param ?ClientInterface                        $client        The OpenFGA client (optional if in context)
    455          * @param StoreInterface|string|null              $store         The store to write to (optional if in context)
    456          * @param AuthorizationModelInterface|string|null $model         The authorization model to use (optional if in context)
    457          * @param bool                                    $transactional Whether to use transactional mode (default: true)
    458          *
    459          * @throws ClientException If required parameters are missing and not available in context
    460          * @throws Throwable       If the write operation fails, including any failed chunk of a non-transactional write
    461          *
    462          * @example Writing a single tuple with explicit parameters
    463          * write(tuple('user:anne', 'reader', 'document:budget'), $client, $store, $model);
    464          * @example Writing multiple tuples transactionally
    465          * write(tuples(
    466          *     tuple('user:anne', 'reader', 'document:budget'),
    467          *     tuple('user:anne', 'reader', 'document:forecast')
    468          * ), $client, $store, $model);
    469          * @example Using with context (no explicit client/store/model needed)
    470          * context(function() {
    471          *     write(tuple('user:bob', 'editor', 'document:proposal'));
    472          * }, client: $client, store: $store, model: $model);
    473          * @example Simple non-transactional write for resilience
    474          * write($tuples, $client, $store, $model, transactional: false);
    475          *
    476          * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
    477          */
    478         function write(
    479             TupleKeyInterface | TupleKeysInterface $tuples,
    480             ?ClientInterface $client = null,
    481             StoreInterface | string | null $store = null,
    482             AuthorizationModelInterface | string | null $model = null,
    483             bool $transactional = true,
    484         ): void {
    485             // Fall back to context if parameters not provided
+   486    16x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+   487    16x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+   488    16x      $model ??= Context::getModel() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_MODEL_ID_EMPTY)]);
    489
+   490    16x      if ($tuples instanceof TupleKeyInterface) {
+   491    10x          $tuples = new TupleKeys([$tuples]);
    492             }
    493
+   494    16x      $client->writeTuples(
+   495    16x          store: $store,
+   496    16x          model: $model,
+   497    16x          writes: $tuples,
+   498    16x          transactional: $transactional,
+   499    16x      )->success(static function (mixed $response): void {
+   500    11x          if ($response instanceof WriteTuplesResponseInterface) {
+   501    11x              $response->throwOnFailure();
    502                 }
+   503    16x      })->unwrap();
    504         }
    505
    506         /**
    507          * Grant permissions between users and objects.
    508          *
    509          * This helper provides a more intuitive way to grant permissions by adding
    510          * relationship tuples to OpenFGA. It's functionally equivalent to `write()`
    511          * but uses clearer terminology for permission management scenarios.
    512          *
    513          * By default, it uses transactional mode (all-or-nothing). For bulk operations
    514          * with partial success handling, use the `writes()` helper instead.
    515          *
    516          * Parameters can be omitted when using the context() helper, which provides
    517          * ambient values for client, store, and model.
    518          *
    519          * @param TupleKeyInterface|TupleKeysInterface    $tuples        The permission(s) to grant
    520          * @param ?ClientInterface                        $client        The OpenFGA client (optional if in context)
    521          * @param StoreInterface|string|null              $store         The store to grant permissions in (optional if in context)
    522          * @param AuthorizationModelInterface|string|null $model         The authorization model to use (optional if in context)
    523          * @param bool                                    $transactional Whether to use transactional mode (default: true)
    524          *
    525          * @throws ClientException If required parameters are missing and not available in context
    526          * @throws Throwable       If the grant operation fails
    527          *
    528          * @example Granting a single permission with explicit parameters
    529          * grant(tuple('user:anne', 'viewer', 'document:budget'), $client, $store, $model);
    530          * @example Granting multiple permissions transactionally
    531          * grant(tuples(
    532          *     tuple('user:anne', 'viewer', 'document:budget'),
    533          *     tuple('user:anne', 'editor', 'document:forecast')
    534          * ), $client, $store, $model);
    535          * @example Using with context (no explicit client/store/model needed)
    536          * context(function() {
    537          *     grant(tuple('user:bob', 'editor', 'document:proposal'));
    538          * }, client: $client, store: $store, model: $model);
    539          * @example Granting permissions based on business logic
    540          * if ($user->hasSubscription()) {
    541          *     grant(tuple($user->getId(), 'premium_user', 'feature:advanced_analytics'));
    542          * }
    543          *
    544          * @see write() The underlying implementation
    545          * @see revoke() To remove permissions
    546          * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
    547          */
    548         function grant(
    549             TupleKeyInterface | TupleKeysInterface $tuples,
    550             ?ClientInterface $client = null,
    551             StoreInterface | string | null $store = null,
    552             AuthorizationModelInterface | string | null $model = null,
    553             bool $transactional = true,
    554         ): void {
+   555     4x      write(
+   556     4x          tuples: $tuples,
+   557     4x          client: $client,
+   558     4x          store: $store,
+   559     4x          model: $model,
+   560     4x          transactional: $transactional,
+   561     4x      );
    562         }
    563
    564         /**
    565          * Delete relationship tuples in the simplest way possible.
    566          *
    567          * This helper provides the most straightforward way to delete tuples from OpenFGA.
    568          * By default, it uses transactional mode (all-or-nothing). For bulk operations
    569          * with partial success handling, use the `writes()` helper instead.
    570          *
    571          * Parameters can be omitted when using the context() helper, which provides
    572          * ambient values for client, store, and model.
    573          *
    574          * @param TupleKeyInterface|TupleKeysInterface    $tuples        The tuple(s) to delete, identified by user, relation
    575          *                                                               and object; a condition on them is not sent
    576          * @param ?ClientInterface                        $client        The OpenFGA client (optional if in context)
    577          * @param StoreInterface|string|null              $store         The store to delete from (optional if in context)
    578          * @param AuthorizationModelInterface|string|null $model         The authorization model to use (optional if in context)
    579          * @param bool                                    $transactional Whether to use transactional mode (default: true)
    580          *
    581          * @throws ClientException If required parameters are missing and not available in context
    582          * @throws Throwable       If the delete operation fails, including any failed chunk of a non-transactional delete
    583          *
    584          * @example Deleting a single tuple with explicit parameters
    585          * delete(tuple('user:anne', 'reader', 'document:budget'), $client, $store, $model);
    586          * @example Deleting multiple tuples transactionally
    587          * delete(tuples(
    588          *     tuple('user:anne', 'reader', 'document:budget'),
    589          *     tuple('user:bob', 'editor', 'document:forecast')
    590          * ), $client, $store, $model);
    591          * @example Using with context (no explicit client/store/model needed)
    592          * context(function() {
    593          *     delete(tuple('user:bob', 'editor', 'document:proposal'));
    594          * }, client: $client, store: $store, model: $model);
    595          * @example Simple non-transactional delete for resilience
    596          * delete($tuples, $client, $store, $model, transactional: false);
    597          *
    598          * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
    599          */
    600         function delete(
    601             TupleKeyInterface | TupleKeysInterface $tuples,
    602             ?ClientInterface $client = null,
    603             StoreInterface | string | null $store = null,
    604             AuthorizationModelInterface | string | null $model = null,
    605             bool $transactional = true,
    606         ): void {
    607             // Fall back to context if parameters not provided
+   608    13x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+   609    13x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+   610    13x      $model ??= Context::getModel() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_MODEL_ID_EMPTY)]);
    611
+   612    13x      if ($tuples instanceof TupleKeyInterface) {
+   613     9x          $tuples = new TupleKeys([$tuples]);
    614             }
    615
+   616    13x      $client->writeTuples(
+   617    13x          store: $store,
+   618    13x          model: $model,
+   619    13x          deletes: $tuples,
+   620    13x          transactional: $transactional,
+   621    13x      )->success(static function (mixed $response): void {
+   622    10x          if ($response instanceof WriteTuplesResponseInterface) {
+   623    10x              $response->throwOnFailure();
    624                 }
+   625    13x      })->unwrap();
    626         }
    627
    628         /**
    629          * Revoke permissions between users and objects.
    630          *
    631          * This helper provides a more intuitive way to revoke permissions by removing
    632          * relationship tuples from OpenFGA. It's functionally equivalent to `delete()`
    633          * but uses clearer terminology for permission management scenarios.
    634          *
    635          * By default, it uses transactional mode (all-or-nothing). For bulk operations
    636          * with partial success handling, use the `writes()` helper instead.
    637          *
    638          * Parameters can be omitted when using the context() helper, which provides
    639          * ambient values for client, store, and model.
    640          *
    641          * @param TupleKeyInterface|TupleKeysInterface    $tuples        The permission(s) to revoke, identified by user,
    642          *                                                               relation and object; a condition on them is not sent
    643          * @param ?ClientInterface                        $client        The OpenFGA client (optional if in context)
    644          * @param StoreInterface|string|null              $store         The store to revoke permissions from (optional if in context)
    645          * @param AuthorizationModelInterface|string|null $model         The authorization model to use (optional if in context)
    646          * @param bool                                    $transactional Whether to use transactional mode (default: true)
    647          *
    648          * @throws ClientException If required parameters are missing and not available in context
    649          * @throws Throwable       If the revoke operation fails
    650          *
    651          * @example Revoking a single permission with explicit parameters
    652          * revoke(tuple('user:anne', 'editor', 'document:budget'), $client, $store, $model);
    653          * @example Revoking multiple permissions transactionally
    654          * revoke(tuples(
    655          *     tuple('user:anne', 'viewer', 'document:budget'),
    656          *     tuple('user:anne', 'editor', 'document:forecast')
    657          * ), $client, $store, $model);
    658          * @example Using with context (no explicit client/store/model needed)
    659          * context(function() {
    660          *     revoke(tuple('user:bob', 'editor', 'document:proposal'));
    661          * }, client: $client, store: $store, model: $model);
    662          * @example Revoking permissions based on business logic
    663          * if ($user->subscriptionExpired()) {
    664          *     revoke(tuple($user->getId(), 'premium_user', 'feature:advanced_analytics'));
    665          * }
    666          *
    667          * @see delete() The underlying implementation
    668          * @see grant() To add permissions
    669          * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
    670          */
    671         function revoke(
    672             TupleKeyInterface | TupleKeysInterface $tuples,
    673             ?ClientInterface $client = null,
    674             StoreInterface | string | null $store = null,
    675             AuthorizationModelInterface | string | null $model = null,
    676             bool $transactional = true,
    677         ): void {
+   678     4x      delete(
+   679     4x          tuples: $tuples,
+   680     4x          client: $client,
+   681     4x          store: $store,
+   682     4x          model: $model,
+   683     4x          transactional: $transactional,
+   684     4x      );
    685         }
    686
    687         /**
    688          * Read relationship tuples with automatic pagination.
    689          *
    690          * This helper provides a simplified way to read tuples from OpenFGA with automatic
    691          * pagination to collect all results. It continues fetching pages until all tuples
    692          * matching the query are retrieved, making it easy to work with large datasets
    693          * without manual pagination handling.
    694          *
    695          * Parameters can be omitted when using the context() helper, which provides
    696          * ambient values for client and store.
    697          *
    698          * @param ?ClientInterface           $client      The OpenFGA client (optional if in context)
    699          * @param StoreInterface|string|null $store       The store to read from (optional if in context)
    700          * @param ?TupleKeyInterface         $tuple       Optional tuple key to filter results (null reads all tuples);
    701          *                                                a condition on it is not sent
    702          * @param int                        $pageSize    Number of tuples per page (default: 50, max: 1000)
    703          * @param ?Consistency               $consistency Optional consistency level for the query
    704          *
    705          * @throws ClientException  If required parameters are missing and not available in context
    706          * @throws NetworkException If the server returns a continuation token it already returned
    707          * @throws Throwable        If the read operation fails
    708          *
    709          * @return array<TupleKeyInterface> Array of all tuples matching the query
    710          *
    711          * @example Reading all tuples with explicit parameters
    712          * $allTuples = read($client, $store);
    713          * foreach ($allTuples as $tuple) {
    714          *     echo "{$tuple->getUser()} {$tuple->getRelation()} {$tuple->getObject()}\n";
    715          * }
    716          * @example Reading tuples with filtering
    717          * $userTuples = read($client, $store, tuple('user:anne', '', ''));
    718          * @example Using with context (no explicit client/store needed)
    719          * context(function() {
    720          *     $allTuples = read();
    721          *     return count($allTuples);
    722          * }, client: $client, store: $store);
    723          * @example Reading with specific page size and consistency
    724          * $tuples = read($client, $store, pageSize: 100, consistency: Consistency::HigherConsistency);
    725          *
    726          * @see https://openfga.dev/docs/getting-started/reading-tuples Reading relationship tuples
    727          */
    728         function read(
    729             ?ClientInterface $client = null,
    730             StoreInterface | string | null $store = null,
    731             ?TupleKeyInterface $tuple = null,
    732             int $pageSize = 50,
    733             ?Consistency $consistency = null,
    734         ): array {
    735             // Ensure pageSize is positive
+   736    13x      if (0 >= $pageSize) {
    737                 $pageSize = 50;
    738             }
    739             // Fall back to context if parameters not provided
+   740    13x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+   741    13x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
    742
+   743    13x      $allTuples = [];
+   744    13x      $continuationToken = null;
+   745    13x      $tokens = new ContinuationTokens;
    746
+   747    13x      while (true) {
    748                 /** @var Responses\ReadTuplesResponseInterface $response */
+   749    13x          $response = $client->readTuples(
+   750    13x              store: $store,
+   751    13x              tuple: $tuple,
+   752    13x              pageSize: $pageSize,
+   753    13x              continuationToken: $continuationToken,
+   754    13x              consistency: $consistency,
+   755    13x          )->unwrap();
    756
    757                 // Add tuples from this page to our collection
+   758    13x          foreach ($response->getTuples() as $responseTuple) {
+   759    10x              $allTuples[] = $responseTuple->getKey();
    760                 }
    761
+   762    13x          $continuationToken = $response->getContinuationToken();
    763
+   764    13x          if (null === $continuationToken || '' === $continuationToken) {
+   765     8x              break;
    766                 }
    767
+   768     9x          if ($tokens->repeated($continuationToken)) {
+   769     5x              throw ContinuationTokens::repeatedTokenException();
    770                 }
    771             }
    772
+   773     8x      return $allTuples;
    774         }
    775
    776         /**
    777          * List all tuple changes in a store with automatic pagination.
    778          *
    779          * This helper provides a simplified way to retrieve all tuple changes from a store,
    780          * automatically handling pagination to collect all available changes. Changes track
    781          * the history of relationship modifications (creates and deletes) in your authorization
    782          * store, essential for auditing, debugging, and maintaining consistency.
    783          *
    784          * Parameters can be omitted when using the context() helper, which provides
    785          * ambient values for client and store.
    786          *
    787          * @param ?ClientInterface           $client    The OpenFGA client (optional if in context)
    788          * @param StoreInterface|string|null $store     The store to list changes from (optional if in context)
    789          * @param int                        $pageSize  Number of changes per page (default: 50, must be positive)
    790          * @param ?string                    $type      Filter changes by object type (optional)
    791          * @param ?DateTimeImmutable         $startTime Only include changes at or after this time (optional)
    792          *
    793          * @throws ClientException          If required parameters are missing and not available in context
    794          * @throws InvalidArgumentException If pageSize is not positive
    795          * @throws NetworkException         If the server returns a continuation token it already returned on a page of changes
    796          * @throws Throwable                If the operation fails
    797          *
    798          * @return array<TupleChangeInterface> Array of all tuple changes in the store
    799          *
    800          * @example Get all changes in a store with explicit parameters
    801          * $allChanges = changes($client, $store);
    802          * foreach ($allChanges as $change) {
    803          *     echo "Change: {$change->getOperation()->value} at {$change->getTimestamp()->format('Y-m-d H:i:s')}\n";
    804          * }
    805          * @example Get changes for specific object type
    806          * $documentChanges = changes($client, $store, type: 'document');
    807          * @example Get recent changes since yesterday
    808          * $recentChanges = changes($client, $store, startTime: new DateTimeImmutable('-1 day'));
    809          * @example Using with context (no explicit client/store needed)
    810          * context(function() {
    811          *     $allChanges = changes();
    812          *     return count($allChanges); // Return total change count
    813          * }, client: $client, store: $store);
    814          * @example Custom page size for large datasets
    815          * $changes = changes($client, $store, pageSize: 100);
    816          *
    817          * @see https://openfga.dev/docs/interacting/read-tuple-changes Reading tuple changes
    818          */
    819         function changes(
    820             ?ClientInterface $client = null,
    821             StoreInterface | string | null $store = null,
    822             int $pageSize = 50,
    823             ?string $type = null,
    824             ?DateTimeImmutable $startTime = null,
    825         ): array {
    826             // Ensure pageSize is positive
+   827    14x      if (0 >= $pageSize) {
+   828     1x          $pageSize = 50;
    829             }
    830             // Fall back to context if parameters not provided
+   831    14x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+   832    14x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
    833
+   834    14x      $allChanges = [];
+   835    14x      $continuationToken = null;
+   836    14x      $tokens = new ContinuationTokens;
    837
+   838    14x      while (true) {
    839                 /** @var Responses\ListTupleChangesResponseInterface $response */
+   840    14x          $response = $client->listTupleChanges(
+   841    14x              store: $store,
+   842    14x              continuationToken: $continuationToken,
+   843    14x              pageSize: $pageSize,
+   844    14x              type: $type,
+   845    14x              startTime: $startTime,
+   846    14x          )->unwrap();
    847
    848                 // Add changes from this page to our collection
+   849    14x          foreach ($response->getChanges() as $change) {
+   850    10x              $allChanges[] = $change;
    851                 }
    852
+   853    14x          $continuationToken = $response->getContinuationToken();
    854
+   855    14x          if (null === $continuationToken || '' === $continuationToken || 0 === $response->getChanges()->count()) {
+   856    10x              break;
    857                 }
    858
+   859     7x          if ($tokens->repeated($continuationToken)) {
+   860     4x              throw ContinuationTokens::repeatedTokenException();
    861                 }
    862             }
    863
+   864    10x      return $allChanges;
    865         }
    866
    867         /**
    868          * Check for a relationship with guaranteed boolean result.
    869          *
    870          * This helper safely checks permissions and returns false for any error
    871          * condition (network failures, authentication issues, malformed requests, etc.).
    872          * Use the standard client->check() method if you need detailed error information.
    873          *
    874          * Parameters can be omitted when using the context() helper, which provides
    875          * ambient values for client, store, and model.
    876          *
    877          * You can pass either a TupleKey object or individual user, relation, and object parameters:
    878          *
    879          * @param  ?TupleKeyInterface                      $tuple            Optional pre-built tuple key to check
    880          * @param  ?string                                 $user             Optional user identifier (required if $tuple not provided)
    881          * @param  ?string                                 $relation         Optional relation (required if $tuple not provided)
    882          * @param  ?string                                 $object           Optional object identifier (required if $tuple not provided)
    883          * @param  ?RelationshipConditionInterface         $condition        Not sent: a check takes no condition on the
    884          *                                                                   checked tuple, so put the values a condition
    885          *                                                                   needs in `$context`
    886          * @param  ?ClientInterface                        $client           The OpenFGA client (optional if in context)
    887          * @param  StoreInterface|string|null              $store            The store to use (optional if in context)
    888          * @param  AuthorizationModelInterface|string|null $model            The authorization model to use (optional if in context)
    889          * @param  ?bool                                   $trace            Whether to trace the check
    890          * @param  ?object                                 $context          Context to use for the check
    891          * @param  ?TupleKeysInterface                     $contextualTuples Contextual tuples to use for the check
    892          * @param  ?Consistency                            $consistency      Consistency level to use for the check
    893          * @return bool                                    True if explicitly allowed, false for denied or any error
    894          *
    895          * @example Using with a TupleKey object and explicit parameters
    896          * allowed($tuple, client: $client, store: $store, model: $model)
    897          * @example Using with individual parameters
    898          * allowed(user: 'user:anne', relation: 'viewer', object: 'document:budget', client: $client, store: $store, model: $model)
    899          * @example Using with context (no explicit client/store/model needed)
    900          * context(function() {
    901          *     return allowed(tuple: tuple('user:anne', 'viewer', 'document:budget'));
    902          * }, client: $client, store: $store, model: $model);
    903          * @example Using with all options
    904          * allowed(user: 'user:anne', relation: 'viewer', object: 'document:budget', trace: true, client: $client, store: $store, model: $model)
    905          *
    906          * @see https://openfga.dev/docs/getting-started/perform-check#02-calling-check-api Checking permissions
    907          */
    908         function allowed(
    909             ?TupleKeyInterface $tuple = null,
    910             ?string $user = null,
    911             ?string $relation = null,
    912             ?string $object = null,
    913             ?RelationshipConditionInterface $condition = null,
    914             ?ClientInterface $client = null,
    915             StoreInterface | string | null $store = null,
    916             AuthorizationModelInterface | string | null $model = null,
    917             ?bool $trace = null,
    918             ?object $context = null,
    919             ?TupleKeysInterface $contextualTuples = null,
    920             ?Consistency $consistency = null,
    921         ): bool {
    922             try {
    923                 // Fall back to context if parameters not provided
+   924    14x          $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+   925    14x          $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+   926    14x          $model ??= Context::getModel() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_MODEL_ID_EMPTY)]);
    927
    928                 // Determine the tuple to use
+   929    14x          if ($tuple instanceof TupleKeyInterface) {
+   930     7x              $tupleKey = $tuple;
    931                 } else {
    932                     // Build TupleKey from individual parameters
+   933     7x              if (null === $user || null === $relation || null === $object) {
+   934     2x                  throw new InvalidArgumentException('Either $tuple must be provided, or all of $user, $relation, and $object must be provided');
    935                     }
    936
+   937     5x              $tupleKey = new TupleKey($user, $relation, $object, $condition);
    938                 }
    939
    940                 /** @var Responses\CheckResponseInterface $response */
+   941    12x          $response = $client->check(
+   942    12x              store: $store,
+   943    12x              model: $model,
+   944    12x              tuple: $tupleKey,
+   945    12x              trace: $trace,
+   946    12x              context: $context,
+   947    12x              contextualTuples: $contextualTuples,
+   948    12x              consistency: $consistency,
+   949    12x          )->unwrap();
    950
+   951    10x          return $response->getAllowed() ?? false;
+   952     4x      } catch (Throwable) {
    953                 // Return false for any error (network, auth, validation, etc.)
+   954     4x          return false;
    955             }
    956         }
    957
    958         /**
    959          * Create an authorization model.
    960          *
    961          * Parameters can be omitted when using the context() helper, which provides
    962          * ambient values for client and store.
    963          *
    964          * @param AuthorizationModelInterface $model  The authorization model to create
    965          * @param ?ClientInterface            $client An OpenFGA client (optional if in context)
    966          * @param StoreInterface|string|null  $store  The store to use (optional if in context)
    967          *
    968          * @throws ClientException If required parameters are missing and not available in context
    969          * @throws Throwable       If the model creation fails
    970          *
    971          * @return string The authorization model ID
    972          *
    973          * @example Creating a model with explicit parameters
    974          * $modelId = model($authModel, $client, $store);
    975          * @example Using with context (no explicit client/store needed)
    976          * context(function() use ($authModel) {
    977          *     return model($authModel);
    978          * }, client: $client, store: $store);
    979          *
    980          * @see https://openfga.dev/docs/getting-started/configure-model#step-by-step Creating an authorization model
    981          */
    982         function model(AuthorizationModelInterface $model, ?ClientInterface $client = null, StoreInterface | string | null $store = null): string
    983         {
    984             // Fall back to context if parameters not provided
+   985     5x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+   986     5x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
    987
    988             /** @var Responses\CreateAuthorizationModelResponseInterface $response */
+   989     5x      $response = $client->createAuthorizationModel(
+   990     5x          store: $store,
+   991     5x          typeDefinitions: $model->getTypeDefinitions(),
+   992     5x          conditions: $model->getConditions(),
+   993     5x          schemaVersion: $model->getSchemaVersion(),
+   994     5x      )
+   995     5x          ->unwrap();
    996
+   997     4x      return $response->getModel();
    998         }
    999
   1000         /**
   1001          * Stream all objects a user has a specific relation to and collect them into an array.
   1002          *
   1003          * This helper provides a simplified way to use the streamedListObjects method,
   1004          * which efficiently retrieves all objects of a given type that a user has access to
   1005          * through a specific relationship. Unlike the regular listObjects method, this streams
   1006          * results without pagination limitations. A failed request or a stream that breaks
   1007          * part-way throws, so an empty array always means the user has access to nothing.
   1008          *
   1009          * Parameters can be omitted when using the context() helper, which provides
   1010          * ambient values for client, store, and model.
   1011          *
   1012          * @param string                                  $type             The object type to search for (for example, 'document', 'folder')
   1013          * @param string                                  $relation         The relation to check (for example, 'viewer', 'owner')
   1014          * @param string                                  $user             The user to check for (for example, 'user:anne')
   1015          * @param ?ClientInterface                        $client           The OpenFGA client (optional if in context)
   1016          * @param StoreInterface|string|null              $store            The store to query (optional if in context)
   1017          * @param AuthorizationModelInterface|string|null $model            The authorization model to use (optional if in context)
   1018          * @param ?object                                 $context          Optional context for condition evaluation
   1019          * @param ?TupleKeysInterface                     $contextualTuples Optional contextual tuples for the query
   1020          * @param ?Consistency                            $consistency      Optional consistency level for the query
   1021          *
   1022          * @throws ClientException If the client, store or model is missing and not available in context
   1023          * @throws Throwable       If the request fails or the stream reports an error part-way through
   1024          *
   1025          * @return array<string> Array of object IDs the user has the specified relation to
   1026          *
   1027          * @example Find all documents a user can view with explicit parameters
   1028          * $documents = objects('document', 'viewer', 'user:anne', $client, $store, $model);
   1029          * // Returns: ['document:budget', 'document:forecast', 'document:report']
   1030          * @example Find all folders a user owns with contextual tuples
   1031          * $ownedFolders = objects('folder', 'owner', 'user:bob', $client, $store, $model,
   1032          *     contextualTuples: tuples(
   1033          *         tuple('user:bob', 'owner', 'folder:temp')
   1034          *     )
   1035          * );
   1036          * @example Using with context (no explicit client/store/model needed)
   1037          * context(function() {
   1038          *     return objects('document', 'viewer', 'user:anne');
   1039          * }, client: $client, store: $store, model: $model);
   1040          *
   1041          * @see https://openfga.dev/docs/getting-started/perform-list-objects Listing objects
   1042          */
   1043         function objects(
   1044             string $type,
   1045             string $relation,
   1046             string $user,
   1047             ?ClientInterface $client = null,
   1048             StoreInterface | string | null $store = null,
   1049             AuthorizationModelInterface | string | null $model = null,
   1050             ?object $context = null,
   1051             ?TupleKeysInterface $contextualTuples = null,
   1052             ?Consistency $consistency = null,
   1053         ): array {
+  1054     3x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+  1055     2x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+  1056     2x      $model ??= Context::getModel() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_MODEL_ID_EMPTY)]);
   1057
   1058             /** @var Generator<int, Responses\StreamedListObjectsResponseInterface> $generator */
+  1059     2x      $generator = $client->streamedListObjects(
+  1060     2x          store: $store,
+  1061     2x          model: $model,
+  1062     2x          type: $type,
+  1063     2x          relation: $relation,
+  1064     2x          user: $user,
+  1065     2x          context: $context,
+  1066     2x          contextualTuples: $contextualTuples,
+  1067     2x          consistency: $consistency,
+  1068     2x      )->unwrap();
   1069
+  1070     1x      $objects = [];
   1071
+  1072     1x      foreach ($generator as $streamedResponse) {
+  1073     1x          $objects[] = $streamedResponse->getObject();
   1074             }
   1075
   1076             return $objects;
   1077         }
   1078
   1079         /**
   1080          * List all authorization models in a store with automatic pagination.
   1081          *
   1082          * This helper provides a simplified way to retrieve all authorization models from a store,
   1083          * automatically handling pagination to collect all available models. Unlike the regular
   1084          * listAuthorizationModels method, this continues fetching until all models are retrieved.
   1085          *
   1086          * Parameters can be omitted when using the context() helper, which provides
   1087          * ambient values for client and store.
   1088          *
   1089          * @param ?ClientInterface           $client The OpenFGA client (optional if in context)
   1090          * @param StoreInterface|string|null $store  The store to list models from (optional if in context)
   1091          *
   1092          * @throws ClientException  If required parameters are missing and not available in context
   1093          * @throws NetworkException If the server returns a continuation token it already returned
   1094          * @throws Throwable        If the operation fails
   1095          *
   1096          * @return array<AuthorizationModelInterface> Array of all authorization models in the store
   1097          *
   1098          * @example Get all authorization models in a store with explicit parameters
   1099          * $allModels = models($client, $storeId);
   1100          * foreach ($allModels as $model) {
   1101          *     echo "Model: {$model->getId()}\n";
   1102          * }
   1103          * @example Using with context (no explicit client/store needed)
   1104          * context(function() {
   1105          *     $allModels = models();
   1106          *     return end($allModels); // Get latest model
   1107          * }, client: $client, store: $store);
   1108          * @example Find the latest authorization model
   1109          * $allModels = models($client, $store);
   1110          * $latestModel = end($allModels); // Models are typically returned in chronological order
   1111          *
   1112          * @see https://openfga.dev/docs/getting-started/immutable-models#viewing-all-the-authorization-models Listing models
   1113          */
   1114         function models(
   1115             ?ClientInterface $client = null,
   1116             StoreInterface | string | null $store = null,
   1117         ): array {
   1118             // Fall back to context if parameters not provided
+  1119     6x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+  1120     6x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
   1121
+  1122     6x      $allModels = [];
+  1123     6x      $continuationToken = null;
+  1124     6x      $tokens = new ContinuationTokens;
   1125
+  1126     6x      while (true) {
   1127                 /** @var Responses\ListAuthorizationModelsResponseInterface $response */
+  1128     6x          $response = $client->listAuthorizationModels(
+  1129     6x              store: $store,
+  1130     6x              continuationToken: $continuationToken,
+  1131     6x          )->unwrap();
   1132
   1133                 // Add models from current page to collection
+  1134     6x          foreach ($response->getModels() as $model) {
+  1135     5x              $allModels[] = $model;
   1136                 }
   1137
+  1138     6x          $continuationToken = $response->getContinuationToken();
   1139
+  1140     6x          if (null === $continuationToken || '' === $continuationToken) {
+  1141     1x              break;
   1142                 }
   1143
+  1144     6x          if ($tokens->repeated($continuationToken)) {
+  1145     5x              throw ContinuationTokens::repeatedTokenException();
   1146                 }
   1147             }
   1148
+  1149     1x      return $allModels;
   1150         }
   1151
   1152         /**
   1153          * Perform batch authorization checks with simplified syntax.
   1154          *
   1155          * This helper provides a simplified way to perform multiple authorization checks
   1156          * in a single request using BatchCheckItem instances. It automatically handles
   1157          * BatchCheckItems collection creation, making batch checks more approachable.
   1158          *
   1159          * Parameters can be omitted when using the context() helper, which provides
   1160          * ambient values for client, store, and model.
   1161          *
   1162          * @param ?ClientInterface                        $client    The OpenFGA client (optional if in context)
   1163          * @param StoreInterface|string|null              $store     The store to check against (optional if in context)
   1164          * @param AuthorizationModelInterface|string|null $model     The authorization model to use (optional if in context)
   1165          * @param BatchCheckItemInterface                 ...$checks Variable number of BatchCheckItem instances; each item's
   1166          *                                                           tuple is sent without its condition, so put the values a
   1167          *                                                           condition needs in its context
   1168          *
   1169          * @throws ClientException          If required parameters are missing and not available in context
   1170          * @throws ClientThrowable          If batch item validation fails
   1171          * @throws InvalidArgumentException If check specification is invalid
   1172          * @throws ReflectionException      If schema reflection fails
   1173          * @throws Throwable                If the batch check operation fails
   1174          *
   1175          * @return array<string, bool> Map of correlation ID to allowed/denied result
   1176          *
   1177          * @example Simple batch check with explicit parameters
   1178          * $results = checks(
   1179          *     $client, $store, $model,
   1180          *     new BatchCheckItem(tuple('user:anne', 'viewer', 'document:budget'), 'anne-check'),
   1181          *     new BatchCheckItem(tuple('user:bob', 'editor', 'document:budget'), 'bob-check')
   1182          * );
   1183          * // Returns: ['anne-check' => true, 'bob-check' => false]
   1184          * @example Using with context (no explicit client/store/model needed)
   1185          * context(function() {
   1186          *     return checks(
   1187          *         null, null, null,
   1188          *         new BatchCheckItem(tuple('user:anne', 'viewer', 'document:budget'), 'anne-check'),
   1189          *         new BatchCheckItem(tuple('user:bob', 'editor', 'document:budget'), 'bob-check')
   1190          *     );
   1191          * }, client: $client, store: $store, model: $model);
   1192          *
   1193          * @see https://openfga.dev/docs/getting-started/perform-check#03-calling-batch-check-api Batch checking permissions
   1194          */
   1195         function checks(
   1196             ?ClientInterface $client = null,
   1197             StoreInterface | string | null $store = null,
   1198             AuthorizationModelInterface | string | null $model = null,
   1199             BatchCheckItemInterface ...$checks,
   1200         ): array {
   1201             // Fall back to context if parameters not provided
   1202             $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
   1203             $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
   1204             $model ??= Context::getModel() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_MODEL_ID_EMPTY)]);
   1205
   1206             $batchCheckItems = new Models\Collections\BatchCheckItems($checks);
   1207
   1208             /** @var Responses\BatchCheckResponseInterface $response */
   1209             $response = $client->batchCheck(
   1210                 store: $store,
   1211                 model: $model,
   1212                 checks: $batchCheckItems,
   1213             )->unwrap();
   1214
   1215             $results = [];
   1216
   1217             foreach ($response->getResult() as $correlationId => $batchCheckSingleResult) {
   1218                 $results[$correlationId] = $batchCheckSingleResult->getAllowed() ?? false;
   1219             }
   1220
   1221             return $results;
   1222         }
   1223
   1224         /**
   1225          * List all users who have a specific relationship with an object.
   1226          *
   1227          * This helper provides a simplified way to use the listUsers method, which finds
   1228          * all users (and optionally groups) that have a specific relationship with an object.
   1229          * It's the inverse of permission checking - instead of asking "can this user access
   1230          * this object?", it asks "which users can access this object?". Results are streamed
   1231          * automatically with pagination handled internally.
   1232          *
   1233          * Parameters can be omitted when using the context() helper, which provides
   1234          * ambient values for client, store, and model.
   1235          *
   1236          * @param string                                           $object           The object to check relationships for (for example, 'document:budget')
   1237          * @param string                                           $relation         The relationship to check (for example, 'viewer', 'editor', 'owner')
   1238          * @param UserTypeFilterInterface|UserTypeFiltersInterface $filters          Filters for user types to include
   1239          * @param ?ClientInterface                                 $client           The OpenFGA client (optional if in context)
   1240          * @param StoreInterface|string|null                       $store            The store to query (optional if in context)
   1241          * @param AuthorizationModelInterface|string|null          $model            The authorization model to use (optional if in context)
   1242          * @param ?object                                          $context          Optional additional context for evaluation
   1243          * @param ?TupleKeysInterface                              $contextualTuples Optional contextual tuples for the query
   1244          * @param ?Consistency                                     $consistency      Optional consistency level for the query
   1245          *
   1246          * @throws ClientException If the client, store or model is missing and not available in context
   1247          * @throws Throwable       If the request fails
   1248          *
   1249          * @return array<string> Array of user identifiers who have the specified relationship
   1250          *
   1251          * @example Find all users who can view a document with explicit parameters
   1252          * $viewers = users('document:budget', 'viewer', filter('user'), $client, $store, $model);
   1253          * // Returns: ['user:anne', 'user:bob', 'user:charlie']
   1254          * @example Find both users and groups with edit access
   1255          * $editors = users('document:budget', 'editor',
   1256          *     filters(filter('user'), filter('group')),
   1257          *     $client, $store, $model
   1258          * );
   1259          * // Returns: ['user:anne', 'group:engineering', 'user:david']
   1260          * @example Using with context (no explicit client/store/model needed)
   1261          * context(function() {
   1262          *     return users('document:budget', 'viewer', filter('user'));
   1263          * }, client: $client, store: $store, model: $model);
   1264          * @example Find users with contextual tuples
   1265          * $editors = users('document:technical-spec', 'editor', filter('user'),
   1266          *     $client, $store, $model,
   1267          *     contextualTuples: tuples(
   1268          *         tuple('user:anne', 'member', 'team:engineering')
   1269          *     )
   1270          * );
   1271          *
   1272          * @see https://openfga.dev/docs/getting-started/perform-list-users Listing users
   1273          */
   1274         function users(
   1275             string $object,
   1276             string $relation,
   1277             UserTypeFiltersInterface | UserTypeFilterInterface $filters,
   1278             ?ClientInterface $client = null,
   1279             StoreInterface | string | null $store = null,
   1280             AuthorizationModelInterface | string | null $model = null,
   1281             ?object $context = null,
   1282             ?TupleKeysInterface $contextualTuples = null,
   1283             ?Consistency $consistency = null,
   1284         ): array {
+  1285     8x      $client ??= Context::getClient() ?? throw new ClientException(ClientError::Configuration);
+  1286     7x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+  1287     7x      $model ??= Context::getModel() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_MODEL_ID_EMPTY)]);
   1288
+  1289     7x      if ($filters instanceof UserTypeFilterInterface) {
+  1290     1x          $filters = new UserTypeFilters([$filters]);
   1291             }
   1292
   1293             /** @var Responses\ListUsersResponseInterface $response */
+  1294     7x      $response = $client->listUsers(
+  1295     7x          store: $store,
+  1296     7x          model: $model,
+  1297     7x          object: $object,
+  1298     7x          relation: $relation,
+  1299     7x          userFilters: $filters,
+  1300     7x          context: $context,
+  1301     7x          contextualTuples: $contextualTuples,
+  1302     7x          consistency: $consistency,
+  1303     7x      )->unwrap();
   1304
+  1305     5x      $users = [];
   1306
+  1307     5x      foreach ($response->getUsers() as $user) {
+  1308     4x          $object = $user->getObject();
   1309
+  1310     4x          if (is_string($object)) {
+  1311     4x              $users[] = $object;
   1312                 } elseif ($object instanceof UserObjectInterface) {
   1313                     $users[] = (string) $object;
   1314                 }
   1315             }
   1316
+  1317     5x      return $users;
   1318         }
   1319
   1320         /**
   1321          * Helper for creating a UserTypeFilter for user type filtering.
   1322          *
   1323          * This helper provides a convenient way to create UserTypeFilter instances without
   1324          * needing to write the full class name. UserTypeFilter is used to specify which
   1325          * types of users should be included in authorization queries like listUsers.
   1326          *
   1327          * @param string      $type     The user type to filter by (for example, 'user', 'group', 'organization')
   1328          * @param string|null $relation Optional relation to filter by (for example, 'member', 'admin', 'owner')
   1329          *
   1330          * @throws InvalidArgumentException If filter parameters are invalid
   1331          * @throws ReflectionException      If exception location capture fails
   1332          *
   1333          * @return UserTypeFilterInterface The created user type filter
   1334          *
   1335          * @example Filter for direct users only
   1336          * $userFilter = filter('user');
   1337          * @example Filter for group members
   1338          * $groupMemberFilter = filter('group', 'member');
   1339          * @example Filter for organization admins
   1340          * $orgAdminFilter = filter('organization', 'admin');
   1341          * @example Using with users() helper
   1342          * $viewers = users($client, $store, $model, 'document:budget', 'viewer', filter('user'));
   1343          *
   1344          * @see https://openfga.dev/docs/getting-started/perform-list-users Listing users
   1345          */
   1346         function filter(string $type, ?string $relation = null): UserTypeFilterInterface
   1347         {
+  1348    12x      return new UserTypeFilter($type, $relation);
   1349         }
   1350
   1351         /**
   1352          * Helper for creating UserTypeFilters collection from multiple UserTypeFilter instances.
   1353          *
   1354          * This helper provides a convenient way to create UserTypeFilters collections for
   1355          * authorization queries. It accepts a variable number of UserTypeFilter instances
   1356          * and creates a properly typed collection that can be used with listUsers operations.
   1357          *
   1358          * @param UserTypeFilterInterface ...$filters Variable number of UserTypeFilter instances
   1359          *
   1360          * @throws InvalidArgumentException If filter validation fails
   1361          * @throws ReflectionException      If exception location capture fails
   1362          * @throws ClientThrowable          If collection creation fails
   1363          *
   1364          * @return UserTypeFiltersInterface The created collection of user type filters
   1365          *
   1366          * @example Simple user filter
   1367          * $userFilters = filters(filter('user'));
   1368          * @example Multiple user types
   1369          * $mixedFilters = filters(
   1370          *     filter('user'),
   1371          *     filter('group'),
   1372          *     filter('organization', 'admin')
   1373          * );
   1374          * @example Using with users() helper
   1375          * $editors = users($client, $store, $model, 'document:budget', 'editor',
   1376          *     filters(
   1377          *         filter('user'),
   1378          *         filter('group', 'member')
   1379          *     )
   1380          * );
   1381          * @example Complex authorization queries
   1382          * $contributors = users($client, $store, $model, 'project:website', 'contributor',
   1383          *     filters(
   1384          *         filter('user'),
   1385          *         filter('service_account'),
   1386          *         filter('team', 'member'),
   1387          *         filter('organization', 'developer')
   1388          *     )
   1389          * );
   1390          *
   1391          * @see https://openfga.dev/docs/getting-started/perform-list-users Listing users
   1392          */
   1393         function filters(UserTypeFilterInterface ...$filters): UserTypeFiltersInterface
   1394         {
+  1395     6x      return new UserTypeFilters($filters);
   1396         }
   1397
   1398         // ==============================================================================
   1399         // Language Helpers
   1400         // ==============================================================================
   1401
   1402         /**
   1403          * Helper for quickly obtaining a Language enum instance without extra boilerplate.
   1404          *
   1405          * This helper provides a convenient way to get Language enum instances either
   1406          * by locale code (string) or by returning the default language. It eliminates
   1407          * the need to write `Language::fromLocale()` or `Language::default()` in most cases.
   1408          *
   1409          * @param  string|null $locale Optional locale code (for example, 'en', 'de', 'pt_BR')
   1410          * @return Language    The matching Language enum or default if locale not provided/found
   1411          *
   1412          * @example Getting default language
   1413          * $defaultLang = lang(); // Returns Language::English
   1414          * @example Getting language by locale
   1415          * $portuguese = lang('pt_BR'); // Returns Language::PortugueseBrazilian
   1416          * $german = lang('de'); // Returns Language::German
   1417          * @example Using in client configuration
   1418          * $client = new Client($url, language: lang('de'));
   1419          */
   1420         function lang(?string $locale = null): Language
   1421         {
+  1422    11x      if (null === $locale) {
+  1423     4x          return Language::default();
   1424             }
   1425
+  1426     9x      return Language::fromLocale($locale) ?? Language::default();
   1427         }
   1428
   1429         /**
   1430          * Helper for translating messages without needing to call Translator::trans() directly.
   1431          *
   1432          * This helper provides a convenient shortcut for translating Messages enum values
   1433          * using the Translator class. It eliminates the need to write the full
   1434          * `Translator::trans()` static method call and provides a more fluent API.
   1435          *
   1436          * @param Messages             $message    The message enum case to translate
   1437          * @param array<string, mixed> $parameters Parameters to substitute in the message
   1438          * @param Language|null        $language   Optional language override for translation
   1439          *
   1440          * @throws InvalidArgumentException If message translation parameters are invalid
   1441          *
   1442          * @return string The translated message
   1443          *
   1444          * @example Basic translation
   1445          * $message = trans(Messages::NO_LAST_REQUEST_FOUND);
   1446          * @example Translation with parameters
   1447          * $message = trans(Messages::NETWORK_ERROR, ['message' => 'Connection timeout']);
   1448          * @example Translation with specific language
   1449          * $message = trans(Messages::AUTH_USER_MESSAGE_TOKEN_EXPIRED, [], Language::German);
   1450          * @example Using in service error handling
   1451          * throw new ClientException(trans(Messages::MODEL_NO_MODELS_IN_STORE, ['store_id' => $storeId]));
   1452          */
   1453         function trans(Messages $message, array $parameters = [], ?Language $language = null): string
   1454         {
+  1455    56x      return Translator::trans($message, $parameters, $language);
   1456         }
   1457
   1458         // ==============================================================================
   1459         // Context Helpers
   1460         // ==============================================================================
   1461
   1462         /**
   1463          * Execute a callable within an ambient context.
   1464          *
   1465          * This helper provides a convenient way to set client, store, and model values
   1466          * that can be used implicitly by other helper functions within the callable.
   1467          * Contexts support inheritance - child contexts automatically inherit values
   1468          * from their parent context unless explicitly overridden.
   1469          *
   1470          * @param callable                                $fn     The callable to execute within the context
   1471          * @param ?ClientInterface                        $client Optional client for the context
   1472          * @param StoreInterface|string|null              $store  Optional store for the context
   1473          * @param AuthorizationModelInterface|string|null $model  Optional model for the context
   1474          *
   1475          * @throws Throwable Re-throws any exception from the callable
   1476          *
   1477          * @return mixed The result of the callable execution
   1478          *
   1479          * @example Basic usage with all parameters
   1480          * $result = context(function() {
   1481          *     // All helper functions can now omit client/store/model parameters
   1482          *     $allowed = allowed(tuple: tuple('user:anne', 'viewer', 'doc:1'));
   1483          *     $users = users('doc:1', 'viewer', filter('user'));
   1484          *     write(tuple('user:bob', 'editor', 'doc:1'));
   1485          *     return $allowed;
   1486          * }, client: $client, store: $store, model: $model);
   1487          * @example Nested contexts with inheritance
   1488          * context(function() {
   1489          *     // Uses outer context's client and store
   1490          *     $users1 = users('doc:1', 'viewer', filter('user')); // Uses model1
   1491          *
   1492          *     context(function() {
   1493          *         // Inherits client/store, but uses different model
   1494          *         $users2 = users('doc:2', 'editor', filter('user')); // Uses model2
   1495          *     }, model: $model2);
   1496          *
   1497          * }, client: $client, store: $store, model: $model1);
   1498          * @example Partial context override
   1499          * context(function() {
   1500          *     // Set base client and store
   1501          *     context(function() {
   1502          *         // Override just the store for this operation
   1503          *         $allowed = allowed(tuple: tuple('user:anne', 'admin', 'store:settings'));
   1504          *     }, store: $adminStore);
   1505          * }, client: $client, store: $userStore, model: $model);
   1506          */
   1507         /**
   1508          * @param callable(): mixed $fn
   1509          *
   1510          * @throws Throwable
   1511          */
   1512         function context(
   1513             callable $fn,
   1514             ?ClientInterface $client = null,
   1515             StoreInterface | string | null $store = null,
   1516             AuthorizationModelInterface | string | null $model = null,
   1517         ): mixed {
   1518             return Context::with(
   1519                 fn: $fn,
   1520                 client: $client,
   1521                 store: $store,
   1522                 model: $model,
   1523             );
   1524         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
