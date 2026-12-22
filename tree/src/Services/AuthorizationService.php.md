[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Services](README.md) / `AuthorizationService.php`

# `src/Services/AuthorizationService.php`

**100.0%** of lines covered: 97 of 97.

[View on GitHub](https://github.com/evansims/openfga-php/blob/15127cddcf7bde5100df88922aa482040319b7bf/src/Services/AuthorizationService.php) at `15127cd`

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
      7         use OpenFGA\Exceptions\ClientError;
      8         use OpenFGA\Messages;
      9         use OpenFGA\Models\{AuthorizationModelInterface, StoreInterface, TupleKeyInterface};
     10         use OpenFGA\Models\Collections\{BatchCheckItemsInterface, TupleKeysInterface, UserTypeFiltersInterface};
     11         use OpenFGA\Models\Enums\Consistency;
     12         use OpenFGA\Requests\{BatchCheckRequest, CheckRequest, ExpandRequest, ListObjectsRequest, ListUsersRequest, StreamedListObjectsRequest};
     13         use OpenFGA\Responses\{BatchCheckResponse, CheckResponse, ExpandResponse, ListObjectsResponse, ListUsersResponse, StreamedListObjectsResponse};
     14         use OpenFGA\Results\{Failure, FailureInterface, Success, SuccessInterface};
     15         use OpenFGA\Schemas\SchemaValidator;
     16         use OpenFGA\Translation\Translator;
     17         use Override;
     18         use Psr\Http\Message\RequestInterface as HttpRequestInterface;
     19         use Throwable;
     20
     21         /**
     22          * Service implementation for authorization operations.
     23          *
     24          * This service handles all authorization-related queries including permission checks,
     25          * relationship expansions, and object/user listing. It delegates HTTP communication
     26          * to the HttpServiceInterface and uses the Result pattern for consistent error handling.
     27          *
     28          * The service supports various consistency levels and contextual tuple evaluation
     29          * for dynamic authorization scenarios. All operations are performed against a specific
     30          * store and authorization model.
     31          *
     32          * @see AuthorizationServiceInterface For the complete API specification
     33          * @see https://openfga.dev/docs/api#/Relationship%20Queries Authorization query operations
     34          */
     35         final readonly class AuthorizationService implements AuthorizationServiceInterface
     36         {
     37             /**
     38              * Schema validator for response validation.
     39              */
     40             private SchemaValidator $validator;
     41
     42             /**
     43              * Create a new authorization service instance.
     44              *
     45              * @param HttpServiceInterface $httpService The HTTP service for making API requests
     46              */
     47             public function __construct(
     48                 private HttpServiceInterface $httpService,
     49             ) {
+    50   107x          $this->validator = new SchemaValidator;
     51             }
     52
     53             /**
     54              * @inheritDoc
     55              *
     56              * @throws Throwable If the request fails
     57              */
     58             #[Override]
     59             public function batchCheck(
     60                 StoreInterface | string $store,
     61                 AuthorizationModelInterface | string | null $model,
     62                 BatchCheckItemsInterface $checks,
     63                 ?Consistency $consistency = null,
     64             ): FailureInterface | SuccessInterface {
     65                 try {
+    66    18x              $request = new BatchCheckRequest(
+    67    18x                  store: $this->getStoreId($store),
+    68    18x                  model: $this->getModelId($model),
+    69    18x                  checks: $checks,
+    70    18x                  consistency: $consistency,
+    71    18x              );
     72
+    73    16x              $response = $this->httpService->send($request);
+    74    10x              $lastRequest = $this->httpService->getLastRequest();
     75
+    76    10x              if (! $lastRequest instanceof HttpRequestInterface) {
     77                         throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::NO_LAST_REQUEST_FOUND), ]);
     78                     }
     79
+    80    10x              return new Success(BatchCheckResponse::fromResponse($response, $lastRequest, $this->getValidator()));
+    81    10x          } catch (Throwable $throwable) {
+    82    10x              return new Failure($throwable);
     83                 }
     84             }
     85
     86             /**
     87              * @inheritDoc
     88              *
     89              * @throws Throwable If the request fails
     90              */
     91             #[Override]
     92             public function check(
     93                 StoreInterface | string $store,
     94                 AuthorizationModelInterface | string | null $model,
     95                 TupleKeyInterface $tupleKey,
     96                 ?bool $trace = null,
     97                 ?object $context = null,
     98                 ?TupleKeysInterface $contextualTuples = null,
     99                 ?Consistency $consistency = null,
    100             ): FailureInterface | SuccessInterface {
    101                 try {
+   102    27x              $request = new CheckRequest(
+   103    27x                  store: $this->getStoreId($store),
+   104    27x                  model: $this->getModelId($model),
+   105    27x                  tupleKey: $tupleKey,
+   106    27x                  trace: $trace,
+   107    27x                  context: $context,
+   108    27x                  contextualTuples: $contextualTuples,
+   109    27x                  consistency: $consistency,
+   110    27x              );
    111
+   112    26x              $response = $this->httpService->send($request);
+   113    10x              $lastRequest = $this->httpService->getLastRequest();
    114
+   115    10x              if (! $lastRequest instanceof HttpRequestInterface) {
+   116     1x                  throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::NO_LAST_REQUEST_FOUND), ]);
    117                     }
    118
