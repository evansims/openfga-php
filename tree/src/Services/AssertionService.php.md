[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Services](README.md) / `AssertionService.php`

# `src/Services/AssertionService.php`

**100.0%** of lines covered: 167 of 167.

[View on GitHub](https://github.com/evansims/openfga-php/blob/8352251b8c127e6a5a3ce16f39105a971ec8e7e1/src/Services/AssertionService.php) at `8352251`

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
      7         use const JSON_FORCE_OBJECT;
      8         use const JSON_THROW_ON_ERROR;
      9         use const SORT_STRING;
     10
     11         use InvalidArgumentException;
     12         use JsonException;
     13         use OpenFGA\Exceptions\{ClientError, ClientThrowable, ErrorText};
     14         use OpenFGA\{Language, Messages};
     15         use OpenFGA\Models\{
     16             AssertionInterface,
     17             AuthorizationModelInterface,
     18             BatchCheckItem,
     19             BatchCheckSingleResultInterface,
     20             CheckErrorInterface,
     21             StoreInterface,
     22             TupleKey,
     23         };
     24         use OpenFGA\Models\Collections\{Assertions, AssertionsInterface, BatchCheckItems};
     25         use OpenFGA\Repositories\{AssertionRepositoryInterface, ModelRepositoryInterface};
     26         use OpenFGA\Responses\{
     27             BatchCheckResponseInterface,
     28             GetAuthorizationModelResponseInterface,
     29             ReadAssertionsResponseInterface,
     30         };
     31         use OpenFGA\Results\{Failure, FailureInterface, Success, SuccessInterface};
     32         use OpenFGA\Translation\Translator;
     33         use Override;
     34         use ReflectionException;
     35         use Throwable;
     36
     37         use function array_chunk;
     38         use function array_intersect;
     39         use function array_keys;
     40         use function array_unique;
     41         use function count;
     42         use function explode;
     43         use function is_string;
     44         use function json_encode;
     45         use function round;
     46         use function sort;
     47
     48         /**
     49          * Service implementation for managing OpenFGA authorization model assertions.
     50          *
     51          * Provides business-focused operations for working with assertions,
     52          * which are test cases that validate the behavior of authorization models.
     53          * This service abstracts the underlying repository implementation and adds
     54          * value through validation, convenience methods, and enhanced error handling.
     55          *
     56          * @see AssertionServiceInterface Service interface
     57          * @see AssertionRepositoryInterface Underlying repository
     58          */
     59         final readonly class AssertionService implements AssertionServiceInterface
     60         {
     61             private const int BATCH_SIZE = 50;
     62
     63             /**
     64              * Create a new assertion service instance.
     65              *
     66              * @param AssertionRepositoryInterface       $assertionRepository  Repository for assertion data access
     67              * @param Language                           $language             Language for error messages
     68              * @param AuthorizationServiceInterface|null $authorizationService Service that runs the checks executeAssertions()
     69              *                                                                 sends; without it executeAssertions() fails
     70              * @param string|null                        $storeId              The store the assertions are checked against,
     71              *                                                                 for example '01HV...'
     72              * @param ModelRepositoryInterface|null      $modelRepository      Repository getAssertionStatistics() reads the
     73              *                                                                 model from; without it coverage is not computed
     74              */
     75             public function __construct(
     76                 private AssertionRepositoryInterface $assertionRepository,
     77                 private Language $language = Language::English,
     78                 private ?AuthorizationServiceInterface $authorizationService = null,
     79                 private ?string $storeId = null,
     80                 private ?ModelRepositoryInterface $modelRepository = null,
     81             ) {
+    82    71x      }
     83
     84             /**
     85              * @inheritDoc
     86              */
     87             #[Override]
     88             public function clearAssertions(
     89                 string $authorizationModelId,
     90             ): FailureInterface | SuccessInterface {
     91                 try {
+    92     1x              return $this->assertionRepository->write($authorizationModelId, new Assertions([]));
     93                 } catch (Throwable $throwable) {
     94                     return new Failure($throwable);
     95                 }
     96             }
     97
     98             /**
     99              * @inheritDoc
    100              */
    101             #[Override]
    102             public function executeAssertions(
    103                 string $authorizationModelId,
    104                 ?AssertionsInterface $assertions = null,
    105             ): FailureInterface | SuccessInterface {
    106                 try {
+   107    34x              $authorizationService = $this->authorizationService;
    108
+   109    34x              if (! $authorizationService instanceof AuthorizationServiceInterface) {
+   110     3x                  $message = Translator::trans(Messages::SERVICE_AUTHORIZATION_NOT_AVAILABLE, [], $this->language);
    111
+   112     3x                  throw ClientError::Configuration->exception(context: ['message' => $message]);
    113                     }
    114
+   115    31x              $storeId = $this->storeId;
    116
+   117    31x              if (null === $storeId || '' === $storeId) {
+   118     4x                  $message = Translator::trans(Messages::REQUEST_STORE_ID_EMPTY, [], $this->language);
    119
+   120     4x                  throw ClientError::Validation->exception(context: ['message' => $message]);
    121                     }
    122
+   123    27x              $toRun = $assertions ?? $this->storedAssertions($authorizationModelId);
    124
+   125    26x              if ($toRun instanceof FailureInterface) {
+   126     3x                  return $toRun;
    127                     }
    128
+   129    23x              if (0 === $toRun->count()) {
+   130     4x                  $message = null !== $assertions
+   131     1x                      ? Translator::trans(Messages::ASSERTIONS_EMPTY_COLLECTION, [], $this->language)
+   132     3x                      : Translator::trans(
+   133     3x                          Messages::ASSERTIONS_NONE_STORED,
+   134     3x                          ['model_id' => $authorizationModelId],
+   135     3x                          $this->language,
+   136     3x                      );
    137
+   138     4x                  throw ClientError::Validation->exception(context: ['message' => $message]);
    139                     }
    140
+   141    19x              $pending = [];
+   142    19x              $index = 0;
    143
+   144    19x              foreach ($toRun as $assertion) {
+   145    19x                  $pending['assertion_' . $index] = $assertion;
+   146    19x                  ++$index;
    147                     }
    148
+   149    19x              $results = [];
+   150    19x              $passed = 0;
    151
+   152    19x              foreach (array_chunk($pending, self::BATCH_SIZE, true) as $batch) {
+   153    19x                  $checks = [];
    154
+   155    19x                  foreach ($batch as $correlationId => $assertion) {
+   156    19x                      $checks[] = $this->checkFor($correlationId, $assertion);
    157                         }
    158
+   159    19x                  $result = $authorizationService->batchCheck(
+   160    19x                      $storeId,
+   161    19x                      $authorizationModelId,
+   162    19x                      new BatchCheckItems($checks),
+   163    19x                  );
    164
+   165    19x                  if ($result instanceof FailureInterface) {
+   166     1x                      return $result;
    167                         }
    168
+   169    19x                  $response = $result->val();
    170
+   171    19x                  if (! $response instanceof BatchCheckResponseInterface) {
+   172     1x                      throw $this->unexpectedResponse();
    173                         }
    174
+   175    18x                  foreach ($batch as $correlationId => $assertion) {
+   176    18x                      $outcome = $this->outcomeOf($assertion, $response->getResultForCorrelationId($correlationId));
+   177    18x                      $results[$correlationId] = $outcome;
    178
+   179    18x                      if ($outcome['passed']) {
+   180    12x                          ++$passed;
    181                             }
    182                         }
    183                     }
    184
+   185    17x              $total = count($results);
    186
+   187    17x              return new Success([
+   188    17x                  'total' => $total,
+   189    17x                  'passed' => $passed,
+   190    17x                  'failed' => $total - $passed,
+   191    17x                  'success_rate' => round(100 * $passed / $total, 2),
+   192    17x                  'results' => $results,
+   193    17x              ]);
+   194    13x          } catch (Throwable $throwable) {
+   195    13x              return new Failure($throwable);
    196                 }
    197             }
    198
    199             /**
    200              * @inheritDoc
    201              */
    202             #[Override]
    203             public function getAssertionStatistics(
    204                 StoreInterface | string $store,
    205                 string $authorizationModelId,
    206             ): FailureInterface | SuccessInterface {
    207                 try {
+   208    18x              $storeId = is_string($store) ? $store : $store->getId();
    209
+   210    18x              if (null !== $this->storeId && $this->storeId !== $storeId) {
+   211     1x                  $message = Translator::trans(
+   212     1x                      Messages::MODEL_STORE_MISMATCH,
+   213     1x                      ['expected' => $this->storeId, 'actual' => $storeId],
+   214     1x                      $this->language,
+   215     1x                  );
    216
+   217     1x                  throw ClientError::Validation->exception(context: ['message' => $message]);
    218                     }
    219
+   220    17x              $assertions = $this->storedAssertions($authorizationModelId);
    221
+   222    16x              if ($assertions instanceof FailureInterface) {
+   223     2x                  return $assertions;
    224                     }
    225
+   226    14x              $types = [];
+   227    14x              $relations = [];
    228
+   229    14x              foreach ($assertions as $assertion) {
+   230    13x                  $tupleKey = $assertion->getTupleKey();
+   231    13x                  $type = explode(':', $tupleKey->getObject(), 2)[0];
+   232    13x                  $types[] = $type;
+   233    13x                  $relations[] = $type . '#' . $tupleKey->getRelation();
    234                     }
    235
+   236    14x              $relations = $this->sortedDistinct($relations);
+   237    14x              $coverage = null;
+   238    14x              $modelRepository = $this->modelRepository;
    239
+   240    14x              if ($modelRepository instanceof ModelRepositoryInterface) {
+   241    11x                  $modelResult = $modelRepository->get($authorizationModelId);
    242
+   243    11x                  if ($modelResult instanceof FailureInterface) {
+   244     1x                      return $modelResult;
    245                         }
    246
+   247    10x                  $modelResponse = $modelResult->val();
    248
+   249    10x                  if (! $modelResponse instanceof GetAuthorizationModelResponseInterface) {
+   250     1x                      throw $this->unexpectedResponse();
    251                         }
    252
+   253     9x                  $model = $modelResponse->getModel();
    254
+   255     9x                  if (! $model instanceof AuthorizationModelInterface) {
+   256     1x                      throw $this->unexpectedResponse();
    257                         }
    258
+   259     8x                  $defined = $this->relationsDefinedBy($model);
+   260     8x                  $coverage = [] === $defined
+   261     1x                      ? 0.0
+   262     7x                      : round(100 * count(array_intersect($relations, $defined)) / count($defined), 2);
    263                     }
    264
+   265    11x              return new Success([
+   266    11x                  'total_assertions' => $assertions->count(),
+   267    11x                  'store_id' => $storeId,
+   268    11x                  'model_id' => $authorizationModelId,
+   269    11x                  'last_updated' => null,
+   270    11x                  'coverage_metrics' => [
+   271    11x                      'types_covered' => $this->sortedDistinct($types),
+   272    11x                      'relations_covered' => $relations,
+   273    11x                      'coverage_percentage' => $coverage,
+   274    11x                  ],
+   275    11x              ]);
+   276     4x          } catch (Throwable $throwable) {
+   277     4x              return new Failure($throwable);
    278                 }
    279             }
    280
    281             /**
    282              * @inheritDoc
    283              */
    284             #[Override]
    285             public function readAssertions(
    286                 string $authorizationModelId,
    287             ): FailureInterface | SuccessInterface {
    288                 try {
+   289     7x              return $this->assertionRepository->read($authorizationModelId);
    290                 } catch (Throwable $throwable) {
    291                     return new Failure($throwable);
    292                 }
    293             }
    294
    295             /**
    296              * @inheritDoc
    297              */
    298             #[Override]
    299             public function validateAssertions(
    300                 AssertionsInterface $assertions,
    301                 string $authorizationModelId,
    302             ): Failure | Success | SuccessInterface {
    303                 try {
+   304     9x              if (0 === $assertions->count()) {
+   305     3x                  throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::ASSERTIONS_EMPTY_COLLECTION, [], $this->language), ]);
    306                     }
    307
+   308     6x              foreach ($assertions as $assertion) {
+   309     6x                  $tupleKey = $assertion->getTupleKey();
    310
+   311     6x                  if ('' === $tupleKey->getUser() || '' === $tupleKey->getRelation() || '' === $tupleKey->getObject()) {
+   312     1x                      throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::ASSERTIONS_INVALID_TUPLE_KEY, [], $this->language), ]);
    313                         }
    314                     }
    315
