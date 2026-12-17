[evansims/openfga-php](../../README.md) / [src](README.md) / `Helpers.php`

# `src/Helpers.php`

**100.0%** of lines covered: 281 of 281.

[View on GitHub](https://github.com/evansims/openfga-php/blob/ce7156f901bbe67b6e38e62557bc5abd44cbb4e1/src/Helpers.php) at `ce7156f`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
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
     38         use function is_string;
     39
     40         // ==============================================================================
     41         // Models Helpers
     42         // ==============================================================================
     43
     44         /**
     45          * Helper for creating a TupleKey representing a relationship between a user and object.
     46          *
     47          * TupleKeys are fundamental to OpenFGA, representing specific relationships between
     48          * users and objects. This helper provides a convenient way to create these relationships
     49          * with optional conditional logic.
     50          *
     51          * To make the relationship conditional, pass a `RelationshipCondition` naming a condition of the
     52          * authorization model, with any context to store with the tuple:
     53          * `tuple('user:anne', 'viewer', 'document:1', new RelationshipCondition('in_region', ['allowed' => ['us']]))`.
     54          *
     55          * @param string                              $user      The user identifier (for example, 'user:alice',
     56          *                                                       'team:administrator')
     57          * @param string                              $relation  The relationship type (for example, 'viewer', 'owner',
     58          *                                                       'member')
     59          * @param string                              $object    The object identifier (for example, 'document:1',
     60          *                                                       'folder:shared')
     61          * @param RelationshipConditionInterface|null $condition Optional condition the relationship is written with,
     62          *                                                       for example `new RelationshipCondition('in_region')`
     63          *
     64          * @throws ClientException          If the user or object identifier format is invalid
     65          * @throws InvalidArgumentException If translation parameters are invalid
     66          * @throws ReflectionException      If exception location capture fails
     67          *
     68          * @return TupleKeyInterface The created tuple key
     69          *
     70          * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
     71          */
     72         function tuple(
     73             string $user,
     74             string $relation,
     75             string $object,
     76             ?RelationshipConditionInterface $condition = null,
     77         ): TupleKeyInterface {
+    78   196x      return new TupleKey($user, $relation, $object, $condition);
     79         }
     80
     81         /**
     82          * Helper for creating a TupleKeys collection from multiple TupleKey objects.
     83          *
     84          * This helper simplifies the creation of TupleKeys collections for batch operations
     85          * like writing multiple relationships or providing contextual tuples for authorization
     86          * checks.
     87          *
     88          * @param TupleKey ...$tuples Variable number of TupleKey objects to include in the collection
     89          *
     90          * @throws InvalidArgumentException If tuple validation fails
     91          * @throws ReflectionException      If exception location capture fails
     92          * @throws ClientThrowable          If collection creation fails
     93          *
     94          * @return TupleKeysInterface The created collection of tuple keys
     95          *
     96          * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
     97          */
     98         function tuples(TupleKey ...$tuples): TupleKeysInterface
     99         {
+   100   101x      return new TupleKeys($tuples);
    101         }
    102
    103         /**
    104          * Helper for creating a BatchCheckItem for batch authorization checks.
    105          *
    106          * This helper simplifies the creation of BatchCheckItem instances for use with
    107          * the batchCheck API endpoint. It provides a convenient way to create individual
    108          * check items with optional context and contextual tuples. When no correlation ID
    109          * is provided, one is generated from the whole check (the tuple key, contextual
    110          * tuples, and context), so identical checks share an ID.
    111          *
    112          * You can pass either a TupleKey object or individual user, relation, and object parameters:
    113          *
    114          * @param ?string                         $correlation      Optional unique identifier for this check (max 36 chars,
    115          *                                                          alphanumeric + hyphens)
    116          * @param ?TupleKeyInterface              $tuple            Optional pre-built tuple key to check
    117          * @param ?string                         $user             Optional user identifier (required if $tuple not provided)
    118          * @param ?string                         $relation         Optional relation (required if $tuple not provided)
    119          * @param ?string                         $object           Optional object identifier (required if $tuple not provided)
    120          * @param ?RelationshipConditionInterface $condition        Not sent: a check takes no condition on the checked
    121          *                                                          tuple, so put the values a condition needs in `$context`
    122          * @param ?TupleKeysInterface             $contextualTuples Optional contextual tuples for this check
    123          * @param ?object                         $context          Optional context object for this check
    124          *
    125          * @throws ClientThrowable          If the correlation ID is invalid
    126          * @throws InvalidArgumentException If neither tuple nor user/relation/object parameters are provided
    127          * @throws JsonException            If the context cannot be encoded as JSON
    128          * @throws ReflectionException      If exception location capture fails
    129          *
    130          * @return BatchCheckItemInterface The created batch check item
    131          *
    132          * @example Using with a TupleKey object
    133          * check('correlation-id', $tuple, contextualTuples: $contextualTuples, context: $context)
    134          * @example Using with individual parameters
    135          * check('correlation-id', user: 'user:anne', relation: 'viewer', object: 'document:budget')
    136          * @example Using with auto-generated correlation
    137          * check(user: 'user:anne', relation: 'viewer', object: 'document:budget')
    138          *
    139          * @see https://openfga.dev/docs/getting-started/perform-check#02-calling-check-api Checking permissions
    140          */
    141         function check(
    142             ?string $correlation = null,
    143             ?TupleKeyInterface $tuple = null,
    144             ?string $user = null,
    145             ?string $relation = null,
    146             ?string $object = null,
    147             ?RelationshipConditionInterface $condition = null,
    148             ?TupleKeysInterface $contextualTuples = null,
    149             ?object $context = null,
    150         ): BatchCheckItemInterface {
    151             // Determine the tuple to use
+   152    23x      if ($tuple instanceof TupleKeyInterface) {
+   153    11x          $tupleKey = $tuple;
    154             } else {
    155                 // Build TupleKey from individual parameters
+   156    12x          if (null === $user || null === $relation || null === $object) {
+   157     1x              throw new InvalidArgumentException('Either $tuple must be provided, or all of $user, $relation, and $object must be provided');
    158                 }
    159
+   160    11x          $tupleKey = new TupleKey($user, $relation, $object, $condition);
    161             }
    162
    163             // Auto-generate correlation ID if not provided
+   164    22x      if (null === $correlation) {
+   165    11x          $basis = $tupleKey->getUser() . ':' . $tupleKey->getRelation() . ':' . $tupleKey->getObject();
    166
+   167    11x          if (null !== $contextualTuples || null !== $context) {
+   168     4x              $basis .= ':' . json_encode(
+   169     4x                  ['contextual_tuples' => $contextualTuples?->jsonSerialize(), 'context' => $context],
+   170     4x                  JSON_THROW_ON_ERROR,
+   171     4x              );
    172                 }
    173
+   174    11x          $correlation = substr(hash('sha256', $basis), 0, 36);
    175             }
    176
+   177    22x      return new BatchCheckItem($tupleKey, $correlation, $contextualTuples, $context);
    178         }
    179
    180         /**
    181          * Helper for performing batch tuple write operations using a client.
    182          *
    183          * This helper provides a convenient way to perform large-scale tuple operations
    184          * that automatically handle chunking and provide detailed results about the
    185          * success or failure of each chunk. It's designed to work with the non-transaction
    186          * mode similar to the OpenFGA Go SDK.
    187          *
    188          * A chunk is sent again only when the server answers 409, 429, or 5xx, up to
    189          * `maxRetries` times (at most 10). The first retry waits `retryDelaySeconds`
    190          * and each later one twice as long, unless the answer carries a readable
    191          * `Retry-After`, whose wait replaces it. No wait is longer than 30 seconds. A
    192          * chunk is never sent again after a connection failure, because the server may
    193          * already have applied it.
    194          *
    195          * `maxParallelRequests` sends up to that many chunks at once only when the
    196          * PSR-18 client also implements HTTPlug's `HttpAsyncClient`, such as Guzzle 7
    197          * with `php-http/guzzle7-adapter`, or Symfony's `HttplugClient` with
    198          * `guzzlehttp/promises`. With any other client, chunks are sent one after
    199          * another. Results are reported in chunk order either way.
    200          *
    201          * Parameters can be omitted when using the context() helper, which provides
    202          * ambient values for client, store, and model.
    203          * Without a model here or in the context, the server uses the store's latest model.
    204          *
    205          * @param ?ClientInterface                        $client              The OpenFGA client (optional if in context)
    206          * @param StoreInterface|string|null              $store               The store to operate on (optional if in context)
    207          * @param AuthorizationModelInterface|string|null $model               The authorization model to use (optional; null
    208          *                                                                     for the store's latest model)
    209          * @param TupleKeysInterface|null                 $writes              Collection of tuples to write
    210          * @param TupleKeysInterface|null                 $deletes             Collection of tuples to delete, identified by
    211          *                                                                     user, relation and object; a condition on them
    212          *                                                                     is not sent
    213          * @param int                                     $maxParallelRequests Chunks sent at once when the HTTP client can send
    214          *                                                                     asynchronously, 1 to 20 (default: 1)
    215          * @param int                                     $maxTuplesPerChunk   Maximum tuples per chunk (default: 100)
    216          * @param int                                     $maxRetries          Chunk retries, 0 to 10 (default: 0)
    217          * @param float                                   $retryDelaySeconds   Retry wait in seconds, up to 30 (default: 1.0)
    218          * @param bool                                    $stopOnFirstError    Stop processing remaining chunks on first error (default: false)
    219          * @param OnDuplicateWrites|null                  $onDuplicateWrites   How the server treats a write of a tuple
    220          *                                                                     already stored; null or Error fails, Ignore
    221          *                                                                     skips it only when its condition matches
    222          * @param OnMissingDeletes|null                   $onMissingDeletes    How the server treats a delete of a tuple that
    223          *                                                                     does not exist; null or Error fails, Ignore
    224          *                                                                     skips it
    225          *
    226          * @throws ClientException If the client or store is missing and not available in context
    227          * @throws Throwable       If the batch operation fails completely
    228          *
    229          * @return WriteTuplesResponseInterface The result of the batch operation
    230          *
    231          * @example Processing a large batch of tuple operations with explicit parameters
    232          * $writeTuples = tuples(
    233          *     tuple('user:anne', 'viewer', 'document:1'),
    234          *     tuple('user:bob', 'viewer', 'document:2'),
    235          *     // ... hundreds more tuples
    236          * );
    237          *
    238          * $result = writes($client, $store, $model, writes: $writeTuples);
    239          * echo "Success rate: " . ($result->getSuccessRate() * 100) . "%\n";
    240          * @example Using with context (no explicit client/store/model needed)
    241          * context(function() {
    242          *     $writeTuples = tuples(
    243          *         tuple('user:anne', 'viewer', 'document:1'),
    244          *         tuple('user:bob', 'viewer', 'document:2')
    245          *     );
    246          *     return writes(writes: $writeTuples);
    247          * }, client: $client, store: $store, model: $model);
    248          *
    249          * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
    250          */
    251         function writes(
    252             ?ClientInterface $client = null,
    253             StoreInterface | string | null $store = null,
    254             AuthorizationModelInterface | string | null $model = null,
    255             ?TupleKeysInterface $writes = null,
    256             ?TupleKeysInterface $deletes = null,
    257             int $maxParallelRequests = 1,
    258             int $maxTuplesPerChunk = 100,
    259             int $maxRetries = 0,
    260             float $retryDelaySeconds = 1.0,
    261             bool $stopOnFirstError = false,
    262             ?OnDuplicateWrites $onDuplicateWrites = null,
    263             ?OnMissingDeletes $onMissingDeletes = null,
    264         ): WriteTuplesResponseInterface {
    265             // Fall back to context if parameters not provided
+   266     5x      $client = ClientResolver::resolve($client);
+   267     4x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+   268     4x      $model ??= Context::getModel();
    269
    270             /** @var WriteTuplesResponse */
+   271     4x      return $client->writeTuples(
+   272     4x          store: $store,
+   273     4x          model: $model,
+   274     4x          writes: $writes,
+   275     4x          deletes: $deletes,
+   276     4x          transactional: false,
+   277     4x          maxParallelRequests: $maxParallelRequests,
+   278     4x          maxTuplesPerChunk: $maxTuplesPerChunk,
+   279     4x          maxRetries: $maxRetries,
+   280     4x          retryDelaySeconds: $retryDelaySeconds,
+   281     4x          stopOnFirstError: $stopOnFirstError,
+   282     4x          onDuplicateWrites: $onDuplicateWrites,
+   283     4x          onMissingDeletes: $onMissingDeletes,
+   284     4x      )->unwrap();
    285         }
    286
    287         /**
    288          * Create a store and return its ID.
    289          *
    290          * Convenience helper for creating a new OpenFGA store. Stores provide data isolation
    291          * and are the top-level container for authorization models and relationship tuples.
    292          *
    293          * Parameters can be omitted when using the context() helper, which provides
    294          * ambient values for client.
    295          *
    296          * @param string           $name   The name of the store to create
    297          * @param ?ClientInterface $client An OpenFGA client instance (optional if in context)
    298          *
    299          * @throws ClientException If required parameters are missing and not available in context
    300          * @throws Throwable       If the store creation fails
    301          *
    302          * @return string The unique ID of the created store
    303          *
    304          * @example Creating a store with explicit client
    305          * $storeId = store('my-app-store', $client);
    306          * @example Using with context (no explicit client needed)
    307          * context(function() {
    308          *     return store('my-app-store');
    309          * }, client: $client);
    310          *
    311          * @see https://openfga.dev/docs/getting-started/create-store Creating and managing stores
    312          */
    313         function store(string $name, ?ClientInterface $client = null): string
    314         {
    315             // Fall back to context if parameters not provided
+   316     4x      $client = ClientResolver::resolve($client);
    317
    318             /** @var Responses\CreateStoreResponseInterface $response */
+   319     3x      $response = $client->createStore(name: $name)
+   320     3x          ->unwrap();
    321
+   322     2x      return $response->getId();
    323         }
    324
    325         /**
    326          * Define an authorization model using the OpenFGA DSL.
    327          *
    328          * Parameters can be omitted when using the context() helper, which provides
    329          * ambient values for client.
    330          *
    331          * DSL over 262,144 bytes, or with more than 100 nested parentheses on a line, is rejected.
    332          *
    333          * @param string           $dsl    The authorization model DSL
    334          * @param ?ClientInterface $client An OpenFGA client (optional if in context)
    335          *
    336          * @throws ClientException If required parameters are missing and not available in context
    337          * @throws Throwable       If the authorization model creation fails
    338          *
    339          * @return AuthorizationModelInterface The authorization model
    340          *
    341          * @example Creating DSL model with explicit client
    342          * $model = dsl($dslString, $client);
    343          * @example Using with context (no explicit client needed)
    344          * context(function() use ($dslString) {
    345          *     return dsl($dslString);
    346          * }, client: $client);
    347          *
    348          * @see https://openfga.dev/docs/configuration-language
    349          */
    350         function dsl(string $dsl, ?ClientInterface $client = null): AuthorizationModelInterface
    351         {
    352             // Fall back to context if parameters not provided
+   353     6x      $client = ClientResolver::resolve($client);
    354
    355             /** @var AuthorizationModelInterface */
+   356     5x      return $client->dsl($dsl)
+   357     5x          ->unwrap();
    358         }
    359
    360         // ==============================================================================
    361         // Results Helpers
    362         // ==============================================================================
    363
    364         /**
    365          * Helper for executing a Closure safely or unwrapping a Result.
    366          *
    367          * This helper provides a unified way to work with both closures and Result objects,
    368          * implementing the Result pattern used throughout the OpenFGA SDK. When passed a
    369          * closure, it safely executes it and wraps the result. When passed a Result, it
    370          * unwraps successful values or throws failures.
    371          *
    372          * @param Closure(): mixed|ResultInterface $context The closure to execute or Result to unwrap
    373          *
    374          * @throws Throwable if a `Failure` ResultInterface is passed and needs to be unwrapped
    375          *
    376          * @return mixed The result value or wrapped Result
    377          */
    378         function result(ResultInterface | Closure $context): mixed
    379         {
+   380     9x      if ($context instanceof Closure) {
    381                 try {
    382                     /** @var mixed $out */
+   383     7x              $out = $context();
    384
+   385     5x              return $out instanceof ResultInterface ? $out : new Success($out);
+   386     2x          } catch (Throwable $t) {
+   387     2x              return new Failure($t);
    388                 }
    389             }
    390
+   391     2x      if ($context->failed()) {
+   392     1x          throw $context->err();
    393             }
    394
+   395     1x      return $context->val();
    396         }
    397
    398         /**
    399          * Helper for unwrapping a `Success` or returning a default value.
    400          *
    401          * @param ResultInterface             $result
    402          * @param callable(mixed): mixed|null $fn
    403          *
    404          * @throws Throwable If result is a failure and no fallback is provided
    405          */
    406         function unwrap(ResultInterface $result, ?callable $fn = null): mixed
    407         {
+   408     6x      return $result->unwrap($fn);
    409         }
    410
    411         /**
    412          * Helper for executing a callback on a `Success`.
    413          *
    414          * @param ResultInterface            $result
    415          * @param callable(mixed): void|null $fn
    416          *
    417          * @throws Throwable Any exception thrown by the callback or result access
    418          */
    419         function success(ResultInterface $result, ?callable $fn = null): bool
    420         {
+   421     7x      if ($result->succeeded()) {
+   422     5x          if (null !== $fn) {
+   423     2x              $fn($result->val());
    424                 }
    425
+   426     5x          return true;
    427             }
    428
+   429     3x      return false;
    430         }
    431
    432         /**
    433          * Helper for executing a callback on a `Failure`.
    434          *
    435          * @param ResultInterface                $result
    436          * @param callable(Throwable): void|null $fn
    437          *
    438          * @throws Throwable Any exception thrown by the callback or result access
    439          */
    440         function failure(ResultInterface $result, ?callable $fn = null): bool
    441         {
+   442     6x      if ($result->failed()) {
+   443     3x          if (null !== $fn) {
+   444     1x              $fn($result->err());
    445                 }
    446
+   447     3x          return true;
    448             }
    449
+   450     4x      return false;
    451         }
    452
    453         /**
    454          * Helper for creating a `Success`.
    455          *
    456          * @param mixed $value
    457          */
    458         function ok(mixed $value): SuccessInterface
    459         {
+   460     4x      return new Success($value);
    461         }
    462
    463         /**
    464          * Helper for creating a `Failure`.
    465          *
    466          * @param Throwable $error
    467          */
    468         function err(Throwable $error): FailureInterface
    469         {
+   470     2x      return new Failure($error);
    471         }
    472
    473         // ==============================================================================
    474         // Requests Helpers
    475         // ==============================================================================
    476
    477         /**
    478          * Write relationship tuples in the simplest way possible.
    479          *
    480          * This helper provides the most straightforward way to write tuples to OpenFGA.
    481          * By default, it uses transactional mode (all-or-nothing). For bulk operations
    482          * with partial success handling, use the `writes()` helper instead.
    483          *
    484          * Parameters can be omitted when using the context() helper, which provides
    485          * ambient values for client, store, and model.
    486          * Without a model here or in the context, the server uses the store's latest model.
    487          *
    488          * @param TupleKeyInterface|TupleKeysInterface    $tuples            The tuple(s) to write
    489          * @param ?ClientInterface                        $client            The OpenFGA client (optional if in context)
    490          * @param StoreInterface|string|null              $store             The store to write to (optional if in context)
    491          * @param AuthorizationModelInterface|string|null $model             The authorization model to use (optional; null
    492          *                                                                   for the store's latest model)
    493          * @param bool                                    $transactional     Whether to use transactional mode (default: true)
    494          * @param OnDuplicateWrites|null                  $onDuplicateWrites How the server treats a tuple already stored;
    495          *                                                                   null or Error fails, Ignore skips it only when
    496          *                                                                   its condition matches
    497          *
    498          * @throws ClientException If the client or store is missing and not available in context
    499          * @throws Throwable       If the write operation fails, including any failed chunk of a non-transactional write
    500          *
    501          * @example Writing a single tuple with explicit parameters
    502          * write(tuple('user:anne', 'reader', 'document:budget'), $client, $store, $model);
    503          * @example Writing multiple tuples transactionally
    504          * write(tuples(
    505          *     tuple('user:anne', 'reader', 'document:budget'),
    506          *     tuple('user:anne', 'reader', 'document:forecast')
    507          * ), $client, $store, $model);
    508          * @example Using with context (no explicit client/store/model needed)
    509          * context(function() {
    510          *     write(tuple('user:bob', 'editor', 'document:proposal'));
    511          * }, client: $client, store: $store, model: $model);
    512          * @example Simple non-transactional write for resilience
    513          * write($tuples, $client, $store, $model, transactional: false);
    514          * @example Granting access again without failing when it is already stored with the same condition
    515          * write(tuple('user:anne', 'reader', 'document:budget'), onDuplicateWrites: OnDuplicateWrites::IGNORE);
    516          *
    517          * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
    518          */
    519         function write(
    520             TupleKeyInterface | TupleKeysInterface $tuples,
    521             ?ClientInterface $client = null,
    522             StoreInterface | string | null $store = null,
    523             AuthorizationModelInterface | string | null $model = null,
    524             bool $transactional = true,
    525             ?OnDuplicateWrites $onDuplicateWrites = null,
    526         ): void {
    527             // Fall back to context if parameters not provided
+   528    21x      $client = ClientResolver::resolve($client);
+   529    20x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+   530    20x      $model ??= Context::getModel();
    531
+   532    20x      if ($tuples instanceof TupleKeyInterface) {
+   533    14x          $tuples = new TupleKeys([$tuples]);
    534             }
    535
+   536    20x      $client->writeTuples(
+   537    20x          store: $store,
+   538    20x          model: $model,
+   539    20x          writes: $tuples,
+   540    20x          transactional: $transactional,
+   541    20x          onDuplicateWrites: $onDuplicateWrites,
+   542    20x      )->success(static function (mixed $response): void {
+   543    15x          if ($response instanceof WriteTuplesResponseInterface) {
+   544    15x              $response->throwOnFailure();
    545                 }
+   546    20x      })->unwrap();
    547         }
    548
    549         /**
    550          * Grant permissions between users and objects.
    551          *
    552          * This helper provides a more intuitive way to grant permissions by adding
    553          * relationship tuples to OpenFGA. It's functionally equivalent to `write()`
    554          * but uses clearer terminology for permission management scenarios.
    555          *
    556          * By default, it uses transactional mode (all-or-nothing). For bulk operations
    557          * with partial success handling, use the `writes()` helper instead.
    558          *
    559          * Parameters can be omitted when using the context() helper, which provides
    560          * ambient values for client, store, and model.
    561          * Without a model here or in the context, the server uses the store's latest model.
    562          *
    563          * @param TupleKeyInterface|TupleKeysInterface    $tuples            The permission(s) to grant
    564          * @param ?ClientInterface                        $client            The OpenFGA client (optional if in context)
    565          * @param StoreInterface|string|null              $store             The store to grant permissions in (optional if in context)
    566          * @param AuthorizationModelInterface|string|null $model             The authorization model to use (optional; null
    567          *                                                                   for the store's latest model)
    568          * @param bool                                    $transactional     Whether to use transactional mode (default: true)
    569          * @param OnDuplicateWrites|null                  $onDuplicateWrites How the server treats a permission already
    570          *                                                                   stored; null or Error fails, Ignore skips it
    571          *                                                                   only when its condition matches
    572          *
    573          * @throws ClientException If the client or store is missing and not available in context
    574          * @throws Throwable       If the grant operation fails
    575          *
    576          * @example Granting a single permission with explicit parameters
    577          * grant(tuple('user:anne', 'viewer', 'document:budget'), $client, $store, $model);
    578          * @example Granting multiple permissions transactionally
    579          * grant(tuples(
    580          *     tuple('user:anne', 'viewer', 'document:budget'),
    581          *     tuple('user:anne', 'editor', 'document:forecast')
    582          * ), $client, $store, $model);
    583          * @example Using with context (no explicit client/store/model needed)
    584          * context(function() {
    585          *     grant(tuple('user:bob', 'editor', 'document:proposal'));
    586          * }, client: $client, store: $store, model: $model);
    587          * @example Granting permissions based on business logic
    588          * if ($user->hasSubscription()) {
    589          *     grant(tuple($user->getId(), 'premium_user', 'feature:advanced_analytics'));
    590          * }
    591          *
    592          * @see write() The underlying implementation
    593          * @see revoke() To remove permissions
    594          * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
    595          */
    596         function grant(
    597             TupleKeyInterface | TupleKeysInterface $tuples,
    598             ?ClientInterface $client = null,
    599             StoreInterface | string | null $store = null,
    600             AuthorizationModelInterface | string | null $model = null,
    601             bool $transactional = true,
    602             ?OnDuplicateWrites $onDuplicateWrites = null,
    603         ): void {
+   604     6x      write(
+   605     6x          tuples: $tuples,
+   606     6x          client: $client,
+   607     6x          store: $store,
+   608     6x          model: $model,
+   609     6x          transactional: $transactional,
+   610     6x          onDuplicateWrites: $onDuplicateWrites,
+   611     6x      );
    612         }
    613
    614         /**
    615          * Delete relationship tuples in the simplest way possible.
    616          *
    617          * This helper provides the most straightforward way to delete tuples from OpenFGA.
    618          * By default, it uses transactional mode (all-or-nothing). For bulk operations
    619          * with partial success handling, use the `writes()` helper instead.
    620          *
    621          * Parameters can be omitted when using the context() helper, which provides
    622          * ambient values for client, store, and model.
    623          * Without a model here or in the context, the server uses the store's latest model.
    624          *
    625          * @param TupleKeyInterface|TupleKeysInterface    $tuples           The tuple(s) to delete, identified by user, relation
    626          *                                                                  and object; a condition on them is not sent
    627          * @param ?ClientInterface                        $client           The OpenFGA client (optional if in context)
    628          * @param StoreInterface|string|null              $store            The store to delete from (optional if in context)
    629          * @param AuthorizationModelInterface|string|null $model            The authorization model to use (optional; null
    630          *                                                                  for the store's latest model)
    631          * @param bool                                    $transactional    Whether to use transactional mode (default: true)
    632          * @param OnMissingDeletes|null                   $onMissingDeletes How the server treats a tuple that does not exist;
    633          *                                                                  null or Error fails, Ignore skips it
    634          *
    635          * @throws ClientException If the client or store is missing and not available in context
    636          * @throws Throwable       If the delete operation fails, including any failed chunk of a non-transactional delete
    637          *
    638          * @example Deleting a single tuple with explicit parameters
    639          * delete(tuple('user:anne', 'reader', 'document:budget'), $client, $store, $model);
    640          * @example Deleting multiple tuples transactionally
    641          * delete(tuples(
    642          *     tuple('user:anne', 'reader', 'document:budget'),
    643          *     tuple('user:bob', 'editor', 'document:forecast')
    644          * ), $client, $store, $model);
    645          * @example Using with context (no explicit client/store/model needed)
    646          * context(function() {
    647          *     delete(tuple('user:bob', 'editor', 'document:proposal'));
    648          * }, client: $client, store: $store, model: $model);
    649          * @example Simple non-transactional delete for resilience
    650          * delete($tuples, $client, $store, $model, transactional: false);
    651          * @example Removing access that may already be gone
    652          * delete(tuple('user:anne', 'reader', 'document:budget'), onMissingDeletes: OnMissingDeletes::IGNORE);
    653          *
    654          * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
    655          */
    656         function delete(
    657             TupleKeyInterface | TupleKeysInterface $tuples,
    658             ?ClientInterface $client = null,
    659             StoreInterface | string | null $store = null,
    660             AuthorizationModelInterface | string | null $model = null,
    661             bool $transactional = true,
    662             ?OnMissingDeletes $onMissingDeletes = null,
    663         ): void {
    664             // Fall back to context if parameters not provided
+   665    18x      $client = ClientResolver::resolve($client);
+   666    17x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+   667    17x      $model ??= Context::getModel();
    668
+   669    17x      if ($tuples instanceof TupleKeyInterface) {
+   670    13x          $tuples = new TupleKeys([$tuples]);
    671             }
    672
+   673    17x      $client->writeTuples(
+   674    17x          store: $store,
+   675    17x          model: $model,
+   676    17x          deletes: $tuples,
+   677    17x          transactional: $transactional,
+   678    17x          onMissingDeletes: $onMissingDeletes,
+   679    17x      )->success(static function (mixed $response): void {
+   680    14x          if ($response instanceof WriteTuplesResponseInterface) {
+   681    14x              $response->throwOnFailure();
    682                 }
+   683    17x      })->unwrap();
    684         }
    685
    686         /**
    687          * Revoke permissions between users and objects.
    688          *
    689          * This helper provides a more intuitive way to revoke permissions by removing
    690          * relationship tuples from OpenFGA. It's functionally equivalent to `delete()`
    691          * but uses clearer terminology for permission management scenarios.
    692          *
    693          * By default, it uses transactional mode (all-or-nothing). For bulk operations
    694          * with partial success handling, use the `writes()` helper instead.
    695          *
    696          * Parameters can be omitted when using the context() helper, which provides
    697          * ambient values for client, store, and model.
    698          * Without a model here or in the context, the server uses the store's latest model.
    699          *
    700          * @param TupleKeyInterface|TupleKeysInterface    $tuples           The permission(s) to revoke, identified by user,
    701          *                                                                  relation and object; a condition on them is not sent
    702          * @param ?ClientInterface                        $client           The OpenFGA client (optional if in context)
    703          * @param StoreInterface|string|null              $store            The store to revoke permissions from (optional if in context)
    704          * @param AuthorizationModelInterface|string|null $model            The authorization model to use (optional; null
    705          *                                                                  for the store's latest model)
    706          * @param bool                                    $transactional    Whether to use transactional mode (default: true)
    707          * @param OnMissingDeletes|null                   $onMissingDeletes How the server treats a permission that does not
    708          *                                                                  exist; null or Error fails, Ignore skips it
    709          *
    710          * @throws ClientException If the client or store is missing and not available in context
    711          * @throws Throwable       If the revoke operation fails
    712          *
    713          * @example Revoking a single permission with explicit parameters
    714          * revoke(tuple('user:anne', 'editor', 'document:budget'), $client, $store, $model);
    715          * @example Revoking multiple permissions transactionally
    716          * revoke(tuples(
    717          *     tuple('user:anne', 'viewer', 'document:budget'),
    718          *     tuple('user:anne', 'editor', 'document:forecast')
    719          * ), $client, $store, $model);
    720          * @example Using with context (no explicit client/store/model needed)
    721          * context(function() {
    722          *     revoke(tuple('user:bob', 'editor', 'document:proposal'));
    723          * }, client: $client, store: $store, model: $model);
    724          * @example Revoking permissions based on business logic
    725          * if ($user->subscriptionExpired()) {
    726          *     revoke(tuple($user->getId(), 'premium_user', 'feature:advanced_analytics'));
    727          * }
    728          *
    729          * @see delete() The underlying implementation
    730          * @see grant() To add permissions
    731          * @see https://openfga.dev/docs/getting-started/update-tuples Working with relationship tuples
    732          */
    733         function revoke(
    734             TupleKeyInterface | TupleKeysInterface $tuples,
    735             ?ClientInterface $client = null,
    736             StoreInterface | string | null $store = null,
    737             AuthorizationModelInterface | string | null $model = null,
    738             bool $transactional = true,
    739             ?OnMissingDeletes $onMissingDeletes = null,
    740         ): void {
+   741     6x      delete(
+   742     6x          tuples: $tuples,
+   743     6x          client: $client,
+   744     6x          store: $store,
+   745     6x          model: $model,
+   746     6x          transactional: $transactional,
+   747     6x          onMissingDeletes: $onMissingDeletes,
+   748     6x      );
    749         }
    750
    751         /**
    752          * Read relationship tuples with automatic pagination.
    753          *
    754          * This helper provides a simplified way to read tuples from OpenFGA with automatic
    755          * pagination to collect all results. It continues fetching pages until all tuples
    756          * matching the query are retrieved, making it easy to work with large datasets
    757          * without manual pagination handling.
    758          *
    759          * Parameters can be omitted when using the context() helper, which provides
    760          * ambient values for client and store.
    761          *
    762          * @param ?ClientInterface           $client      The OpenFGA client (optional if in context)
    763          * @param StoreInterface|string|null $store       The store to read from (optional if in context)
    764          * @param ?TupleKeyInterface         $tuple       Optional tuple key to filter results (null reads all tuples);
    765          *                                                a condition on it is not sent
    766          * @param int                        $pageSize    Number of tuples per page (default: 50, max: 1000)
    767          * @param ?Consistency               $consistency Optional consistency level for the query
    768          *
    769          * @throws ClientException  If required parameters are missing and not available in context
    770          * @throws NetworkException If the server returns a continuation token it already returned
    771          * @throws Throwable        If the read operation fails
    772          *
    773          * @return array<TupleKeyInterface> Array of all tuples matching the query
    774          *
    775          * @example Reading all tuples with explicit parameters
    776          * $allTuples = read($client, $store);
    777          * foreach ($allTuples as $tuple) {
    778          *     echo "{$tuple->getUser()} {$tuple->getRelation()} {$tuple->getObject()}\n";
    779          * }
    780          * @example Reading tuples with filtering
    781          * $userTuples = read($client, $store, tuple('user:anne', '', ''));
    782          * @example Using with context (no explicit client/store needed)
    783          * context(function() {
    784          *     $allTuples = read();
    785          *     return count($allTuples);
    786          * }, client: $client, store: $store);
    787          * @example Reading with specific page size and consistency
    788          * $tuples = read($client, $store, pageSize: 100, consistency: Consistency::HigherConsistency);
    789          *
    790          * @see https://openfga.dev/docs/getting-started/reading-tuples Reading relationship tuples
    791          */
    792         function read(
    793             ?ClientInterface $client = null,
    794             StoreInterface | string | null $store = null,
    795             ?TupleKeyInterface $tuple = null,
    796             int $pageSize = 50,
    797             ?Consistency $consistency = null,
    798         ): array {
    799             // Ensure pageSize is positive
+   800    14x      if (0 >= $pageSize) {
    801                 $pageSize = 50;
    802             }
    803             // Fall back to context if parameters not provided
+   804    14x      $client = ClientResolver::resolve($client);
+   805    13x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
    806
+   807    13x      $allTuples = [];
+   808    13x      $continuationToken = null;
+   809    13x      $tokens = new ContinuationTokens;
    810
+   811    13x      while (true) {
    812                 /** @var Responses\ReadTuplesResponseInterface $response */
+   813    13x          $response = $client->readTuples(
+   814    13x              store: $store,
+   815    13x              tuple: $tuple,
+   816    13x              pageSize: $pageSize,
+   817    13x              continuationToken: $continuationToken,
+   818    13x              consistency: $consistency,
+   819    13x          )->unwrap();
    820
    821                 // Add tuples from this page to our collection
+   822    13x          foreach ($response->getTuples() as $responseTuple) {
+   823    10x              $allTuples[] = $responseTuple->getKey();
    824                 }
    825
+   826    13x          $continuationToken = $response->getContinuationToken();
    827
+   828    13x          if (null === $continuationToken || '' === $continuationToken) {
+   829     8x              break;
    830                 }
    831
+   832     9x          if ($tokens->repeated($continuationToken)) {
+   833     5x              throw ContinuationTokens::repeatedTokenException();
    834                 }
    835             }
    836
+   837     8x      return $allTuples;
    838         }
    839
    840         /**
    841          * List all tuple changes in a store with automatic pagination.
    842          *
    843          * This helper provides a simplified way to retrieve all tuple changes from a store,
    844          * automatically handling pagination to collect all available changes. Changes track
    845          * the history of relationship modifications (creates and deletes) in your authorization
    846          * store, essential for auditing, debugging, and maintaining consistency.
    847          *
    848          * Parameters can be omitted when using the context() helper, which provides
    849          * ambient values for client and store.
    850          *
    851          * @param ?ClientInterface           $client    The OpenFGA client (optional if in context)
    852          * @param StoreInterface|string|null $store     The store to list changes from (optional if in context)
    853          * @param int                        $pageSize  Number of changes per page (default: 50, must be positive)
    854          * @param ?string                    $type      Filter changes by object type (optional)
    855          * @param ?DateTimeImmutable         $startTime Only include changes at or after this time (optional)
    856          *
    857          * @throws ClientException          If required parameters are missing and not available in context
    858          * @throws InvalidArgumentException If pageSize is not positive
    859          * @throws NetworkException         If the server returns a continuation token it already returned on a page of changes
    860          * @throws Throwable                If the operation fails
    861          *
    862          * @return array<TupleChangeInterface> Array of all tuple changes in the store
    863          *
    864          * @example Get all changes in a store with explicit parameters
    865          * $allChanges = changes($client, $store);
    866          * foreach ($allChanges as $change) {
    867          *     echo "Change: {$change->getOperation()->value} at {$change->getTimestamp()->format('Y-m-d H:i:s')}\n";
    868          * }
    869          * @example Get changes for specific object type
    870          * $documentChanges = changes($client, $store, type: 'document');
    871          * @example Get recent changes since yesterday
    872          * $recentChanges = changes($client, $store, startTime: new DateTimeImmutable('-1 day'));
    873          * @example Using with context (no explicit client/store needed)
    874          * context(function() {
    875          *     $allChanges = changes();
    876          *     return count($allChanges); // Return total change count
    877          * }, client: $client, store: $store);
    878          * @example Custom page size for large datasets
    879          * $changes = changes($client, $store, pageSize: 100);
    880          *
    881          * @see https://openfga.dev/docs/interacting/read-tuple-changes Reading tuple changes
    882          */
    883         function changes(
    884             ?ClientInterface $client = null,
    885             StoreInterface | string | null $store = null,
    886             int $pageSize = 50,
    887             ?string $type = null,
    888             ?DateTimeImmutable $startTime = null,
    889         ): array {
    890             // Ensure pageSize is positive
+   891    15x      if (0 >= $pageSize) {
+   892     1x          $pageSize = 50;
    893             }
    894             // Fall back to context if parameters not provided
+   895    15x      $client = ClientResolver::resolve($client);
+   896    14x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
    897
+   898    14x      $allChanges = [];
+   899    14x      $continuationToken = null;
+   900    14x      $tokens = new ContinuationTokens;
    901
+   902    14x      while (true) {
    903                 /** @var Responses\ListTupleChangesResponseInterface $response */
+   904    14x          $response = $client->listTupleChanges(
+   905    14x              store: $store,
+   906    14x              continuationToken: $continuationToken,
+   907    14x              pageSize: $pageSize,
+   908    14x              type: $type,
+   909    14x              startTime: $startTime,
+   910    14x          )->unwrap();
    911
    912                 // Add changes from this page to our collection
+   913    14x          foreach ($response->getChanges() as $change) {
+   914    10x              $allChanges[] = $change;
    915                 }
    916
+   917    14x          $continuationToken = $response->getContinuationToken();
    918
+   919    14x          if (null === $continuationToken || '' === $continuationToken || 0 === $response->getChanges()->count()) {
+   920    10x              break;
    921                 }
    922
+   923     7x          if ($tokens->repeated($continuationToken)) {
+   924     4x              throw ContinuationTokens::repeatedTokenException();
    925                 }
    926             }
    927
+   928    10x      return $allChanges;
    929         }
    930
    931         /**
    932          * Check for a relationship with guaranteed boolean result.
    933          *
    934          * This helper safely checks permissions and returns false for any error
    935          * condition (network failures, authentication issues, malformed requests, etc.).
    936          * Use the standard client->check() method if you need detailed error information.
    937          *
    938          * Parameters can be omitted when using the context() helper, which provides
    939          * ambient values for client, store, and model.
    940          * Without a model here or in the context, the server uses the store's latest model.
    941          *
    942          * You can pass either a TupleKey object or individual user, relation, and object parameters:
    943          *
    944          * @param  ?TupleKeyInterface                      $tuple            Optional pre-built tuple key to check
    945          * @param  ?string                                 $user             Optional user identifier (required if $tuple not provided)
    946          * @param  ?string                                 $relation         Optional relation (required if $tuple not provided)
    947          * @param  ?string                                 $object           Optional object identifier (required if $tuple not provided)
    948          * @param  ?RelationshipConditionInterface         $condition        Not sent: a check takes no condition on the
    949          *                                                                   checked tuple, so put the values a condition
    950          *                                                                   needs in `$context`
    951          * @param  ?ClientInterface                        $client           The OpenFGA client (optional if in context)
    952          * @param  StoreInterface|string|null              $store            The store to use (optional if in context)
    953          * @param  AuthorizationModelInterface|string|null $model            The authorization model to use (optional; null
    954          *                                                                   for the store's latest model)
    955          * @param  ?bool                                   $trace            Whether to trace the check
    956          * @param  ?object                                 $context          Context to use for the check
    957          * @param  ?TupleKeysInterface                     $contextualTuples Contextual tuples to use for the check
    958          * @param  ?Consistency                            $consistency      Consistency level to use for the check
    959          * @return bool                                    True if explicitly allowed, false for denied or any error
    960          *
    961          * @example Using with a TupleKey object and explicit parameters
    962          * allowed($tuple, client: $client, store: $store, model: $model)
    963          * @example Using with individual parameters
    964          * allowed(user: 'user:anne', relation: 'viewer', object: 'document:budget', client: $client, store: $store, model: $model)
    965          * @example Using with context (no explicit client/store/model needed)
    966          * context(function() {
    967          *     return allowed(tuple: tuple('user:anne', 'viewer', 'document:budget'));
    968          * }, client: $client, store: $store, model: $model);
    969          * @example Using with all options
    970          * allowed(user: 'user:anne', relation: 'viewer', object: 'document:budget', trace: true, client: $client, store: $store, model: $model)
    971          *
    972          * @see https://openfga.dev/docs/getting-started/perform-check#02-calling-check-api Checking permissions
    973          */
    974         function allowed(
    975             ?TupleKeyInterface $tuple = null,
    976             ?string $user = null,
    977             ?string $relation = null,
    978             ?string $object = null,
    979             ?RelationshipConditionInterface $condition = null,
    980             ?ClientInterface $client = null,
    981             StoreInterface | string | null $store = null,
    982             AuthorizationModelInterface | string | null $model = null,
    983             ?bool $trace = null,
    984             ?object $context = null,
    985             ?TupleKeysInterface $contextualTuples = null,
    986             ?Consistency $consistency = null,
    987         ): bool {
    988             try {
    989                 // Fall back to context if parameters not provided
+   990    16x          $client = ClientResolver::resolve($client);
+   991    15x          $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+   992    15x          $model ??= Context::getModel();
    993
    994                 // Determine the tuple to use
+   995    15x          if ($tuple instanceof TupleKeyInterface) {
+   996     7x              $tupleKey = $tuple;
    997                 } else {
    998                     // Build TupleKey from individual parameters
+   999     8x              if (null === $user || null === $relation || null === $object) {
+  1000     2x                  throw new InvalidArgumentException('Either $tuple must be provided, or all of $user, $relation, and $object must be provided');
   1001                     }
   1002
+  1003     6x              $tupleKey = new TupleKey($user, $relation, $object, $condition);
   1004                 }
   1005
   1006                 /** @var Responses\CheckResponseInterface $response */
+  1007    13x          $response = $client->check(
+  1008    13x              store: $store,
+  1009    13x              model: $model,
+  1010    13x              tuple: $tupleKey,
+  1011    13x              trace: $trace,
+  1012    13x              context: $context,
+  1013    13x              contextualTuples: $contextualTuples,
+  1014    13x              consistency: $consistency,
+  1015    13x          )->unwrap();
   1016
+  1017    11x          return $response->getAllowed() ?? false;
+  1018     5x      } catch (Throwable) {
   1019                 // Return false for any error (network, auth, validation, etc.)
+  1020     5x          return false;
   1021             }
   1022         }
   1023
   1024         /**
   1025          * Create an authorization model.
   1026          *
   1027          * Parameters can be omitted when using the context() helper, which provides
   1028          * ambient values for client and store.
   1029          *
   1030          * @param AuthorizationModelInterface $model  The authorization model to create
   1031          * @param ?ClientInterface            $client An OpenFGA client (optional if in context)
   1032          * @param StoreInterface|string|null  $store  The store to use (optional if in context)
   1033          *
   1034          * @throws ClientException If required parameters are missing and not available in context
   1035          * @throws Throwable       If the model creation fails
   1036          *
   1037          * @return string The authorization model ID
   1038          *
   1039          * @example Creating a model with explicit parameters
   1040          * $modelId = model($authModel, $client, $store);
   1041          * @example Using with context (no explicit client/store needed)
   1042          * context(function() use ($authModel) {
   1043          *     return model($authModel);
   1044          * }, client: $client, store: $store);
   1045          *
   1046          * @see https://openfga.dev/docs/getting-started/configure-model#step-by-step Creating an authorization model
   1047          */
   1048         function model(AuthorizationModelInterface $model, ?ClientInterface $client = null, StoreInterface | string | null $store = null): string
   1049         {
   1050             // Fall back to context if parameters not provided
+  1051     6x      $client = ClientResolver::resolve($client);
+  1052     5x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
   1053
   1054             /** @var Responses\CreateAuthorizationModelResponseInterface $response */
+  1055     5x      $response = $client->createAuthorizationModel(
+  1056     5x          store: $store,
+  1057     5x          typeDefinitions: $model->getTypeDefinitions(),
+  1058     5x          conditions: $model->getConditions(),
+  1059     5x          schemaVersion: $model->getSchemaVersion(),
+  1060     5x      )
+  1061     5x          ->unwrap();
   1062
+  1063     4x      return $response->getModel();
   1064         }
   1065
   1066         /**
   1067          * Stream all objects a user has a specific relation to and collect them into an array.
   1068          *
   1069          * This helper provides a simplified way to use the streamedListObjects method,
   1070          * which efficiently retrieves all objects of a given type that a user has access to
   1071          * through a specific relationship. Unlike the regular listObjects method, this streams
   1072          * results without pagination limitations. A failed request or a stream that breaks
   1073          * part-way throws, so an empty array always means the user has access to nothing.
   1074          *
   1075          * Parameters can be omitted when using the context() helper, which provides
   1076          * ambient values for client, store, and model.
   1077          * Without a model here or in the context, the server uses the store's latest model.
   1078          *
   1079          * @param string                                  $type             The object type to search for (for example, 'document', 'folder')
   1080          * @param string                                  $relation         The relation to check (for example, 'viewer', 'owner')
   1081          * @param string                                  $user             The user to check for (for example, 'user:anne')
   1082          * @param ?ClientInterface                        $client           The OpenFGA client (optional if in context)
   1083          * @param StoreInterface|string|null              $store            The store to query (optional if in context)
   1084          * @param AuthorizationModelInterface|string|null $model            The authorization model to use (optional; null
   1085          *                                                                  for the store's latest model)
   1086          * @param ?object                                 $context          Optional context for condition evaluation
   1087          * @param ?TupleKeysInterface                     $contextualTuples Optional contextual tuples for the query
   1088          * @param ?Consistency                            $consistency      Optional consistency level for the query
   1089          *
   1090          * @throws ClientException If the client or store is missing and not available in context
   1091          * @throws Throwable       If the request fails or the stream reports an error part-way through
   1092          *
   1093          * @return array<string> Array of object IDs the user has the specified relation to
   1094          *
   1095          * @example Find all documents a user can view with explicit parameters
   1096          * $documents = objects('document', 'viewer', 'user:anne', $client, $store, $model);
   1097          * // Returns: ['document:budget', 'document:forecast', 'document:report']
   1098          * @example Find all folders a user owns with contextual tuples
   1099          * $ownedFolders = objects('folder', 'owner', 'user:bob', $client, $store, $model,
   1100          *     contextualTuples: tuples(
   1101          *         tuple('user:bob', 'owner', 'folder:temp')
   1102          *     )
   1103          * );
   1104          * @example Using with context (no explicit client/store/model needed)
   1105          * context(function() {
   1106          *     return objects('document', 'viewer', 'user:anne');
   1107          * }, client: $client, store: $store, model: $model);
   1108          *
   1109          * @see https://openfga.dev/docs/getting-started/perform-list-objects Listing objects
   1110          */
   1111         function objects(
   1112             string $type,
   1113             string $relation,
   1114             string $user,
   1115             ?ClientInterface $client = null,
   1116             StoreInterface | string | null $store = null,
   1117             AuthorizationModelInterface | string | null $model = null,
   1118             ?object $context = null,
   1119             ?TupleKeysInterface $contextualTuples = null,
   1120             ?Consistency $consistency = null,
   1121         ): array {
+  1122     5x      $client = ClientResolver::resolve($client);
+  1123     3x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+  1124     3x      $model ??= Context::getModel();
   1125
   1126             /** @var Generator<int, Responses\StreamedListObjectsResponseInterface> $generator */
+  1127     3x      $generator = $client->streamedListObjects(
+  1128     3x          store: $store,
+  1129     3x          model: $model,
+  1130     3x          type: $type,
+  1131     3x          relation: $relation,
+  1132     3x          user: $user,
+  1133     3x          context: $context,
+  1134     3x          contextualTuples: $contextualTuples,
+  1135     3x          consistency: $consistency,
+  1136     3x      )->unwrap();
   1137
+  1138     2x      $objects = [];
   1139
+  1140     2x      foreach ($generator as $streamedResponse) {
+  1141     2x          $objects[] = $streamedResponse->getObject();
   1142             }
   1143
+  1144     1x      return $objects;
   1145         }
   1146
   1147         /**
   1148          * List all authorization models in a store with automatic pagination.
   1149          *
   1150          * This helper provides a simplified way to retrieve all authorization models from a store,
   1151          * automatically handling pagination to collect all available models. Unlike the regular
   1152          * listAuthorizationModels method, this continues fetching until all models are retrieved.
   1153          *
   1154          * Parameters can be omitted when using the context() helper, which provides
   1155          * ambient values for client and store.
   1156          *
   1157          * @param ?ClientInterface           $client The OpenFGA client (optional if in context)
   1158          * @param StoreInterface|string|null $store  The store to list models from (optional if in context)
   1159          *
   1160          * @throws ClientException  If required parameters are missing and not available in context
   1161          * @throws NetworkException If the server returns a continuation token it already returned
   1162          * @throws Throwable        If the operation fails
   1163          *
   1164          * @return array<AuthorizationModelInterface> Array of all authorization models in the store
   1165          *
   1166          * @example Get all authorization models in a store with explicit parameters
   1167          * $allModels = models($client, $storeId);
   1168          * foreach ($allModels as $model) {
   1169          *     echo "Model: {$model->getId()}\n";
   1170          * }
   1171          * @example Using with context (no explicit client/store needed)
   1172          * context(function() {
   1173          *     $allModels = models();
   1174          *     return end($allModels); // Get latest model
   1175          * }, client: $client, store: $store);
   1176          * @example Find the latest authorization model
   1177          * $allModels = models($client, $store);
   1178          * $latestModel = end($allModels); // Models are typically returned in chronological order
   1179          *
   1180          * @see https://openfga.dev/docs/getting-started/immutable-models#viewing-all-the-authorization-models Listing models
   1181          */
   1182         function models(
   1183             ?ClientInterface $client = null,
   1184             StoreInterface | string | null $store = null,
   1185         ): array {
   1186             // Fall back to context if parameters not provided
+  1187     7x      $client = ClientResolver::resolve($client);
+  1188     6x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
   1189
+  1190     6x      $allModels = [];
+  1191     6x      $continuationToken = null;
+  1192     6x      $tokens = new ContinuationTokens;
   1193
+  1194     6x      while (true) {
   1195                 /** @var Responses\ListAuthorizationModelsResponseInterface $response */
+  1196     6x          $response = $client->listAuthorizationModels(
+  1197     6x              store: $store,
+  1198     6x              continuationToken: $continuationToken,
+  1199     6x          )->unwrap();
   1200
   1201                 // Add models from current page to collection
+  1202     6x          foreach ($response->getModels() as $model) {
+  1203     5x              $allModels[] = $model;
   1204                 }
   1205
+  1206     6x          $continuationToken = $response->getContinuationToken();
   1207
+  1208     6x          if (null === $continuationToken || '' === $continuationToken) {
+  1209     1x              break;
   1210                 }
   1211
+  1212     6x          if ($tokens->repeated($continuationToken)) {
+  1213     5x              throw ContinuationTokens::repeatedTokenException();
   1214                 }
   1215             }
   1216
+  1217     1x      return $allModels;
   1218         }
   1219
   1220         /**
   1221          * Perform batch authorization checks with simplified syntax.
   1222          *
   1223          * This helper provides a simplified way to perform multiple authorization checks
   1224          * in a single request using BatchCheckItem instances. It automatically handles
   1225          * BatchCheckItems collection creation, making batch checks more approachable.
   1226          *
   1227          * Identical items, with the same correlation ID and the same check, are sent once
   1228          * and appear once in the result. Give each different check its own correlation ID:
   1229          * one ID given to two different checks throws before anything is sent.
   1230          *
   1231          * Parameters can be omitted when using the context() helper, which provides
   1232          * ambient values for client, store, and model.
   1233          * Without a model here or in the context, the server uses the store's latest model.
   1234          *
   1235          * To choose a consistency level for the batch, call `$client->batchCheck(consistency: Consistency::HIGHER_CONSISTENCY)`
   1236          * directly; this helper uses the server's default.
   1237          *
   1238          * @param ?ClientInterface                        $client    The OpenFGA client (optional if in context)
   1239          * @param StoreInterface|string|null              $store     The store to check against (optional if in context)
   1240          * @param AuthorizationModelInterface|string|null $model     The authorization model to use (optional; null
   1241          *                                                           for the store's latest model)
   1242          * @param BatchCheckItemInterface                 ...$checks Variable number of BatchCheckItem instances; each item's
   1243          *                                                           tuple is sent without its condition, so put the values a
   1244          *                                                           condition needs in its context
   1245          *
   1246          * @throws ClientException          If the client or store is missing and not available in context, or one
   1247          *                                  correlation ID is given to two different checks
   1248          * @throws ClientThrowable          If batch item validation fails
   1249          * @throws InvalidArgumentException If check specification is invalid
   1250          * @throws JsonException            If a check's context cannot be encoded as JSON
   1251          * @throws ReflectionException      If schema reflection fails
   1252          * @throws Throwable                If the batch check operation fails
   1253          *
   1254          * @return array<string, bool> Map of correlation ID to allowed/denied result
   1255          *
   1256          * @example Simple batch check with explicit parameters
   1257          * $results = checks(
   1258          *     $client, $store, $model,
   1259          *     new BatchCheckItem(tuple('user:anne', 'viewer', 'document:budget'), 'anne-check'),
   1260          *     new BatchCheckItem(tuple('user:bob', 'editor', 'document:budget'), 'bob-check')
   1261          * );
   1262          * // Returns: ['anne-check' => true, 'bob-check' => false]
   1263          * @example Using with context (no explicit client/store/model needed)
   1264          * context(function() {
   1265          *     return checks(
   1266          *         null, null, null,
   1267          *         new BatchCheckItem(tuple('user:anne', 'viewer', 'document:budget'), 'anne-check'),
   1268          *         new BatchCheckItem(tuple('user:bob', 'editor', 'document:budget'), 'bob-check')
   1269          *     );
   1270          * }, client: $client, store: $store, model: $model);
   1271          *
   1272          * @see https://openfga.dev/docs/getting-started/perform-check#03-calling-batch-check-api Batch checking permissions
   1273          */
   1274         function checks(
   1275             ?ClientInterface $client = null,
   1276             StoreInterface | string | null $store = null,
   1277             AuthorizationModelInterface | string | null $model = null,
   1278             BatchCheckItemInterface ...$checks,
   1279         ): array {
   1280             // Fall back to context if parameters not provided
+  1281     5x      $client = ClientResolver::resolve($client);
+  1282     4x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+  1283     4x      $model ??= Context::getModel();
   1284
+  1285     4x      $unique = [];
   1286
+  1287     4x      foreach ($checks as $check) {
+  1288     4x          $id = $check->getCorrelationId();
   1289
+  1290     4x          if (! isset($unique[$id])) {
+  1291     4x              $unique[$id] = $check;
   1292
+  1293     4x              continue;
   1294                 }
   1295
+  1296     3x          $encoded = json_encode($check->jsonSerialize(), JSON_THROW_ON_ERROR);
   1297
+  1298     3x          if ($encoded !== json_encode($unique[$id]->jsonSerialize(), JSON_THROW_ON_ERROR)) {
+  1299     1x              $message = trans(Messages::INVALID_CORRELATION_ID_DUPLICATE, ['correlationId' => $id]);
   1300
+  1301     1x              throw new ClientException(ClientError::Validation, context: ['message' => $message]);
   1302                 }
   1303             }
   1304
+  1305     3x      $batchCheckItems = new Models\Collections\BatchCheckItems(array_values($unique));
   1306
   1307             /** @var Responses\BatchCheckResponseInterface $response */
+  1308     3x      $response = $client->batchCheck(
+  1309     3x          store: $store,
+  1310     3x          model: $model,
+  1311     3x          checks: $batchCheckItems,
+  1312     3x      )->unwrap();
   1313
+  1314     3x      $results = [];
   1315
+  1316     3x      foreach ($response->getResult() as $correlationId => $batchCheckSingleResult) {
+  1317     3x          $results[$correlationId] = $batchCheckSingleResult->getAllowed() ?? false;
   1318             }
   1319
+  1320     3x      return $results;
   1321         }
   1322
   1323         /**
   1324          * List all users who have a specific relationship with an object.
   1325          *
   1326          * This helper provides a simplified way to use the listUsers method, which finds
   1327          * all users (and optionally groups) that have a specific relationship with an object.
   1328          * It's the inverse of permission checking - instead of asking "can this user access
   1329          * this object?", it asks "which users can access this object?". Results are streamed
   1330          * automatically with pagination handled internally.
   1331          *
   1332          * Parameters can be omitted when using the context() helper, which provides
   1333          * ambient values for client, store, and model.
   1334          * Without a model here or in the context, the server uses the store's latest model.
   1335          *
   1336          * @param string                                           $object           The object to check relationships for (for example, 'document:budget')
   1337          * @param string                                           $relation         The relationship to check (for example, 'viewer', 'editor', 'owner')
   1338          * @param UserTypeFilterInterface|UserTypeFiltersInterface $filters          Filters for user types to include
   1339          * @param ?ClientInterface                                 $client           The OpenFGA client (optional if in context)
   1340          * @param StoreInterface|string|null                       $store            The store to query (optional if in context)
   1341          * @param AuthorizationModelInterface|string|null          $model            The authorization model to use (optional;
   1342          *                                                                           null for the store's latest model)
   1343          * @param ?object                                          $context          Optional additional context for evaluation
   1344          * @param ?TupleKeysInterface                              $contextualTuples Optional contextual tuples for the query
   1345          * @param ?Consistency                                     $consistency      Optional consistency level for the query
   1346          *
   1347          * @throws ClientException If the client or store is missing and not available in context
   1348          * @throws Throwable       If the request fails
   1349          *
   1350          * @return array<string> The users who have the relationship, in the server's order: 'type:id' for an object,
   1351          *                       'type:*' for a wildcard, and 'type:id#relation' for a userset
   1352          *
   1353          * @example Find all users who can view a document with explicit parameters
   1354          * $viewers = users('document:budget', 'viewer', filter('user'), $client, $store, $model);
   1355          * // Returns: ['user:anne', 'user:bob', 'user:charlie']
   1356          * @example Find both users and groups with edit access
   1357          * $editors = users('document:budget', 'editor',
   1358          *     filters(filter('user'), filter('group', 'member')),
   1359          *     $client, $store, $model
   1360          * );
   1361          * // Returns: ['user:*', 'user:anne', 'group:engineering#member']
   1362          * @example Using with context (no explicit client/store/model needed)
   1363          * context(function() {
   1364          *     return users('document:budget', 'viewer', filter('user'));
   1365          * }, client: $client, store: $store, model: $model);
   1366          * @example Find users with contextual tuples
   1367          * $editors = users('document:technical-spec', 'editor', filter('user'),
   1368          *     $client, $store, $model,
   1369          *     contextualTuples: tuples(
   1370          *         tuple('user:anne', 'member', 'team:engineering')
   1371          *     )
   1372          * );
   1373          *
   1374          * @see https://openfga.dev/docs/getting-started/perform-list-users Listing users
   1375          */
   1376         function users(
   1377             string $object,
   1378             string $relation,
   1379             UserTypeFiltersInterface | UserTypeFilterInterface $filters,
   1380             ?ClientInterface $client = null,
   1381             StoreInterface | string | null $store = null,
   1382             AuthorizationModelInterface | string | null $model = null,
   1383             ?object $context = null,
   1384             ?TupleKeysInterface $contextualTuples = null,
   1385             ?Consistency $consistency = null,
   1386         ): array {
+  1387    13x      $client = ClientResolver::resolve($client);
+  1388    11x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+  1389    11x      $model ??= Context::getModel();
   1390
+  1391    11x      if ($filters instanceof UserTypeFilterInterface) {
+  1392     4x          $filters = new UserTypeFilters([$filters]);
   1393             }
   1394
   1395             /** @var Responses\ListUsersResponseInterface $response */
+  1396    11x      $response = $client->listUsers(
+  1397    11x          store: $store,
+  1398    11x          model: $model,
+  1399    11x          object: $object,
+  1400    11x          relation: $relation,
+  1401    11x          userFilters: $filters,
+  1402    11x          context: $context,
+  1403    11x          contextualTuples: $contextualTuples,
+  1404    11x          consistency: $consistency,
+  1405    11x      )->unwrap();
   1406
+  1407     9x      $users = [];
   1408
+  1409     9x      foreach ($response->getUsers() as $user) {
+  1410     8x          $object = $user->getObject();
+  1411     8x          $wildcard = $user->getWildcard();
+  1412     8x          $userset = $user->getUserset();
   1413
+  1414     8x          if (is_string($object)) {
+  1415     7x              $users[] = $object;
+  1416     2x          } elseif ($object instanceof UserObjectInterface) {
+  1417     1x              $users[] = (string) $object;
+  1418     2x          } elseif (null !== $wildcard) {
+  1419     1x              $users[] = $wildcard->getType() . ':*';
+  1420     2x          } elseif (null !== $userset) {
+  1421     2x              $users[] = $userset->getType() . ':' . $userset->getId() . '#' . $userset->getRelation();
   1422                 }
   1423             }
   1424
+  1425     9x      return $users;
   1426         }
   1427
   1428         /**
   1429          * Helper for creating a UserTypeFilter for user type filtering.
   1430          *
   1431          * This helper provides a convenient way to create UserTypeFilter instances without
   1432          * needing to write the full class name. UserTypeFilter is used to specify which
   1433          * types of users should be included in authorization queries like listUsers.
   1434          *
   1435          * @param string      $type     The user type to filter by (for example, 'user', 'group', 'organization')
   1436          * @param string|null $relation Optional relation to filter by (for example, 'member', 'admin', 'owner')
   1437          *
   1438          * @throws InvalidArgumentException If filter parameters are invalid
   1439          * @throws ReflectionException      If exception location capture fails
   1440          *
   1441          * @return UserTypeFilterInterface The created user type filter
   1442          *
   1443          * @example Filter for direct users only
   1444          * $userFilter = filter('user');
   1445          * @example Filter for group members
   1446          * $groupMemberFilter = filter('group', 'member');
   1447          * @example Filter for organization admins
   1448          * $orgAdminFilter = filter('organization', 'admin');
   1449          * @example Using with users() helper
   1450          * $viewers = users('document:budget', 'viewer', filter('user'), $client, $store, $model);
   1451          *
   1452          * @see https://openfga.dev/docs/getting-started/perform-list-users Listing users
   1453          */
   1454         function filter(string $type, ?string $relation = null): UserTypeFilterInterface
   1455         {
+  1456    16x      return new UserTypeFilter($type, $relation);
   1457         }
   1458
   1459         /**
   1460          * Helper for creating UserTypeFilters collection from multiple UserTypeFilter instances.
   1461          *
   1462          * This helper provides a convenient way to create UserTypeFilters collections for
   1463          * authorization queries. It accepts a variable number of UserTypeFilter instances
   1464          * and creates a properly typed collection that can be used with listUsers operations.
   1465          *
   1466          * @param UserTypeFilterInterface ...$filters Variable number of UserTypeFilter instances
   1467          *
   1468          * @throws InvalidArgumentException If filter validation fails
   1469          * @throws ReflectionException      If exception location capture fails
   1470          * @throws ClientThrowable          If collection creation fails
   1471          *
   1472          * @return UserTypeFiltersInterface The created collection of user type filters
   1473          *
   1474          * @example Simple user filter
   1475          * $userFilters = filters(filter('user'));
   1476          * @example Multiple user types
   1477          * $mixedFilters = filters(
   1478          *     filter('user'),
   1479          *     filter('group'),
   1480          *     filter('organization', 'admin')
   1481          * );
   1482          * @example Using with users() helper
   1483          * $editors = users('document:budget', 'editor',
   1484          *     filters(
   1485          *         filter('user'),
   1486          *         filter('group', 'member')
   1487          *     ),
   1488          *     $client, $store, $model
   1489          * );
   1490          * @example Complex authorization queries
   1491          * $contributors = users('project:website', 'contributor',
   1492          *     filters(
   1493          *         filter('user'),
   1494          *         filter('service_account'),
   1495          *         filter('team', 'member'),
   1496          *         filter('organization', 'developer')
   1497          *     ),
   1498          *     $client, $store, $model
   1499          * );
   1500          *
   1501          * @see https://openfga.dev/docs/getting-started/perform-list-users Listing users
   1502          */
   1503         function filters(UserTypeFilterInterface ...$filters): UserTypeFiltersInterface
   1504         {
+  1505     6x      return new UserTypeFilters($filters);
   1506         }
   1507
   1508         // ==============================================================================
   1509         // Language Helpers
   1510         // ==============================================================================
   1511
   1512         /**
   1513          * Helper for quickly obtaining a Language enum instance without extra boilerplate.
   1514          *
   1515          * This helper provides a convenient way to get Language enum instances either
   1516          * by locale code (string) or by returning the default language. It eliminates
   1517          * the need to write `Language::fromLocale()` or `Language::default()` in most cases.
   1518          *
   1519          * @param  string|null $locale Optional locale code (for example, 'en', 'de', 'pt_BR')
   1520          * @return Language    The matching Language enum or default if locale not provided/found
   1521          *
   1522          * @example Getting default language
   1523          * $defaultLang = lang(); // Returns Language::English
   1524          * @example Getting language by locale
   1525          * $portuguese = lang('pt_BR'); // Returns Language::PortugueseBrazilian
   1526          * $german = lang('de'); // Returns Language::German
   1527          * @example Using in client configuration
   1528          * $client = new Client($url, language: lang('de'));
   1529          */
   1530         function lang(?string $locale = null): Language
   1531         {
+  1532    11x      if (null === $locale) {
+  1533     4x          return Language::default();
   1534             }
   1535
+  1536     9x      return Language::fromLocale($locale) ?? Language::default();
   1537         }
   1538
   1539         /**
   1540          * Helper for translating messages without needing to call Translator::trans() directly.
   1541          *
   1542          * This helper provides a convenient shortcut for translating Messages enum values
   1543          * using the Translator class. It eliminates the need to write the full
   1544          * `Translator::trans()` static method call and provides a more fluent API.
   1545          *
   1546          * @param Messages             $message    The message enum case to translate
   1547          * @param array<string, mixed> $parameters Parameters to substitute in the message
   1548          * @param Language|null        $language   Optional language override for translation
   1549          *
   1550          * @throws InvalidArgumentException If message translation parameters are invalid
   1551          *
   1552          * @return string The translated message
   1553          *
   1554          * @example Basic translation
   1555          * $message = trans(Messages::NO_LAST_REQUEST_FOUND);
   1556          * @example Translation with parameters
   1557          * $message = trans(Messages::NETWORK_ERROR, ['message' => 'Connection timeout']);
   1558          * @example Translation with specific language
   1559          * $message = trans(Messages::AUTH_USER_MESSAGE_TOKEN_EXPIRED, [], Language::German);
   1560          * @example Using in service error handling
   1561          * throw new ClientException(trans(Messages::MODEL_NO_MODELS_IN_STORE, ['store_id' => $storeId]));
   1562          */
   1563         function trans(Messages $message, array $parameters = [], ?Language $language = null): string
   1564         {
+  1565    88x      return Translator::trans($message, $parameters, $language);
   1566         }
   1567
   1568         // ==============================================================================
   1569         // Context Helpers
   1570         // ==============================================================================
   1571
   1572         /**
   1573          * Execute a callable within an ambient context.
   1574          *
   1575          * This helper provides a convenient way to set client, store, and model values
   1576          * that can be used implicitly by other helper functions within the callable.
   1577          * Contexts support inheritance - child contexts automatically inherit values
   1578          * from their parent context unless explicitly overridden. An inner context that
   1579          * sets a different store (compared by ID) and no model does not inherit the outer
   1580          * model, so the server uses that store's latest model.
   1581          *
   1582          * Inside a context that sets a model, passing `null` as a helper's model does not select the
   1583          * store's latest model; pass the model ID explicitly.
   1584          *
   1585          * @param callable                                $fn     The callable to execute within the context
   1586          * @param ?ClientInterface                        $client Optional client for the context
   1587          * @param StoreInterface|string|null              $store  Optional store for the context
   1588          * @param AuthorizationModelInterface|string|null $model  Optional model for the context
   1589          *
   1590          * @throws Throwable Re-throws any exception from the callable
   1591          *
   1592          * @return mixed The result of the callable execution
   1593          *
   1594          * @example Basic usage with all parameters
   1595          * $result = context(function() {
   1596          *     // All helper functions can now omit client/store/model parameters
   1597          *     $allowed = allowed(tuple: tuple('user:anne', 'viewer', 'doc:1'));
   1598          *     $users = users('doc:1', 'viewer', filter('user'));
   1599          *     write(tuple('user:bob', 'editor', 'doc:1'));
   1600          *     return $allowed;
   1601          * }, client: $client, store: $store, model: $model);
   1602          * @example Nested contexts with inheritance
   1603          * context(function() {
   1604          *     // Uses outer context's client and store
   1605          *     $users1 = users('doc:1', 'viewer', filter('user')); // Uses model1
   1606          *
   1607          *     context(function() {
   1608          *         // Inherits client/store, but uses different model
   1609          *         $users2 = users('doc:2', 'editor', filter('user')); // Uses model2
   1610          *     }, model: $model2);
   1611          *
   1612          * }, client: $client, store: $store, model: $model1);
   1613          * @example Switching store in a nested context
   1614          * context(function() {
   1615          *     context(function() {
   1616          *         // A different store and no model: uses $adminStore's latest model
   1617          *         $allowed = allowed(tuple: tuple('user:anne', 'admin', 'store:settings'));
   1618          *     }, store: $adminStore);
   1619          *
   1620          *     context(function() {
   1621          *         // A different store with a model: uses $adminModel
   1622          *         $allowed = allowed(tuple: tuple('user:anne', 'admin', 'store:settings'));
   1623          *     }, store: $adminStore, model: $adminModel);
   1624          * }, client: $client, store: $userStore, model: $model);
   1625          */
   1626         /**
   1627          * @param callable(): mixed $fn
   1628          *
   1629          * @throws Throwable
   1630          */
   1631         function context(
   1632             callable $fn,
   1633             ?ClientInterface $client = null,
   1634             StoreInterface | string | null $store = null,
   1635             AuthorizationModelInterface | string | null $model = null,
   1636         ): mixed {
+  1637    10x      return Context::with(
+  1638    10x          fn: $fn,
+  1639    10x          client: $client,
+  1640    10x          store: $store,
+  1641    10x          model: $model,
+  1642    10x      );
   1643         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
