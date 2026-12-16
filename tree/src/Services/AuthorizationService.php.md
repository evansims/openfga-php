[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Services](README.md) / `AuthorizationService.php`

# `src/Services/AuthorizationService.php`

**100.0%** of lines covered: 97 of 97.

[View on GitHub](https://github.com/evansims/openfga-php/blob/a1facae8b7c2b4e4a88c76ad9fb6703f5464a8f7/src/Services/AuthorizationService.php) at `a1facae`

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
+    50    79x          $this->validator = new SchemaValidator;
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
+    66    16x              $request = new BatchCheckRequest(
+    67    16x                  store: $this->getStoreId($store),
+    68    16x                  model: $this->getModelId($model),
+    69    16x                  checks: $checks,
+    70    16x                  consistency: $consistency,
+    71    16x              );
     72
+    73    14x              $response = $this->httpService->send($request);
+    74     8x              $lastRequest = $this->httpService->getLastRequest();
     75
+    76     8x              if (! $lastRequest instanceof HttpRequestInterface) {
     77                         throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::NO_LAST_REQUEST_FOUND), ]);
     78                     }
     79
+    80     8x              return new Success(BatchCheckResponse::fromResponse($response, $lastRequest, $this->getValidator()));
+    81     9x          } catch (Throwable $throwable) {
+    82     9x              return new Failure($throwable);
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
+   102    13x              $request = new CheckRequest(
+   103    13x                  store: $this->getStoreId($store),
+   104    13x                  model: $this->getModelId($model),
+   105    13x                  tupleKey: $tupleKey,
+   106    13x                  trace: $trace,
+   107    13x                  context: $context,
+   108    13x                  contextualTuples: $contextualTuples,
+   109    13x                  consistency: $consistency,
+   110    13x              );
    111
+   112    12x              $response = $this->httpService->send($request);
+   113     6x              $lastRequest = $this->httpService->getLastRequest();
    114
+   115     6x              if (! $lastRequest instanceof HttpRequestInterface) {
+   116     1x                  throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::NO_LAST_REQUEST_FOUND), ]);
    117                     }
    118
+   119     5x              return new Success(CheckResponse::fromResponse($response, $lastRequest, $this->getValidator()));
+   120    11x          } catch (Throwable $throwable) {
+   121    11x              return new Failure($throwable);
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
+   139     6x              $request = new ExpandRequest(
+   140     6x                  tupleKey: $tupleKey,
+   141     6x                  contextualTuples: $contextualTuples,
+   142     6x                  store: $this->getStoreId($store),
+   143     6x                  model: $this->getModelId($model),
+   144     6x                  consistency: $consistency,
+   145     6x              );
    146
+   147     6x              $response = $this->httpService->send($request);
+   148     3x              $lastRequest = $this->httpService->getLastRequest();
    149
+   150     3x              if (! $lastRequest instanceof HttpRequestInterface) {
    151                         throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::NO_LAST_REQUEST_FOUND), ]);
    152                     }
    153
+   154     3x              return new Success(ExpandResponse::fromResponse($response, $lastRequest, $this->getValidator()));
+   155     4x          } catch (Throwable $throwable) {
+   156     4x              return new Failure($throwable);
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
+   177     7x              $request = new ListObjectsRequest(
+   178     7x                  type: $type,
+   179     7x                  relation: $relation,
+   180     7x                  user: $user,
+   181     7x                  context: $context,
+   182     7x                  contextualTuples: $contextualTuples,
+   183     7x                  store: $this->getStoreId($store),
+   184     7x                  model: $this->getModelId($model),
+   185     7x                  consistency: $consistency,
+   186     7x              );
    187
+   188     6x              $response = $this->httpService->send($request);
+   189     2x              $lastRequest = $this->httpService->getLastRequest();
    190
+   191     2x              if (! $lastRequest instanceof HttpRequestInterface) {
    192                         throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::NO_LAST_REQUEST_FOUND), ]);
    193                     }
    194
+   195     2x              return new Success(ListObjectsResponse::fromResponse($response, $lastRequest, $this->getValidator()));
+   196     6x          } catch (Throwable $throwable) {
+   197     6x              return new Failure($throwable);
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
+   218     8x              $request = new ListUsersRequest(
+   219     8x                  object: $object,
+   220     8x                  relation: $relation,
+   221     8x                  userFilters: $userFilters,
+   222     8x                  context: $context,
+   223     8x                  contextualTuples: $contextualTuples,
+   224     8x                  store: $this->getStoreId($store),
+   225     8x                  model: $this->getModelId($model),
+   226     8x                  consistency: $consistency,
+   227     8x              );
    228
+   229     7x              $response = $this->httpService->send($request);
+   230     3x              $lastRequest = $this->httpService->getLastRequest();
    231
+   232     3x              if (! $lastRequest instanceof HttpRequestInterface) {
    233                         throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::NO_LAST_REQUEST_FOUND), ]);
    234                     }
    235
+   236     3x              return new Success(ListUsersResponse::fromResponse($response, $lastRequest, $this->getValidator()));
+   237     7x          } catch (Throwable $throwable) {
+   238     7x              return new Failure($throwable);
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
+   259    13x              $request = new StreamedListObjectsRequest(
+   260    13x                  type: $type,
+   261    13x                  relation: $relation,
+   262    13x                  user: $user,
+   263    13x                  context: $context,
+   264    13x                  contextualTuples: $contextualTuples,
+   265    13x                  store: $this->getStoreId($store),
+   266    13x                  model: $this->getModelId($model),
+   267    13x                  consistency: $consistency,
+   268    13x              );
    269
+   270    12x              $response = $this->httpService->send($request);
+   271     7x              $lastRequest = $this->httpService->getLastRequest();
    272
+   273     7x              if (! $lastRequest instanceof HttpRequestInterface) {
    274                         throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::NO_LAST_REQUEST_FOUND), ]);
    275                     }
    276
+   277     7x              return new Success(StreamedListObjectsResponse::fromResponse($response, $lastRequest, $this->getValidator()));
+   278    11x          } catch (Throwable $throwable) {
+   279    11x              return new Failure($throwable);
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
+   296    63x          if ($model instanceof AuthorizationModelInterface) {
+   297     6x              return $model->getId();
    298                 }
    299
+   300    62x          return $model;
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
+   315    63x          if ($store instanceof StoreInterface) {
+   316     2x              return $store->getId();
    317                 }
    318
+   319    61x          return $store;
    320             }
    321
    322             /**
    323              * Get the schema validator instance.
    324              *
    325              * @return SchemaValidator The validator instance
    326              */
    327             private function getValidator(): SchemaValidator
    328             {
+   329    28x          return $this->validator;
    330             }
    331         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
