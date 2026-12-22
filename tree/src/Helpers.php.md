[evansims/openfga-php](../../README.md) / [src](README.md) / `Helpers.php`

# `src/Helpers.php`

**100.0%** of lines covered: 285 of 285.

[View on GitHub](https://github.com/evansims/openfga-php/blob/693d5ea7a7f6c6546f2ea14cc1a25b66ecb7a769/src/Helpers.php) at `693d5ea`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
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
+    78   208x      return new TupleKey($user, $relation, $object, $condition);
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
+   100   109x      return new TupleKeys($tuples);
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
    770          * @throws NetworkException If the server returns a continuation token it already returned, or 100 pages in a row
    771          *                          that carry a token but no results
    772          * @throws Throwable        If the read operation fails
    773          *
    774          * @return array<TupleKeyInterface> Array of all tuples matching the query
    775          *
    776          * @example Reading all tuples with explicit parameters
    777          * $allTuples = read($client, $store);
    778          * foreach ($allTuples as $tuple) {
    779          *     echo "{$tuple->getUser()} {$tuple->getRelation()} {$tuple->getObject()}\n";
    780          * }
    781          * @example Reading tuples with filtering
    782          * $userTuples = read($client, $store, tuple('user:anne', '', ''));
    783          * @example Using with context (no explicit client/store needed)
    784          * context(function() {
    785          *     $allTuples = read();
    786          *     return count($allTuples);
    787          * }, client: $client, store: $store);
    788          * @example Reading with specific page size and consistency
    789          * $tuples = read($client, $store, pageSize: 100, consistency: Consistency::HigherConsistency);
    790          *
    791          * @see https://openfga.dev/docs/getting-started/reading-tuples Reading relationship tuples
    792          */
    793         function read(
    794             ?ClientInterface $client = null,
    795             StoreInterface | string | null $store = null,
    796             ?TupleKeyInterface $tuple = null,
    797             int $pageSize = 50,
    798             ?Consistency $consistency = null,
    799         ): array {
    800             // Ensure pageSize is positive
+   801    17x      if (0 >= $pageSize) {
    802                 $pageSize = 50;
    803             }
    804             // Fall back to context if parameters not provided
+   805    17x      $client = ClientResolver::resolve($client);
+   806    16x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
    807
+   808    16x      $allTuples = [];
+   809    16x      $continuationToken = null;
+   810    16x      $tokens = new ContinuationTokens;
    811
+   812    16x      while (true) {
    813                 /** @var Responses\ReadTuplesResponseInterface $response */
+   814    16x          $response = $client->readTuples(
+   815    16x              store: $store,
+   816    16x              tuple: $tuple,
+   817    16x              pageSize: $pageSize,
+   818    16x              continuationToken: $continuationToken,
+   819    16x              consistency: $consistency,
+   820    16x          )->unwrap();
    821
    822                 // Add tuples from this page to our collection
+   823    16x          foreach ($response->getTuples() as $responseTuple) {
+   824    12x              $allTuples[] = $responseTuple->getKey();
    825                 }
    826
+   827    16x          $continuationToken = $response->getContinuationToken();
    828
+   829    16x          if (null === $continuationToken || '' === $continuationToken) {
+   830     9x              break;
    831                 }
    832
+   833    12x          if ($tokens->repeated($continuationToken)) {
+   834     5x              throw ContinuationTokens::repeatedTokenException();
    835                 }
    836
+   837    12x          if ($tokens->tooManyWithoutResults($response->getTuples()->count())) {
+   838     2x              throw ContinuationTokens::withoutResultsException();
    839                 }
    840             }
    841
+   842     9x      return $allTuples;
    843         }
    844
    845         /**
    846          * List all tuple changes in a store with automatic pagination.
    847          *
    848          * This helper provides a simplified way to retrieve all tuple changes from a store,
    849          * automatically handling pagination to collect all available changes. Changes track
    850          * the history of relationship modifications (creates and deletes) in your authorization
    851          * store, essential for auditing, debugging, and maintaining consistency.
    852          *
    853          * Parameters can be omitted when using the context() helper, which provides
    854          * ambient values for client and store.
    855          *
    856          * @param ?ClientInterface           $client    The OpenFGA client (optional if in context)
    857          * @param StoreInterface|string|null $store     The store to list changes from (optional if in context)
    858          * @param int                        $pageSize  Number of changes per page (default: 50, must be positive)
    859          * @param ?string                    $type      Filter changes by object type (optional)
    860          * @param ?DateTimeImmutable         $startTime Only include changes at or after this time (optional)
    861          *
    862          * @throws ClientException          If required parameters are missing and not available in context
    863          * @throws InvalidArgumentException If pageSize is not positive
    864          * @throws NetworkException         If the server returns a continuation token it already returned on a page of changes
    865          * @throws Throwable                If the operation fails
    866          *
    867          * @return array<TupleChangeInterface> Array of all tuple changes in the store
    868          *
    869          * @example Get all changes in a store with explicit parameters
    870          * $allChanges = changes($client, $store);
    871          * foreach ($allChanges as $change) {
    872          *     echo "Change: {$change->getOperation()->value} at {$change->getTimestamp()->format('Y-m-d H:i:s')}\n";
    873          * }
    874          * @example Get changes for specific object type
    875          * $documentChanges = changes($client, $store, type: 'document');
    876          * @example Get recent changes since yesterday
    877          * $recentChanges = changes($client, $store, startTime: new DateTimeImmutable('-1 day'));
    878          * @example Using with context (no explicit client/store needed)
    879          * context(function() {
    880          *     $allChanges = changes();
    881          *     return count($allChanges); // Return total change count
    882          * }, client: $client, store: $store);
    883          * @example Custom page size for large datasets
    884          * $changes = changes($client, $store, pageSize: 100);
    885          *
    886          * @see https://openfga.dev/docs/interacting/read-tuple-changes Reading tuple changes
    887          */
    888         function changes(
    889             ?ClientInterface $client = null,
    890             StoreInterface | string | null $store = null,
    891             int $pageSize = 50,
    892             ?string $type = null,
    893             ?DateTimeImmutable $startTime = null,
    894         ): array {
    895             // Ensure pageSize is positive
+   896    16x      if (0 >= $pageSize) {
+   897     1x          $pageSize = 50;
    898             }
    899             // Fall back to context if parameters not provided
+   900    16x      $client = ClientResolver::resolve($client);
+   901    15x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
    902
+   903    15x      $allChanges = [];
+   904    15x      $continuationToken = null;
+   905    15x      $tokens = new ContinuationTokens;
    906
+   907    15x      while (true) {
    908                 /** @var Responses\ListTupleChangesResponseInterface $response */
+   909    15x          $response = $client->listTupleChanges(
+   910    15x              store: $store,
+   911    15x              continuationToken: $continuationToken,
+   912    15x              pageSize: $pageSize,
+   913    15x              type: $type,
+   914    15x              startTime: $startTime,
+   915    15x          )->unwrap();
    916
    917                 // Add changes from this page to our collection
+   918    14x          foreach ($response->getChanges() as $change) {
+   919    10x              $allChanges[] = $change;
    920                 }
    921
+   922    14x          $continuationToken = $response->getContinuationToken();
    923
+   924    14x          if (null === $continuationToken || '' === $continuationToken || 0 === $response->getChanges()->count()) {
+   925    10x              break;
    926                 }
    927
+   928     7x          if ($tokens->repeated($continuationToken)) {
+   929     4x              throw ContinuationTokens::repeatedTokenException();
    930                 }
    931             }
    932
+   933    10x      return $allChanges;
    934         }
    935
    936         /**
    937          * Check for a relationship with guaranteed boolean result.
    938          *
    939          * This helper safely checks permissions and returns false for any error
    940          * condition (network failures, authentication issues, malformed requests, etc.).
    941          * Use the standard client->check() method if you need detailed error information.
    942          *
    943          * Parameters can be omitted when using the context() helper, which provides
    944          * ambient values for client, store, and model.
    945          * Without a model here or in the context, the server uses the store's latest model.
    946          *
    947          * You can pass either a TupleKey object or individual user, relation, and object parameters:
    948          *
    949          * @param  ?TupleKeyInterface                      $tuple            Optional pre-built tuple key to check
    950          * @param  ?string                                 $user             Optional user identifier (required if $tuple not provided)
    951          * @param  ?string                                 $relation         Optional relation (required if $tuple not provided)
    952          * @param  ?string                                 $object           Optional object identifier (required if $tuple not provided)
    953          * @param  ?RelationshipConditionInterface         $condition        Not sent: a check takes no condition on the
    954          *                                                                   checked tuple, so put the values a condition
    955          *                                                                   needs in `$context`
    956          * @param  ?ClientInterface                        $client           The OpenFGA client (optional if in context)
    957          * @param  StoreInterface|string|null              $store            The store to use (optional if in context)
    958          * @param  AuthorizationModelInterface|string|null $model            The authorization model to use (optional; null
    959          *                                                                   for the store's latest model)
    960          * @param  ?bool                                   $trace            Whether to trace the check
    961          * @param  ?object                                 $context          Context to use for the check
    962          * @param  ?TupleKeysInterface                     $contextualTuples Contextual tuples to use for the check
    963          * @param  ?Consistency                            $consistency      Consistency level to use for the check
    964          * @return bool                                    True if explicitly allowed, false for denied or any error
    965          *
    966          * @example Using with a TupleKey object and explicit parameters
    967          * allowed($tuple, client: $client, store: $store, model: $model)
    968          * @example Using with individual parameters
    969          * allowed(user: 'user:anne', relation: 'viewer', object: 'document:budget', client: $client, store: $store, model: $model)
    970          * @example Using with context (no explicit client/store/model needed)
    971          * context(function() {
    972          *     return allowed(tuple: tuple('user:anne', 'viewer', 'document:budget'));
    973          * }, client: $client, store: $store, model: $model);
    974          * @example Using with all options
    975          * allowed(user: 'user:anne', relation: 'viewer', object: 'document:budget', trace: true, client: $client, store: $store, model: $model)
    976          *
    977          * @see https://openfga.dev/docs/getting-started/perform-check#02-calling-check-api Checking permissions
    978          */
    979         function allowed(
    980             ?TupleKeyInterface $tuple = null,
    981             ?string $user = null,
    982             ?string $relation = null,
    983             ?string $object = null,
    984             ?RelationshipConditionInterface $condition = null,
    985             ?ClientInterface $client = null,
    986             StoreInterface | string | null $store = null,
    987             AuthorizationModelInterface | string | null $model = null,
    988             ?bool $trace = null,
    989             ?object $context = null,
    990             ?TupleKeysInterface $contextualTuples = null,
    991             ?Consistency $consistency = null,
    992         ): bool {
    993             try {
    994                 // Fall back to context if parameters not provided
+   995    16x          $client = ClientResolver::resolve($client);
+   996    15x          $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+   997    15x          $model ??= Context::getModel();
    998
    999                 // Determine the tuple to use
+  1000    15x          if ($tuple instanceof TupleKeyInterface) {
+  1001     7x              $tupleKey = $tuple;
   1002                 } else {
   1003                     // Build TupleKey from individual parameters
+  1004     8x              if (null === $user || null === $relation || null === $object) {
+  1005     2x                  throw new InvalidArgumentException('Either $tuple must be provided, or all of $user, $relation, and $object must be provided');
   1006                     }
   1007
+  1008     6x              $tupleKey = new TupleKey($user, $relation, $object, $condition);
   1009                 }
   1010
   1011                 /** @var Responses\CheckResponseInterface $response */
+  1012    13x          $response = $client->check(
+  1013    13x              store: $store,
+  1014    13x              model: $model,
+  1015    13x              tuple: $tupleKey,
+  1016    13x              trace: $trace,
+  1017    13x              context: $context,
+  1018    13x              contextualTuples: $contextualTuples,
+  1019    13x              consistency: $consistency,
+  1020    13x          )->unwrap();
   1021
+  1022    11x          return $response->getAllowed() ?? false;
+  1023     5x      } catch (Throwable) {
   1024                 // Return false for any error (network, auth, validation, etc.)
+  1025     5x          return false;
   1026             }
   1027         }
   1028
   1029         /**
   1030          * Create an authorization model.
   1031          *
   1032          * Parameters can be omitted when using the context() helper, which provides
   1033          * ambient values for client and store.
   1034          *
   1035          * @param AuthorizationModelInterface $model  The authorization model to create
   1036          * @param ?ClientInterface            $client An OpenFGA client (optional if in context)
   1037          * @param StoreInterface|string|null  $store  The store to use (optional if in context)
   1038          *
   1039          * @throws ClientException If required parameters are missing and not available in context
   1040          * @throws Throwable       If the model creation fails
   1041          *
   1042          * @return string The authorization model ID
   1043          *
   1044          * @example Creating a model with explicit parameters
   1045          * $modelId = model($authModel, $client, $store);
   1046          * @example Using with context (no explicit client/store needed)
   1047          * context(function() use ($authModel) {
   1048          *     return model($authModel);
   1049          * }, client: $client, store: $store);
   1050          *
   1051          * @see https://openfga.dev/docs/getting-started/configure-model#step-by-step Creating an authorization model
   1052          */
   1053         function model(AuthorizationModelInterface $model, ?ClientInterface $client = null, StoreInterface | string | null $store = null): string
   1054         {
   1055             // Fall back to context if parameters not provided
+  1056     6x      $client = ClientResolver::resolve($client);
+  1057     5x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
   1058
   1059             /** @var Responses\CreateAuthorizationModelResponseInterface $response */
+  1060     5x      $response = $client->createAuthorizationModel(
+  1061     5x          store: $store,
+  1062     5x          typeDefinitions: $model->getTypeDefinitions(),
+  1063     5x          conditions: $model->getConditions(),
+  1064     5x          schemaVersion: $model->getSchemaVersion(),
+  1065     5x      )
+  1066     5x          ->unwrap();
   1067
+  1068     4x      return $response->getModel();
   1069         }
   1070
   1071         /**
   1072          * Stream all objects a user has a specific relation to and collect them into an array.
   1073          *
   1074          * This helper provides a simplified way to use the streamedListObjects method,
   1075          * which efficiently retrieves all objects of a given type that a user has access to
   1076          * through a specific relationship. Unlike the regular listObjects method, this streams
   1077          * results without pagination limitations. A failed request or a stream that breaks
   1078          * part-way throws, so an empty array always means the user has access to nothing.
   1079          *
   1080          * Parameters can be omitted when using the context() helper, which provides
   1081          * ambient values for client, store, and model.
   1082          * Without a model here or in the context, the server uses the store's latest model.
   1083          *
   1084          * @param string                                  $type             The object type to search for (for example, 'document', 'folder')
   1085          * @param string                                  $relation         The relation to check (for example, 'viewer', 'owner')
   1086          * @param string                                  $user             The user to check for (for example, 'user:anne')
   1087          * @param ?ClientInterface                        $client           The OpenFGA client (optional if in context)
   1088          * @param StoreInterface|string|null              $store            The store to query (optional if in context)
   1089          * @param AuthorizationModelInterface|string|null $model            The authorization model to use (optional; null
   1090          *                                                                  for the store's latest model)
   1091          * @param ?object                                 $context          Optional context for condition evaluation
   1092          * @param ?TupleKeysInterface                     $contextualTuples Optional contextual tuples for the query
   1093          * @param ?Consistency                            $consistency      Optional consistency level for the query
   1094          *
   1095          * @throws ClientException If the client or store is missing and not available in context
   1096          * @throws Throwable       If the request fails or the stream reports an error part-way through
   1097          *
   1098          * @return array<string> Array of object IDs the user has the specified relation to
   1099          *
   1100          * @example Find all documents a user can view with explicit parameters
   1101          * $documents = objects('document', 'viewer', 'user:anne', $client, $store, $model);
   1102          * // Returns: ['document:budget', 'document:forecast', 'document:report']
   1103          * @example Find all folders a user owns with contextual tuples
   1104          * $ownedFolders = objects('folder', 'owner', 'user:bob', $client, $store, $model,
   1105          *     contextualTuples: tuples(
   1106          *         tuple('user:bob', 'owner', 'folder:temp')
   1107          *     )
   1108          * );
   1109          * @example Using with context (no explicit client/store/model needed)
   1110          * context(function() {
   1111          *     return objects('document', 'viewer', 'user:anne');
   1112          * }, client: $client, store: $store, model: $model);
   1113          *
   1114          * @see https://openfga.dev/docs/getting-started/perform-list-objects Listing objects
   1115          */
   1116         function objects(
   1117             string $type,
   1118             string $relation,
   1119             string $user,
   1120             ?ClientInterface $client = null,
   1121             StoreInterface | string | null $store = null,
   1122             AuthorizationModelInterface | string | null $model = null,
   1123             ?object $context = null,
   1124             ?TupleKeysInterface $contextualTuples = null,
   1125             ?Consistency $consistency = null,
   1126         ): array {
+  1127     5x      $client = ClientResolver::resolve($client);
+  1128     3x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+  1129     3x      $model ??= Context::getModel();
   1130
   1131             /** @var Generator<int, Responses\StreamedListObjectsResponseInterface> $generator */
+  1132     3x      $generator = $client->streamedListObjects(
+  1133     3x          store: $store,
+  1134     3x          model: $model,
+  1135     3x          type: $type,
+  1136     3x          relation: $relation,
+  1137     3x          user: $user,
+  1138     3x          context: $context,
+  1139     3x          contextualTuples: $contextualTuples,
+  1140     3x          consistency: $consistency,
+  1141     3x      )->unwrap();
   1142
+  1143     2x      $objects = [];
   1144
+  1145     2x      foreach ($generator as $streamedResponse) {
+  1146     2x          $objects[] = $streamedResponse->getObject();
   1147             }
   1148
+  1149     1x      return $objects;
   1150         }
   1151
   1152         /**
   1153          * List all authorization models in a store with automatic pagination.
   1154          *
   1155          * This helper provides a simplified way to retrieve all authorization models from a store,
   1156          * automatically handling pagination to collect all available models. Unlike the regular
   1157          * listAuthorizationModels method, this continues fetching until all models are retrieved.
   1158          *
   1159          * Parameters can be omitted when using the context() helper, which provides
   1160          * ambient values for client and store.
   1161          *
   1162          * @param ?ClientInterface           $client The OpenFGA client (optional if in context)
   1163          * @param StoreInterface|string|null $store  The store to list models from (optional if in context)
   1164          *
   1165          * @throws ClientException  If required parameters are missing and not available in context
   1166          * @throws NetworkException If the server returns a continuation token it already returned, or 100 pages in a row
   1167          *                          that carry a token but no results
   1168          * @throws Throwable        If the operation fails
   1169          *
   1170          * @return array<AuthorizationModelInterface> Array of all authorization models in the store
   1171          *
   1172          * @example Get all authorization models in a store with explicit parameters
   1173          * $allModels = models($client, $storeId);
   1174          * foreach ($allModels as $model) {
   1175          *     echo "Model: {$model->getId()}\n";
   1176          * }
   1177          * @example Using with context (no explicit client/store needed)
   1178          * context(function() {
   1179          *     $allModels = models();
   1180          *     return end($allModels); // Get latest model
   1181          * }, client: $client, store: $store);
   1182          * @example Find the latest authorization model
   1183          * $allModels = models($client, $store);
   1184          * $latestModel = end($allModels); // Models are typically returned in chronological order
   1185          *
   1186          * @see https://openfga.dev/docs/getting-started/immutable-models#viewing-all-the-authorization-models Listing models
   1187          */
   1188         function models(
   1189             ?ClientInterface $client = null,
   1190             StoreInterface | string | null $store = null,
   1191         ): array {
   1192             // Fall back to context if parameters not provided
+  1193    10x      $client = ClientResolver::resolve($client);
+  1194     9x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
   1195
+  1196     9x      $allModels = [];
+  1197     9x      $continuationToken = null;
+  1198     9x      $tokens = new ContinuationTokens;
   1199
+  1200     9x      while (true) {
   1201                 /** @var Responses\ListAuthorizationModelsResponseInterface $response */
+  1202     9x          $response = $client->listAuthorizationModels(
+  1203     9x              store: $store,
+  1204     9x              continuationToken: $continuationToken,
+  1205     9x          )->unwrap();
   1206
   1207                 // Add models from current page to collection
+  1208     9x          foreach ($response->getModels() as $model) {
+  1209     7x              $allModels[] = $model;
   1210                 }
   1211
+  1212     9x          $continuationToken = $response->getContinuationToken();
   1213
+  1214     9x          if (null === $continuationToken || '' === $continuationToken) {
+  1215     2x              break;
   1216                 }
   1217
+  1218     9x          if ($tokens->repeated($continuationToken)) {
+  1219     5x              throw ContinuationTokens::repeatedTokenException();
   1220                 }
   1221
+  1222     9x          if ($tokens->tooManyWithoutResults($response->getModels()->count())) {
+  1223     2x              throw ContinuationTokens::withoutResultsException();
   1224                 }
   1225             }
   1226
+  1227     2x      return $allModels;
   1228         }
   1229
   1230         /**
   1231          * Perform batch authorization checks with simplified syntax.
   1232          *
   1233          * This helper provides a simplified way to perform multiple authorization checks
   1234          * in a single request using BatchCheckItem instances. It automatically handles
   1235          * BatchCheckItems collection creation, making batch checks more approachable.
   1236          *
   1237          * Identical items, with the same correlation ID and the same check, are sent once
   1238          * and appear once in the result. Give each different check its own correlation ID:
   1239          * one ID given to two different checks throws before anything is sent.
   1240          *
   1241          * Parameters can be omitted when using the context() helper, which provides
   1242          * ambient values for client, store, and model.
   1243          * Without a model here or in the context, the server uses the store's latest model.
   1244          *
   1245          * To choose a consistency level for the batch, call `$client->batchCheck(consistency: Consistency::HIGHER_CONSISTENCY)`
   1246          * directly; this helper uses the server's default.
   1247          *
   1248          * @param ?ClientInterface                        $client    The OpenFGA client (optional if in context)
   1249          * @param StoreInterface|string|null              $store     The store to check against (optional if in context)
   1250          * @param AuthorizationModelInterface|string|null $model     The authorization model to use (optional; null
   1251          *                                                           for the store's latest model)
   1252          * @param BatchCheckItemInterface                 ...$checks Variable number of BatchCheckItem instances; each item's
   1253          *                                                           tuple is sent without its condition, so put the values a
   1254          *                                                           condition needs in its context
   1255          *
   1256          * @throws ClientException          If the client or store is missing and not available in context, or one
   1257          *                                  correlation ID is given to two different checks
   1258          * @throws ClientThrowable          If batch item validation fails
   1259          * @throws InvalidArgumentException If check specification is invalid
   1260          * @throws JsonException            If a check's context cannot be encoded as JSON
   1261          * @throws ReflectionException      If schema reflection fails
   1262          * @throws Throwable                If the batch check operation fails
   1263          *
   1264          * @return array<array-key, bool> Map of correlation ID to allowed/denied result; PHP turns a correlation ID that is a
   1265          *                                decimal integer, such as '42', into an int key, and `$results['42']` still finds it
   1266          *
   1267          * @example Simple batch check with explicit parameters
   1268          * $results = checks(
   1269          *     $client, $store, $model,
   1270          *     new BatchCheckItem(tuple('user:anne', 'viewer', 'document:budget'), 'anne-check'),
   1271          *     new BatchCheckItem(tuple('user:bob', 'editor', 'document:budget'), 'bob-check')
   1272          * );
   1273          * // Returns: ['anne-check' => true, 'bob-check' => false]
   1274          * @example Using with context (no explicit client/store/model needed)
   1275          * context(function() {
   1276          *     return checks(
   1277          *         null, null, null,
   1278          *         new BatchCheckItem(tuple('user:anne', 'viewer', 'document:budget'), 'anne-check'),
   1279          *         new BatchCheckItem(tuple('user:bob', 'editor', 'document:budget'), 'bob-check')
   1280          *     );
   1281          * }, client: $client, store: $store, model: $model);
   1282          *
   1283          * @see https://openfga.dev/docs/getting-started/perform-check#03-calling-batch-check-api Batch checking permissions
   1284          */
   1285         function checks(
   1286             ?ClientInterface $client = null,
   1287             StoreInterface | string | null $store = null,
   1288             AuthorizationModelInterface | string | null $model = null,
   1289             BatchCheckItemInterface ...$checks,
   1290         ): array {
   1291             // Fall back to context if parameters not provided
+  1292     6x      $client = ClientResolver::resolve($client);
+  1293     5x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+  1294     5x      $model ??= Context::getModel();
   1295
+  1296     5x      $unique = [];
   1297
+  1298     5x      foreach ($checks as $check) {
+  1299     5x          $id = $check->getCorrelationId();
   1300
+  1301     5x          if (! isset($unique[$id])) {
+  1302     5x              $unique[$id] = $check;
   1303
+  1304     5x              continue;
   1305                 }
   1306
+  1307     3x          $encoded = json_encode($check->jsonSerialize(), JSON_THROW_ON_ERROR);
   1308
+  1309     3x          if ($encoded !== json_encode($unique[$id]->jsonSerialize(), JSON_THROW_ON_ERROR)) {
+  1310     1x              $message = trans(Messages::INVALID_CORRELATION_ID_DUPLICATE, ['correlationId' => $id]);
   1311
+  1312     1x              throw new ClientException(ClientError::Validation, context: ['message' => $message]);
   1313                 }
   1314             }
   1315
+  1316     4x      $batchCheckItems = new Models\Collections\BatchCheckItems(array_values($unique));
   1317
   1318             /** @var Responses\BatchCheckResponseInterface $response */
+  1319     4x      $response = $client->batchCheck(
+  1320     4x          store: $store,
+  1321     4x          model: $model,
+  1322     4x          checks: $batchCheckItems,
+  1323     4x      )->unwrap();
   1324
+  1325     4x      $results = [];
   1326
+  1327     4x      foreach ($response->getResult() as $correlationId => $batchCheckSingleResult) {
+  1328     4x          $results[$correlationId] = $batchCheckSingleResult->getAllowed() ?? false;
   1329             }
   1330
+  1331     4x      return $results;
   1332         }
   1333
   1334         /**
   1335          * List all users who have a specific relationship with an object.
   1336          *
   1337          * This helper provides a simplified way to use the listUsers method, which finds
   1338          * all users (and optionally groups) that have a specific relationship with an object.
   1339          * It's the inverse of permission checking - instead of asking "can this user access
   1340          * this object?", it asks "which users can access this object?". Results are streamed
   1341          * automatically with pagination handled internally.
   1342          *
   1343          * Parameters can be omitted when using the context() helper, which provides
   1344          * ambient values for client, store, and model.
   1345          * Without a model here or in the context, the server uses the store's latest model.
   1346          *
   1347          * @param string                                           $object           The object to check relationships for (for example, 'document:budget')
   1348          * @param string                                           $relation         The relationship to check (for example, 'viewer', 'editor', 'owner')
   1349          * @param UserTypeFilterInterface|UserTypeFiltersInterface $filters          Filters for user types to include
   1350          * @param ?ClientInterface                                 $client           The OpenFGA client (optional if in context)
   1351          * @param StoreInterface|string|null                       $store            The store to query (optional if in context)
   1352          * @param AuthorizationModelInterface|string|null          $model            The authorization model to use (optional;
   1353          *                                                                           null for the store's latest model)
   1354          * @param ?object                                          $context          Optional additional context for evaluation
   1355          * @param ?TupleKeysInterface                              $contextualTuples Optional contextual tuples for the query
   1356          * @param ?Consistency                                     $consistency      Optional consistency level for the query
   1357          *
   1358          * @throws ClientException If the client or store is missing and not available in context
   1359          * @throws Throwable       If the request fails
   1360          *
   1361          * @return array<string> The users who have the relationship, in the server's order: 'type:id' for an object,
   1362          *                       'type:*' for a wildcard, and 'type:id#relation' for a userset
   1363          *
   1364          * @example Find all users who can view a document with explicit parameters
   1365          * $viewers = users('document:budget', 'viewer', filter('user'), $client, $store, $model);
   1366          * // Returns: ['user:anne', 'user:bob', 'user:charlie']
   1367          * @example Find both users and groups with edit access
   1368          * $editors = users('document:budget', 'editor',
   1369          *     filters(filter('user'), filter('group', 'member')),
   1370          *     $client, $store, $model
   1371          * );
   1372          * // Returns: ['user:*', 'user:anne', 'group:engineering#member']
   1373          * @example Using with context (no explicit client/store/model needed)
   1374          * context(function() {
   1375          *     return users('document:budget', 'viewer', filter('user'));
   1376          * }, client: $client, store: $store, model: $model);
   1377          * @example Find users with contextual tuples
   1378          * $editors = users('document:technical-spec', 'editor', filter('user'),
   1379          *     $client, $store, $model,
   1380          *     contextualTuples: tuples(
   1381          *         tuple('user:anne', 'member', 'team:engineering')
   1382          *     )
   1383          * );
   1384          *
   1385          * @see https://openfga.dev/docs/getting-started/perform-list-users Listing users
   1386          */
   1387         function users(
   1388             string $object,
   1389             string $relation,
   1390             UserTypeFiltersInterface | UserTypeFilterInterface $filters,
   1391             ?ClientInterface $client = null,
   1392             StoreInterface | string | null $store = null,
   1393             AuthorizationModelInterface | string | null $model = null,
   1394             ?object $context = null,
   1395             ?TupleKeysInterface $contextualTuples = null,
   1396             ?Consistency $consistency = null,
   1397         ): array {
+  1398    13x      $client = ClientResolver::resolve($client);
+  1399    11x      $store ??= Context::getStore() ?? throw new ClientException(ClientError::Validation, context: ['message' => trans(Messages::REQUEST_STORE_ID_EMPTY)]);
+  1400    11x      $model ??= Context::getModel();
   1401
+  1402    11x      if ($filters instanceof UserTypeFilterInterface) {
+  1403     4x          $filters = new UserTypeFilters([$filters]);
   1404             }
   1405
   1406             /** @var Responses\ListUsersResponseInterface $response */
+  1407    11x      $response = $client->listUsers(
+  1408    11x          store: $store,
+  1409    11x          model: $model,
+  1410    11x          object: $object,
+  1411    11x          relation: $relation,
+  1412    11x          userFilters: $filters,
+  1413    11x          context: $context,
+  1414    11x          contextualTuples: $contextualTuples,
+  1415    11x          consistency: $consistency,
+  1416    11x      )->unwrap();
   1417
+  1418     9x      $users = [];
   1419
+  1420     9x      foreach ($response->getUsers() as $user) {
+  1421     8x          $object = $user->getObject();
+  1422     8x          $wildcard = $user->getWildcard();
+  1423     8x          $userset = $user->getUserset();
   1424
+  1425     8x          if (is_string($object)) {
+  1426     7x              $users[] = $object;
+  1427     2x          } elseif ($object instanceof UserObjectInterface) {
+  1428     1x              $users[] = (string) $object;
+  1429     2x          } elseif (null !== $wildcard) {
+  1430     1x              $users[] = $wildcard->getType() . ':*';
+  1431     2x          } elseif (null !== $userset) {
+  1432     2x              $users[] = $userset->getType() . ':' . $userset->getId() . '#' . $userset->getRelation();
   1433                 }
   1434             }
   1435
+  1436     9x      return $users;
   1437         }
   1438
   1439         /**
   1440          * Helper for creating a UserTypeFilter for user type filtering.
   1441          *
   1442          * This helper provides a convenient way to create UserTypeFilter instances without
   1443          * needing to write the full class name. UserTypeFilter is used to specify which
   1444          * types of users should be included in authorization queries like listUsers.
   1445          *
   1446          * @param string      $type     The user type to filter by (for example, 'user', 'group', 'organization')
   1447          * @param string|null $relation Optional relation to filter by (for example, 'member', 'admin', 'owner')
   1448          *
   1449          * @throws InvalidArgumentException If filter parameters are invalid
   1450          * @throws ReflectionException      If exception location capture fails
   1451          *
   1452          * @return UserTypeFilterInterface The created user type filter
   1453          *
   1454          * @example Filter for direct users only
   1455          * $userFilter = filter('user');
   1456          * @example Filter for group members
   1457          * $groupMemberFilter = filter('group', 'member');
   1458          * @example Filter for organization admins
   1459          * $orgAdminFilter = filter('organization', 'admin');
   1460          * @example Using with users() helper
   1461          * $viewers = users('document:budget', 'viewer', filter('user'), $client, $store, $model);
   1462          *
   1463          * @see https://openfga.dev/docs/getting-started/perform-list-users Listing users
   1464          */
   1465         function filter(string $type, ?string $relation = null): UserTypeFilterInterface
   1466         {
+  1467    16x      return new UserTypeFilter($type, $relation);
   1468         }
   1469
   1470         /**
   1471          * Helper for creating UserTypeFilters collection from multiple UserTypeFilter instances.
   1472          *
   1473          * This helper provides a convenient way to create UserTypeFilters collections for
   1474          * authorization queries. It accepts a variable number of UserTypeFilter instances
   1475          * and creates a properly typed collection that can be used with listUsers operations.
   1476          *
   1477          * @param UserTypeFilterInterface ...$filters Variable number of UserTypeFilter instances
   1478          *
   1479          * @throws InvalidArgumentException If filter validation fails
   1480          * @throws ReflectionException      If exception location capture fails
   1481          * @throws ClientThrowable          If collection creation fails
   1482          *
   1483          * @return UserTypeFiltersInterface The created collection of user type filters
   1484          *
   1485          * @example Simple user filter
   1486          * $userFilters = filters(filter('user'));
   1487          * @example Multiple user types
   1488          * $mixedFilters = filters(
   1489          *     filter('user'),
   1490          *     filter('group'),
   1491          *     filter('organization', 'admin')
   1492          * );
   1493          * @example Using with users() helper
   1494          * $editors = users('document:budget', 'editor',
   1495          *     filters(
   1496          *         filter('user'),
   1497          *         filter('group', 'member')
   1498          *     ),
   1499          *     $client, $store, $model
   1500          * );
   1501          * @example Complex authorization queries
   1502          * $contributors = users('project:website', 'contributor',
   1503          *     filters(
   1504          *         filter('user'),
   1505          *         filter('service_account'),
   1506          *         filter('team', 'member'),
   1507          *         filter('organization', 'developer')
   1508          *     ),
   1509          *     $client, $store, $model
   1510          * );
   1511          *
   1512          * @see https://openfga.dev/docs/getting-started/perform-list-users Listing users
   1513          */
   1514         function filters(UserTypeFilterInterface ...$filters): UserTypeFiltersInterface
   1515         {
+  1516     6x      return new UserTypeFilters($filters);
   1517         }
   1518
   1519         // ==============================================================================
   1520         // Language Helpers
   1521         // ==============================================================================
   1522
   1523         /**
   1524          * Helper for quickly obtaining a Language enum instance without extra boilerplate.
   1525          *
   1526          * This helper provides a convenient way to get Language enum instances either
   1527          * by locale code (string) or by returning the default language. It eliminates
   1528          * the need to write `Language::fromLocale()` or `Language::default()` in most cases.
   1529          *
   1530          * @param  string|null $locale Optional locale code (for example, 'en', 'de', 'pt_BR')
   1531          * @return Language    The matching Language enum or default if locale not provided/found
   1532          *
   1533          * @example Getting default language
   1534          * $defaultLang = lang(); // Returns Language::English
   1535          * @example Getting language by locale
   1536          * $portuguese = lang('pt_BR'); // Returns Language::PortugueseBrazilian
   1537          * $german = lang('de'); // Returns Language::German
   1538          * @example Using in client configuration
   1539          * $client = new Client($url, language: lang('de'));
   1540          */
   1541         function lang(?string $locale = null): Language
   1542         {
+  1543    11x      if (null === $locale) {
+  1544     4x          return Language::default();
   1545             }
   1546
+  1547     9x      return Language::fromLocale($locale) ?? Language::default();
   1548         }
   1549
   1550         /**
   1551          * Helper for translating messages without needing to call Translator::trans() directly.
   1552          *
   1553          * This helper provides a convenient shortcut for translating Messages enum values
   1554          * using the Translator class. It eliminates the need to write the full
   1555          * `Translator::trans()` static method call and provides a more fluent API.
   1556          *
   1557          * @param Messages             $message    The message enum case to translate
   1558          * @param array<string, mixed> $parameters Parameters to substitute in the message
   1559          * @param Language|null        $language   Optional language override for translation
   1560          *
   1561          * @throws InvalidArgumentException If message translation parameters are invalid
   1562          *
   1563          * @return string The translated message
   1564          *
   1565          * @example Basic translation
   1566          * $message = trans(Messages::NO_LAST_REQUEST_FOUND);
   1567          * @example Translation with parameters
   1568          * $message = trans(Messages::NETWORK_ERROR, ['message' => 'Connection timeout']);
   1569          * @example Translation with specific language
   1570          * $message = trans(Messages::AUTH_USER_MESSAGE_TOKEN_EXPIRED, [], Language::German);
   1571          * @example Using in service error handling
   1572          * throw new ClientException(trans(Messages::MODEL_NO_MODELS_IN_STORE, ['store_id' => $storeId]));
   1573          */
   1574         function trans(Messages $message, array $parameters = [], ?Language $language = null): string
   1575         {
+  1576   113x      return Translator::trans($message, $parameters, $language);
   1577         }
   1578
   1579         // ==============================================================================
   1580         // Context Helpers
   1581         // ==============================================================================
   1582
   1583         /**
   1584          * Execute a callable within an ambient context.
   1585          *
   1586          * This helper provides a convenient way to set client, store, and model values
   1587          * that can be used implicitly by other helper functions within the callable.
   1588          * Contexts support inheritance - child contexts automatically inherit values
   1589          * from their parent context unless explicitly overridden. An inner context that
   1590          * sets a different store (compared by ID) and no model does not inherit the outer
   1591          * model, so the server uses that store's latest model.
   1592          *
   1593          * Inside a context that sets a model, passing `null` as a helper's model does not select the
   1594          * store's latest model; pass the model ID explicitly.
   1595          *
   1596          * @param callable                                $fn     The callable to execute within the context
   1597          * @param ?ClientInterface                        $client Optional client for the context
   1598          * @param StoreInterface|string|null              $store  Optional store for the context
   1599          * @param AuthorizationModelInterface|string|null $model  Optional model for the context
   1600          *
   1601          * @throws Throwable Re-throws any exception from the callable
   1602          *
   1603          * @return mixed The result of the callable execution
   1604          *
   1605          * @example Basic usage with all parameters
   1606          * $result = context(function() {
   1607          *     // All helper functions can now omit client/store/model parameters
   1608          *     $allowed = allowed(tuple: tuple('user:anne', 'viewer', 'doc:1'));
   1609          *     $users = users('doc:1', 'viewer', filter('user'));
   1610          *     write(tuple('user:bob', 'editor', 'doc:1'));
   1611          *     return $allowed;
   1612          * }, client: $client, store: $store, model: $model);
   1613          * @example Nested contexts with inheritance
   1614          * context(function() {
   1615          *     // Uses outer context's client and store
   1616          *     $users1 = users('doc:1', 'viewer', filter('user')); // Uses model1
   1617          *
   1618          *     context(function() {
   1619          *         // Inherits client/store, but uses different model
   1620          *         $users2 = users('doc:2', 'editor', filter('user')); // Uses model2
   1621          *     }, model: $model2);
   1622          *
   1623          * }, client: $client, store: $store, model: $model1);
   1624          * @example Switching store in a nested context
   1625          * context(function() {
   1626          *     context(function() {
   1627          *         // A different store and no model: uses $adminStore's latest model
   1628          *         $allowed = allowed(tuple: tuple('user:anne', 'admin', 'store:settings'));
   1629          *     }, store: $adminStore);
   1630          *
   1631          *     context(function() {
   1632          *         // A different store with a model: uses $adminModel
   1633          *         $allowed = allowed(tuple: tuple('user:anne', 'admin', 'store:settings'));
   1634          *     }, store: $adminStore, model: $adminModel);
   1635          * }, client: $client, store: $userStore, model: $model);
   1636          */
   1637         /**
   1638          * @param callable(): mixed $fn
   1639          *
   1640          * @throws Throwable
   1641          */
   1642         function context(
   1643             callable $fn,
   1644             ?ClientInterface $client = null,
   1645             StoreInterface | string | null $store = null,
   1646             AuthorizationModelInterface | string | null $model = null,
   1647         ): mixed {
+  1648    10x      return Context::with(
+  1649    10x          fn: $fn,
+  1650    10x          client: $client,
+  1651    10x          store: $store,
+  1652    10x          model: $model,
+  1653    10x      );
   1654         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
