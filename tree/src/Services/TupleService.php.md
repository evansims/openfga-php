[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Services](README.md) / `TupleService.php`

# `src/Services/TupleService.php`

**100.0%** of lines covered: 197 of 197.

[View on GitHub](https://github.com/evansims/openfga-php/blob/15127cddcf7bde5100df88922aa482040319b7bf/src/Services/TupleService.php) at `15127cd`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-22 | no change | 100.0% | [#192 fix: harden the SDK against hostile servers and credential exposure](https://github.com/evansims/openfga-php/pull/192) |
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
+    55   214x      }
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
+   218    27x              $types = [];
+   219    27x              $relations = [];
+   220    27x              $users = [];
+   221    27x              $counted = 0;
+   222    27x              $storeObj = $this->resolveStore($store);
    223
+   224    27x              if ('' === $storeObj->getId()) {
+   225     7x                  $message = Translator::trans(Messages::REQUEST_STORE_ID_EMPTY, [], $this->language);
    226
+   227     7x                  throw ClientError::Validation->exception(context: ['message' => $message]);
    228                     }
    229
+   230    20x              if (null !== $maxItems && 1 > $maxItems) {
+   231     4x                  return new Success($this->statistics($counted, $types, $relations, $users, false));
    232                     }
    233
+   234    16x              $filter = new TupleKey(user: '', relation: '', object: '');
+   235    16x              $tokens = new ContinuationTokens;
+   236    16x              $continuationToken = null;
    237
+   238    16x              while (true) {
+   239    16x                  $result = $this->tupleRepository->read(
+   240    16x                      store: $storeObj,
+   241    16x                      filter: $filter,
+   242    16x                      continuationToken: $continuationToken,
+   243    16x                      pageSize: null === $maxItems ? 100 : min(100, $maxItems - $counted),
+   244    16x                  );
    245
+   246    16x                  if ($result instanceof FailureInterface) {
+   247     2x                      return $result;
    248                         }
    249
+   250    14x                  $response = $result->val();
    251
+   252    14x                  if (! $response instanceof ReadTuplesResponseInterface) {
+   253     1x                      $message = Translator::trans(Messages::RESPONSE_UNEXPECTED_TYPE, [], $this->language);
    254
+   255     1x                      throw ClientError::Serialization->exception(context: ['message' => $message]);
    256                         }
    257
+   258    13x                  foreach ($response->getTuples() as $tuple) {
+   259    11x                      $key = $tuple->getKey();
+   260    11x                      $objectType = $this->typeOf($key->getObject());
+   261    11x                      $relation = $objectType . '#' . $key->getRelation();
+   262    11x                      $userType = $this->typeOf($key->getUser());
    263
+   264    11x                      $types[$objectType] = ($types[$objectType] ?? 0) + 1;
+   265    11x                      $relations[$relation] = ($relations[$relation] ?? 0) + 1;
+   266    11x                      $users[$userType] = ($users[$userType] ?? 0) + 1;
+   267    11x                      ++$counted;
    268                         }
    269
+   270    13x                  $continuationToken = $response->getContinuationToken();
    271
+   272    13x                  if (null === $continuationToken || '' === $continuationToken) {
+   273     9x                      return new Success($this->statistics($counted, $types, $relations, $users, true));
    274                         }
    275
+   276     5x                  if (null !== $maxItems && $counted >= $maxItems) {
+   277     2x                      return new Success($this->statistics($counted, $types, $relations, $users, false));
    278                         }
    279
+   280     4x                  if ($tokens->repeated($continuationToken)) {
+   281     1x                      return new Failure(ContinuationTokens::repeatedTokenException($this->language));
    282                         }
    283
+   284     4x                  if ($tokens->tooManyWithoutResults($response->getTuples()->count())) {
+   285     1x                      return new Failure(ContinuationTokens::withoutResultsException($this->language));
    286                         }
    287                     }
