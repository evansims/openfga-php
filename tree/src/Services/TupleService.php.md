[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Services](README.md) / `TupleService.php`

# `src/Services/TupleService.php`

**100.0%** of lines covered: 195 of 195.

[View on GitHub](https://github.com/evansims/openfga-php/blob/3e3e6b4db0466c6a253835d5cd7c16b6f6e3e693/src/Services/TupleService.php) at `3e3e6b4`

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
      5         namespace OpenFGA\Services;
      6
      7         use const SORT_STRING;
      8
      9         use DateTimeImmutable;
     10         use InvalidArgumentException;
     11         use OpenFGA\Exceptions\{ClientError, ClientThrowable};
     12         use OpenFGA\{Language, Messages};
     13         use OpenFGA\Models\{AuthorizationModel, Store, TupleKey, TupleKeyInterface};
     14         use OpenFGA\Models\{AuthorizationModelInterface, StoreInterface};
     15         use OpenFGA\Models\Collections\{Conditions, TypeDefinitions};
     16         use OpenFGA\Models\Collections\{TupleKeys, TupleKeysInterface, Tuples};
     17         use OpenFGA\Models\Enums\{Consistency, OnDuplicateWrites, OnMissingDeletes, SchemaVersion};
     18         use OpenFGA\Network\ContinuationTokens;
     19         use OpenFGA\Repositories\TupleRepositoryInterface;
     20         use OpenFGA\Responses\{ReadTuplesResponseInterface, WriteTuplesResponse};
     21         use OpenFGA\Results\{Failure, FailureInterface, Success, SuccessInterface};
     22         use OpenFGA\Translation\Translator;
     23         use Override;
     24         use ReflectionException;
     25         use Throwable;
     26
     27         use function explode;
     28         use function is_string;
     29         use function ksort;
     30         use function min;
     31
     32         /**
     33          * Service implementation for managing OpenFGA relationship tuples.
     34          *
     35          * Provides business-focused operations for working with relationship tuples,
     36          * which represent the core relationships in your authorization model. This service
     37          * abstracts the underlying repository implementation and adds value through
     38          * validation, duplicate filtering, and enhanced error handling.
     39          *
     40          * @see TupleServiceInterface Service interface
     41          * @see TupleRepositoryInterface Underlying repository
     42          */
     43         final readonly class TupleService implements TupleServiceInterface
     44         {
     45             /**
     46              * Create a new tuple service instance.
     47              *
     48              * @param TupleRepositoryInterface $tupleRepository Repository for tuple data access
     49              * @param Language                 $language        Language for error messages
     50              */
     51             public function __construct(
     52                 private TupleRepositoryInterface $tupleRepository,
     53                 private Language $language = Language::English,
     54             ) {
+    55   198x      }
     56
     57             /**
     58              * @inheritDoc
     59              *
     60              * @throws ClientThrowable          If validation or serialization errors occur
     61              * @throws InvalidArgumentException If message translation parameters are invalid
     62              * @throws ReflectionException      If exception location capture fails
     63              */
     64             #[Override]
     65             public function delete(
     66                 StoreInterface | string $store,
     67                 string $user,
     68                 string $relation,
     69                 string $object,
     70                 bool $confirmExists = false,
     71                 AuthorizationModelInterface | string | null $model = null,
     72                 ?OnMissingDeletes $onMissingDeletes = null,
     73             ): FailureInterface | SuccessInterface {
     74                 try {
+    75    13x              $this->assertTupleParts($user, $relation, $object);
     76
+    77    10x              return $this->deleteBatch(
+    78    10x                  store: $store,
+    79    10x                  tupleKeys: new TupleKeys([new TupleKey($user, $relation, $object)]),
+    80    10x                  transactional: true,
+    81    10x                  confirmExists: $confirmExists,
+    82    10x                  model: $model,
+    83    10x                  onMissingDeletes: $onMissingDeletes,
+    84    10x              );
+    85     3x          } catch (Throwable $throwable) {
+    86     3x              return new Failure($throwable);
     87                 }
     88             }
     89
     90             /**
     91              * @inheritDoc
     92              *
     93              * @throws ClientThrowable          If validation or serialization errors occur
     94              * @throws InvalidArgumentException If message translation parameters are invalid
     95              * @throws ReflectionException      If exception location capture fails
     96              */
     97             #[Override]
     98             public function deleteBatch(
     99                 StoreInterface | string $store,
    100                 TupleKeysInterface $tupleKeys,
    101                 bool $transactional = true,
    102                 bool $confirmExists = false,
    103                 AuthorizationModelInterface | string | null $model = null,
    104                 ?OnMissingDeletes $onMissingDeletes = null,
    105             ): FailureInterface | SuccessInterface {
    106                 try {
+   107    19x              if ($transactional && 100 < $tupleKeys->count()) {
+   108     1x                  $message = Translator::trans(
+   109     1x                      Messages::REQUEST_TRANSACTIONAL_LIMIT_EXCEEDED,
+   110     1x                      ['count' => $tupleKeys->count()],
+   111     1x                      $this->language,
+   112     1x                  );
    113
+   114     1x                  throw ClientError::Validation->exception(context: ['message' => $message]);
    115                     }
    116
+   117    18x              $storeObj = $this->resolveStore($store);
+   118    18x              $modelObj = $this->resolveModel($model);
    119
+   120    14x              if ($confirmExists) {
+   121     5x                  foreach ($tupleKeys as $tupleKey) {
+   122     5x                      $user = $tupleKey->getUser();
+   123     5x                      $relation = $tupleKey->getRelation();
+   124     5x                      $object = $tupleKey->getObject();
+   125     5x                      $exists = $this->exists($storeObj, $user, $relation, $object);
    126
+   127     5x                      if ($exists instanceof FailureInterface) {
+   128     2x                          return $exists;
    129                             }
    130
+   131     3x                      if (true !== $exists->val()) {
+   132     2x                          $message = Translator::trans(
+   133     2x                              Messages::TUPLE_NOT_FOUND,
+   134     2x                              ['user' => $user, 'relation' => $relation, 'object' => $object],
+   135     2x                              $this->language,
+   136     2x                          );
    137
+   138     2x                          throw ClientError::Validation->exception(context: ['message' => $message]);
    139                             }
    140                         }
    141                     }
    142
+   143    10x              return $this->tupleRepository->delete(
+   144    10x                  store: $storeObj,
+   145    10x                  model: $modelObj,
+   146    10x                  tuples: $tupleKeys,
+   147    10x                  transactional: $transactional,
+   148    10x                  onMissingDeletes: $onMissingDeletes,
+   149    10x              );
+   150     7x          } catch (Throwable $throwable) {
+   151     7x              return new Failure($throwable);
    152                 }
    153             }
    154
    155             /**
    156              * @inheritDoc
    157              *
    158              * @throws ClientThrowable          If validation or serialization errors occur
    159              * @throws InvalidArgumentException If message translation parameters are invalid
    160              * @throws ReflectionException      If exception location capture fails
    161              */
    162             #[Override]
    163             public function exists(
    164                 StoreInterface | string $store,
    165                 string $user,
    166                 string $relation,
    167                 string $object,
    168             ): FailureInterface | SuccessInterface {
    169                 try {
+   170    28x              $this->assertTupleParts($user, $relation, $object);
    171
+   172    22x              $result = $this->tupleRepository->read(
+   173    22x                  store: $this->resolveStore($store),
+   174    22x                  filter: new TupleKey($user, $relation, $object),
+   175    22x                  continuationToken: null,
+   176    22x                  pageSize: 1,
+   177    22x              );
    178
+   179    22x              if ($result instanceof FailureInterface) {
+   180     6x                  return $result;
    181                     }
    182
+   183    16x              $response = $result->val();
    184
+   185    16x              if (! $response instanceof ReadTuplesResponseInterface) {
+   186     1x                  $message = Translator::trans(Messages::RESPONSE_UNEXPECTED_TYPE, [], $this->language);
    187
+   188     1x                  throw ClientError::Serialization->exception(context: ['message' => $message]);
    189                     }
    190
+   191    15x              foreach ($response->getTuples() as $tuple) {
+   192    12x                  $key = $tuple->getKey();
    193
+   194    12x                  if ($user === $key->getUser() && $relation === $key->getRelation() && $object === $key->getObject()) {
+   195     8x                      return new Success(true);
    196                         }
    197                     }
    198
+   199     8x              return new Success(false);
+   200     7x          } catch (Throwable $throwable) {
+   201     7x              return new Failure($throwable);
    202                 }
    203             }
    204
    205             /**
    206              * @inheritDoc
    207              *
    208              * @throws ClientThrowable          If validation or serialization errors occur
    209              * @throws InvalidArgumentException If message translation parameters are invalid
    210              * @throws ReflectionException      If exception location capture fails
    211              */
    212             #[Override]
    213             public function getStatistics(
    214                 StoreInterface | string $store,
    215                 ?int $maxItems = null,
    216             ): FailureInterface | SuccessInterface {
    217                 try {
+   218    26x              $types = [];
+   219    26x              $relations = [];
+   220    26x              $users = [];
+   221    26x              $counted = 0;
+   222    26x              $storeObj = $this->resolveStore($store);
    223
+   224    26x              if ('' === $storeObj->getId()) {
+   225     7x                  $message = Translator::trans(Messages::REQUEST_STORE_ID_EMPTY, [], $this->language);
    226
+   227     7x                  throw ClientError::Validation->exception(context: ['message' => $message]);
    228                     }
    229
+   230    19x              if (null !== $maxItems && 1 > $maxItems) {
+   231     4x                  return new Success($this->statistics($counted, $types, $relations, $users, false));
    232                     }
    233
+   234    15x              $filter = new TupleKey(user: '', relation: '', object: '');
+   235    15x              $tokens = new ContinuationTokens;
+   236    15x              $continuationToken = null;
    237
+   238    15x              while (true) {
+   239    15x                  $result = $this->tupleRepository->read(
+   240    15x                      store: $storeObj,
+   241    15x                      filter: $filter,
+   242    15x                      continuationToken: $continuationToken,
+   243    15x                      pageSize: null === $maxItems ? 100 : min(100, $maxItems - $counted),
+   244    15x                  );
    245
+   246    15x                  if ($result instanceof FailureInterface) {
+   247     2x                      return $result;
    248                         }
    249
+   250    13x                  $response = $result->val();
    251
+   252    13x                  if (! $response instanceof ReadTuplesResponseInterface) {
+   253     1x                      $message = Translator::trans(Messages::RESPONSE_UNEXPECTED_TYPE, [], $this->language);
    254
+   255     1x                      throw ClientError::Serialization->exception(context: ['message' => $message]);
    256                         }
    257
+   258    12x                  foreach ($response->getTuples() as $tuple) {
+   259    10x                      $key = $tuple->getKey();
+   260    10x                      $objectType = $this->typeOf($key->getObject());
+   261    10x                      $relation = $objectType . '#' . $key->getRelation();
+   262    10x                      $userType = $this->typeOf($key->getUser());
    263
+   264    10x                      $types[$objectType] = ($types[$objectType] ?? 0) + 1;
+   265    10x                      $relations[$relation] = ($relations[$relation] ?? 0) + 1;
+   266    10x                      $users[$userType] = ($users[$userType] ?? 0) + 1;
+   267    10x                      ++$counted;
    268                         }
    269
+   270    12x                  $continuationToken = $response->getContinuationToken();
    271
+   272    12x                  if (null === $continuationToken || '' === $continuationToken) {
+   273     9x                      return new Success($this->statistics($counted, $types, $relations, $users, true));
    274                         }
    275
+   276     4x                  if (null !== $maxItems && $counted >= $maxItems) {
+   277     2x                      return new Success($this->statistics($counted, $types, $relations, $users, false));
    278                         }
    279
+   280     3x                  if ($tokens->repeated($continuationToken)) {
+   281     1x                      return new Failure(ContinuationTokens::repeatedTokenException($this->language));
    282                         }
    283                     }
+   284     8x          } catch (Throwable $throwable) {
+   285     8x              return new Failure($throwable);
    286                 }
    287             }
    288
    289             /**
    290              * @inheritDoc
    291              *
    292              * @throws ClientThrowable          If validation or serialization errors occur
    293              * @throws InvalidArgumentException If message translation parameters are invalid
    294              * @throws ReflectionException      If exception location capture fails
    295              */
    296             #[Override]
    297             public function listChanges(
    298                 StoreInterface | string $store,
    299                 ?string $type = null,
    300                 ?DateTimeImmutable $startTime = null,
    301                 ?string $continuationToken = null,
    302                 ?int $pageSize = null,
    303             ): FailureInterface | SuccessInterface {
    304                 try {
    305                     // Delegate to repository
+   306    14x              return $this->tupleRepository->listChanges(
+   307    14x                  store: $this->resolveStore($store),
+   308    14x                  type: $type,
+   309    14x                  startTime: $startTime,
+   310    14x                  continuationToken: $continuationToken,
+   311    14x                  pageSize: $pageSize,
+   312    14x              );
    313                 } catch (Throwable $throwable) {
    314                     return new Failure($throwable);
    315                 }
    316             }
    317
    318             /**
    319              * @inheritDoc
    320              *
    321              * @throws ClientThrowable          If validation or serialization errors occur
    322              * @throws InvalidArgumentException If message translation parameters are invalid
    323              * @throws ReflectionException      If exception location capture fails
    324              */
    325             #[Override]
    326             public function read(
    327                 StoreInterface | string $store,
    328                 ?TupleKeyInterface $tupleKey = null,
    329                 ?string $continuationToken = null,
    330                 ?int $pageSize = null,
    331                 ?Consistency $consistency = null,
    332             ): FailureInterface | SuccessInterface {
    333                 try {
    334                     // Create a default tuple key filter if none provided
+   335    17x              if (! $tupleKey instanceof TupleKeyInterface) {
+   336    13x                  $tupleKey = new TupleKey(user: '', relation: '', object: '');
    337                     }
    338
    339                     // Delegate to repository
+   340    17x              return $this->tupleRepository->read(
+   341    17x                  store: $this->resolveStore($store),
+   342    17x                  filter: $tupleKey,
+   343    17x                  continuationToken: $continuationToken,
+   344    17x                  pageSize: $pageSize,
+   345    17x                  consistency: $consistency,
+   346    17x              );
    347                 } catch (Throwable $throwable) {
    348                     return new Failure($throwable);
    349                 }
    350             }
    351
    352             /**
    353              * @inheritDoc
    354              *
    355              * @throws ClientThrowable          If validation or serialization errors occur
    356              * @throws InvalidArgumentException If message translation parameters are invalid
    357              * @throws ReflectionException      If exception location capture fails
    358              */
    359             #[Override]
    360             public function write(
    361                 StoreInterface | string $store,
    362                 string $user,
    363                 string $relation,
    364                 string $object,
    365                 AuthorizationModelInterface | string | null $model = null,
    366                 ?OnDuplicateWrites $onDuplicateWrites = null,
    367             ): FailureInterface | SuccessInterface {
    368                 try {
+   369    13x              $this->assertTupleParts($user, $relation, $object);
    370
+   371    10x              return $this->tupleRepository->write(
+   372    10x                  store: $this->resolveStore($store),
+   373    10x                  model: $this->resolveModel($model),
+   374    10x                  tuples: new TupleKeys([new TupleKey($user, $relation, $object)]),
+   375    10x                  transactional: true,
+   376    10x                  onDuplicateWrites: $onDuplicateWrites,
+   377    10x              );
+   378     5x          } catch (Throwable $throwable) {
+   379     5x              return new Failure($throwable);
    380                 }
    381             }
    382
    383             /**
    384              * @inheritDoc
    385              *
    386              * @throws ClientThrowable          If validation or serialization errors occur
    387              * @throws InvalidArgumentException If message translation parameters are invalid
    388              * @throws ReflectionException      If exception location capture fails
    389              */
    390             #[Override]
    391             public function writeBatch(
    392                 StoreInterface | string $store,
    393                 AuthorizationModelInterface | string | null $model = null,
    394                 ?TupleKeysInterface $writes = null,
    395                 ?TupleKeysInterface $deletes = null,
    396                 bool $transactional = true,
    397                 int $maxParallelRequests = 1,
    398                 int $maxTuplesPerChunk = 100,
    399                 int $maxRetries = 0,
    400                 float $retryDelaySeconds = 1.0,
    401                 bool $stopOnFirstError = false,
    402                 ?OnDuplicateWrites $onDuplicateWrites = null,
    403                 ?OnMissingDeletes $onMissingDeletes = null,
    404             ): FailureInterface | SuccessInterface {
    405                 try {
    406                     // Handle empty operations - check if there are any operations to perform
+   407    82x              $hasWrites = $writes instanceof TupleKeysInterface && 0 < $writes->count();
+   408    82x              $hasDeletes = $deletes instanceof TupleKeysInterface && 0 < $deletes->count();
    409
+   410    82x              if (! $hasWrites && ! $hasDeletes) {
+   411     4x                  return new Success(new WriteTuplesResponse(
+   412     4x                      transactional: $transactional,
+   413     4x                      totalOperations: 0,
+   414     4x                      totalChunks: 0,
+   415     4x                      successfulChunks: 0,
+   416     4x                      failedChunks: 0,
+   417     4x                  ));
    418                     }
    419
    420                     // Use the repository to write the tuples
+   421    78x              return $this->tupleRepository->writeAndDelete(
+   422    78x                  store: $this->resolveStore($store),
+   423    78x                  model: $this->resolveModel($model),
+   424    78x                  writes: $writes,
+   425    78x                  deletes: $deletes,
+   426    78x                  transactional: $transactional,
+   427    78x                  options: [
+   428    78x                      'maxParallelRequests' => $maxParallelRequests,
+   429    78x                      'maxTuplesPerChunk' => $maxTuplesPerChunk,
+   430    78x                      'maxRetries' => $maxRetries,
+   431    78x                      'retryDelaySeconds' => $retryDelaySeconds,
+   432    78x                      'stopOnFirstError' => $stopOnFirstError,
+   433    78x                  ],
+   434    78x                  onDuplicateWrites: $onDuplicateWrites,
+   435    78x                  onMissingDeletes: $onMissingDeletes,
+   436    78x              );
+   437     2x          } catch (Throwable $throwable) {
+   438     2x              return new Failure($throwable);
    439                 }
    440             }
    441
    442             /**
    443              * Reject a tuple whose user, relation or object is empty, before anything is sent.
    444              *
    445              * @param string $user     The user identifier, for example 'user:anne'
    446              * @param string $relation The relation, for example 'reader'
    447              * @param string $object   The object identifier, for example 'document:budget-2024'
    448              *
    449              * @throws ClientThrowable          A ClientError::Validation exception naming the first empty part
    450              * @throws InvalidArgumentException If message translation parameters are invalid
    451              * @throws ReflectionException      If exception location capture fails
    452              */
    453             private function assertTupleParts(string $user, string $relation, string $object): void
    454             {
+   455    51x          $empty = match (true) {
+   456    51x              '' === $user => Messages::REQUEST_USER_EMPTY,
+   457    47x              '' === $relation => Messages::REQUEST_RELATION_EMPTY,
+   458    43x              '' === $object => Messages::REQUEST_OBJECT_EMPTY,
+   459    39x              default => null,
+   460    51x          };
    461
+   462    51x          if (null !== $empty) {
+   463    12x              $message = Translator::trans($empty, [], $this->language);
    464
+   465    12x              throw ClientError::Validation->exception(context: ['message' => $message]);
    466                 }
    467             }
    468
    469             /**
    470              * Turn the model a caller passed into the model object the repository expects.
    471              *
    472              * An AuthorizationModelInterface is returned as it is. A model ID becomes an AuthorizationModel
    473              * carrying only that ID, which is all the repository sends. Null stays null, so the request leaves
    474              * the model out and the server uses the store's latest model. An empty ID, as a string or on a
    475              * model object, is rejected, so the call fails before anything is sent.
    476              *
    477              * @param AuthorizationModelInterface|string|null $model The model or its ID, for example '01HV...', or null
    478              *
    479              * @throws ClientThrowable          A ClientError::Validation exception when the model ID is ''
    480              * @throws InvalidArgumentException If message translation parameters are invalid
    481              * @throws ReflectionException      If exception location capture fails
    482              *
    483              * @return AuthorizationModelInterface|null The model to pass to the repository, or null for the latest model
    484              */
    485             private function resolveModel(AuthorizationModelInterface | string | null $model): ?AuthorizationModelInterface
    486             {
+   487   106x          if (null === $model) {
+   488     6x              return null;
    489                 }
    490
+   491   100x          $id = $model instanceof AuthorizationModelInterface ? $model->getId() : $model;
    492
+   493   100x          if ('' === $id) {
+   494     8x              $message = Translator::trans(Messages::REQUEST_MODEL_ID_EMPTY, [], $this->language);
    495
+   496     8x              throw ClientError::Validation->exception(context: ['message' => $message]);
    497                 }
    498
+   499    92x          return $model instanceof AuthorizationModelInterface
+   500    12x              ? $model
+   501    92x              : new AuthorizationModel($model, SchemaVersion::V1_1, new TypeDefinitions([]), new Conditions([]));
    502             }
    503
    504             /**
    505              * Turn the store a caller passed into the store object the repository expects.
    506              *
    507              * A StoreInterface is returned as it is. A store ID becomes a Store carrying that ID, which is all
    508              * the repository sends.
    509              *
    510              * @param  StoreInterface|string $store The store or its ID, for example '01HV...'
    511              * @return StoreInterface        The store to pass to the repository
    512              */
    513             private function resolveStore(StoreInterface | string $store): StoreInterface
    514             {
+   515   180x          return is_string($store)
+   516   135x              ? new Store($store, $store, new DateTimeImmutable, new DateTimeImmutable)
+   517   180x              : $store;
    518             }
    519
    520             /**
    521              * Build the statistics result, with every map sorted by key as a string.
    522              *
    523              * The keys are array-key rather than string because PHP stores a type named only with digits,
    524              * such as '10', as an int key; sorting as strings keeps the order the same for every name.
    525              *
    526              * @param int                   $total     The number of tuples counted
    527              * @param array<array-key, int> $types     Counts by object type, for example ['document' => 3]
    528              * @param array<array-key, int> $relations Counts by object type and relation, for example ['document#reader' => 2]
    529              * @param array<array-key, int> $users     Counts by user type, for example ['user' => 3]
    530              * @param bool                  $complete  Whether the whole store was counted
    531              * @return array{
    532              *     total_tuples: int,
    533              *     types: array<array-key, int>,
    534              *     relations: array<array-key, int>,
    535              *     users: array<array-key, int>,
    536              *     complete: bool,
    537              * }
    538              */
    539             private function statistics(int $total, array $types, array $relations, array $users, bool $complete): array
    540             {
+   541    15x          ksort($types, SORT_STRING);
+   542    15x          ksort($relations, SORT_STRING);
+   543    15x          ksort($users, SORT_STRING);
    544
+   545    15x          return [
+   546    15x              'total_tuples' => $total,
+   547    15x              'types' => $types,
+   548    15x              'relations' => $relations,
+   549    15x              'users' => $users,
+   550    15x              'complete' => $complete,
+   551    15x          ];
    552             }
    553
    554             /**
    555              * Find the type of an object or user identifier.
    556              *
    557              * The type is the text before the first ':', so 'organization:acme#member' is 'organization' and
    558              * 'user:*' is 'user'. An identifier without a ':' is its own type.
    559              *
    560              * @param  string $identifier The object or user, for example 'document:budget-2024'
    561              * @return string The type, for example 'document'
    562              */
    563             private function typeOf(string $identifier): string
    564             {
+   565    10x          return explode(':', $identifier, 2)[0];
    566             }
    567         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
