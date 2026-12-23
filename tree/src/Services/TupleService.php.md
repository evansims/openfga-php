[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Services](README.md) / `TupleService.php`

# `src/Services/TupleService.php`

**100.0%** of lines covered: 199 of 199.

[View on GitHub](https://github.com/evansims/openfga-php/blob/fab9cf94edd8760e45355f90fc00991942305e7b/src/Services/TupleService.php) at `fab9cf9`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-23 | no change | 100.0% | [#199 feat: item limits on listings; escape server text; correct examples](https://github.com/evansims/openfga-php/pull/199) |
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
+    55   232x      }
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
+   218    31x              $types = [];
+   219    31x              $relations = [];
+   220    31x              $users = [];
+   221    31x              $counted = 0;
+   222    31x              $storeObj = $this->resolveStore($store);
    223
+   224    31x              if ('' === $storeObj->getId()) {
+   225     7x                  $message = Translator::trans(Messages::REQUEST_STORE_ID_EMPTY, [], $this->language);
    226
+   227     7x                  throw ClientError::Validation->exception(context: ['message' => $message]);
    228                     }
    229
+   230    24x              if (null !== $maxItems && 1 > $maxItems) {
+   231     4x                  return new Success($this->statistics($counted, $types, $relations, $users, false));
    232                     }
    233
+   234    20x              $filter = new TupleKey(user: '', relation: '', object: '');
+   235    20x              $tokens = new ContinuationTokens;
+   236    20x              $continuationToken = null;
    237
+   238    20x              while (true) {
+   239    20x                  $result = $this->tupleRepository->read(
+   240    20x                      store: $storeObj,
+   241    20x                      filter: $filter,
+   242    20x                      continuationToken: $continuationToken,
+   243    20x                      pageSize: null === $maxItems ? 100 : min(100, $maxItems - $counted),
+   244    20x                  );
    245
+   246    20x                  if ($result instanceof FailureInterface) {
+   247     2x                      return $result;
    248                         }
    249
+   250    18x                  $response = $result->val();
    251
+   252    18x                  if (! $response instanceof ReadTuplesResponseInterface) {
+   253     1x                      $message = Translator::trans(Messages::RESPONSE_UNEXPECTED_TYPE, [], $this->language);
    254
+   255     1x                      throw ClientError::Serialization->exception(context: ['message' => $message]);
    256                         }
    257
+   258    17x                  foreach ($response->getTuples() as $tuple) {
+   259    15x                      if (null !== $maxItems && $counted >= $maxItems) {
+   260     3x                          return new Success($this->statistics($counted, $types, $relations, $users, false));
    261                             }
    262
+   263    15x                      $key = $tuple->getKey();
+   264    15x                      $objectType = $this->typeOf($key->getObject());
+   265    15x                      $relation = $objectType . '#' . $key->getRelation();
+   266    15x                      $userType = $this->typeOf($key->getUser());
    267
+   268    15x                      $types[$objectType] = ($types[$objectType] ?? 0) + 1;
+   269    15x                      $relations[$relation] = ($relations[$relation] ?? 0) + 1;
+   270    15x                      $users[$userType] = ($users[$userType] ?? 0) + 1;
+   271    15x                      ++$counted;
    272                         }
    273
+   274    14x                  $continuationToken = $response->getContinuationToken();
    275
+   276    14x                  if (null === $continuationToken || '' === $continuationToken) {
+   277    10x                      return new Success($this->statistics($counted, $types, $relations, $users, true));
    278                         }
    279
+   280     5x                  if (null !== $maxItems && $counted >= $maxItems) {
+   281     2x                      return new Success($this->statistics($counted, $types, $relations, $users, false));
    282                         }
    283
+   284     4x                  if ($tokens->repeated($continuationToken)) {
+   285     1x                      return new Failure(ContinuationTokens::repeatedTokenException($this->language));
    286                         }
    287
+   288     4x                  if ($tokens->tooManyWithoutResults($response->getTuples()->count())) {
+   289     1x                      return new Failure(ContinuationTokens::withoutResultsException($this->language));
    290                         }
    291                     }