+   119     9x              return new Success(CheckResponse::fromResponse($response, $lastRequest, $this->getValidator()));
+   120    22x          } catch (Throwable $throwable) {
+   121    22x              return new Failure($throwable);
    122                 }
    123             }
    124
    125             /**
    126              * @inheritDoc
    127              *
    128              * @throws Throwable If the request fails
    129              */
    130             #[Override]
    131             public function expand(
    132                 StoreInterface | string $store,
    133                 TupleKeyInterface $tupleKey,
    134                 AuthorizationModelInterface | string | null $model = null,
    135                 ?TupleKeysInterface $contextualTuples = null,
    136                 ?Consistency $consistency = null,
    137             ): FailureInterface | SuccessInterface {
    138                 try {
+   139     7x              $request = new ExpandRequest(
+   140     7x                  tupleKey: $tupleKey,
+   141     7x                  contextualTuples: $contextualTuples,
+   142     7x                  store: $this->getStoreId($store),
+   143     7x                  model: $this->getModelId($model),
+   144     7x                  consistency: $consistency,
+   145     7x              );
    146
+   147     7x              $response = $this->httpService->send($request);
+   148     4x              $lastRequest = $this->httpService->getLastRequest();
    149
+   150     4x              if (! $lastRequest instanceof HttpRequestInterface) {
    151                         throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::NO_LAST_REQUEST_FOUND), ]);
    152                     }
    153
+   154     4x              return new Success(ExpandResponse::fromResponse($response, $lastRequest, $this->getValidator()));
+   155     5x          } catch (Throwable $throwable) {
+   156     5x              return new Failure($throwable);
    157                 }
    158             }
    159
    160             /**
    161              * @inheritDoc
    162              *
    163              * @throws Throwable If the request fails
    164              */
    165             #[Override]
    166             public function listObjects(
    167                 StoreInterface | string $store,
    168                 AuthorizationModelInterface | string | null $model,
    169                 string $type,
    170                 string $relation,
    171                 string $user,
    172                 ?object $context = null,
    173                 ?TupleKeysInterface $contextualTuples = null,
    174                 ?Consistency $consistency = null,
    175             ): FailureInterface | SuccessInterface {
    176                 try {
+   177     8x              $request = new ListObjectsRequest(
+   178     8x                  type: $type,
+   179     8x                  relation: $relation,
+   180     8x                  user: $user,
+   181     8x                  context: $context,
+   182     8x                  contextualTuples: $contextualTuples,
+   183     8x                  store: $this->getStoreId($store),
+   184     8x                  model: $this->getModelId($model),
+   185     8x                  consistency: $consistency,
+   186     8x              );
    187
+   188     7x              $response = $this->httpService->send($request);
+   189     3x              $lastRequest = $this->httpService->getLastRequest();
    190
+   191     3x              if (! $lastRequest instanceof HttpRequestInterface) {
    192                         throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::NO_LAST_REQUEST_FOUND), ]);
    193                     }
    194