+   316     5x              return new Success(true);
+   317     4x          } catch (Throwable $throwable) {
+   318     4x              return new Failure($throwable);
    319                 }
    320             }
    321
    322             /**
    323              * @inheritDoc
    324              */
    325             #[Override]
    326             public function writeAssertions(
    327                 string $authorizationModelId,
    328                 AssertionsInterface $assertions,
    329             ): FailureInterface | SuccessInterface {
    330                 try {
+   331     6x              $validationResult = $this->validateAssertions($assertions, $authorizationModelId);
    332
+   333     6x              if ($validationResult instanceof FailureInterface) {
+   334     2x                  return $validationResult;
    335                     }
    336
+   337     4x              return $this->assertionRepository->write($authorizationModelId, $assertions);
    338                 } catch (Throwable $throwable) {
    339                     return new Failure($throwable);
    340                 }
    341             }
    342
    343             /**
    344              * Turn an assertion into the batch check item that asks the server about it.
    345              *
    346              * The item checks the assertion's user, relation and object with its contextual tuples, and with its
    347              * context as an object; an assertion without context sends none.
    348              *
    349              * @param string             $correlationId The ID that ties the server's answer to the assertion, for example
    350              *                                          'assertion_0'
    351              * @param AssertionInterface $assertion     The assertion to check
    352              *
    353              * @throws ClientThrowable          If the tuple key or the correlation ID is invalid
    354              * @throws InvalidArgumentException If message translation parameters are invalid
    355              * @throws ReflectionException      If exception location capture fails
    356              *
    357              * @return BatchCheckItem The item to send in the batch check
    358              */
    359             private function checkFor(string $correlationId, AssertionInterface $assertion): BatchCheckItem
    360             {
+   361    19x          $tupleKey = $assertion->getTupleKey();
+   362    19x          $context = $assertion->getContext();
    363
+   364    19x          return new BatchCheckItem(
+   365    19x              tupleKey: new TupleKey($tupleKey->getUser(), $tupleKey->getRelation(), $tupleKey->getObject()),
+   366    19x              correlationId: $correlationId,
+   367    19x              contextualTuples: $assertion->getContextualTuples(),
+   368    19x              context: null === $context ? null : (object) $context,
+   369    19x          );
    370             }
    371
    372             /**
    373              * Describe an error the server reported for one assertion.
    374              *
    375              * Assertion runners print the description, so its control characters are escaped and it is cut to 8 KiB.
    376              *
    377              * @param CheckErrorInterface $error The error the server returned, for example
    378              *                                   new CheckError(inputError: 'validation_error')
    379              *
    380              * @throws JsonException If the error cannot be encoded as JSON
    381              *
    382              * @return string The error's message when it is a non-empty string, otherwise the error as a JSON
    383              *                object, either at most 8 KiB
    384              */
    385             private function describeError(CheckErrorInterface $error): string
    386             {
+   387     6x          $message = $error->getMessage();
    388
+   389     6x          if (null !== $message && '' !== $message) {
+   390     3x              return ErrorText::cut($message);
    391                 }
    392
+   393     3x          return ErrorText::cut(json_encode($error, JSON_THROW_ON_ERROR | JSON_FORCE_OBJECT));
    394             }
    395
    396             /**
    397              * Compare what the server answered for an assertion with what the assertion expects.
    398              *
    399              * An assertion with an error never passes. The error is the server's own, or a note that the
    400              * server returned nothing for the assertion when there is no result or the result holds neither
    401              * an answer nor an error.
    402              *
    403              * @param AssertionInterface                   $assertion The assertion that was checked
    404              * @param BatchCheckSingleResultInterface|null $result    The server's answer for it, if any
    405              *
    406              * @throws InvalidArgumentException If message translation parameters are invalid
    407              * @throws JsonException            If the server's error cannot be encoded as JSON
    408              *
    409              * @return array{
    410              *     assertion: AssertionInterface,
    411              *     expected: bool,
    412              *     actual: bool|null,
    413              *     passed: bool,
    414              *     error: string|null,
    415              * }
    416              */
    417             private function outcomeOf(AssertionInterface $assertion, ?BatchCheckSingleResultInterface $result): array
    418             {
+   419    18x          $expected = $assertion->getExpectation();
+   420    18x          $actual = $result?->getAllowed();
+   421    18x          $serverError = $result?->getError();
+   422    18x          $error = null;
    423
+   424    18x          if (null !== $serverError) {
+   425     6x              $error = $this->describeError($serverError);
+   426    13x          } elseif (null === $actual) {
+   427     1x              $error = Translator::trans(Messages::ASSERTIONS_RESULT_MISSING, [], $this->language);
    428                 }
    429
+   430    18x          return [
+   431    18x              'assertion' => $assertion,
+   432    18x              'expected' => $expected,
+   433    18x              'actual' => $actual,
+   434    18x              'passed' => null === $error && $actual === $expected,
+   435    18x              'error' => $error,
+   436    18x          ];
    437             }
    438
    439             /**
    440              * List every relation an authorization model defines, as `<type>#<relation>`.
    441              *
    442              * A type without relations, such as `user` in most models, contributes nothing.
    443              *
    444              * @param  AuthorizationModelInterface $model The model to read, for example one with `document` defining
    445              *                                            `owner` and `viewer`
    446              * @return list<string>                The model's relations, for example ['document#owner', 'document#viewer']
    447              */
    448             private function relationsDefinedBy(AuthorizationModelInterface $model): array
    449             {
+   450     8x          $defined = [];
    451
+   452     8x          foreach ($model->getTypeDefinitions() as $typeDefinition) {
+   453     8x              $relations = $typeDefinition->getRelations();
    454
+   455     8x              if (null === $relations) {
+   456     4x                  continue;
    457                     }
    458
+   459     7x              foreach (array_keys($relations->toArray()) as $relation) {
+   460     7x                  $defined[] = $typeDefinition->getType() . '#' . $relation;
    461                     }
    462                 }
    463
+   464     8x          return $defined;
    465             }
    466
    467             /**
    468              * Remove repeated values and sort what is left as strings.
    469              *
    470              * @param  list<string> $values The values to sort, for example ['folder', 'document', 'folder']
    471              * @return list<string> Each value once, sorted, for example ['document', 'folder']
    472              */
    473             private function sortedDistinct(array $values): array
    474             {
+   475    14x          $distinct = array_unique($values);
+   476    14x          sort($distinct, SORT_STRING);
    477
+   478    14x          return $distinct;
    479             }
    480
    481             /**
    482              * Read the assertions stored for an authorization model.
    483              *
    484              * A read whose response holds no collection counts as a model with no assertions.
    485              *
    486              * @param string $authorizationModelId The authorization model whose assertions to read, for example
    487              *                                     '01HVMMBCMGZNT3SED4Z17ECXCA'
    488              *
    489              * @throws ClientThrowable          If the repository answers with anything but a ReadAssertionsResponseInterface
    490              * @throws InvalidArgumentException If message translation parameters are invalid
    491              * @throws ReflectionException      If exception location capture fails
    492              *
    493              * @return AssertionsInterface|FailureInterface The stored assertions, or the failed read as it is
    494              */
    495             private function storedAssertions(string $authorizationModelId): AssertionsInterface | FailureInterface
    496             {
+   497    28x          $result = $this->assertionRepository->read($authorizationModelId);
    498
+   499    28x          if ($result instanceof FailureInterface) {
+   500     5x              return $result;
    501                 }
    502
+   503    23x          $response = $result->val();
    504
+   505    23x          if (! $response instanceof ReadAssertionsResponseInterface) {
+   506     2x              throw $this->unexpectedResponse();
    507                 }
    508
+   509    21x          return $response->getAssertions() ?? new Assertions([]);
    510             }
    511
    512             /**
    513              * Build the error for a value that is not the response the service expected.
    514              *
    515              * @throws InvalidArgumentException If message translation parameters are invalid
    516              * @throws ReflectionException      If exception location capture fails
    517              *
    518              * @return ClientThrowable A ClientError::Serialization exception with the RESPONSE_UNEXPECTED_TYPE message
    519              */
    520             private function unexpectedResponse(): ClientThrowable
    521             {
+   522     5x          $message = Translator::trans(Messages::RESPONSE_UNEXPECTED_TYPE, [], $this->language);
    523
+   524     5x          return ClientError::Serialization->exception(context: ['message' => $message]);
    525             }
    526         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