+   288     8x          } catch (Throwable $throwable) {
+   289     8x              return new Failure($throwable);
    290                 }
    291             }
    292
    293             /**
    294              * @inheritDoc
    295              *
    296              * @throws ClientThrowable          If validation or serialization errors occur
    297              * @throws InvalidArgumentException If message translation parameters are invalid
    298              * @throws ReflectionException      If exception location capture fails
    299              */
    300             #[Override]
    301             public function listChanges(
    302                 StoreInterface | string $store,
    303                 ?string $type = null,
    304                 ?DateTimeImmutable $startTime = null,
    305                 ?string $continuationToken = null,
    306                 ?int $pageSize = null,
    307             ): FailureInterface | SuccessInterface {
    308                 try {
    309                     // Delegate to repository
+   310    17x              return $this->tupleRepository->listChanges(
+   311    17x                  store: $this->resolveStore($store),
+   312    17x                  type: $type,
+   313    17x                  startTime: $startTime,
+   314    17x                  continuationToken: $continuationToken,
+   315    17x                  pageSize: $pageSize,
+   316    17x              );
    317                 } catch (Throwable $throwable) {
    318                     return new Failure($throwable);
    319                 }
    320             }
    321
    322             /**
    323              * @inheritDoc
    324              *
    325              * @throws ClientThrowable          If validation or serialization errors occur
    326              * @throws InvalidArgumentException If message translation parameters are invalid
    327              * @throws ReflectionException      If exception location capture fails
    328              */
    329             #[Override]
    330             public function read(
    331                 StoreInterface | string $store,
    332                 ?TupleKeyInterface $tupleKey = null,
    333                 ?string $continuationToken = null,
    334                 ?int $pageSize = null,
    335                 ?Consistency $consistency = null,
    336             ): FailureInterface | SuccessInterface {
    337                 try {
    338                     // Create a default tuple key filter if none provided
+   339    21x              if (! $tupleKey instanceof TupleKeyInterface) {
+   340    16x                  $tupleKey = new TupleKey(user: '', relation: '', object: '');
    341                     }
    342
    343                     // Delegate to repository
+   344    21x              return $this->tupleRepository->read(
+   345    21x                  store: $this->resolveStore($store),
+   346    21x                  filter: $tupleKey,
+   347    21x                  continuationToken: $continuationToken,
+   348    21x                  pageSize: $pageSize,
+   349    21x                  consistency: $consistency,
+   350    21x              );
    351                 } catch (Throwable $throwable) {
    352                     return new Failure($throwable);
    353                 }
    354             }
    355
    356             /**
    357              * @inheritDoc
    358              *
    359              * @throws ClientThrowable          If validation or serialization errors occur
    360              * @throws InvalidArgumentException If message translation parameters are invalid
    361              * @throws ReflectionException      If exception location capture fails
    362              */
    363             #[Override]
    364             public function write(
    365                 StoreInterface | string $store,
    366                 string $user,
    367                 string $relation,
    368                 string $object,
    369                 AuthorizationModelInterface | string | null $model = null,
    370                 ?OnDuplicateWrites $onDuplicateWrites = null,
    371             ): FailureInterface | SuccessInterface {
    372                 try {
+   373    13x              $this->assertTupleParts($user, $relation, $object);
    374
+   375    10x              return $this->tupleRepository->write(
+   376    10x                  store: $this->resolveStore($store),
+   377    10x                  model: $this->resolveModel($model),
+   378    10x                  tuples: new TupleKeys([new TupleKey($user, $relation, $object)]),
+   379    10x                  transactional: true,
+   380    10x                  onDuplicateWrites: $onDuplicateWrites,
+   381    10x              );
+   382     5x          } catch (Throwable $throwable) {
+   383     5x              return new Failure($throwable);
    384                 }
    385             }
    386
    387             /**
    388              * @inheritDoc
    389              *
    390              * @throws ClientThrowable          If validation or serialization errors occur
    391              * @throws InvalidArgumentException If message translation parameters are invalid
    392              * @throws ReflectionException      If exception location capture fails
    393              */
    394             #[Override]
    395             public function writeBatch(
    396                 StoreInterface | string $store,
    397                 AuthorizationModelInterface | string | null $model = null,
    398                 ?TupleKeysInterface $writes = null,
    399                 ?TupleKeysInterface $deletes = null,
    400                 bool $transactional = true,
    401                 int $maxParallelRequests = 1,
    402                 int $maxTuplesPerChunk = 100,
    403                 int $maxRetries = 0,
    404                 float $retryDelaySeconds = 1.0,
    405                 bool $stopOnFirstError = false,
    406                 ?OnDuplicateWrites $onDuplicateWrites = null,
    407                 ?OnMissingDeletes $onMissingDeletes = null,
    408             ): FailureInterface | SuccessInterface {
    409                 try {
    410                     // Handle empty operations - check if there are any operations to perform
+   411    90x              $hasWrites = $writes instanceof TupleKeysInterface && 0 < $writes->count();
+   412    90x              $hasDeletes = $deletes instanceof TupleKeysInterface && 0 < $deletes->count();
    413
+   414    90x              if (! $hasWrites && ! $hasDeletes) {
+   415     4x                  return new Success(new WriteTuplesResponse(
+   416     4x                      transactional: $transactional,
+   417     4x                      totalOperations: 0,
+   418     4x                      totalChunks: 0,
+   419     4x                      successfulChunks: 0,
+   420     4x                      failedChunks: 0,
+   421     4x                  ));
    422                     }
    423
    424                     // Use the repository to write the tuples
+   425    86x              return $this->tupleRepository->writeAndDelete(
+   426    86x                  store: $this->resolveStore($store),
+   427    86x                  model: $this->resolveModel($model),
+   428    86x                  writes: $writes,
+   429    86x                  deletes: $deletes,
+   430    86x                  transactional: $transactional,
+   431    86x                  options: [
+   432    86x                      'maxParallelRequests' => $maxParallelRequests,
+   433    86x                      'maxTuplesPerChunk' => $maxTuplesPerChunk,
+   434    86x                      'maxRetries' => $maxRetries,
+   435    86x                      'retryDelaySeconds' => $retryDelaySeconds,
+   436    86x                      'stopOnFirstError' => $stopOnFirstError,
+   437    86x                  ],
+   438    86x                  onDuplicateWrites: $onDuplicateWrites,
+   439    86x                  onMissingDeletes: $onMissingDeletes,
+   440    86x              );
+   441     2x          } catch (Throwable $throwable) {
+   442     2x              return new Failure($throwable);
    443                 }
    444             }
    445
    446             /**
    447              * Reject a tuple whose user, relation or object is empty, before anything is sent.
    448              *
    449              * @param string $user     The user identifier, for example 'user:anne'
    450              * @param string $relation The relation, for example 'reader'
    451              * @param string $object   The object identifier, for example 'document:budget-2024'
    452              *
    453              * @throws ClientThrowable          A ClientError::Validation exception naming the first empty part
    454              * @throws InvalidArgumentException If message translation parameters are invalid
    455              * @throws ReflectionException      If exception location capture fails
    456              */
    457             private function assertTupleParts(string $user, string $relation, string $object): void
    458             {
+   459    51x          $empty = match (true) {
+   460    51x              '' === $user => Messages::REQUEST_USER_EMPTY,
+   461    47x              '' === $relation => Messages::REQUEST_RELATION_EMPTY,
+   462    43x              '' === $object => Messages::REQUEST_OBJECT_EMPTY,
+   463    39x              default => null,
+   464    51x          };
    465
+   466    51x          if (null !== $empty) {
+   467    12x              $message = Translator::trans($empty, [], $this->language);
    468
+   469    12x              throw ClientError::Validation->exception(context: ['message' => $message]);
    470                 }
    471             }
    472
    473             /**
    474              * Turn the model a caller passed into the model object the repository expects.
    475              *
    476              * An AuthorizationModelInterface is returned as it is. A model ID becomes an AuthorizationModel
    477              * carrying only that ID, which is all the repository sends. Null stays null, so the request leaves
    478              * the model out and the server uses the store's latest model. An empty ID, as a string or on a
    479              * model object, is rejected, so the call fails before anything is sent.
    480              *
    481              * @param AuthorizationModelInterface|string|null $model The model or its ID, for example '01HV...', or null
    482              *
    483              * @throws ClientThrowable          A ClientError::Validation exception when the model ID is ''
    484              * @throws InvalidArgumentException If message translation parameters are invalid
    485              * @throws ReflectionException      If exception location capture fails
    486              *
    487              * @return AuthorizationModelInterface|null The model to pass to the repository, or null for the latest model
    488              */
    489             private function resolveModel(AuthorizationModelInterface | string | null $model): ?AuthorizationModelInterface
    490             {
+   491   114x          if (null === $model) {
+   492     6x              return null;
    493                 }
    494
+   495   108x          $id = $model instanceof AuthorizationModelInterface ? $model->getId() : $model;
    496
+   497   108x          if ('' === $id) {
+   498     8x              $message = Translator::trans(Messages::REQUEST_MODEL_ID_EMPTY, [], $this->language);
    499
+   500     8x              throw ClientError::Validation->exception(context: ['message' => $message]);
    501                 }
    502
+   503   100x          return $model instanceof AuthorizationModelInterface
+   504    12x              ? $model
+   505   100x              : new AuthorizationModel($model, SchemaVersion::V1_1, new TypeDefinitions([]), new Conditions([]));
    506             }
    507
    508             /**
    509              * Turn the store a caller passed into the store object the repository expects.
    510              *
    511              * A StoreInterface is returned as it is. A store ID becomes a Store carrying that ID, which is all
    512              * the repository sends.
    513              *
    514              * @param  StoreInterface|string $store The store or its ID, for example '01HV...'
    515              * @return StoreInterface        The store to pass to the repository
    516              */
    517             private function resolveStore(StoreInterface | string $store): StoreInterface
    518             {
+   519   196x          return is_string($store)
+   520   150x              ? new Store($store, $store, new DateTimeImmutable, new DateTimeImmutable)
+   521   196x              : $store;
    522             }
    523
    524             /**
    525              * Build the statistics result, with every map sorted by key as a string.
    526              *
    527              * The keys are array-key rather than string because PHP stores a type named only with digits,
    528              * such as '10', as an int key; sorting as strings keeps the order the same for every name.
    529              *
    530              * @param int                   $total     The number of tuples counted
    531              * @param array<array-key, int> $types     Counts by object type, for example ['document' => 3]
    532              * @param array<array-key, int> $relations Counts by object type and relation, for example ['document#reader' => 2]
    533              * @param array<array-key, int> $users     Counts by user type, for example ['user' => 3]
    534              * @param bool                  $complete  Whether the whole store was counted
    535              * @return array{
    536              *     total_tuples: int,
    537              *     types: array<array-key, int>,
    538              *     relations: array<array-key, int>,
    539              *     users: array<array-key, int>,
    540              *     complete: bool,
    541              * }
    542              */
    543             private function statistics(int $total, array $types, array $relations, array $users, bool $complete): array
    544             {
+   545    15x          ksort($types, SORT_STRING);
+   546    15x          ksort($relations, SORT_STRING);
+   547    15x          ksort($users, SORT_STRING);
    548
+   549    15x          return [
+   550    15x              'total_tuples' => $total,
+   551    15x              'types' => $types,
+   552    15x              'relations' => $relations,
+   553    15x              'users' => $users,
+   554    15x              'complete' => $complete,
+   555    15x          ];
    556             }
    557
    558             /**
    559              * Find the type of an object or user identifier.
    560              *
    561              * The type is the text before the first ':', so 'organization:acme#member' is 'organization' and
    562              * 'user:*' is 'user'. An identifier without a ':' is its own type.
    563              *
    564              * @param  string $identifier The object or user, for example 'document:budget-2024'
    565              * @return string The type, for example 'document'
    566              */
    567             private function typeOf(string $identifier): string
    568             {
+   569    11x          return explode(':', $identifier, 2)[0];
    570             }
    571         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
