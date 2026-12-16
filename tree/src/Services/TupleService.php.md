[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Services](README.md) / `TupleService.php`

# `src/Services/TupleService.php`

**100.0%** of lines covered: 197 of 197.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Services/TupleService.php) at `47f6198`

## Uncovered lines

None.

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
     17         use OpenFGA\Models\Enums\{Consistency, SchemaVersion};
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
+    55   166x      }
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
     72             ): FailureInterface | SuccessInterface {
     73                 try {
+    74     9x              $this->assertTupleParts($user, $relation, $object);
     75
+    76     6x              return $this->deleteBatch(
+    77     6x                  store: $store,
+    78     6x                  tupleKeys: new TupleKeys([new TupleKey($user, $relation, $object)]),
+    79     6x                  transactional: true,
+    80     6x                  confirmExists: $confirmExists,
+    81     6x                  model: $model,
+    82     6x              );
+    83     3x          } catch (Throwable $throwable) {
+    84     3x              return new Failure($throwable);
     85                 }
     86             }
     87
     88             /**
     89              * @inheritDoc
     90              *
     91              * @throws ClientThrowable          If validation or serialization errors occur
     92              * @throws InvalidArgumentException If message translation parameters are invalid
     93              * @throws ReflectionException      If exception location capture fails
     94              */
     95             #[Override]
     96             public function deleteBatch(
     97                 StoreInterface | string $store,
     98                 TupleKeysInterface $tupleKeys,
     99                 bool $transactional = true,
    100                 bool $confirmExists = false,
    101                 AuthorizationModelInterface | string | null $model = null,
    102             ): FailureInterface | SuccessInterface {
    103                 try {
+   104    13x              if ($transactional && 100 < $tupleKeys->count()) {
+   105     1x                  $message = Translator::trans(
+   106     1x                      Messages::REQUEST_TRANSACTIONAL_LIMIT_EXCEEDED,
+   107     1x                      ['count' => $tupleKeys->count()],
+   108     1x                      $this->language,
+   109     1x                  );
    110
+   111     1x                  throw ClientError::Validation->exception(context: ['message' => $message]);
    112                     }
    113
+   114    12x              $storeObj = $this->resolveStore($store);
+   115    12x              $modelObj = $this->resolveModel($model);
    116
+   117     8x              if ($confirmExists) {
+   118     5x                  foreach ($tupleKeys as $tupleKey) {
+   119     5x                      $user = $tupleKey->getUser();
+   120     5x                      $relation = $tupleKey->getRelation();
+   121     5x                      $object = $tupleKey->getObject();
+   122     5x                      $exists = $this->exists($storeObj, $user, $relation, $object);
    123
+   124     5x                      if ($exists instanceof FailureInterface) {
+   125     2x                          return $exists;
    126                             }
    127
+   128     3x                      if (true !== $exists->val()) {
+   129     2x                          $message = Translator::trans(
+   130     2x                              Messages::TUPLE_NOT_FOUND,
+   131     2x                              ['user' => $user, 'relation' => $relation, 'object' => $object],
+   132     2x                              $this->language,
+   133     2x                          );
    134
+   135     2x                          throw ClientError::Validation->exception(context: ['message' => $message]);
    136                             }
    137                         }
    138                     }
    139
+   140     4x              return $this->tupleRepository->delete(
+   141     4x                  store: $storeObj,
+   142     4x                  model: $modelObj,
+   143     4x                  tuples: $tupleKeys,
+   144     4x                  transactional: $transactional,
+   145     4x              );
+   146     7x          } catch (Throwable $throwable) {
+   147     7x              return new Failure($throwable);
    148                 }
    149             }
    150
    151             /**
    152              * @inheritDoc
    153              *
    154              * @throws ClientThrowable          If validation or serialization errors occur
    155              * @throws InvalidArgumentException If message translation parameters are invalid
    156              * @throws ReflectionException      If exception location capture fails
    157              */
    158             #[Override]
    159             public function exists(
    160                 StoreInterface | string $store,
    161                 string $user,
    162                 string $relation,
    163                 string $object,
    164             ): FailureInterface | SuccessInterface {
    165                 try {
+   166    27x              $this->assertTupleParts($user, $relation, $object);
    167
+   168    21x              $result = $this->tupleRepository->read(
+   169    21x                  store: $this->resolveStore($store),
+   170    21x                  filter: new TupleKey($user, $relation, $object),
+   171    21x                  continuationToken: null,
+   172    21x                  pageSize: 1,
+   173    21x              );
    174
+   175    21x              if ($result instanceof FailureInterface) {
+   176     5x                  return $result;
    177                     }
    178
+   179    16x              $response = $result->val();
    180
+   181    16x              if (! $response instanceof ReadTuplesResponseInterface) {
+   182     1x                  $message = Translator::trans(Messages::RESPONSE_UNEXPECTED_TYPE, [], $this->language);
    183
+   184     1x                  throw ClientError::Serialization->exception(context: ['message' => $message]);
    185                     }
    186
+   187    15x              foreach ($response->getTuples() as $tuple) {
+   188    12x                  $key = $tuple->getKey();
    189
+   190    12x                  if ($user === $key->getUser() && $relation === $key->getRelation() && $object === $key->getObject()) {
+   191     8x                      return new Success(true);
    192                         }
    193                     }
    194
+   195     8x              return new Success(false);
+   196     7x          } catch (Throwable $throwable) {
+   197     7x              return new Failure($throwable);
    198                 }
    199             }
    200
    201             /**
    202              * @inheritDoc
    203              *
    204              * @throws ClientThrowable          If validation or serialization errors occur
    205              * @throws InvalidArgumentException If message translation parameters are invalid
    206              * @throws ReflectionException      If exception location capture fails
    207              */
    208             #[Override]
    209             public function getStatistics(
    210                 StoreInterface | string $store,
    211                 ?int $maxItems = null,
    212             ): FailureInterface | SuccessInterface {
    213                 try {
+   214    25x              $types = [];
+   215    25x              $relations = [];
+   216    25x              $users = [];
+   217    25x              $counted = 0;
+   218    25x              $storeObj = $this->resolveStore($store);
    219
+   220    25x              if ('' === $storeObj->getId()) {
+   221     7x                  $message = Translator::trans(Messages::REQUEST_STORE_ID_EMPTY, [], $this->language);
    222
+   223     7x                  throw ClientError::Validation->exception(context: ['message' => $message]);
    224                     }
    225
+   226    18x              if (null !== $maxItems && 1 > $maxItems) {
+   227     4x                  return new Success($this->statistics($counted, $types, $relations, $users, false));
    228                     }
    229
+   230    14x              $filter = new TupleKey(user: '', relation: '', object: '');
+   231    14x              $tokens = new ContinuationTokens;
+   232    14x              $continuationToken = null;
    233
+   234    14x              while (true) {
+   235    14x                  $result = $this->tupleRepository->read(
+   236    14x                      store: $storeObj,
+   237    14x                      filter: $filter,
+   238    14x                      continuationToken: $continuationToken,
+   239    14x                      pageSize: null === $maxItems ? 100 : min(100, $maxItems - $counted),
+   240    14x                  );
    241
+   242    14x                  if ($result instanceof FailureInterface) {
+   243     1x                      return $result;
    244                         }
    245
+   246    13x                  $response = $result->val();
    247
+   248    13x                  if (! $response instanceof ReadTuplesResponseInterface) {
+   249     1x                      $message = Translator::trans(Messages::RESPONSE_UNEXPECTED_TYPE, [], $this->language);
    250
+   251     1x                      throw ClientError::Serialization->exception(context: ['message' => $message]);
    252                         }
    253
+   254    12x                  foreach ($response->getTuples() as $tuple) {
+   255    10x                      $key = $tuple->getKey();
+   256    10x                      $objectType = $this->typeOf($key->getObject());
+   257    10x                      $relation = $objectType . '#' . $key->getRelation();
+   258    10x                      $userType = $this->typeOf($key->getUser());
    259
+   260    10x                      $types[$objectType] = ($types[$objectType] ?? 0) + 1;
+   261    10x                      $relations[$relation] = ($relations[$relation] ?? 0) + 1;
+   262    10x                      $users[$userType] = ($users[$userType] ?? 0) + 1;
+   263    10x                      ++$counted;
    264                         }
    265
+   266    12x                  $continuationToken = $response->getContinuationToken();
    267
+   268    12x                  if (null === $continuationToken || '' === $continuationToken) {
+   269     9x                      return new Success($this->statistics($counted, $types, $relations, $users, true));
    270                         }
    271
+   272     4x                  if (null !== $maxItems && $counted >= $maxItems) {
+   273     2x                      return new Success($this->statistics($counted, $types, $relations, $users, false));
    274                         }
    275
+   276     3x                  if ($tokens->repeated($continuationToken)) {
+   277     1x                      return new Failure(ContinuationTokens::repeatedTokenException($this->language));
    278                         }
    279                     }
+   280     8x          } catch (Throwable $throwable) {
+   281     8x              return new Failure($throwable);
    282                 }
    283             }
    284
    285             /**
    286              * @inheritDoc
    287              *
    288              * @throws ClientThrowable          If validation or serialization errors occur
    289              * @throws InvalidArgumentException If message translation parameters are invalid
    290              * @throws ReflectionException      If exception location capture fails
    291              */
    292             #[Override]
    293             public function listChanges(
    294                 StoreInterface | string $store,
    295                 ?string $type = null,
    296                 ?DateTimeImmutable $startTime = null,
    297                 ?string $continuationToken = null,
    298                 ?int $pageSize = null,
    299             ): FailureInterface | SuccessInterface {
    300                 try {
    301                     // Delegate to repository
+   302    12x              return $this->tupleRepository->listChanges(
+   303    12x                  store: $this->resolveStore($store),
+   304    12x                  type: $type,
+   305    12x                  startTime: $startTime,
+   306    12x                  continuationToken: $continuationToken,
+   307    12x                  pageSize: $pageSize,
+   308    12x              );
    309                 } catch (Throwable $throwable) {
    310                     return new Failure($throwable);
    311                 }
    312             }
    313
    314             /**
    315              * @inheritDoc
    316              *
    317              * @throws ClientThrowable          If validation or serialization errors occur
    318              * @throws InvalidArgumentException If message translation parameters are invalid
    319              * @throws ReflectionException      If exception location capture fails
    320              */
    321             #[Override]
    322             public function read(
    323                 StoreInterface | string $store,
    324                 ?TupleKeyInterface $tupleKey = null,
    325                 ?string $continuationToken = null,
    326                 ?int $pageSize = null,
    327                 ?Consistency $consistency = null,
    328             ): FailureInterface | SuccessInterface {
    329                 try {
    330                     // Create a default tuple key filter if none provided
+   331    14x              if (! $tupleKey instanceof TupleKeyInterface) {
+   332    10x                  $tupleKey = new TupleKey(user: '', relation: '', object: '');
    333                     }
    334
    335                     // Delegate to repository
+   336    14x              return $this->tupleRepository->read(
+   337    14x                  store: $this->resolveStore($store),
+   338    14x                  filter: $tupleKey,
+   339    14x                  continuationToken: $continuationToken,
+   340    14x                  pageSize: $pageSize,
+   341    14x              );
    342                 } catch (Throwable $throwable) {
    343                     return new Failure($throwable);
    344                 }
    345             }
    346
    347             /**
    348              * @inheritDoc
    349              *
    350              * @throws ClientThrowable          If validation or serialization errors occur
    351              * @throws InvalidArgumentException If message translation parameters are invalid
    352              * @throws ReflectionException      If exception location capture fails
    353              */
    354             #[Override]
    355             public function write(
    356                 StoreInterface | string $store,
    357                 string $user,
    358                 string $relation,
    359                 string $object,
    360                 AuthorizationModelInterface | string | null $model = null,
    361             ): FailureInterface | SuccessInterface {
    362                 try {
+   363     9x              $this->assertTupleParts($user, $relation, $object);
    364
+   365     6x              return $this->tupleRepository->write(
+   366     6x                  store: $this->resolveStore($store),
+   367     6x                  model: $this->resolveModel($model),
+   368     6x                  tuples: new TupleKeys([new TupleKey($user, $relation, $object)]),
+   369     6x                  transactional: true,
+   370     6x              );
+   371     5x          } catch (Throwable $throwable) {
+   372     5x              return new Failure($throwable);
    373                 }
    374             }
    375
    376             /**
    377              * @inheritDoc
    378              *
    379              * @throws ClientThrowable          If validation or serialization errors occur
    380              * @throws InvalidArgumentException If message translation parameters are invalid
    381              * @throws ReflectionException      If exception location capture fails
    382              */
    383             #[Override]
    384             public function writeBatch(
    385                 StoreInterface | string $store,
    386                 AuthorizationModelInterface | string $model,
    387                 ?TupleKeysInterface $writes = null,
    388                 ?TupleKeysInterface $deletes = null,
    389                 bool $transactional = true,
    390                 int $maxParallelRequests = 1,
    391                 int $maxTuplesPerChunk = 100,
    392                 int $maxRetries = 0,
    393                 float $retryDelaySeconds = 1.0,
    394                 bool $stopOnFirstError = false,
    395             ): FailureInterface | SuccessInterface {
    396                 try {
    397                     // Handle empty operations - check if there are any operations to perform
+   398    67x              $hasWrites = $writes instanceof TupleKeysInterface && 0 < $writes->count();
+   399    67x              $hasDeletes = $deletes instanceof TupleKeysInterface && 0 < $deletes->count();
    400
+   401    67x              if (! $hasWrites && ! $hasDeletes) {
+   402     4x                  return new Success(new WriteTuplesResponse(
+   403     4x                      transactional: $transactional,
+   404     4x                      totalOperations: 0,
+   405     4x                      totalChunks: 0,
+   406     4x                      successfulChunks: 0,
+   407     4x                      failedChunks: 0,
+   408     4x                  ));
    409                     }
    410
    411                     // Check transactional limits (OpenFGA has a 100 tuple limit for transactional writes)
+   412    63x              if ($transactional) {
+   413    28x                  $totalTuples = 0;
    414
+   415    28x                  if ($writes instanceof TupleKeysInterface) {
+   416    24x                      $totalTuples += $writes->count();
    417                         }
    418
+   419    28x                  if ($deletes instanceof TupleKeysInterface) {
+   420    10x                      $totalTuples += $deletes->count();
    421                         }
    422
+   423    28x                  if (100 < $totalTuples) {
+   424     5x                      throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_TRANSACTIONAL_LIMIT_EXCEEDED, ['count' => $totalTuples], $this->language), ]);
    425                         }
    426                     }
    427
    428                     // The repository will handle duplicate filtering automatically
    429
