[evansims/openfga-php](../../README.md) / [src](README.md) / `Helpers.php`

# `src/Helpers.php`

**100.0%** of lines covered: 302 of 302.

[View on GitHub](https://github.com/evansims/openfga-php/blob/8352251b8c127e6a5a3ce16f39105a971ec8e7e1/src/Helpers.php) at `8352251`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-23 | no change | 100.0% | [#199 feat: item limits on listings; escape server text; correct examples](https://github.com/evansims/openfga-php/pull/199) |
| 2026-12-22 | no change | 100.0% | [#192 fix: harden the SDK against hostile servers and credential exposure](https://github.com/evansims/openfga-php/pull/192) |
| 2026-12-17 | no change | 100.0% | [#167 fix: correct nine SDK bugs found by the docs pass](https://github.com/evansims/openfga-php/pull/167) |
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
      7         use const JSON_THROW_ON_ERROR;
      8
      9         use Closure;
     10         use DateTimeImmutable;
     11         use Generator;
     12         use InvalidArgumentException;
     13         use JsonException;
     14         use OpenFGA\Context\{ClientResolver, Context};
     15         use OpenFGA\Exceptions\{ClientError, ClientException, ClientThrowable, NetworkException};
     16         use OpenFGA\Models\{
     17             AuthorizationModelInterface,
     18             BatchCheckItem,
     19             BatchCheckItemInterface,
     20             RelationshipConditionInterface,
     21             StoreInterface,
     22             TupleChangeInterface,
     23             TupleKey,
     24             TupleKeyInterface,
     25             UserObjectInterface,
     26             UserTypeFilter,
     27             UserTypeFilterInterface,
     28         };
     29         use OpenFGA\Models\Collections\{TupleKeys, TupleKeysInterface, UserTypeFilters, UserTypeFiltersInterface};
     30         use OpenFGA\Models\Enums\{Consistency, OnDuplicateWrites, OnMissingDeletes};
     31         use OpenFGA\Network\ContinuationTokens;
     32         use OpenFGA\Responses\{WriteTuplesResponse, WriteTuplesResponseInterface};
     33         use OpenFGA\Results\{Failure, FailureInterface, ResultInterface, Success, SuccessInterface};
     34         use OpenFGA\{Translation\Translator};
     35         use ReflectionException;
     36         use Throwable;
     37
     38         use function array_slice;
     39         use function count;
     40         use function is_string;
     41         use function max;
     42         use function min;
     43
     44         // ==============================================================================
     45         // Models Helpers
     46         // ==============================================================================
     47
     48         /**
     49          * Helper for creating a TupleKey representing a relationship between a user and object.
     50          *
     51          * TupleKeys are fundamental to OpenFGA, representing specific relationships between
     52          * users and objects. This helper provides a convenient way to create these relationships
     53          * with optional conditional logic.
     54          *
     55          * To make the relationship conditional, pass a `RelationshipCondition` naming a condition of the
     56          * authorization model, with any context to store with the tuple:
     57          * `tuple('user:anne', 'viewer', 'document:1', new RelationshipCondition('in_region', ['allowed' => ['us']]))`.
     58          *
     59          * @param string                              $user      The user identifier (for example, 'user:alice',
     60          *                                                       'team:administrator')
     61          * @param string                              $relation  The relationship type (for example, 'viewer', 'owner',
     62          *                                                       'member')
     63          * @param string                              $object    The object identifier (for example, 'document:1',
     64          *                                                       'folder:shared')
     65          * @param RelationshipConditionInterface|null $condition Optional condition the relationship is written with,
     66          *                                                       for example `new RelationshipCondition('in_region')`
     67          *
     68          * @throws ClientException          If the user or object identifier format is invalid
     69          * @throws InvalidArgumentException If translation parameters are invalid
     70          * @throws ReflectionException      If exception location capture fails
     71          *
     72          * @return TupleKeyInterface The created tuple key
     73          *
     74          * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
     75          */
     76         function tuple(
     77             string $user,
     78             string $relation,
     79             string $object,
     80             ?RelationshipConditionInterface $condition = null,
     81         ): TupleKeyInterface {
+    82   239x      return new TupleKey($user, $relation, $object, $condition);
     83         }
     84
     85         /**
     86          * Helper for creating a TupleKeys collection from multiple TupleKey objects.
     87          *
     88          * This helper simplifies the creation of TupleKeys collections for batch operations
     89          * like writing multiple relationships or providing contextual tuples for authorization
     90          * checks.
     91          *
     92          * @param TupleKey ...$tuples Variable number of TupleKey objects to include in the collection
     93          *
     94          * @throws InvalidArgumentException If tuple validation fails
     95          * @throws ReflectionException      If exception location capture fails
     96          * @throws ClientThrowable          If collection creation fails
     97          *
     98          * @return TupleKeysInterface The created collection of tuple keys
     99          *
    100          * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
    101          */
    102         function tuples(TupleKey ...$tuples): TupleKeysInterface
    103         {
+   104   117x      return new TupleKeys($tuples);
    105         }
    106
    107         /**
    108          * Helper for creating a BatchCheckItem for batch authorization checks.
    109          *
    110          * This helper simplifies the creation of BatchCheckItem instances for use with
    111          * the batchCheck API endpoint. It provides a convenient way to create individual
    112          * check items with optional context and contextual tuples. When no correlation ID
    113          * is provided, one is generated from the whole check (the tuple key, contextual
    114          * tuples, and context), so identical checks share an ID.
    115          *
    116          * You can pass either a TupleKey object or individual user, relation, and object parameters:
    117          *
    118          * @param ?string                         $correlation      Optional unique identifier for this check (max 36 chars,
    119          *                                                          alphanumeric + hyphens)
    120          * @param ?TupleKeyInterface              $tuple            Optional pre-built tuple key to check
    121          * @param ?string                         $user             Optional user identifier (required if $tuple not provided)
    122          * @param ?string                         $relation         Optional relation (required if $tuple not provided)
    123          * @param ?string                         $object           Optional object identifier (required if $tuple not provided)
    124          * @param ?RelationshipConditionInterface $condition        Not sent: a check takes no condition on the checked
    125          *                                                          tuple, so put the values a condition needs in `$context`
    126          * @param ?TupleKeysInterface             $contextualTuples Optional contextual tuples for this check
    127          * @param ?object                         $context          Optional context object for this check
    128          *
    129          * @throws ClientThrowable          If the correlation ID is invalid
    130          * @throws InvalidArgumentException If neither tuple nor user/relation/object parameters are provided
    131          * @throws JsonException            If the context cannot be encoded as JSON
    132          * @throws ReflectionException      If exception location capture fails
    133          *
    134          * @return BatchCheckItemInterface The created batch check item
    135          *
    136          * @example Using with a TupleKey object
    137          * check('correlation-id', $tuple, contextualTuples: $contextualTuples, context: $context)
    138          * @example Using with individual parameters
    139          * check('correlation-id', user: 'user:anne', relation: 'viewer', object: 'document:budget')
    140          * @example Using with auto-generated correlation
    141          * check(user: 'user:anne', relation: 'viewer', object: 'document:budget')
    142          *
    143          * @see https://openfga.dev/docs/getting-started/perform-check#02-calling-check-api Checking permissions
    144          */
    145         function check(
    146             ?string $correlation = null,
    147             ?TupleKeyInterface $tuple = null,
    148             ?string $user = null,
    149             ?string $relation = null,
    150             ?string $object = null,
    151             ?RelationshipConditionInterface $condition = null,
    152             ?TupleKeysInterface $contextualTuples = null,
    153             ?object $context = null,
    154         ): BatchCheckItemInterface {
    155             // Determine the tuple to use
+   156    23x      if ($tuple instanceof TupleKeyInterface) {
+   157    11x          $tupleKey = $tuple;
    158             } else {
    159                 // Build TupleKey from individual parameters
+   160    12x          if (null === $user || null === $relation || null === $object) {
+   161     1x              throw new InvalidArgumentException('Either $tuple must be provided, or all of $user, $relation, and $object must be provided');
    162                 }
    163
+   164    11x          $tupleKey = new TupleKey($user, $relation, $object, $condition);
    165             }
    166
    167             // Auto-generate correlation ID if not provided
+   168    22x      if (null === $correlation) {
+   169    11x          $basis = $tupleKey->getUser() . ':' . $tupleKey->getRelation() . ':' . $tupleKey->getObject();
    170
+   171    11x          if (null !== $contextualTuples || null !== $context) {
+   172     4x              $basis .= ':' . json_encode(
+   173     4x                  ['contextual_tuples' => $contextualTuples?->jsonSerialize(), 'context' => $context],
+   174     4x                  JSON_THROW_ON_ERROR,
+   175     4x              );
    176                 }
    177
+   178    11x          $correlation = substr(hash('sha256', $basis), 0, 36);
    179             }
    180
+   181    22x      return new BatchCheckItem($tupleKey, $correlation, $contextualTuples, $context);
    182         }
    183
    184         /**
    185          * Helper for performing batch tuple write operations using a client.
    186          *
    187          * This helper provides a convenient way to perform large-scale tuple operations
    188          * that automatically handle chunking and provide detailed results about the
    189          * success or failure of each chunk. It's designed to work with the non-transaction
    190          * mode similar to the OpenFGA Go SDK.
    191          *
    192          * A chunk is sent again only when the server answers 409, 429, or 5xx, up to
    193          * `maxRetries` times (at most 10). The first retry waits `retryDelaySeconds`
    194          * and each later one twice as long, unless the answer carries a readable
    195          * `Retry-After`, whose wait replaces it. No wait is longer than 30 seconds. A
    196          * chunk is never sent again after a connection failure, because the server may
    197          * already have applied it.
    198          *
    199          * `maxParallelRequests` sends up to that many chunks at once only when the
    200          * PSR-18 client also implements HTTPlug's `HttpAsyncClient`, such as Guzzle 7
    201          * with `php-http/guzzle7-adapter`, or Symfony's `HttplugClient` with
    202          * `guzzlehttp/promises`. With any other client, chunks are sent one after
    203          * another. Results are reported in chunk order either way.
    204          *
    205          * Parameters can be omitted when using the context() helper, which provides
    206          * ambient values for client, store, and model.
    207          * Without a model here or in the context, the server uses the store's latest model.
    208          *
    209          * @param ?ClientInterface                        $client              The OpenFGA client (optional if in context)
    210          * @param StoreInterface|string|null              $store               The store to operate on (optional if in context)
    211          * @param AuthorizationModelInterface|string|null $model               The authorization model to use (optional; null
    212          *                                                                     for the store's latest model)
    213          * @param TupleKeysInterface|null                 $writes              Collection of tuples to write
    214          * @param TupleKeysInterface|null                 $deletes             Collection of tuples to delete, identified by
    215          *                                                                     user, relation and object; a condition on them
    216          *                                                                     is not sent
    217          * @param int                                     $maxParallelRequests Chunks sent at once when the HTTP client can send
    218          *                                                                     asynchronously, 1 to 20 (default: 1)
    219          * @param int                                     $maxTuplesPerChunk   Maximum tuples per chunk, 1 to 100 (default: 100)
    220          * @param int                                     $maxRetries          Chunk retries, 0 to 10 (default: 0)
    221          * @param float                                   $retryDelaySeconds   Retry wait in seconds, up to 30 (default: 1.0)
    222          * @param bool                                    $stopOnFirstError    Stop processing remaining chunks on first error (default: false)
    223          * @param OnDuplicateWrites|null                  $onDuplicateWrites   How the server treats a write of a tuple
    224          *                                                                     already stored; null or Error fails, Ignore
    225          *                                                                     skips it only when its condition matches
    226          * @param OnMissingDeletes|null                   $onMissingDeletes    How the server treats a delete of a tuple that
    227          *                                                                     does not exist; null or Error fails, Ignore
    228          *                                                                     skips it
    229          *
    230          * @throws ClientException If the client or store is missing and not available in context
    231          * @throws Throwable       If the batch operation fails completely
    232          *
    233          * @return WriteTuplesResponseInterface The result of the batch operation
    234          *
    235          * @example Processing a large batch of tuple operations with explicit parameters
    236          * $writeTuples = tuples(
    237          *     tuple('user:anne', 'viewer', 'document:1'),
    238          *     tuple('user:bob', 'viewer', 'document:2'),
    239          *     // ... hundreds more tuples
    240          * );
    241          *
    242          * $result = writes($client, $store, $model, writes: $writeTuples);
    243          * echo "Success rate: " . ($result->getSuccessRate() * 100) . "%\n";
    244          * @example Using with context (no explicit client/store/model needed)
    245          * context(function() {
    246          *     $writeTuples = tuples(
    247          *         tuple('user:anne', 'viewer', 'document:1'),
    248          *         tuple('user:bob', 'viewer', 'document:2')
    249          *     );
    250          *     return writes(writes: $writeTuples);
    251          * }, client: $client, store: $store, model: $model);
    252          *
    253          * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
    254          */
    255         function writes(
    256             ?ClientInterface $client = null,
    257             StoreInterface | string | null $store = null,
    258             AuthorizationModelInterface | string | null $model = null,
    259             ?TupleKeysInterface $writes = null,
    260             ?TupleKeysInterface $deletes = null,
    261             int $maxParallelRequests = 1,
    262             int $maxTuplesPerChunk = 100,
    263             int $maxRetries = 0,
    264             float $retryDelaySeconds = 1.0,
    265             bool $stopOnFirstError = false,
    266             ?OnDuplicateWrites $onDuplicateWrites = null,
    267             ?OnMissingDeletes $onMissingDeletes = null,
    268         ): WriteTuplesResponseInterface {
    269             // Fall back to context if parameters not provided
+   270     5x      $client = ClientResolver::resolve($client);
+   271     4x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+   272     4x      $model ??= Context::getModel();
    273
    274             /** @var WriteTuplesResponse */
+   275     4x      return $client->writeTuples(
+   276     4x          store: $store,
+   277     4x          model: $model,
+   278     4x          writes: $writes,
+   279     4x          deletes: $deletes,
+   280     4x          transactional: false,
+   281     4x          maxParallelRequests: $maxParallelRequests,
+   282     4x          maxTuplesPerChunk: $maxTuplesPerChunk,
+   283     4x          maxRetries: $maxRetries,
+   284     4x          retryDelaySeconds: $retryDelaySeconds,
+   285     4x          stopOnFirstError: $stopOnFirstError,
+   286     4x          onDuplicateWrites: $onDuplicateWrites,
+   287     4x          onMissingDeletes: $onMissingDeletes,
+   288     4x      )->unwrap();
    289         }
    290
    291         /**
    292          * Create a store and return its ID.
    293          *
    294          * Convenience helper for creating a new OpenFGA store. Stores provide data isolation
    295          * and are the top-level container for authorization models and relationship tuples.
    296          *
    297          * Parameters can be omitted when using the context() helper, which provides
    298          * ambient values for client.
    299          *
    300          * @param string           $name   The name of the store to create
    301          * @param ?ClientInterface $client An OpenFGA client instance (optional if in context)
    302          *
    303          * @throws ClientException If required parameters are missing and not available in context
    304          * @throws Throwable       If the store creation fails
    305          *
    306          * @return string The unique ID of the created store
    307          *
    308          * @example Creating a store with explicit client
    309          * $storeId = store('my-app-store', $client);
    310          * @example Using with context (no explicit client needed)
    311          * context(function() {
    312          *     return store('my-app-store');
    313          * }, client: $client);
    314          *
    315          * @see https://openfga.dev/docs/getting-started/create-store Creating and managing stores
    316          */
    317         function store(string $name, ?ClientInterface $client = null): string
    318         {
    319             // Fall back to context if parameters not provided
+   320     4x      $client = ClientResolver::resolve($client);
    321
    322             /** @var StoreInterface $response */
+   323     3x      $response = $client->createStore(name: $name)
+   324     3x          ->unwrap();
    325
+   326     2x      return $response->getId();
    327         }
    328
    329         /**
    330          * Define an authorization model using the OpenFGA DSL.
    331          *
    332          * Parameters can be omitted when using the context() helper, which provides
    333          * ambient values for client.
    334          *
    335          * DSL over 262,144 bytes, or with more than 100 nested parentheses on a line, is rejected.
    336          *
    337          * @param string           $dsl    The authorization model DSL
    338          * @param ?ClientInterface $client An OpenFGA client (optional if in context)
    339          *
    340          * @throws ClientException If required parameters are missing and not available in context
    341          * @throws Throwable       If the authorization model creation fails
    342          *
    343          * @return AuthorizationModelInterface The authorization model
    344          *
    345          * @example Creating DSL model with explicit client
    346          * $model = dsl($dslString, $client);
    347          * @example Using with context (no explicit client needed)
    348          * context(function() use ($dslString) {
    349          *     return dsl($dslString);
    350          * }, client: $client);
    351          *
    352          * @see https://openfga.dev/docs/configuration-language
    353          */
    354         function dsl(string $dsl, ?ClientInterface $client = null): AuthorizationModelInterface
    355         {
    356             // Fall back to context if parameters not provided
+   357     6x      $client = ClientResolver::resolve($client);
    358
    359             /** @var AuthorizationModelInterface */
+   360     5x      return $client->dsl($dsl)
+   361     5x          ->unwrap();
    362         }
    363
    364         // ==============================================================================
    365         // Results Helpers
    366         // ==============================================================================
    367
    368         /**
    369          * Helper for executing a Closure safely or unwrapping a Result.
    370          *
    371          * This helper provides a unified way to work with both closures and Result objects,
    372          * implementing the Result pattern used throughout the OpenFGA SDK. When passed a
    373          * closure, it safely executes it and wraps the result. When passed a Result, it
    374          * unwraps successful values or throws failures.
    375          *
    376          * @param Closure(): mixed|ResultInterface $context The closure to execute or Result to unwrap
    377          *
    378          * @throws Throwable if a `Failure` ResultInterface is passed and needs to be unwrapped
    379          *
    380          * @return mixed The result value or wrapped Result
    381          */
    382         function result(ResultInterface | Closure $context): mixed
    383         {
+   384     9x      if ($context instanceof Closure) {
    385                 try {
    386                     /** @var mixed $out */
+   387     7x              $out = $context();
    388
+   389     5x              return $out instanceof ResultInterface ? $out : new Success($out);
+   390     2x          } catch (Throwable $t) {
+   391     2x              return new Failure($t);
    392                 }
    393             }
    394
+   395     2x      if ($context->failed()) {
+   396     1x          throw $context->err();
    397             }
    398
+   399     1x      return $context->val();
    400         }
    401
    402         /**
    403          * Helper for unwrapping a `Success` or returning a default value.
    404          *
    405          * @param ResultInterface             $result
    406          * @param callable(mixed): mixed|null $fn
    407          *
    408          * @throws Throwable If result is a failure and no fallback is provided
    409          */
    410         function unwrap(ResultInterface $result, ?callable $fn = null): mixed
    411         {
+   412     6x      return $result->unwrap($fn);
    413         }
    414
    415         /**
    416          * Helper for executing a callback on a `Success`.
    417          *
    418          * @param ResultInterface            $result
    419          * @param callable(mixed): void|null $fn
    420          *
    421          * @throws Throwable Any exception thrown by the callback or result access
    422          */
    423         function success(ResultInterface $result, ?callable $fn = null): bool
    424         {
+   425     7x      if ($result->succeeded()) {
+   426     5x          if (null !== $fn) {
+   427     2x              $fn($result->val());
    428                 }
    429
+   430     5x          return true;
    431             }
    432
+   433     3x      return false;
    434         }
    435
    436         /**
    437          * Helper for executing a callback on a `Failure`.
    438          *
    439          * @param ResultInterface                $result
    440          * @param callable(Throwable): void|null $fn
    441          *
    442          * @throws Throwable Any exception thrown by the callback or result access
    443          */
    444         function failure(ResultInterface $result, ?callable $fn = null): bool
    445         {
+   446     6x      if ($result->failed()) {
+   447     3x          if (null !== $fn) {
+   448     1x              $fn($result->err());
    449                 }
    450
+   451     3x          return true;
    452             }
    453
+   454     4x      return false;
    455         }
    456
    457         /**
    458          * Helper for creating a `Success`.
    459          *
    460          * @param mixed $value
    461          */
    462         function ok(mixed $value): SuccessInterface
    463         {
+   464     4x      return new Success($value);
    465         }
    466
    467         /**
    468          * Helper for creating a `Failure`.
    469          *
    470          * @param Throwable $error
    471          */
    472         function err(Throwable $error): FailureInterface
    473         {
+   474     2x      return new Failure($error);
    475         }
    476
    477         // ==============================================================================
    478         // Requests Helpers
    479         // ==============================================================================
    480
    481         /**
    482          * Write relationship tuples in the simplest way possible.
    483          *
    484          * This helper provides the most straightforward way to write tuples to OpenFGA.
    485          * By default, it uses transactional mode (all-or-nothing). For bulk operations
    486          * with partial success handling, use the `writes()` helper instead.
    487          *
    488          * Parameters can be omitted when using the context() helper, which provides
    489          * ambient values for client, store, and model.
    490          * Without a model here or in the context, the server uses the store's latest model.
    491          *
    492          * @param TupleKeyInterface|TupleKeysInterface    $tuples            The tuple(s) to write
    493          * @param ?ClientInterface                        $client            The OpenFGA client (optional if in context)
    494          * @param StoreInterface|string|null              $store             The store to write to (optional if in context)
    495          * @param AuthorizationModelInterface|string|null $model             The authorization model to use (optional; null
    496          *                                                                   for the store's latest model)
    497          * @param bool                                    $transactional     Whether to use transactional mode (default: true)
    498          * @param OnDuplicateWrites|null                  $onDuplicateWrites How the server treats a tuple already stored;
    499          *                                                                   null or Error fails, Ignore skips it only when
    500          *                                                                   its condition matches
    501          *
    502          * @throws ClientException If the client or store is missing and not available in context
    503          * @throws Throwable       If the write operation fails, including any failed chunk of a non-transactional write
    504          *
    505          * @example Writing a single tuple with explicit parameters
    506          * write(tuple('user:anne', 'reader', 'document:budget'), $client, $store, $model);
    507          * @example Writing multiple tuples transactionally
    508          * write(tuples(
    509          *     tuple('user:anne', 'reader', 'document:budget'),
    510          *     tuple('user:anne', 'reader', 'document:forecast')
    511          * ), $client, $store, $model);
    512          * @example Using with context (no explicit client/store/model needed)
    513          * context(function() {
    514          *     write(tuple('user:bob', 'editor', 'document:proposal'));
    515          * }, client: $client, store: $store, model: $model);
    516          * @example Simple non-transactional write for resilience
    517          * write($tuples, $client, $store, $model, transactional: false);
    518          * @example Granting access again without failing when it is already stored with the same condition
    519          * write(tuple('user:anne', 'reader', 'document:budget'), onDuplicateWrites: OnDuplicateWrites::IGNORE);
    520          *
    521          * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
    522          */
    523         function write(
    524             TupleKeyInterface | TupleKeysInterface $tuples,
    525             ?ClientInterface $client = null,
    526             StoreInterface | string | null $store = null,
    527             AuthorizationModelInterface | string | null $model = null,
    528             bool $transactional = true,
    529             ?OnDuplicateWrites $onDuplicateWrites = null,
    530         ): void {
    531             // Fall back to context if parameters not provided
+   532    21x      $client = ClientResolver::resolve($client);
+   533    20x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+   534    20x      $model ??= Context::getModel();
    535
+   536    20x      if ($tuples instanceof TupleKeyInterface) {
+   537    14x          $tuples = new TupleKeys([$tuples]);
    538             }
    539
+   540    20x      $client->writeTuples(
+   541    20x          store: $store,
+   542    20x          model: $model,
+   543    20x          writes: $tuples,
+   544    20x          transactional: $transactional,
+   545    20x          onDuplicateWrites: $onDuplicateWrites,
+   546    20x      )->success(static function (mixed $response): void {
+   547    15x          if ($response instanceof WriteTuplesResponseInterface) {
+   548    15x              $response->throwOnFailure();
    549                 }
+   550    20x      })->unwrap();
    551         }
    552
    553         /**
    554          * Grant permissions between users and objects.
    555          *
    556          * This helper provides a more intuitive way to grant permissions by adding
    557          * relationship tuples to OpenFGA. It's functionally equivalent to `write()`
    558          * but uses clearer terminology for permission management scenarios.
    559          *
    560          * By default, it uses transactional mode (all-or-nothing). For bulk operations
    561          * with partial success handling, use the `writes()` helper instead.
    562          *
    563          * Parameters can be omitted when using the context() helper, which provides
    564          * ambient values for client, store, and model.
    565          * Without a model here or in the context, the server uses the store's latest model.
    566          *
    567          * @param TupleKeyInterface|TupleKeysInterface    $tuples            The permission(s) to grant
    568          * @param ?ClientInterface                        $client            The OpenFGA client (optional if in context)
    569          * @param StoreInterface|string|null              $store             The store to grant permissions in (optional if in context)
    570          * @param AuthorizationModelInterface|string|null $model             The authorization model to use (optional; null
    571          *                                                                   for the store's latest model)
    572          * @param bool                                    $transactional     Whether to use transactional mode (default: true)
    573          * @param OnDuplicateWrites|null                  $onDuplicateWrites How the server treats a permission already
    574          *                                                                   stored; null or Error fails, Ignore skips it
    575          *                                                                   only when its condition matches
    576          *
    577          * @throws ClientException If the client or store is missing and not available in context
    578          * @throws Throwable       If the grant operation fails
    579          *
    580          * @example Granting a single permission with explicit parameters
    581          * grant(tuple('user:anne', 'viewer', 'document:budget'), $client, $store, $model);
    582          * @example Granting multiple permissions transactionally
    583          * grant(tuples(
    584          *     tuple('user:anne', 'viewer', 'document:budget'),
    585          *     tuple('user:anne', 'editor', 'document:forecast')
    586          * ), $client, $store, $model);
    587          * @example Using with context (no explicit client/store/model needed)
    588          * context(function() {
    589          *     grant(tuple('user:bob', 'editor', 'document:proposal'));
    590          * }, client: $client, store: $store, model: $model);
    591          * @example Granting permissions based on business logic
    592          * if ($user->hasSubscription()) {
    593          *     grant(tuple($user->getId(), 'premium_user', 'feature:advanced_analytics'));
    594          * }
    595          *
    596          * @see write() The underlying implementation
    597          * @see revoke() To remove permissions
    598          * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
    599          */
    600         function grant(
    601             TupleKeyInterface | TupleKeysInterface $tuples,
    602             ?ClientInterface $client = null,
    603             StoreInterface | string | null $store = null,
    604             AuthorizationModelInterface | string | null $model = null,
    605             bool $transactional = true,
    606             ?OnDuplicateWrites $onDuplicateWrites = null,
    607         ): void {
+   608     6x      write(
+   609     6x          tuples: $tuples,
+   610     6x          client: $client,
+   611     6x          store: $store,
+   612     6x          model: $model,
+   613     6x          transactional: $transactional,
+   614     6x          onDuplicateWrites: $onDuplicateWrites,
+   615     6x      );
    616         }
    617
    618         /**
    619          * Delete relationship tuples in the simplest way possible.
    620          *
    621          * This helper provides the most straightforward way to delete tuples from OpenFGA.
    622          * By default, it uses transactional mode (all-or-nothing). For bulk operations
    623          * with partial success handling, use the `writes()` helper instead.
    624          *
    625          * Parameters can be omitted when using the context() helper, which provides
    626          * ambient values for client, store, and model.
    627          * Without a model here or in the context, the server uses the store's latest model.
    628          *
    629          * @param TupleKeyInterface|TupleKeysInterface    $tuples           The tuple(s) to delete, identified by user, relation
    630          *                                                                  and object; a condition on them is not sent
    631          * @param ?ClientInterface                        $client           The OpenFGA client (optional if in context)
    632          * @param StoreInterface|string|null              $store            The store to delete from (optional if in context)
    633          * @param AuthorizationModelInterface|string|null $model            The authorization model to use (optional; null
    634          *                                                                  for the store's latest model)
    635          * @param bool                                    $transactional    Whether to use transactional mode (default: true)
    636          * @param OnMissingDeletes|null                   $onMissingDeletes How the server treats a tuple that does not exist;
    637          *                                                                  null or Error fails, Ignore skips it
    638          *
    639          * @throws ClientException If the client or store is missing and not available in context
    640          * @throws Throwable       If the delete operation fails, including any failed chunk of a non-transactional delete
    641          *
    642          * @example Deleting a single tuple with explicit parameters
    643          * delete(tuple('user:anne', 'reader', 'document:budget'), $client, $store, $model);
    644          * @example Deleting multiple tuples transactionally
    645          * delete(tuples(
    646          *     tuple('user:anne', 'reader', 'document:budget'),
    647          *     tuple('user:bob', 'editor', 'document:forecast')
    648          * ), $client, $store, $model);
    649          * @example Using with context (no explicit client/store/model needed)
    650          * context(function() {
    651          *     delete(tuple('user:bob', 'editor', 'document:proposal'));
    652          * }, client: $client, store: $store, model: $model);
    653          * @example Simple non-transactional delete for resilience
    654          * delete($tuples, $client, $store, $model, transactional: false);
    655          * @example Removing access that may already be gone
    656          * delete(tuple('user:anne', 'reader', 'document:budget'), onMissingDeletes: OnMissingDeletes::IGNORE);
    657          *
    658          * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
    659          */
    660         function delete(
    661             TupleKeyInterface | TupleKeysInterface $tuples,
    662             ?ClientInterface $client = null,
    663             StoreInterface | string | null $store = null,
    664             AuthorizationModelInterface | string | null $model = null,
    665             bool $transactional = true,
    666             ?OnMissingDeletes $onMissingDeletes = null,
    667         ): void {
    668             // Fall back to context if parameters not provided
+   669    18x      $client = ClientResolver::resolve($client);
+   670    17x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+   671    17x      $model ??= Context::getModel();
    672
+   673    17x      if ($tuples instanceof TupleKeyInterface) {
+   674    13x          $tuples = new TupleKeys([$tuples]);
    675             }
    676
+   677    17x      $client->writeTuples(
+   678    17x          store: $store,
+   679    17x          model: $model,
+   680    17x          deletes: $tuples,
+   681    17x          transactional: $transactional,
+   682    17x          onMissingDeletes: $onMissingDeletes,
+   683    17x      )->success(static function (mixed $response): void {
+   684    14x          if ($response instanceof WriteTuplesResponseInterface) {
+   685    14x              $response->throwOnFailure();
    686                 }
+   687    17x      })->unwrap();
    688         }
    689
    690         /**
    691          * Revoke permissions between users and objects.
    692          *
    693          * This helper provides a more intuitive way to revoke permissions by removing
    694          * relationship tuples from OpenFGA. It's functionally equivalent to `delete()`
    695          * but uses clearer terminology for permission management scenarios.
    696          *
    697          * By default, it uses transactional mode (all-or-nothing). For bulk operations
    698          * with partial success handling, use the `writes()` helper instead.
    699          *
    700          * Parameters can be omitted when using the context() helper, which provides
    701          * ambient values for client, store, and model.
    702          * Without a model here or in the context, the server uses the store's latest model.
    703          *
    704          * @param TupleKeyInterface|TupleKeysInterface    $tuples           The permission(s) to revoke, identified by user,
    705          *                                                                  relation and object; a condition on them is not sent
    706          * @param ?ClientInterface                        $client           The OpenFGA client (optional if in context)
    707          * @param StoreInterface|string|null              $store            The store to revoke permissions from (optional if in context)
    708          * @param AuthorizationModelInterface|string|null $model            The authorization model to use (optional; null
    709          *                                                                  for the store's latest model)
    710          * @param bool                                    $transactional    Whether to use transactional mode (default: true)
    711          * @param OnMissingDeletes|null                   $onMissingDeletes How the server treats a permission that does not
    712          *                                                                  exist; null or Error fails, Ignore skips it
    713          *
    714          * @throws ClientException If the client or store is missing and not available in context
    715          * @throws Throwable       If the revoke operation fails
    716          *
    717          * @example Revoking a single permission with explicit parameters
    718          * revoke(tuple('user:anne', 'editor', 'document:budget'), $client, $store, $model);
    719          * @example Revoking multiple permissions transactionally
    720          * revoke(tuples(
    721          *     tuple('user:anne', 'viewer', 'document:budget'),
    722          *     tuple('user:anne', 'editor', 'document:forecast')
    723          * ), $client, $store, $model);
    724          * @example Using with context (no explicit client/store/model needed)
    725          * context(function() {
    726          *     revoke(tuple('user:bob', 'editor', 'document:proposal'));
    727          * }, client: $client, store: $store, model: $model);
    728          * @example Revoking permissions based on business logic
    729          * if ($user->subscriptionExpired()) {
    730          *     revoke(tuple($user->getId(), 'premium_user', 'feature:advanced_analytics'));
    731          * }
    732          *
    733          * @see delete() The underlying implementation
    734          * @see grant() To add permissions
    735          * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
    736          */
    737         function revoke(
    738             TupleKeyInterface | TupleKeysInterface $tuples,
    739             ?ClientInterface $client = null,
    740             StoreInterface | string | null $store = null,
    741             AuthorizationModelInterface | string | null $model = null,
    742             bool $transactional = true,
    743             ?OnMissingDeletes $onMissingDeletes = null,
    744         ): void {
+   745     6x      delete(
+   746     6x          tuples: $tuples,
+   747     6x          client: $client,
+   748     6x          store: $store,
+   749     6x          model: $model,
+   750     6x          transactional: $transactional,
+   751     6x          onMissingDeletes: $onMissingDeletes,
+   752     6x      );
    753         }
    754
    755         /**
    756          * Read relationship tuples with automatic pagination.
    757          *
    758          * This helper provides a simplified way to read tuples from OpenFGA with automatic
    759          * pagination to collect all results. It continues fetching pages until all tuples
    760          * matching the query are retrieved, making it easy to work with large datasets
    761          * without manual pagination handling.
    762          *
    763          * Everything it reads is held in memory. For a large store, set `$maxItems`, or page with the client's own
    764          * readTuples().
    765          *
    766          * Parameters can be omitted when using the context() helper, which provides
    767          * ambient values for client and store.
    768          *
    769          * @param ?ClientInterface           $client      The OpenFGA client (optional if in context)
    770          * @param StoreInterface|string|null $store       The store to read from (optional if in context)
    771          * @param ?TupleKeyInterface         $tuple       Optional tuple key to filter results (null reads all tuples);
    772          *                                                a condition on it is not sent. A filter needs an object type, and
    773          *                                                with it an object ID, a user, or both
    774          * @param int                        $pageSize    Number of tuples per page (default: 50); a value above 100 asks for 100,
    775          *                                                and one below 1 asks for 50
    776          * @param ?Consistency               $consistency Optional consistency level for the query
    777          * @param ?int                       $maxItems    The most tuples to return (for example 1000), or null for all; it stops
    778          *                                                once it has them, and a value below 1 returns none and sends nothing
    779          *
    780          * @throws ClientException  If required parameters are missing and not available in context
    781          * @throws NetworkException If the server returns a continuation token it already returned, or 100 pages in a row
    782          *                          that carry a token but no results
    783          * @throws Throwable        If the read operation fails
    784          *
    785          * @return array<TupleKeyInterface> Array of all tuples matching the query, or the first $maxItems of them
    786          *
    787          * @example Reading all tuples with explicit parameters
    788          * $allTuples = read($client, $store);
    789          * foreach ($allTuples as $tuple) {
    790          *     echo "{$tuple->getUser()} {$tuple->getRelation()} {$tuple->getObject()}\n";
    791          * }
    792          * @example Reading one user's tuples on documents
    793          * $annesTuples = read($client, $store, tuple('user:anne', '', 'document:'));
    794          * @example Using with context (no explicit client/store needed)
    795          * context(function() {
    796          *     $allTuples = read();
    797          *     return count($allTuples);
    798          * }, client: $client, store: $store);
    799          * @example Reading with specific page size and consistency
    800          * $tuples = read($client, $store, pageSize: 100, consistency: Consistency::HIGHER_CONSISTENCY);
    801          * @example Reading at most 1000 tuples from a large store
    802          * $tuples = read($client, $store, maxItems: 1000);
    803          *
    804          * @see https://openfga.dev/docs/getting-started/reading-tuples Reading relationship tuples
    805          */
    806         function read(
    807             ?ClientInterface $client = null,
    808             StoreInterface | string | null $store = null,
    809             ?TupleKeyInterface $tuple = null,
    810             int $pageSize = 50,
    811             ?Consistency $consistency = null,
    812             ?int $maxItems = null,
    813         ): array {
    814             // Ensure pageSize is positive
+   815    28x      if (0 >= $pageSize) {
    816                 $pageSize = 50;
    817             }
    818             // Fall back to context if parameters not provided
+   819    28x      $client = ClientResolver::resolve($client);
+   820    26x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
    821
+   822    25x      if (null !== $maxItems && 1 > $maxItems) {
+   823     2x          return [];
    824             }
    825
+   826    23x      $allTuples = [];
+   827    23x      $continuationToken = null;
+   828    23x      $tokens = new ContinuationTokens;
    829
+   830    23x      while (true) {
    831                 /** @var Responses\ReadTuplesResponseInterface $response */
+   832    23x          $response = $client->readTuples(
+   833    23x              store: $store,
+   834    23x              tuple: $tuple,
+   835    23x              pageSize: null === $maxItems ? $pageSize : max(1, min($pageSize, $maxItems - count($allTuples))),
+   836    23x              continuationToken: $continuationToken,
+   837    23x              consistency: $consistency,
+   838    23x          )->unwrap();
    839
    840                 // Add tuples from this page to our collection
+   841    23x          foreach ($response->getTuples() as $responseTuple) {
+   842    19x              $allTuples[] = $responseTuple->getKey();
    843                 }
    844
+   845    23x          if (null !== $maxItems && count($allTuples) >= $maxItems) {
+   846     5x              return array_slice($allTuples, 0, $maxItems);
    847                 }
    848
+   849    22x          $continuationToken = $response->getContinuationToken();
    850
+   851    22x          if (null === $continuationToken || '' === $continuationToken) {
+   852    11x              break;
    853                 }
    854
+   855    18x          if ($tokens->repeated($continuationToken)) {
+   856     5x              throw ContinuationTokens::repeatedTokenException();
    857                 }
    858
+   859    18x          if ($tokens->tooManyWithoutResults($response->getTuples()->count())) {
+   860     2x              throw ContinuationTokens::withoutResultsException();
    861                 }
    862             }
    863
+   864    11x      return $allTuples;
    865         }
    866
    867         /**
    868          * List all tuple changes in a store with automatic pagination.
    869          *
    870          * This helper provides a simplified way to retrieve all tuple changes from a store,
    871          * automatically handling pagination to collect all available changes. Changes track
    872          * the history of relationship modifications (creates and deletes) in your authorization
    873          * store, essential for auditing, debugging, and maintaining consistency.
    874          *
    875          * Everything it reads is held in memory. For a large store, set `$maxItems`, or page with the client's own
    876          * listTupleChanges().
    877          *
    878          * Parameters can be omitted when using the context() helper, which provides
    879          * ambient values for client and store.
    880          *
    881          * @param ?ClientInterface           $client    The OpenFGA client (optional if in context)
    882          * @param StoreInterface|string|null $store     The store to list changes from (optional if in context)
    883          * @param int                        $pageSize  Number of changes per page (default: 50); a value above 100 asks for 100,
    884          *                                              and one below 1 asks for 50
    885          * @param ?string                    $type      Filter changes by object type (optional)
    886          * @param ?DateTimeImmutable         $startTime Only include changes at or after this time (optional)
    887          * @param ?int                       $maxItems  The most changes to return (for example 1000), or null for all; it stops
    888          *                                              once it has them, and a value below 1 returns none and sends nothing
    889          *
    890          * @throws ClientException  If required parameters are missing and not available in context
    891          * @throws NetworkException If the server returns a continuation token it already returned on a page of changes
    892          * @throws Throwable        If the operation fails
    893          *
    894          * @return array<TupleChangeInterface> Array of all tuple changes in the store, or the first $maxItems of them
    895          *
    896          * @example Get all changes in a store with explicit parameters
    897          * $allChanges = changes($client, $store);
    898          * foreach ($allChanges as $change) {
    899          *     echo "Change: {$change->getOperation()->value} at {$change->getTimestamp()->format('Y-m-d H:i:s')}\n";
    900          * }
    901          * @example Get changes for specific object type
    902          * $documentChanges = changes($client, $store, type: 'document');
    903          * @example Get recent changes since yesterday
    904          * $recentChanges = changes($client, $store, startTime: new DateTimeImmutable('-1 day'));
    905          * @example Using with context (no explicit client/store needed)
    906          * context(function() {
    907          *     $allChanges = changes();
    908          *     return count($allChanges); // Return total change count
    909          * }, client: $client, store: $store);
    910          * @example Custom page size for large datasets
    911          * $changes = changes($client, $store, pageSize: 100);
    912          * @example Get at most 500 changes since yesterday
    913          * $changes = changes($client, $store, startTime: new DateTimeImmutable('-1 day'), maxItems: 500);
    914          *
    915          * @see https://openfga.dev/docs/interacting/read-tuple-changes Reading tuple changes
    916          */
    917         function changes(
    918             ?ClientInterface $client = null,
    919             StoreInterface | string | null $store = null,
    920             int $pageSize = 50,
    921             ?string $type = null,
    922             ?DateTimeImmutable $startTime = null,
    923             ?int $maxItems = null,
    924         ): array {
    925             // Ensure pageSize is positive
+   926    26x      if (0 >= $pageSize) {
+   927     1x          $pageSize = 50;
    928             }
    929             // Fall back to context if parameters not provided
+   930    26x      $client = ClientResolver::resolve($client);
+   931    24x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
    932
+   933    23x      if (null !== $maxItems && 1 > $maxItems) {
+   934     2x          return [];
    935             }
    936
+   937    21x      $allChanges = [];
+   938    21x      $continuationToken = null;
+   939    21x      $tokens = new ContinuationTokens;
    940
+   941    21x      while (true) {
    942                 /** @var Responses\ListTupleChangesResponseInterface $response */
+   943    21x          $response = $client->listTupleChanges(
+   944    21x              store: $store,
+   945    21x              continuationToken: $continuationToken,
+   946    21x              pageSize: null === $maxItems ? $pageSize : max(1, min($pageSize, $maxItems - count($allChanges))),
+   947    21x              type: $type,
+   948    21x              startTime: $startTime,
+   949    21x          )->unwrap();
    950
    951                 // Add changes from this page to our collection
+   952    20x          foreach ($response->getChanges() as $change) {
+   953    16x              $allChanges[] = $change;
    954                 }
    955
+   956    20x          if (null !== $maxItems && count($allChanges) >= $maxItems) {
+   957     4x              return array_slice($allChanges, 0, $maxItems);
    958                 }
    959
+   960    19x          $continuationToken = $response->getContinuationToken();
    961
+   962    19x          if (null === $continuationToken || '' === $continuationToken || 0 === $response->getChanges()->count()) {
+   963    12x              break;
    964                 }
    965
+   966    12x          if ($tokens->repeated($continuationToken)) {
+   967     4x              throw ContinuationTokens::repeatedTokenException();
    968                 }
    969             }
    970
+   971    12x      return $allChanges;
    972         }
    973
    974         /**
    975          * Check for a relationship with guaranteed boolean result.
    976          *
    977          * This helper safely checks permissions and returns false for any error
    978          * condition (network failures, authentication issues, malformed requests, etc.).
    979          * Use the standard client->check() method if you need detailed error information.
    980          *
    981          * Parameters can be omitted when using the context() helper, which provides
    982          * ambient values for client, store, and model.
    983          * Without a model here or in the context, the server uses the store's latest model.
    984          *
    985          * You can pass either a TupleKey object or individual user, relation, and object parameters:
    986          *
    987          * @param  ?TupleKeyInterface                      $tuple            Optional pre-built tuple key to check
    988          * @param  ?string                                 $user             Optional user identifier (required if $tuple not provided)
    989          * @param  ?string                                 $relation         Optional relation (required if $tuple not provided)
    990          * @param  ?string                                 $object           Optional object identifier (required if $tuple not provided)
    991          * @param  ?RelationshipConditionInterface         $condition        Not sent: a check takes no condition on the
    992          *                                                                   checked tuple, so put the values a condition
    993          *                                                                   needs in `$context`
    994          * @param  ?ClientInterface                        $client           The OpenFGA client (optional if in context)
    995          * @param  StoreInterface|string|null              $store            The store to use (optional if in context)
    996          * @param  AuthorizationModelInterface|string|null $model            The authorization model to use (optional; null
    997          *                                                                   for the store's latest model)
    998          * @param  ?bool                                   $trace            Whether to trace the check
    999          * @param  ?object                                 $context          Context to use for the check
   1000          * @param  ?TupleKeysInterface                     $contextualTuples Contextual tuples to use for the check
   1001          * @param  ?Consistency                            $consistency      Consistency level to use for the check
   1002          * @return bool                                    True if explicitly allowed, false for denied or any error
   1003          *
   1004          * @example Using with a TupleKey object and explicit parameters
   1005          * allowed($tuple, client: $client, store: $store, model: $model)
   1006          * @example Using with individual parameters
   1007          * allowed(user: 'user:anne', relation: 'viewer', object: 'document:budget', client: $client, store: $store, model: $model)
   1008          * @example Using with context (no explicit client/store/model needed)
   1009          * context(function() {
   1010          *     return allowed(tuple: tuple('user:anne', 'viewer', 'document:budget'));
   1011          * }, client: $client, store: $store, model: $model);
   1012          * @example Using with all options
   1013          * allowed(user: 'user:anne', relation: 'viewer', object: 'document:budget', trace: true, client: $client, store: $store, model: $model)
   1014          *
   1015          * @see https://openfga.dev/docs/getting-started/perform-check#02-calling-check-api Checking permissions
   1016          */
   1017         function allowed(
   1018             ?TupleKeyInterface $tuple = null,
   1019             ?string $user = null,
   1020             ?string $relation = null,
   1021             ?string $object = null,
   1022             ?RelationshipConditionInterface $condition = null,
   1023             ?ClientInterface $client = null,
   1024             StoreInterface | string | null $store = null,
   1025             AuthorizationModelInterface | string | null $model = null,
   1026             ?bool $trace = null,
   1027             ?object $context = null,
   1028             ?TupleKeysInterface $contextualTuples = null,
   1029             ?Consistency $consistency = null,
   1030         ): bool {
   1031             try {
   1032                 // Fall back to context if parameters not provided
+  1033    16x          $client = ClientResolver::resolve($client);
+  1034    15x          $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+  1035    15x          $model ??= Context::getModel();
   1036
   1037                 // Determine the tuple to use
+  1038    15x          if ($tuple instanceof TupleKeyInterface) {
+  1039     7x              $tupleKey = $tuple;
   1040                 } else {
   1041                     // Build TupleKey from individual parameters
+  1042     8x              if (null === $user || null === $relation || null === $object) {
+  1043     2x                  throw new InvalidArgumentException('Either $tuple must be provided, or all of $user, $relation, and $object must be provided');
   1044                     }
   1045
+  1046     6x              $tupleKey = new TupleKey($user, $relation, $object, $condition);
   1047                 }
   1048
   1049                 /** @var Responses\CheckResponseInterface $response */
+  1050    13x          $response = $client->check(
+  1051    13x              store: $store,
+  1052    13x              model: $model,
+  1053    13x              tuple: $tupleKey,
+  1054    13x              trace: $trace,
+  1055    13x              context: $context,
+  1056    13x              contextualTuples: $contextualTuples,
+  1057    13x              consistency: $consistency,
+  1058    13x          )->unwrap();
   1059
+  1060    11x          return $response->getAllowed() ?? false;
+  1061     5x      } catch (Throwable) {
   1062                 // Return false for any error (network, auth, validation, etc.)
+  1063     5x          return false;
   1064             }
   1065         }
   1066
   1067         /**
   1068          * Create an authorization model.
   1069          *
   1070          * Parameters can be omitted when using the context() helper, which provides
   1071          * ambient values for client and store.
   1072          *
   1073          * @param AuthorizationModelInterface $model  The authorization model to create
   1074          * @param ?ClientInterface            $client An OpenFGA client (optional if in context)
   1075          * @param StoreInterface|string|null  $store  The store to use (optional if in context)
   1076          *
   1077          * @throws ClientException If required parameters are missing and not available in context
   1078          * @throws Throwable       If the model creation fails
   1079          *
   1080          * @return string The authorization model ID
   1081          *
   1082          * @example Creating a model with explicit parameters
   1083          * $modelId = model($authModel, $client, $store);
   1084          * @example Using with context (no explicit client/store needed)
   1085          * context(function() use ($authModel) {
   1086          *     return model($authModel);
   1087          * }, client: $client, store: $store);
   1088          *
   1089          * @see https://openfga.dev/docs/getting-started/configure-model#step-by-step Creating an authorization model
   1090          */
   1091         function model(AuthorizationModelInterface $model, ?ClientInterface $client = null, StoreInterface | string | null $store = null): string
   1092         {
   1093             // Fall back to context if parameters not provided
+  1094     6x      $client = ClientResolver::resolve($client);
+  1095     5x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
   1096
   1097             /** @var Responses\CreateAuthorizationModelResponseInterface $response */
+  1098     5x      $response = $client->createAuthorizationModel(
+  1099     5x          store: $store,
+  1100     5x          typeDefinitions: $model->getTypeDefinitions(),
+  1101     5x          conditions: $model->getConditions(),
+  1102     5x          schemaVersion: $model->getSchemaVersion(),
+  1103     5x      )
+  1104     5x          ->unwrap();
   1105
+  1106     4x      return $response->getModel();
   1107         }
   1108
   1109         /**
   1110          * Stream all objects a user has a specific relation to and collect them into an array.
   1111          *
   1112          * This helper provides a simplified way to use the streamedListObjects method,
   1113          * which efficiently retrieves all objects of a given type that a user has access to
   1114          * through a specific relationship. The regular listObjects method returns at most 1,000 objects
   1115          * by default; that limit does not apply to the stream. A failed request or a stream that breaks
   1116          * part-way throws, so an empty array always means the user has access to nothing,
   1117          * unless `$maxItems` is below 1.
   1118          *
   1119          * Everything it reads is held in memory. For a large result, set `$maxItems`, or read the stream yourself with
   1120          * the client's own streamedListObjects().
   1121          *
   1122          * Parameters can be omitted when using the context() helper, which provides
   1123          * ambient values for client, store, and model.
   1124          * Without a model here or in the context, the server uses the store's latest model.
   1125          *
   1126          * @param string                                  $type             The object type to search for (for example, 'document', 'folder')
   1127          * @param string                                  $relation         The relation to check (for example, 'viewer', 'owner')
   1128          * @param string                                  $user             The user to check for (for example, 'user:anne')
   1129          * @param ?ClientInterface                        $client           The OpenFGA client (optional if in context)
   1130          * @param StoreInterface|string|null              $store            The store to query (optional if in context)
   1131          * @param AuthorizationModelInterface|string|null $model            The authorization model to use (optional; null
   1132          *                                                                  for the store's latest model)
   1133          * @param ?object                                 $context          Optional context for condition evaluation
   1134          * @param ?TupleKeysInterface                     $contextualTuples Optional contextual tuples for the query
   1135          * @param ?Consistency                            $consistency      Optional consistency level for the query
   1136          * @param ?int                                    $maxItems         The most objects to return (for example 1000), or null
   1137          *                                                                  for all; it closes the stream once it has them, and a
   1138          *                                                                  value below 1 returns none and sends nothing
   1139          *
   1140          * @throws ClientException If the client or store is missing and not available in context
   1141          * @throws Throwable       If the request fails or the stream reports an error part-way through
   1142          *
   1143          * @return array<string> Array of object IDs the user has the specified relation to, or the first $maxItems of them
   1144          *
   1145          * @example Find all documents a user can view with explicit parameters
   1146          * $documents = objects('document', 'viewer', 'user:anne', $client, $store, $model);
   1147          * // Returns: ['document:budget', 'document:forecast', 'document:report']
   1148          * @example Find all folders a user owns with contextual tuples
   1149          * $ownedFolders = objects('folder', 'owner', 'user:bob', $client, $store, $model,
   1150          *     contextualTuples: tuples(
   1151          *         tuple('user:bob', 'owner', 'folder:temp')
   1152          *     )
   1153          * );
   1154          * @example Using with context (no explicit client/store/model needed)
   1155          * context(function() {
   1156          *     return objects('document', 'viewer', 'user:anne');
   1157          * }, client: $client, store: $store, model: $model);
   1158          * @example Find at most 100 documents a user can view
   1159          * $documents = objects('document', 'viewer', 'user:anne', $client, $store, $model, maxItems: 100);
   1160          *
   1161          * @see https://openfga.dev/docs/getting-started/perform-list-objects Listing objects
   1162          */
   1163         function objects(
   1164             string $type,
   1165             string $relation,
   1166             string $user,
   1167             ?ClientInterface $client = null,
   1168             StoreInterface | string | null $store = null,
   1169             AuthorizationModelInterface | string | null $model = null,
   1170             ?object $context = null,
   1171             ?TupleKeysInterface $contextualTuples = null,
   1172             ?Consistency $consistency = null,
   1173             ?int $maxItems = null,
   1174         ): array {
+  1175    15x      $client = ClientResolver::resolve($client);
+  1176    13x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+  1177    12x      $model ??= Context::getModel();
   1178
+  1179    12x      if (null !== $maxItems && 1 > $maxItems) {
+  1180     2x          return [];
   1181             }
   1182
   1183             /** @var Generator<int, Responses\StreamedListObjectsResponseInterface> $generator */
+  1184    10x      $generator = $client->streamedListObjects(
+  1185    10x          store: $store,
+  1186    10x          model: $model,
+  1187    10x          type: $type,
+  1188    10x          relation: $relation,
+  1189    10x          user: $user,
+  1190    10x          context: $context,
+  1191    10x          contextualTuples: $contextualTuples,
+  1192    10x          consistency: $consistency,
+  1193    10x      )->unwrap();
   1194
+  1195     9x      $objects = [];
   1196
+  1197     9x      foreach ($generator as $streamedResponse) {
+  1198     9x          $objects[] = $streamedResponse->getObject();
   1199
+  1200     9x          if (null !== $maxItems && count($objects) >= $maxItems) {
+  1201     4x              break;
   1202                 }
   1203             }
   1204
+  1205     7x      return $objects;
   1206         }
   1207
   1208         /**
   1209          * List all authorization models in a store with automatic pagination.
   1210          *
   1211          * This helper provides a simplified way to retrieve all authorization models from a store,
   1212          * automatically handling pagination to collect all available models. Unlike the regular
   1213          * listAuthorizationModels method, this continues fetching until all models are retrieved.
   1214          * The models come newest first.
   1215          *
   1216          * Everything it reads is held in memory. For a large store, set `$maxItems`, or page with the client's own
   1217          * listAuthorizationModels(). With `$maxItems`, it asks for at most 50 models per page, which is the server's
   1218          * default page size.
   1219          *
   1220          * Parameters can be omitted when using the context() helper, which provides
   1221          * ambient values for client and store.
   1222          *
   1223          * @param ?ClientInterface           $client   The OpenFGA client (optional if in context)
   1224          * @param StoreInterface|string|null $store    The store to list models from (optional if in context)
   1225          * @param ?int                       $maxItems The most models to return (for example 10), or null for all; it stops
   1226          *                                             once it has them, and a value below 1 returns none and sends nothing
   1227          *
   1228          * @throws ClientException  If required parameters are missing and not available in context
   1229          * @throws NetworkException If the server returns a continuation token it already returned, or 100 pages in a row
   1230          *                          that carry a token but no results
   1231          * @throws Throwable        If the operation fails
   1232          *
   1233          * @return array<AuthorizationModelInterface> Array of all authorization models in the store, newest first, or the
   1234          *                                            newest $maxItems of them
   1235          *
   1236          * @example Get all authorization models in a store with explicit parameters
   1237          * $allModels = models($client, $storeId);
   1238          * foreach ($allModels as $model) {
   1239          *     echo "Model: {$model->getId()}\n";
   1240          * }
   1241          * @example Using with context (no explicit client/store needed)
   1242          * context(function() {
   1243          *     $allModels = models();
   1244          *     return count($allModels);
   1245          * }, client: $client, store: $store);
   1246          * @example Find the latest authorization model
   1247          * $latestModel = models($client, $store, maxItems: 1)[0] ?? null; // Null when the store has no models
   1248          * @example Get the 10 newest authorization models
   1249          * $models = models($client, $store, maxItems: 10);
   1250          *
   1251          * @see https://openfga.dev/docs/getting-started/immutable-models#viewing-all-the-authorization-models Listing models
   1252          */
   1253         function models(
   1254             ?ClientInterface $client = null,
   1255             StoreInterface | string | null $store = null,
   1256             ?int $maxItems = null,
   1257         ): array {
   1258             // Fall back to context if parameters not provided
+  1259    20x      $client = ClientResolver::resolve($client);
+  1260    18x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
   1261
+  1262    17x      if (null !== $maxItems && 1 > $maxItems) {
+  1263     2x          return [];
   1264             }
   1265
+  1266    15x      $allModels = [];
+  1267    15x      $continuationToken = null;
+  1268    15x      $tokens = new ContinuationTokens;
   1269
+  1270    15x      while (true) {
   1271                 /** @var Responses\ListAuthorizationModelsResponseInterface $response */
+  1272    15x          $response = $client->listAuthorizationModels(
+  1273    15x              store: $store,
+  1274    15x              continuationToken: $continuationToken,
+  1275    15x              pageSize: null === $maxItems ? null : min(50, $maxItems - count($allModels)),
+  1276    15x          )->unwrap();
   1277
   1278                 // Add models from current page to collection
+  1279    15x          foreach ($response->getModels() as $model) {
+  1280    13x              $allModels[] = $model;
   1281                 }
   1282
+  1283    15x          if (null !== $maxItems && count($allModels) >= $maxItems) {
+  1284     4x              return array_slice($allModels, 0, $maxItems);
   1285                 }
   1286
+  1287    14x          $continuationToken = $response->getContinuationToken();
   1288
+  1289    14x          if (null === $continuationToken || '' === $continuationToken) {
+  1290     4x              break;
   1291                 }
   1292
+  1293    14x          if ($tokens->repeated($continuationToken)) {
+  1294     5x              throw ContinuationTokens::repeatedTokenException();
   1295                 }
   1296
+  1297    14x          if ($tokens->tooManyWithoutResults($response->getModels()->count())) {
+  1298     2x              throw ContinuationTokens::withoutResultsException();
   1299                 }
   1300             }
   1301
+  1302     4x      return $allModels;
   1303         }
   1304
   1305         /**
   1306          * Perform batch authorization checks with simplified syntax.
   1307          *
   1308          * This helper provides a simplified way to perform multiple authorization checks
   1309          * in a single request using BatchCheckItem instances. It automatically handles
   1310          * BatchCheckItems collection creation, making batch checks more approachable.
   1311          *
   1312          * Identical items, with the same correlation ID and the same check, are sent once
   1313          * and appear once in the result. Give each different check its own correlation ID:
   1314          * one ID given to two different checks throws before anything is sent.
   1315          *
   1316          * Parameters can be omitted when using the context() helper, which provides
   1317          * ambient values for client, store, and model.
   1318          * Without a model here or in the context, the server uses the store's latest model.
   1319          *
   1320          * To choose a consistency level for the batch, call `$client->batchCheck(consistency: Consistency::HIGHER_CONSISTENCY)`
   1321          * directly; this helper uses the server's default.
   1322          *
   1323          * @param ?ClientInterface                        $client    The OpenFGA client (optional if in context)
   1324          * @param StoreInterface|string|null              $store     The store to check against (optional if in context)
   1325          * @param AuthorizationModelInterface|string|null $model     The authorization model to use (optional; null
   1326          *                                                           for the store's latest model)
   1327          * @param BatchCheckItemInterface                 ...$checks Variable number of BatchCheckItem instances; each item's
   1328          *                                                           tuple is sent without its condition, so put the values a
   1329          *                                                           condition needs in its context
   1330          *
   1331          * @throws ClientException          If the client or store is missing and not available in context, or one
   1332          *                                  correlation ID is given to two different checks
   1333          * @throws ClientThrowable          If batch item validation fails
   1334          * @throws InvalidArgumentException If check specification is invalid
   1335          * @throws JsonException            If a check's context cannot be encoded as JSON
   1336          * @throws ReflectionException      If schema reflection fails
   1337          * @throws Throwable                If the batch check operation fails
   1338          *
   1339          * @return array<array-key, bool> Map of correlation ID to allowed/denied result; PHP turns a correlation ID that is a
   1340          *                                decimal integer, such as '42', into an int key, and `$results['42']` still finds it
   1341          *
   1342          * @example Simple batch check with explicit parameters
   1343          * $results = checks(
   1344          *     $client, $store, $model,
   1345          *     new BatchCheckItem(tuple('user:anne', 'viewer', 'document:budget'), 'anne-check'),
   1346          *     new BatchCheckItem(tuple('user:bob', 'editor', 'document:budget'), 'bob-check')
   1347          * );
   1348          * // Returns: ['anne-check' => true, 'bob-check' => false]
   1349          * @example Using with context (no explicit client/store/model needed)
   1350          * context(function() {
   1351          *     return checks(
   1352          *         null, null, null,
   1353          *         new BatchCheckItem(tuple('user:anne', 'viewer', 'document:budget'), 'anne-check'),
   1354          *         new BatchCheckItem(tuple('user:bob', 'editor', 'document:budget'), 'bob-check')
   1355          *     );
   1356          * }, client: $client, store: $store, model: $model);
   1357          *
   1358          * @see https://openfga.dev/docs/getting-started/perform-check#03-calling-batch-check-api Batch checking permissions
   1359          */
   1360         function checks(
   1361             ?ClientInterface $client = null,
   1362             StoreInterface | string | null $store = null,
   1363             AuthorizationModelInterface | string | null $model = null,
   1364             BatchCheckItemInterface ...$checks,
   1365         ): array {
   1366             // Fall back to context if parameters not provided
+  1367     6x      $client = ClientResolver::resolve($client);
+  1368     5x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+  1369     5x      $model ??= Context::getModel();
   1370
+  1371     5x      $unique = [];
   1372
+  1373     5x      foreach ($checks as $check) {
+  1374     5x          $id = $check->getCorrelationId();
   1375
+  1376     5x          if (! isset($unique[$id])) {
+  1377     5x              $unique[$id] = $check;
   1378
+  1379     5x              continue;
   1380                 }
   1381
+  1382     3x          $encoded = json_encode($check->jsonSerialize(), JSON_THROW_ON_ERROR);
   1383
+  1384     3x          if ($encoded !== json_encode($unique[$id]->jsonSerialize(), JSON_THROW_ON_ERROR)) {
+  1385     1x              $message = trans(Messages::INVALID_CORRELATION_ID_DUPLICATE, ['correlationId' => $id]);
   1386
+  1387     1x              throw new ClientException(ClientError::Validation, context: ['message' => $message]);
   1388                 }
   1389             }
   1390
+  1391     4x      $batchCheckItems = new Models\Collections\BatchCheckItems(array_values($unique));
   1392
   1393             /** @var Responses\BatchCheckResponseInterface $response */
+  1394     4x      $response = $client->batchCheck(
+  1395     4x          store: $store,
+  1396     4x          model: $model,
+  1397     4x          checks: $batchCheckItems,
+  1398     4x      )->unwrap();
   1399
+  1400     4x      $results = [];
   1401
+  1402     4x      foreach ($response->getResult() as $correlationId => $batchCheckSingleResult) {
+  1403     4x          $results[$correlationId] = $batchCheckSingleResult->getAllowed() ?? false;
   1404             }
   1405
+  1406     4x      return $results;
   1407         }
   1408
   1409         /**
   1410          * List the users who have a specific relationship with an object.
   1411          *
   1412          * This helper provides a simplified way to use the listUsers method, which finds
   1413          * the users, or the groups, that have a specific relationship with an object.
   1414          * It's the inverse of permission checking - instead of asking "can this user access
   1415          * this object?", it asks "which users can access this object?".
   1416          *
   1417          * It makes one listUsers() call, which has no pages. The server returns at most 1,000 users
   1418          * by default, with nothing to say that it left some out.
   1419          *
   1420          * Parameters can be omitted when using the context() helper, which provides
   1421          * ambient values for client, store, and model.
   1422          * Without a model here or in the context, the server uses the store's latest model.
   1423          *
   1424          * @param string                                           $object           The object to check relationships for (for example, 'document:budget')
   1425          * @param string                                           $relation         The relationship to check (for example, 'viewer', 'editor', 'owner')
   1426          * @param UserTypeFilterInterface|UserTypeFiltersInterface $filters          The type of user to include; OpenFGA v1.23.1 accepts
   1427          *                                                                           exactly one filter per request
   1428          * @param ?ClientInterface                                 $client           The OpenFGA client (optional if in context)
   1429          * @param StoreInterface|string|null                       $store            The store to query (optional if in context)
   1430          * @param AuthorizationModelInterface|string|null          $model            The authorization model to use (optional;
   1431          *                                                                           null for the store's latest model)
   1432          * @param ?object                                          $context          Optional additional context for evaluation
   1433          * @param ?TupleKeysInterface                              $contextualTuples Optional contextual tuples for the query
   1434          * @param ?Consistency                                     $consistency      Optional consistency level for the query
   1435          *
   1436          * @throws ClientException If the client or store is missing and not available in context
   1437          * @throws Throwable       If the request fails
   1438          *
   1439          * @return array<string> The users who have the relationship, in the server's order: 'type:id' for an object,
   1440          *                       'type:*' for a wildcard, and 'type:id#relation' for a userset
   1441          *
   1442          * @example Find all users who can view a document with explicit parameters
   1443          * $viewers = users('document:budget', 'viewer', filter('user'), $client, $store, $model);
   1444          * // Returns: ['user:anne', 'user:bob', 'user:charlie']
   1445          * @example Find both users and groups with edit access, with one call per type
   1446          * $editors = [];
   1447          *
   1448          * foreach ([filter('user'), filter('group', 'member')] as $filter) {
   1449          *     $editors[$filter->getType()] = users('document:budget', 'editor', $filter, $client, $store, $model);
   1450          * }
   1451          * // $editors['user']: ['user:*', 'user:anne'], $editors['group']: ['group:engineering#member']
   1452          * @example Using with context (no explicit client/store/model needed)
   1453          * context(function() {
   1454          *     return users('document:budget', 'viewer', filter('user'));
   1455          * }, client: $client, store: $store, model: $model);
   1456          * @example Find users with contextual tuples
   1457          * $editors = users('document:technical-spec', 'editor', filter('user'),
   1458          *     $client, $store, $model,
   1459          *     contextualTuples: tuples(
   1460          *         tuple('user:anne', 'member', 'team:engineering')
   1461          *     )
   1462          * );
   1463          *
   1464          * @see https://openfga.dev/docs/getting-started/perform-list-users Listing users
   1465          */
   1466         function users(
   1467             string $object,
   1468             string $relation,
   1469             UserTypeFiltersInterface | UserTypeFilterInterface $filters,
   1470             ?ClientInterface $client = null,
   1471             StoreInterface | string | null $store = null,
   1472             AuthorizationModelInterface | string | null $model = null,
   1473             ?object $context = null,
   1474             ?TupleKeysInterface $contextualTuples = null,
   1475             ?Consistency $consistency = null,
   1476         ): array {
+  1477    13x      $client = ClientResolver::resolve($client);
+  1478    11x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+  1479    11x      $model ??= Context::getModel();
   1480
+  1481    11x      if ($filters instanceof UserTypeFilterInterface) {
+  1482     4x          $filters = new UserTypeFilters([$filters]);
   1483             }
   1484
   1485             /** @var Responses\ListUsersResponseInterface $response */
+  1486    11x      $response = $client->listUsers(
+  1487    11x          store: $store,
+  1488    11x          model: $model,
+  1489    11x          object: $object,
+  1490    11x          relation: $relation,
+  1491    11x          userFilters: $filters,
+  1492    11x          context: $context,
+  1493    11x          contextualTuples: $contextualTuples,
+  1494    11x          consistency: $consistency,
+  1495    11x      )->unwrap();
   1496
+  1497     9x      $users = [];
   1498
+  1499     9x      foreach ($response->getUsers() as $user) {
+  1500     8x          $object = $user->getObject();
+  1501     8x          $wildcard = $user->getWildcard();
+  1502     8x          $userset = $user->getUserset();
   1503
+  1504     8x          if (is_string($object)) {
+  1505     7x              $users[] = $object;
+  1506     2x          } elseif ($object instanceof UserObjectInterface) {
+  1507     1x              $users[] = (string) $object;
+  1508     2x          } elseif (null !== $wildcard) {
+  1509     1x              $users[] = $wildcard->getType() . ':*';
+  1510     2x          } elseif (null !== $userset) {
+  1511     2x              $users[] = $userset->getType() . ':' . $userset->getId() . '#' . $userset->getRelation();
   1512                 }
   1513             }
   1514
+  1515     9x      return $users;
   1516         }
   1517
   1518         /**
   1519          * Helper for creating a UserTypeFilter for user type filtering.
   1520          *
   1521          * This helper provides a convenient way to create UserTypeFilter instances without
   1522          * needing to write the full class name. UserTypeFilter is used to specify which
   1523          * types of users should be included in authorization queries like listUsers.
   1524          *
   1525          * @param string      $type     The user type to filter by (for example, 'user', 'group', 'organization')
   1526          * @param string|null $relation Optional relation to filter by (for example, 'member', 'admin', 'owner')
   1527          *
   1528          * @throws InvalidArgumentException If filter parameters are invalid
   1529          * @throws ReflectionException      If exception location capture fails
   1530          *
   1531          * @return UserTypeFilterInterface The created user type filter
   1532          *
   1533          * @example Filter for users, including those who have access through a group
   1534          * $userFilter = filter('user');
   1535          * @example Filter for group members
   1536          * $groupMemberFilter = filter('group', 'member');
   1537          * @example Filter for organization admins
   1538          * $orgAdminFilter = filter('organization', 'admin');
   1539          * @example Using with users() helper
   1540          * $viewers = users('document:budget', 'viewer', filter('user'), $client, $store, $model);
   1541          *
   1542          * @see https://openfga.dev/docs/getting-started/perform-list-users Listing users
   1543          */
   1544         function filter(string $type, ?string $relation = null): UserTypeFilterInterface
   1545         {
+  1546    16x      return new UserTypeFilter($type, $relation);
   1547         }
   1548
   1549         /**
   1550          * Helper for creating a UserTypeFilters collection from UserTypeFilter instances.
   1551          *
   1552          * This helper provides a convenient way to create the collection that the client's
   1553          * listUsers() takes. OpenFGA v1.23.1 accepts exactly one filter per request, so pass
   1554          * one filter here and make one call for each type of user.
   1555          *
   1556          * @param UserTypeFilterInterface ...$filters The filters to collect, one for a listUsers() request
   1557          *
   1558          * @throws InvalidArgumentException If filter validation fails
   1559          * @throws ReflectionException      If exception location capture fails
   1560          * @throws ClientThrowable          If collection creation fails
   1561          *
   1562          * @return UserTypeFiltersInterface The created collection of user type filters
   1563          *
   1564          * @example Simple user filter
   1565          * $userFilters = filters(filter('user'));
   1566          * @example Listing users with the client
   1567          * $result = $client->listUsers(
   1568          *     store: $store,
   1569          *     model: $model,
   1570          *     object: 'document:budget',
   1571          *     relation: 'editor',
   1572          *     userFilters: filters(filter('user'))
   1573          * );
   1574          * @example Several types of user, with one call per type
   1575          * $contributors = [];
   1576          *
   1577          * foreach ([filter('user'), filter('service_account'), filter('team', 'member')] as $filter) {
   1578          *     $contributors = [
   1579          *         ...$contributors,
   1580          *         ...users('project:website', 'contributor', filters($filter), $client, $store, $model),
   1581          *     ];
   1582          * }
   1583          *
   1584          * @see https://openfga.dev/docs/getting-started/perform-list-users Listing users
   1585          */
   1586         function filters(UserTypeFilterInterface ...$filters): UserTypeFiltersInterface
   1587         {
+  1588     6x      return new UserTypeFilters($filters);
   1589         }
   1590
   1591         // ==============================================================================
   1592         // Language Helpers
   1593         // ==============================================================================
   1594
   1595         /**
   1596          * Helper for quickly obtaining a Language enum instance without extra boilerplate.
   1597          *
   1598          * This helper provides a convenient way to get Language enum instances either
   1599          * by locale code (string) or by returning the default language. It eliminates
   1600          * the need to write `Language::fromLocale()` or `Language::default()` in most cases.
   1601          *
   1602          * @param  string|null $locale Optional locale code (for example, 'en', 'de', 'pt_BR')
   1603          * @return Language    The matching Language enum or default if locale not provided/found
   1604          *
   1605          * @example Getting default language
   1606          * $defaultLang = lang(); // Returns Language::English
   1607          * @example Getting language by locale
   1608          * $portuguese = lang('pt_BR'); // Returns Language::PortugueseBrazilian
   1609          * $german = lang('de'); // Returns Language::German
   1610          * @example Using in client configuration
   1611          * $client = new Client($url, language: lang('de'));
   1612          */
   1613         function lang(?string $locale = null): Language
   1614         {
+  1615    11x      if (null === $locale) {
+  1616     4x          return Language::default();
   1617             }
   1618
+  1619     9x      return Language::fromLocale($locale) ?? Language::default();
   1620         }
   1621
   1622         /**
   1623          * Helper for translating messages without needing to call Translator::trans() directly.
   1624          *
   1625          * This helper provides a convenient shortcut for translating Messages enum values
   1626          * using the Translator class. It eliminates the need to write the full
   1627          * `Translator::trans()` static method call and provides a more fluent API.
   1628          *
   1629          * @param Messages             $message    The message enum case to translate
   1630          * @param array<string, mixed> $parameters Parameters to substitute in the message
   1631          * @param Language|null        $language   Optional language override for translation
   1632          *
   1633          * @throws InvalidArgumentException If message translation parameters are invalid
   1634          *
   1635          * @return string The translated message
   1636          *
   1637          * @example Basic translation
   1638          * $message = trans(Messages::NO_LAST_REQUEST_FOUND);
   1639          * @example Translation with parameters
   1640          * $message = trans(Messages::NETWORK_ERROR, ['message' => 'Connection timeout']);
   1641          * @example Translation with specific language
   1642          * $message = trans(Messages::AUTH_USER_MESSAGE_TOKEN_EXPIRED, [], Language::German);
   1643          * @example Using in service error handling
   1644          * throw ClientError::Validation->exception(context: [
   1645          *     'message' => trans(Messages::MODEL_NO_MODELS_IN_STORE, ['store_id' => $storeId]),
   1646          * ]);
   1647          */
   1648         function trans(Messages $message, array $parameters = [], ?Language $language = null): string
   1649         {
+  1650   120x      return Translator::trans($message, $parameters, $language);
   1651         }
   1652
   1653         // ==============================================================================
   1654         // Context Helpers
   1655         // ==============================================================================
   1656
   1657         /**
   1658          * Execute a callable within an ambient context.
   1659          *
   1660          * This helper provides a convenient way to set client, store, and model values
   1661          * that can be used implicitly by other helper functions within the callable.
   1662          * Contexts support inheritance - child contexts automatically inherit values
   1663          * from their parent context unless explicitly overridden. An inner context that
   1664          * sets a different store (compared by ID) and no model does not inherit the outer
   1665          * model, so the server uses that store's latest model.
   1666          *
   1667          * Inside a context that sets a model, passing `null` as a helper's model does not select the
   1668          * store's latest model; pass the model ID explicitly.
   1669          *
   1670          * @param callable(): mixed                       $fn     The callable to execute within the context
   1671          * @param ?ClientInterface                        $client Optional client for the context
   1672          * @param StoreInterface|string|null              $store  Optional store for the context
   1673          * @param AuthorizationModelInterface|string|null $model  Optional model for the context
   1674          *
   1675          * @throws Throwable Re-throws any exception from the callable
   1676          *
   1677          * @return mixed The result of the callable execution
   1678          *
   1679          * @example Basic usage with all parameters
   1680          * $result = context(function() {
   1681          *     // All helper functions can now omit client/store/model parameters
   1682          *     $allowed = allowed(tuple: tuple('user:anne', 'viewer', 'doc:1'));
   1683          *     $users = users('doc:1', 'viewer', filter('user'));
   1684          *     write(tuple('user:bob', 'editor', 'doc:1'));
   1685          *     return $allowed;
   1686          * }, client: $client, store: $store, model: $model);
   1687          * @example Nested contexts with inheritance
   1688          * context(function() {
   1689          *     // Uses outer context's client and store
   1690          *     $users1 = users('doc:1', 'viewer', filter('user')); // Uses model1
   1691          *
   1692          *     context(function() {
   1693          *         // Inherits client/store, but uses different model
   1694          *         $users2 = users('doc:2', 'editor', filter('user')); // Uses model2
   1695          *     }, model: $model2);
   1696          *
   1697          * }, client: $client, store: $store, model: $model1);
   1698          * @example Switching store in a nested context
   1699          * context(function() {
   1700          *     context(function() {
   1701          *         // A different store and no model: uses $adminStore's latest model
   1702          *         $allowed = allowed(tuple: tuple('user:anne', 'admin', 'store:settings'));
   1703          *     }, store: $adminStore);
   1704          *
   1705          *     context(function() {
   1706          *         // A different store with a model: uses $adminModel
   1707          *         $allowed = allowed(tuple: tuple('user:anne', 'admin', 'store:settings'));
   1708          *     }, store: $adminStore, model: $adminModel);
   1709          * }, client: $client, store: $userStore, model: $model);
   1710          */
   1711         function context(
   1712             callable $fn,
   1713             ?ClientInterface $client = null,
   1714             StoreInterface | string | null $store = null,
   1715             AuthorizationModelInterface | string | null $model = null,
   1716         ): mixed {
+  1717    11x      return Context::with(
+  1718    11x          fn: $fn,
+  1719    11x          client: $client,
+  1720    11x          store: $store,
+  1721    11x          model: $model,
+  1722    11x      );
   1723         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