+   292     8x          } catch (Throwable $throwable) {
+   293     8x              return new Failure($throwable);
    294                 }
    295             }
    296
    297             /**
    298              * @inheritDoc
    299              *
    300              * @throws ClientThrowable          If validation or serialization errors occur
    301              * @throws InvalidArgumentException If message translation parameters are invalid
    302              * @throws ReflectionException      If exception location capture fails
    303              */
    304             #[Override]
    305             public function listChanges(
    306                 StoreInterface | string $store,
    307                 ?string $type = null,
    308                 ?DateTimeImmutable $startTime = null,
    309                 ?string $continuationToken = null,
    310                 ?int $pageSize = null,
    311             ): FailureInterface | SuccessInterface {
    312                 try {
    313                     // Delegate to repository
+   314    23x              return $this->tupleRepository->listChanges(
+   315    23x                  store: $this->resolveStore($store),
+   316    23x                  type: $type,
+   317    23x                  startTime: $startTime,
+   318    23x                  continuationToken: $continuationToken,
+   319    23x                  pageSize: $pageSize,
+   320    23x              );
    321                 } catch (Throwable $throwable) {
    322                     return new Failure($throwable);
    323                 }
    324             }
    325
    326             /**
    327              * @inheritDoc
    328              *
    329              * @throws ClientThrowable          If validation or serialization errors occur
    330              * @throws InvalidArgumentException If message translation parameters are invalid
    331              * @throws ReflectionException      If exception location capture fails
    332              */
    333             #[Override]
    334             public function read(
    335                 StoreInterface | string $store,
    336                 ?TupleKeyInterface $tupleKey = null,
    337                 ?string $continuationToken = null,
    338                 ?int $pageSize = null,
    339                 ?Consistency $consistency = null,
    340             ): FailureInterface | SuccessInterface {
    341                 try {
    342                     // Create a default tuple key filter if none provided
+   343    28x              if (! $tupleKey instanceof TupleKeyInterface) {
+   344    23x                  $tupleKey = new TupleKey(user: '', relation: '', object: '');
    345                     }
    346
    347                     // Delegate to repository
+   348    28x              return $this->tupleRepository->read(
+   349    28x                  store: $this->resolveStore($store),
+   350    28x                  filter: $tupleKey,
+   351    28x                  continuationToken: $continuationToken,
+   352    28x                  pageSize: $pageSize,
+   353    28x                  consistency: $consistency,
+   354    28x              );
    355                 } catch (Throwable $throwable) {
    356                     return new Failure($throwable);
    357                 }
    358             }
    359
    360             /**
    361              * @inheritDoc
    362              *
    363              * @throws ClientThrowable          If validation or serialization errors occur
    364              * @throws InvalidArgumentException If message translation parameters are invalid
    365              * @throws ReflectionException      If exception location capture fails
    366              */
    367             #[Override]
    368             public function write(
    369                 StoreInterface | string $store,
    370                 string $user,
    371                 string $relation,
    372                 string $object,
    373                 AuthorizationModelInterface | string | null $model = null,
    374                 ?OnDuplicateWrites $onDuplicateWrites = null,
    375             ): FailureInterface | SuccessInterface {
    376                 try {
+   377    13x              $this->assertTupleParts($user, $relation, $object);
    378
+   379    10x              return $this->tupleRepository->write(
+   380    10x                  store: $this->resolveStore($store),
+   381    10x                  model: $this->resolveModel($model),
+   382    10x                  tuples: new TupleKeys([new TupleKey($user, $relation, $object)]),
+   383    10x                  transactional: true,
+   384    10x                  onDuplicateWrites: $onDuplicateWrites,
+   385    10x              );
+   386     5x          } catch (Throwable $throwable) {
+   387     5x              return new Failure($throwable);
    388                 }
    389             }
    390
    391             /**
    392              * @inheritDoc
    393              *
    394              * @throws ClientThrowable          If validation or serialization errors occur
    395              * @throws InvalidArgumentException If message translation parameters are invalid
    396              * @throws ReflectionException      If exception location capture fails
    397              */
    398             #[Override]
    399             public function writeBatch(
    400                 StoreInterface | string $store,
    401                 AuthorizationModelInterface | string | null $model = null,
    402                 ?TupleKeysInterface $writes = null,
    403                 ?TupleKeysInterface $deletes = null,
    404                 bool $transactional = true,
    405                 int $maxParallelRequests = 1,
    406                 int $maxTuplesPerChunk = 100,
    407                 int $maxRetries = 0,
    408                 float $retryDelaySeconds = 1.0,
    409                 bool $stopOnFirstError = false,
    410                 ?OnDuplicateWrites $onDuplicateWrites = null,
    411                 ?OnMissingDeletes $onMissingDeletes = null,
    412             ): FailureInterface | SuccessInterface {
    413                 try {
    414                     // Handle empty operations - check if there are any operations to perform
+   415    91x              $hasWrites = $writes instanceof TupleKeysInterface && 0 < $writes->count();
+   416    91x              $hasDeletes = $deletes instanceof TupleKeysInterface && 0 < $deletes->count();
    417
+   418    91x              if (! $hasWrites && ! $hasDeletes) {
+   419     4x                  return new Success(new WriteTuplesResponse(
+   420     4x                      transactional: $transactional,
+   421     4x                      totalOperations: 0,
+   422     4x                      totalChunks: 0,
+   423     4x                      successfulChunks: 0,
+   424     4x                      failedChunks: 0,
+   425     4x                  ));
    426                     }
    427
    428                     // Use the repository to write the tuples
+   429    87x              return $this->tupleRepository->writeAndDelete(
+   430    87x                  store: $this->resolveStore($store),
+   431    87x                  model: $this->resolveModel($model),
+   432    87x                  writes: $writes,
+   433    87x                  deletes: $deletes,
+   434    87x                  transactional: $transactional,
+   435    87x                  options: [
+   436    87x                      'maxParallelRequests' => $maxParallelRequests,
+   437    87x                      'maxTuplesPerChunk' => $maxTuplesPerChunk,
+   438    87x                      'maxRetries' => $maxRetries,
+   439    87x                      'retryDelaySeconds' => $retryDelaySeconds,
+   440    87x                      'stopOnFirstError' => $stopOnFirstError,
+   441    87x                  ],
+   442    87x                  onDuplicateWrites: $onDuplicateWrites,
+   443    87x                  onMissingDeletes: $onMissingDeletes,
+   444    87x              );
+   445     2x          } catch (Throwable $throwable) {
+   446     2x              return new Failure($throwable);
    447                 }
    448             }
    449
    450             /**
    451              * Reject a tuple whose user, relation or object is empty, before anything is sent.
    452              *
    453              * @param string $user     The user identifier, for example 'user:anne'
    454              * @param string $relation The relation, for example 'reader'
    455              * @param string $object   The object identifier, for example 'document:budget-2024'
    456              *
    457              * @throws ClientThrowable          A ClientError::Validation exception naming the first empty part
    458              * @throws InvalidArgumentException If message translation parameters are invalid
    459              * @throws ReflectionException      If exception location capture fails
    460              */
    461             private function assertTupleParts(string $user, string $relation, string $object): void
    462             {
+   463    51x          $empty = match (true) {
+   464    51x              '' === $user => Messages::REQUEST_USER_EMPTY,
+   465    47x              '' === $relation => Messages::REQUEST_RELATION_EMPTY,
+   466    43x              '' === $object => Messages::REQUEST_OBJECT_EMPTY,
+   467    39x              default => null,
+   468    51x          };
    469
+   470    51x          if (null !== $empty) {
+   471    12x              $message = Translator::trans($empty, [], $this->language);
    472
+   473    12x              throw ClientError::Validation->exception(context: ['message' => $message]);
    474                 }
    475             }
    476
    477             /**
    478              * Turn the model a caller passed into the model object the repository expects.
    479              *
    480              * An AuthorizationModelInterface is returned as it is. A model ID becomes an AuthorizationModel
    481              * carrying only that ID, which is all the repository sends. Null stays null, so the request leaves
    482              * the model out and the server uses the store's latest model. An empty ID, as a string or on a
    483              * model object, is rejected, so the call fails before anything is sent.
    484              *
    485              * @param AuthorizationModelInterface|string|null $model The model or its ID, for example '01HV...', or null
    486              *
    487              * @throws ClientThrowable          A ClientError::Validation exception when the model ID is ''
    488              * @throws InvalidArgumentException If message translation parameters are invalid
    489              * @throws ReflectionException      If exception location capture fails
    490              *
    491              * @return AuthorizationModelInterface|null The model to pass to the repository, or null for the latest model
    492              */
    493             private function resolveModel(AuthorizationModelInterface | string | null $model): ?AuthorizationModelInterface
    494             {
+   495   115x          if (null === $model) {
+   496     6x              return null;
    497                 }
    498
+   499   109x          $id = $model instanceof AuthorizationModelInterface ? $model->getId() : $model;
    500
+   501   109x          if ('' === $id) {
+   502     8x              $message = Translator::trans(Messages::REQUEST_MODEL_ID_EMPTY, [], $this->language);
    503
+   504     8x              throw ClientError::Validation->exception(context: ['message' => $message]);
    505                 }
    506
+   507   101x          return $model instanceof AuthorizationModelInterface
+   508    12x              ? $model
+   509   101x              : new AuthorizationModel($model, SchemaVersion::V1_1, new TypeDefinitions([]), new Conditions([]));
    510             }
    511
    512             /**
    513              * Turn the store a caller passed into the store object the repository expects.
    514              *
    515              * A StoreInterface is returned as it is. A store ID becomes a Store carrying that ID, which is all
    516              * the repository sends.
    517              *
    518              * @param  StoreInterface|string $store The store or its ID, for example '01HV...'
    519              * @return StoreInterface        The store to pass to the repository
    520              */
    521             private function resolveStore(StoreInterface | string $store): StoreInterface
    522             {
+   523   214x          return is_string($store)
+   524   164x              ? new Store($store, $store, new DateTimeImmutable, new DateTimeImmutable)
+   525   214x              : $store;
    526             }
    527
    528             /**
    529              * Build the statistics result, with every map sorted by key as a string.
    530              *
    531              * The keys are array-key rather than string because PHP stores a type named only with digits,
    532              * such as '10', as an int key; sorting as strings keeps the order the same for every name.
    533              *
    534              * @param int                   $total     The number of tuples counted
    535              * @param array<array-key, int> $types     Counts by object type, for example ['document' => 3]
    536              * @param array<array-key, int> $relations Counts by object type and relation, for example ['document#reader' => 2]
    537              * @param array<array-key, int> $users     Counts by user type, for example ['user' => 3]
    538              * @param bool                  $complete  Whether the whole store was counted
    539              * @return array{
    540              *     total_tuples: int,
    541              *     types: array<array-key, int>,
    542              *     relations: array<array-key, int>,
    543              *     users: array<array-key, int>,
    544              *     complete: bool,
    545              * }
    546              */
    547             private function statistics(int $total, array $types, array $relations, array $users, bool $complete): array
    548             {
+   549    19x          ksort($types, SORT_STRING);
+   550    19x          ksort($relations, SORT_STRING);
+   551    19x          ksort($users, SORT_STRING);
    552
+   553    19x          return [
+   554    19x              'total_tuples' => $total,
+   555    19x              'types' => $types,
+   556    19x              'relations' => $relations,
+   557    19x              'users' => $users,
+   558    19x              'complete' => $complete,
+   559    19x          ];
    560             }
    561
    562             /**
    563              * Find the type of an object or user identifier.
    564              *
    565              * The type is the text before the first ':', so 'organization:acme#member' is 'organization' and
    566              * 'user:*' is 'user'. An identifier without a ':' is its own type.
    567              *
    568              * @param  string $identifier The object or user, for example 'document:budget-2024'
    569              * @return string The type, for example 'document'
    570              */
    571             private function typeOf(string $identifier): string
    572             {
+   573    15x          return explode(':', $identifier, 2)[0];
    574             }
    575         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