+   430    58x              $modelObj = is_string($model)
+   431    56x                  ? new AuthorizationModel($model, SchemaVersion::V1_1, new TypeDefinitions([]), new Conditions([]))
+   432     2x                  : $model;
    433
    434                     // Use the repository to write the tuples
+   435    58x              return $this->tupleRepository->writeAndDelete(
+   436    58x                  store: $this->resolveStore($store),
+   437    58x                  model: $modelObj,
+   438    58x                  writes: $writes,
+   439    58x                  deletes: $deletes,
+   440    58x                  transactional: $transactional,
+   441    58x                  options: [
+   442    58x                      'maxParallelRequests' => $maxParallelRequests,
+   443    58x                      'maxTuplesPerChunk' => $maxTuplesPerChunk,
+   444    58x                      'maxRetries' => $maxRetries,
+   445    58x                      'retryDelaySeconds' => $retryDelaySeconds,
+   446    58x                      'stopOnFirstError' => $stopOnFirstError,
+   447    58x                  ],
+   448    58x              );
+   449     5x          } catch (Throwable $throwable) {
+   450     5x              return new Failure($throwable);
    451                 }
    452             }
    453
    454             /**
    455              * Reject a tuple whose user, relation or object is empty, before anything is sent.
    456              *
    457              * @param string $user     The user identifier, for example 'user:anne'
    458              * @param string $relation The relation, for example 'reader'
    459              * @param string $object   The object identifier, for example 'document:budget-2024'
    460              *
    461              * @throws ClientThrowable          A ClientError::Validation exception naming the first empty part
    462              * @throws InvalidArgumentException If message translation parameters are invalid
    463              * @throws ReflectionException      If exception location capture fails
    464              */
    465             private function assertTupleParts(string $user, string $relation, string $object): void
    466             {
+   467    42x          $empty = match (true) {
+   468    42x              '' === $user => Messages::REQUEST_USER_EMPTY,
+   469    38x              '' === $relation => Messages::REQUEST_RELATION_EMPTY,
+   470    34x              '' === $object => Messages::REQUEST_OBJECT_EMPTY,
+   471    30x              default => null,
+   472    42x          };
    473
+   474    42x          if (null !== $empty) {
+   475    12x              $message = Translator::trans($empty, [], $this->language);
    476
+   477    12x              throw ClientError::Validation->exception(context: ['message' => $message]);
    478                 }
    479             }
    480
    481             /**
    482              * Turn the model a caller passed into the model object the repository expects.
    483              *
    484              * An AuthorizationModelInterface is returned as it is. A model ID becomes an AuthorizationModel
    485              * carrying only that ID, which is all the repository sends. A missing model is rejected, so a
    486              * call without one fails before anything is sent.
    487              *
    488              * @param AuthorizationModelInterface|string|null $model The model or its ID, for example '01HV...'
    489              *
    490              * @throws ClientThrowable          A ClientError::Validation exception when the model is null or ''
    491              * @throws InvalidArgumentException If message translation parameters are invalid
    492              * @throws ReflectionException      If exception location capture fails
    493              *
    494              * @return AuthorizationModelInterface The model to pass to the repository
    495              */
    496             private function resolveModel(AuthorizationModelInterface | string | null $model): AuthorizationModelInterface
    497             {
+   498    18x          if ($model instanceof AuthorizationModelInterface) {
+   499     9x              return $model;
    500                 }
    501
+   502     9x          if (null === $model || '' === $model) {
+   503     6x              $message = Translator::trans(Messages::REQUEST_MODEL_ID_EMPTY, [], $this->language);
    504
+   505     6x              throw ClientError::Validation->exception(context: ['message' => $message]);
    506                 }
    507
+   508     3x          return new AuthorizationModel($model, SchemaVersion::V1_1, new TypeDefinitions([]), new Conditions([]));
    509             }
    510
    511             /**
    512              * Turn the store a caller passed into the store object the repository expects.
    513              *
    514              * A StoreInterface is returned as it is. A store ID becomes a Store carrying that ID, which is all
    515              * the repository sends.
    516              *
    517              * @param  StoreInterface|string $store The store or its ID, for example '01HV...'
    518              * @return StoreInterface        The store to pass to the repository
    519              */
    520             private function resolveStore(StoreInterface | string $store): StoreInterface
    521             {
+   522   143x          return is_string($store)
+   523   103x              ? new Store($store, $store, new DateTimeImmutable, new DateTimeImmutable)
+   524   143x              : $store;
    525             }
    526
    527             /**
    528              * Build the statistics result, with every map sorted by key as a string.
    529              *
    530              * The keys are array-key rather than string because PHP stores a type named only with digits,
    531              * such as '10', as an int key; sorting as strings keeps the order the same for every name.
    532              *
    533              * @param int                   $total     The number of tuples counted
    534              * @param array<array-key, int> $types     Counts by object type, for example ['document' => 3]
    535              * @param array<array-key, int> $relations Counts by object type and relation, for example ['document#reader' => 2]
    536              * @param array<array-key, int> $users     Counts by user type, for example ['user' => 3]
    537              * @param bool                  $complete  Whether the whole store was counted
    538              * @return array{
    539              *     total_tuples: int,
    540              *     types: array<array-key, int>,
    541              *     relations: array<array-key, int>,
    542              *     users: array<array-key, int>,
    543              *     complete: bool,
    544              * }
    545              */
    546             private function statistics(int $total, array $types, array $relations, array $users, bool $complete): array
    547             {
+   548    15x          ksort($types, SORT_STRING);
+   549    15x          ksort($relations, SORT_STRING);
+   550    15x          ksort($users, SORT_STRING);
    551
+   552    15x          return [
+   553    15x              'total_tuples' => $total,
+   554    15x              'types' => $types,
+   555    15x              'relations' => $relations,
+   556    15x              'users' => $users,
+   557    15x              'complete' => $complete,
+   558    15x          ];
    559             }
    560
    561             /**
    562              * Find the type of an object or user identifier.
    563              *
    564              * The type is the text before the first ':', so 'organization:acme#member' is 'organization' and
    565              * 'user:*' is 'user'. An identifier without a ':' is its own type.
    566              *
    567              * @param  string $identifier The object or user, for example 'document:budget-2024'
    568              * @return string The type, for example 'document'
    569              */
    570             private function typeOf(string $identifier): string
    571             {
+   572    10x          return explode(':', $identifier, 2)[0];
    573             }
    574         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