+   195     3x              return new Success(ListObjectsResponse::fromResponse($response, $lastRequest, $this->getValidator()));
+   196     7x          } catch (Throwable $throwable) {
+   197     7x              return new Failure($throwable);
    198                 }
    199             }
    200
    201             /**
    202              * @inheritDoc
    203              *
    204              * @throws Throwable If the request fails
    205              */
    206             #[Override]
    207             public function listUsers(
    208                 StoreInterface | string $store,
    209                 AuthorizationModelInterface | string | null $model,
    210                 string $object,
    211                 string $relation,
    212                 UserTypeFiltersInterface $userFilters,
    213                 ?object $context = null,
    214                 ?TupleKeysInterface $contextualTuples = null,
    215                 ?Consistency $consistency = null,
    216             ): FailureInterface | SuccessInterface {
    217                 try {
+   218     9x              $request = new ListUsersRequest(
+   219     9x                  object: $object,
+   220     9x                  relation: $relation,
+   221     9x                  userFilters: $userFilters,
+   222     9x                  context: $context,
+   223     9x                  contextualTuples: $contextualTuples,
+   224     9x                  store: $this->getStoreId($store),
+   225     9x                  model: $this->getModelId($model),
+   226     9x                  consistency: $consistency,
+   227     9x              );
    228
+   229     8x              $response = $this->httpService->send($request);
+   230     4x              $lastRequest = $this->httpService->getLastRequest();
    231
+   232     4x              if (! $lastRequest instanceof HttpRequestInterface) {
    233                         throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::NO_LAST_REQUEST_FOUND), ]);
    234                     }
    235
+   236     4x              return new Success(ListUsersResponse::fromResponse($response, $lastRequest, $this->getValidator()));
+   237     8x          } catch (Throwable $throwable) {
+   238     8x              return new Failure($throwable);
    239                 }
    240             }
    241
    242             /**
    243              * @inheritDoc
    244              *
    245              * @throws Throwable If the request fails
    246              */
    247             #[Override]
    248             public function streamedListObjects(
    249                 StoreInterface | string $store,
    250                 AuthorizationModelInterface | string | null $model,
    251                 string $type,
    252                 string $relation,
    253                 string $user,
    254                 ?object $context = null,
    255                 ?TupleKeysInterface $contextualTuples = null,
    256                 ?Consistency $consistency = null,
    257             ): FailureInterface | SuccessInterface {
    258                 try {
+   259    19x              $request = new StreamedListObjectsRequest(
+   260    19x                  type: $type,
+   261    19x                  relation: $relation,
+   262    19x                  user: $user,
+   263    19x                  context: $context,
+   264    19x                  contextualTuples: $contextualTuples,
+   265    19x                  store: $this->getStoreId($store),
+   266    19x                  model: $this->getModelId($model),
+   267    19x                  consistency: $consistency,
+   268    19x              );
    269
+   270    18x              $response = $this->httpService->send($request);
+   271    13x              $lastRequest = $this->httpService->getLastRequest();
    272
+   273    13x              if (! $lastRequest instanceof HttpRequestInterface) {
    274                         throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::NO_LAST_REQUEST_FOUND), ]);
    275                     }
    276
+   277    13x              return new Success(StreamedListObjectsResponse::fromResponse($response, $lastRequest, $this->getValidator()));
+   278    12x          } catch (Throwable $throwable) {
+   279    12x              return new Failure($throwable);
    280                 }
    281             }
    282
    283             /**
    284              * Get the authorization model ID from a given authorization model.
    285              *
    286              * If an instance of AuthorizationModelInterface is provided, the ID will be
    287              * retrieved from the object using the getId() method. Otherwise, the value
    288              * will be used as the authorization model ID. Null stays null, so the request
    289              * omits the model and the server uses the store's latest one.
    290              *
    291              * @param  AuthorizationModelInterface|string|null $model The authorization model to get the ID from
    292              * @return string|null                             The authorization model ID, or null for the store's latest model
    293              */
    294             private function getModelId(AuthorizationModelInterface | string | null $model): ?string
    295             {
+   296    87x          if ($model instanceof AuthorizationModelInterface) {
+   297     6x              return $model->getId();
    298                 }
    299
+   300    86x          return $model;
    301             }
    302
    303             /**
    304              * Get the store ID from the given store.
    305              *
    306              * If the given store is an instance of StoreInterface, the ID will be retrieved
    307              * from the object using the getId() method. Otherwise, the given value will be
    308              * used as the store ID.
    309              *
    310              * @param  StoreInterface|string $store The store to get the ID from
    311              * @return string                The store ID
    312              */
    313             private function getStoreId(StoreInterface | string $store): string
    314             {
+   315    87x          if ($store instanceof StoreInterface) {
+   316     2x              return $store->getId();
    317                 }
    318
+   319    85x          return $store;
    320             }
    321
    322             /**
    323              * Get the schema validator instance.
    324              *
    325              * @return SchemaValidator The validator instance
    326              */
    327             private function getValidator(): SchemaValidator
    328             {
+   329    42x          return $this->validator;
    330             }
    331         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
