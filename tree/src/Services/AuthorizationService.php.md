[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Services](README.md) / `AuthorizationService.php`

# `src/Services/AuthorizationService.php`

**100.0%** of lines covered: 97 of 97.

[View on GitHub](https://github.com/evansims/openfga-php/blob/471fa586f6f3ec67442b803b95db5960ee285ec2/src/Services/AuthorizationService.php) at `471fa58`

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
+    50    70x          $this->validator = new SchemaValidator;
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
+    66    15x              $request = new BatchCheckRequest(
+    67    15x                  store: $this->getStoreId($store),
+    68    15x                  model: $this->getModelId($model),
+    69    15x                  checks: $checks,
+    70    15x                  consistency: $consistency,
+    71    15x              );
     72
+    73    13x              $response = $this->httpService->send($request);
+    74     7x              $lastRequest = $this->httpService->getLastRequest();
     75
+    76     7x              if (! $lastRequest instanceof HttpRequestInterface) {
     77                         throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::NO_LAST_REQUEST_FOUND), ]);
     78                     }
     79
+    80     7x              return new Success(BatchCheckResponse::fromResponse($response, $lastRequest, $this->getValidator()));
+    81     8x          } catch (Throwable $throwable) {
+    82     8x              return new Failure($throwable);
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
+   102    11x              $request = new CheckRequest(
+   103    11x                  store: $this->getStoreId($store),
+   104    11x                  model: $this->getModelId($model),
+   105    11x                  tupleKey: $tupleKey,
+   106    11x                  trace: $trace,
+   107    11x                  context: $context,
+   108    11x                  contextualTuples: $contextualTuples,
+   109    11x                  consistency: $consistency,
+   110    11x              );
    111
+   112    10x              $response = $this->httpService->send($request);
+   113     4x              $lastRequest = $this->httpService->getLastRequest();
    114
+   115     4x              if (! $lastRequest instanceof HttpRequestInterface) {
+   116     1x                  throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::NO_LAST_REQUEST_FOUND), ]);
    117                     }
    118
+   119     3x              return new Success(CheckResponse::fromResponse($response, $lastRequest, $this->getValidator()));
+   120     9x          } catch (Throwable $throwable) {
+   121     9x              return new Failure($throwable);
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
+   139     5x              $request = new ExpandRequest(
+   140     5x                  tupleKey: $tupleKey,
+   141     5x                  contextualTuples: $contextualTuples,
+   142     5x                  store: $this->getStoreId($store),
+   143     5x                  model: $this->getModelId($model),
+   144     5x                  consistency: $consistency,
+   145     5x              );
    146
+   147     5x              $response = $this->httpService->send($request);
+   148     2x              $lastRequest = $this->httpService->getLastRequest();
    149
+   150     2x              if (! $lastRequest instanceof HttpRequestInterface) {
    151                         throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::NO_LAST_REQUEST_FOUND), ]);
    152                     }
    153
+   154     2x              return new Success(ExpandResponse::fromResponse($response, $lastRequest, $this->getValidator()));
+   155     3x          } catch (Throwable $throwable) {
+   156     3x              return new Failure($throwable);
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
+   177     6x              $request = new ListObjectsRequest(
+   178     6x                  type: $type,
+   179     6x                  relation: $relation,
+   180     6x                  user: $user,
+   181     6x                  context: $context,
+   182     6x                  contextualTuples: $contextualTuples,
+   183     6x                  store: $this->getStoreId($store),
+   184     6x                  model: $this->getModelId($model),
+   185     6x                  consistency: $consistency,
+   186     6x              );
    187
+   188     5x              $response = $this->httpService->send($request);
+   189     1x              $lastRequest = $this->httpService->getLastRequest();
    190
+   191     1x              if (! $lastRequest instanceof HttpRequestInterface) {
    192                         throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::NO_LAST_REQUEST_FOUND), ]);
    193                     }
    194
+   195     1x              return new Success(ListObjectsResponse::fromResponse($response, $lastRequest, $this->getValidator()));
+   196     5x          } catch (Throwable $throwable) {
+   197     5x              return new Failure($throwable);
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
+   218     7x              $request = new ListUsersRequest(
+   219     7x                  object: $object,
+   220     7x                  relation: $relation,
+   221     7x                  userFilters: $userFilters,
+   222     7x                  context: $context,
+   223     7x                  contextualTuples: $contextualTuples,
+   224     7x                  store: $this->getStoreId($store),
+   225     7x                  model: $this->getModelId($model),
+   226     7x                  consistency: $consistency,
+   227     7x              );
    228
+   229     6x              $response = $this->httpService->send($request);
+   230     2x              $lastRequest = $this->httpService->getLastRequest();
    231
+   232     2x              if (! $lastRequest instanceof HttpRequestInterface) {
    233                         throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::NO_LAST_REQUEST_FOUND), ]);
    234                     }
    235
+   236     2x              return new Success(ListUsersResponse::fromResponse($response, $lastRequest, $this->getValidator()));
+   237     6x          } catch (Throwable $throwable) {
+   238     6x              return new Failure($throwable);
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
+   259    12x              $request = new StreamedListObjectsRequest(
+   260    12x                  type: $type,
+   261    12x                  relation: $relation,
+   262    12x                  user: $user,
+   263    12x                  context: $context,
+   264    12x                  contextualTuples: $contextualTuples,
+   265    12x                  store: $this->getStoreId($store),
+   266    12x                  model: $this->getModelId($model),
+   267    12x                  consistency: $consistency,
+   268    12x              );
    269
+   270    11x              $response = $this->httpService->send($request);
+   271     6x              $lastRequest = $this->httpService->getLastRequest();
    272
+   273     6x              if (! $lastRequest instanceof HttpRequestInterface) {
    274                         throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::NO_LAST_REQUEST_FOUND), ]);
    275                     }
    276
+   277     6x              return new Success(StreamedListObjectsResponse::fromResponse($response, $lastRequest, $this->getValidator()));
+   278    10x          } catch (Throwable $throwable) {
+   279    10x              return new Failure($throwable);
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
+   296    56x          if ($model instanceof AuthorizationModelInterface) {
+   297     6x              return $model->getId();
    298                 }
    299
+   300    55x          return $model;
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
+   315    56x          if ($store instanceof StoreInterface) {
+   316     2x              return $store->getId();
    317                 }
    318
+   319    54x          return $store;
    320             }
    321
    322             /**
    323              * Get the schema validator instance.
    324              *
    325              * @return SchemaValidator The validator instance
    326              */
    327             private function getValidator(): SchemaValidator
    328             {
+   329    21x          return $this->validator;
    330             }
    331         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
