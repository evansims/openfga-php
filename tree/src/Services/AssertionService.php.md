[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Services](README.md) / `AssertionService.php`

# `src/Services/AssertionService.php`

**100.0%** of lines covered: 167 of 167.

[View on GitHub](https://github.com/evansims/openfga-php/blob/fab9cf94edd8760e45355f90fc00991942305e7b/src/Services/AssertionService.php) at `fab9cf9`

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
     92                     // Clear all assertions by writing an empty collection
+    93     1x              return $this->assertionRepository->write($authorizationModelId, new Assertions([]));
     94                 } catch (Throwable $throwable) {
     95                     return new Failure($throwable);
     96                 }
     97             }
     98
     99             /**
    100              * @inheritDoc
    101              */
    102             #[Override]
    103             public function executeAssertions(
    104                 string $authorizationModelId,
    105                 ?AssertionsInterface $assertions = null,
    106             ): FailureInterface | SuccessInterface {
    107                 try {
+   108    34x              $authorizationService = $this->authorizationService;
    109
+   110    34x              if (! $authorizationService instanceof AuthorizationServiceInterface) {
+   111     3x                  $message = Translator::trans(Messages::SERVICE_AUTHORIZATION_NOT_AVAILABLE, [], $this->language);
    112
+   113     3x                  throw ClientError::Configuration->exception(context: ['message' => $message]);
    114                     }
    115
+   116    31x              $storeId = $this->storeId;
    117
+   118    31x              if (null === $storeId || '' === $storeId) {
+   119     4x                  $message = Translator::trans(Messages::REQUEST_STORE_ID_EMPTY, [], $this->language);
    120
+   121     4x                  throw ClientError::Validation->exception(context: ['message' => $message]);
    122                     }
    123
+   124    27x              $toRun = $assertions ?? $this->storedAssertions($authorizationModelId);
    125
+   126    26x              if ($toRun instanceof FailureInterface) {
+   127     3x                  return $toRun;
    128                     }
    129
+   130    23x              if (0 === $toRun->count()) {
+   131     4x                  $message = null !== $assertions
+   132     1x                      ? Translator::trans(Messages::ASSERTIONS_EMPTY_COLLECTION, [], $this->language)
+   133     3x                      : Translator::trans(
+   134     3x                          Messages::ASSERTIONS_NONE_STORED,
+   135     3x                          ['model_id' => $authorizationModelId],
+   136     3x                          $this->language,
+   137     3x                      );
    138
+   139     4x                  throw ClientError::Validation->exception(context: ['message' => $message]);
    140                     }
    141
+   142    19x              $pending = [];
+   143    19x              $index = 0;
    144
+   145    19x              foreach ($toRun as $assertion) {
+   146    19x                  $pending['assertion_' . $index] = $assertion;
+   147    19x                  ++$index;
    148                     }
    149
+   150    19x              $results = [];
+   151    19x              $passed = 0;
    152
+   153    19x              foreach (array_chunk($pending, self::BATCH_SIZE, true) as $batch) {
+   154    19x                  $checks = [];
    155
+   156    19x                  foreach ($batch as $correlationId => $assertion) {
+   157    19x                      $checks[] = $this->checkFor($correlationId, $assertion);
    158                         }
    159
+   160    19x                  $result = $authorizationService->batchCheck(
+   161    19x                      $storeId,
+   162    19x                      $authorizationModelId,
+   163    19x                      new BatchCheckItems($checks),
+   164    19x                  );
    165
+   166    19x                  if ($result instanceof FailureInterface) {
+   167     1x                      return $result;
    168                         }
    169
+   170    19x                  $response = $result->val();
    171
+   172    19x                  if (! $response instanceof BatchCheckResponseInterface) {
+   173     1x                      throw $this->unexpectedResponse();
    174                         }
    175
+   176    18x                  foreach ($batch as $correlationId => $assertion) {
+   177    18x                      $outcome = $this->outcomeOf($assertion, $response->getResultForCorrelationId($correlationId));
+   178    18x                      $results[$correlationId] = $outcome;
    179
+   180    18x                      if ($outcome['passed']) {
+   181    12x                          ++$passed;
    182                             }
    183                         }
    184                     }
    185
+   186    17x              $total = count($results);
    187
+   188    17x              return new Success([
+   189    17x                  'total' => $total,
+   190    17x                  'passed' => $passed,
+   191    17x                  'failed' => $total - $passed,
+   192    17x                  'success_rate' => round(100 * $passed / $total, 2),
+   193    17x                  'results' => $results,
+   194    17x              ]);
+   195    13x          } catch (Throwable $throwable) {
+   196    13x              return new Failure($throwable);
    197                 }
    198             }
    199
    200             /**
    201              * @inheritDoc
    202              */
    203             #[Override]
    204             public function getAssertionStatistics(
    205                 StoreInterface | string $store,
    206                 string $authorizationModelId,
    207             ): FailureInterface | SuccessInterface {
    208                 try {
+   209    18x              $storeId = is_string($store) ? $store : $store->getId();
    210
+   211    18x              if (null !== $this->storeId && $this->storeId !== $storeId) {
+   212     1x                  $message = Translator::trans(
+   213     1x                      Messages::MODEL_STORE_MISMATCH,
+   214     1x                      ['expected' => $this->storeId, 'actual' => $storeId],
+   215     1x                      $this->language,
+   216     1x                  );
    217
+   218     1x                  throw ClientError::Validation->exception(context: ['message' => $message]);
    219                     }
    220
+   221    17x              $assertions = $this->storedAssertions($authorizationModelId);
    222
+   223    16x              if ($assertions instanceof FailureInterface) {
+   224     2x                  return $assertions;
    225                     }
    226
+   227    14x              $types = [];
+   228    14x              $relations = [];
    229
+   230    14x              foreach ($assertions as $assertion) {
+   231    13x                  $tupleKey = $assertion->getTupleKey();
+   232    13x                  $type = explode(':', $tupleKey->getObject(), 2)[0];
+   233    13x                  $types[] = $type;
+   234    13x                  $relations[] = $type . '#' . $tupleKey->getRelation();
    235                     }
    236
+   237    14x              $relations = $this->sortedDistinct($relations);
+   238    14x              $coverage = null;
+   239    14x              $modelRepository = $this->modelRepository;
    240
+   241    14x              if ($modelRepository instanceof ModelRepositoryInterface) {
+   242    11x                  $modelResult = $modelRepository->get($authorizationModelId);
    243
+   244    11x                  if ($modelResult instanceof FailureInterface) {
+   245     1x                      return $modelResult;
    246                         }
    247
+   248    10x                  $modelResponse = $modelResult->val();
    249
+   250    10x                  if (! $modelResponse instanceof GetAuthorizationModelResponseInterface) {
+   251     1x                      throw $this->unexpectedResponse();
    252                         }
    253
+   254     9x                  $model = $modelResponse->getModel();
    255
+   256     9x                  if (! $model instanceof AuthorizationModelInterface) {
+   257     1x                      throw $this->unexpectedResponse();
    258                         }
    259
+   260     8x                  $defined = $this->relationsDefinedBy($model);
+   261     8x                  $coverage = [] === $defined
+   262     1x                      ? 0.0
+   263     7x                      : round(100 * count(array_intersect($relations, $defined)) / count($defined), 2);
    264                     }
    265
+   266    11x              return new Success([
+   267    11x                  'total_assertions' => $assertions->count(),
+   268    11x                  'store_id' => $storeId,
+   269    11x                  'model_id' => $authorizationModelId,
+   270    11x                  'last_updated' => null,
+   271    11x                  'coverage_metrics' => [
+   272    11x                      'types_covered' => $this->sortedDistinct($types),
+   273    11x                      'relations_covered' => $relations,
+   274    11x                      'coverage_percentage' => $coverage,
+   275    11x                  ],
+   276    11x              ]);
+   277     4x          } catch (Throwable $throwable) {
+   278     4x              return new Failure($throwable);
    279                 }
    280             }
    281
    282             /**
    283              * @inheritDoc
    284              */
    285             #[Override]
    286             public function readAssertions(
    287                 string $authorizationModelId,
    288             ): FailureInterface | SuccessInterface {
    289                 try {
    290                     // Delegate to repository for actual retrieval
+   291     7x              return $this->assertionRepository->read($authorizationModelId);
    292                 } catch (Throwable $throwable) {
    293                     return new Failure($throwable);
    294                 }
    295             }
    296
    297             /**
    298              * @inheritDoc
    299              */
    300             #[Override]
    301             public function validateAssertions(
    302                 AssertionsInterface $assertions,
    303                 string $authorizationModelId,
    304             ): Failure | Success | SuccessInterface {
    305                 try {
    306                     // Basic validation
+   307     9x              if (0 === $assertions->count()) {
+   308     3x                  throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::ASSERTIONS_EMPTY_COLLECTION, [], $this->language), ]);
    309                     }
    310
    311                     // Validate each assertion
+   312     6x              foreach ($assertions as $assertion) {
    313                         // Check that assertion has required components
+   314     6x                  $tupleKey = $assertion->getTupleKey();
    315
+   316     6x                  if ('' === $tupleKey->getUser() || '' === $tupleKey->getRelation() || '' === $tupleKey->getObject()) {
+   317     1x                      throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::ASSERTIONS_INVALID_TUPLE_KEY, [], $this->language), ]);
    318                         }
    319
    320                         // Additional validation could be added here:
    321                         // - Check that types/relations exist in the authorization model
    322                         // - Validate user/object format
    323                         // - Check expectation is boolean
    324                     }
    325
+   326     5x              return new Success(true);
+   327     4x          } catch (Throwable $throwable) {
+   328     4x              return new Failure($throwable);
    329                 }
    330             }
    331
    332             /**
    333              * @inheritDoc
    334              */
    335             #[Override]
    336             public function writeAssertions(
    337                 string $authorizationModelId,
    338                 AssertionsInterface $assertions,
    339             ): FailureInterface | SuccessInterface {
    340                 try {
    341                     // Validate assertions first
+   342     6x              $validationResult = $this->validateAssertions($assertions, $authorizationModelId);
    343
+   344     6x              if ($validationResult instanceof FailureInterface) {
+   345     2x                  return $validationResult;
    346                     }
    347
    348                     // Delegate to repository for actual write
+   349     4x              return $this->assertionRepository->write($authorizationModelId, $assertions);
    350                 } catch (Throwable $throwable) {
    351                     return new Failure($throwable);
    352                 }
    353             }
    354
    355             /**
    356              * Turn an assertion into the batch check item that asks the server about it.
    357              *
    358              * The item checks the assertion's user, relation and object with its contextual tuples, and with its
    359              * context as an object; an assertion without context sends none.
    360              *
    361              * @param string             $correlationId The ID that ties the server's answer to the assertion, for example
    362              *                                          'assertion_0'
    363              * @param AssertionInterface $assertion     The assertion to check
    364              *
    365              * @throws ClientThrowable          If the tuple key or the correlation ID is invalid
    366              * @throws InvalidArgumentException If message translation parameters are invalid
    367              * @throws ReflectionException      If exception location capture fails
    368              *
    369              * @return BatchCheckItem The item to send in the batch check
    370              */
    371             private function checkFor(string $correlationId, AssertionInterface $assertion): BatchCheckItem
    372             {
+   373    19x          $tupleKey = $assertion->getTupleKey();
+   374    19x          $context = $assertion->getContext();
    375
+   376    19x          return new BatchCheckItem(
+   377    19x              tupleKey: new TupleKey($tupleKey->getUser(), $tupleKey->getRelation(), $tupleKey->getObject()),
+   378    19x              correlationId: $correlationId,
+   379    19x              contextualTuples: $assertion->getContextualTuples(),
+   380    19x              context: null === $context ? null : (object) $context,
+   381    19x          );
    382             }
    383
    384             /**
    385              * Describe an error the server reported for one assertion.
    386              *
    387              * Assertion runners print the description, so its control characters are escaped and it is cut to 8 KiB.
    388              *
    389              * @param CheckErrorInterface $error The error the server returned, for example
    390              *                                   new CheckError(inputError: 'validation_error')
    391              *
    392              * @throws JsonException If the error cannot be encoded as JSON
    393              *
    394              * @return string The error's message when it is a non-empty string, otherwise the error as a JSON
    395              *                object, either at most 8 KiB
    396              */
    397             private function describeError(CheckErrorInterface $error): string
    398             {
+   399     6x          $message = $error->getMessage();
    400
+   401     6x          if (null !== $message && '' !== $message) {
+   402     3x              return ErrorText::cut($message);
    403                 }
    404
+   405     3x          return ErrorText::cut(json_encode($error, JSON_THROW_ON_ERROR | JSON_FORCE_OBJECT));
    406             }
    407
    408             /**
    409              * Compare what the server answered for an assertion with what the assertion expects.
    410              *
    411              * An assertion with an error never passes. The error is the server's own, or a note that the
    412              * server returned nothing for the assertion when there is no result or the result holds neither
    413              * an answer nor an error.
    414              *
    415              * @param AssertionInterface                   $assertion The assertion that was checked
    416              * @param BatchCheckSingleResultInterface|null $result    The server's answer for it, if any
    417              *
    418              * @throws InvalidArgumentException If message translation parameters are invalid
    419              * @throws JsonException            If the server's error cannot be encoded as JSON
    420              *
    421              * @return array{
    422              *     assertion: AssertionInterface,
    423              *     expected: bool,
    424              *     actual: bool|null,
    425              *     passed: bool,
    426              *     error: string|null,
    427              * }
    428              */
    429             private function outcomeOf(AssertionInterface $assertion, ?BatchCheckSingleResultInterface $result): array
    430             {
+   431    18x          $expected = $assertion->getExpectation();
+   432    18x          $actual = $result?->getAllowed();
+   433    18x          $serverError = $result?->getError();
+   434    18x          $error = null;
    435
+   436    18x          if (null !== $serverError) {
+   437     6x              $error = $this->describeError($serverError);
+   438    13x          } elseif (null === $actual) {
+   439     1x              $error = Translator::trans(Messages::ASSERTIONS_RESULT_MISSING, [], $this->language);
    440                 }
    441
+   442    18x          return [
+   443    18x              'assertion' => $assertion,
+   444    18x              'expected' => $expected,
+   445    18x              'actual' => $actual,
+   446    18x              'passed' => null === $error && $actual === $expected,
+   447    18x              'error' => $error,
+   448    18x          ];
    449             }
    450
    451             /**
    452              * List every relation an authorization model defines, as `<type>#<relation>`.
    453              *
    454              * A type without relations, such as `user` in most models, contributes nothing.
    455              *
    456              * @param  AuthorizationModelInterface $model The model to read, for example one with `document` defining
    457              *                                            `owner` and `viewer`
    458              * @return list<string>                The model's relations, for example ['document#owner', 'document#viewer']
    459              */
    460             private function relationsDefinedBy(AuthorizationModelInterface $model): array
    461             {
+   462     8x          $defined = [];
    463
+   464     8x          foreach ($model->getTypeDefinitions() as $typeDefinition) {
+   465     8x              $relations = $typeDefinition->getRelations();
    466
+   467     8x              if (null === $relations) {
+   468     4x                  continue;
    469                     }
    470
+   471     7x              foreach (array_keys($relations->toArray()) as $relation) {
+   472     7x                  $defined[] = $typeDefinition->getType() . '#' . $relation;
    473                     }
    474                 }
    475
+   476     8x          return $defined;
    477             }
    478
    479             /**
    480              * Remove repeated values and sort what is left as strings.
    481              *
    482              * @param  list<string> $values The values to sort, for example ['folder', 'document', 'folder']
    483              * @return list<string> Each value once, sorted, for example ['document', 'folder']
    484              */
    485             private function sortedDistinct(array $values): array
    486             {
+   487    14x          $distinct = array_unique($values);
+   488    14x          sort($distinct, SORT_STRING);
    489
+   490    14x          return $distinct;
    491             }
    492
    493             /**
    494              * Read the assertions stored for an authorization model.
    495              *
    496              * A read whose response holds no collection counts as a model with no assertions.
    497              *
    498              * @param string $authorizationModelId The authorization model whose assertions to read, for example
    499              *                                     '01HVMMBCMGZNT3SED4Z17ECXCA'
    500              *
    501              * @throws ClientThrowable          If the repository answers with anything but a ReadAssertionsResponseInterface
    502              * @throws InvalidArgumentException If message translation parameters are invalid
    503              * @throws ReflectionException      If exception location capture fails
    504              *
    505              * @return AssertionsInterface|FailureInterface The stored assertions, or the failed read as it is
    506              */
    507             private function storedAssertions(string $authorizationModelId): AssertionsInterface | FailureInterface
    508             {
+   509    28x          $result = $this->assertionRepository->read($authorizationModelId);
    510
+   511    28x          if ($result instanceof FailureInterface) {
+   512     5x              return $result;
    513                 }
    514
+   515    23x          $response = $result->val();
    516
+   517    23x          if (! $response instanceof ReadAssertionsResponseInterface) {
+   518     2x              throw $this->unexpectedResponse();
    519                 }
    520
+   521    21x          return $response->getAssertions() ?? new Assertions([]);
    522             }
    523
    524             /**
    525              * Build the error for a value that is not the response the service expected.
    526              *
    527              * @throws InvalidArgumentException If message translation parameters are invalid
    528              * @throws ReflectionException      If exception location capture fails
    529              *
    530              * @return ClientThrowable A ClientError::Serialization exception with the RESPONSE_UNEXPECTED_TYPE message
    531              */
    532             private function unexpectedResponse(): ClientThrowable
    533             {
+   534     5x          $message = Translator::trans(Messages::RESPONSE_UNEXPECTED_TYPE, [], $this->language);
    535
+   536     5x          return ClientError::Serialization->exception(context: ['message' => $message]);
    537             }
    538         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
