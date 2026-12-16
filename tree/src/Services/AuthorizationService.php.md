[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Services](README.md) / `AuthorizationService.php`

# `src/Services/AuthorizationService.php`

**100.0%** of lines covered: 96 of 96.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Services/AuthorizationService.php) at `47f6198`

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
+    50    59x          $this->validator = new SchemaValidator;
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
     61                 AuthorizationModelInterface | string $model,
     62                 BatchCheckItemsInterface $checks,
     63             ): FailureInterface | SuccessInterface {
     64                 try {
+    65    12x              $request = new BatchCheckRequest(
+    66    12x                  store: $this->getStoreId($store),
+    67    12x                  model: $this->getModelId($model),
+    68    12x                  checks: $checks,
+    69    12x              );
     70
+    71    11x              $response = $this->httpService->send($request);
+    72     6x              $lastRequest = $this->httpService->getLastRequest();
     73
+    74     6x              if (! $lastRequest instanceof HttpRequestInterface) {
     75                         throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::NO_LAST_REQUEST_FOUND), ]);
     76                     }
     77
+    78     6x              return new Success(BatchCheckResponse::fromResponse($response, $lastRequest, $this->getValidator()));
+    79     6x          } catch (Throwable $throwable) {
+    80     6x              return new Failure($throwable);
     81                 }
     82             }
     83
     84             /**
     85              * @inheritDoc
     86              *
     87              * @throws Throwable If the request fails
     88              */
     89             #[Override]
     90             public function check(
     91                 StoreInterface | string $store,
     92                 AuthorizationModelInterface | string $model,
     93                 TupleKeyInterface $tupleKey,
     94                 ?bool $trace = null,
     95                 ?object $context = null,
     96                 ?TupleKeysInterface $contextualTuples = null,
     97                 ?Consistency $consistency = null,
     98             ): FailureInterface | SuccessInterface {
     99                 try {
+   100     9x              $request = new CheckRequest(
+   101     9x                  store: $this->getStoreId($store),
+   102     9x                  model: $this->getModelId($model),
+   103     9x                  tupleKey: $tupleKey,
+   104     9x                  trace: $trace,
+   105     9x                  context: $context,
+   106     9x                  contextualTuples: $contextualTuples,
+   107     9x                  consistency: $consistency,
+   108     9x              );
    109
+   110     9x              $response = $this->httpService->send($request);
+   111     4x              $lastRequest = $this->httpService->getLastRequest();
    112
+   113     4x              if (! $lastRequest instanceof HttpRequestInterface) {
+   114     1x                  throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::NO_LAST_REQUEST_FOUND), ]);
    115                     }
    116
+   117     3x              return new Success(CheckResponse::fromResponse($response, $lastRequest, $this->getValidator()));
+   118     7x          } catch (Throwable $throwable) {
+   119     7x              return new Failure($throwable);
    120                 }
    121             }
    122
    123             /**
    124              * @inheritDoc
    125              *
    126              * @throws Throwable If the request fails
    127              */
    128             #[Override]
    129             public function expand(
    130                 StoreInterface | string $store,
    131                 TupleKeyInterface $tupleKey,
    132                 AuthorizationModelInterface | string | null $model = null,
    133                 ?TupleKeysInterface $contextualTuples = null,
    134                 ?Consistency $consistency = null,
    135             ): FailureInterface | SuccessInterface {
    136                 try {
+   137     5x              $request = new ExpandRequest(
+   138     5x                  tupleKey: $tupleKey,
+   139     5x                  contextualTuples: $contextualTuples,
+   140     5x                  store: $this->getStoreId($store),
+   141     5x                  model: (null !== $model) ? $this->getModelId($model) : null,
+   142     5x                  consistency: $consistency,
+   143     5x              );
    144
+   145     5x              $response = $this->httpService->send($request);
+   146     2x              $lastRequest = $this->httpService->getLastRequest();
    147
+   148     2x              if (! $lastRequest instanceof HttpRequestInterface) {
    149                         throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::NO_LAST_REQUEST_FOUND), ]);
    150                     }
    151
+   152     2x              return new Success(ExpandResponse::fromResponse($response, $lastRequest, $this->getValidator()));
+   153     3x          } catch (Throwable $throwable) {
+   154     3x              return new Failure($throwable);
    155                 }
    156             }
    157
    158             /**
    159              * @inheritDoc
    160              *
    161              * @throws Throwable If the request fails
    162              */
    163             #[Override]
    164             public function listObjects(
    165                 StoreInterface | string $store,
    166                 AuthorizationModelInterface | string $model,
    167                 string $type,
    168                 string $relation,
    169                 string $user,
    170                 ?object $context = null,
    171                 ?TupleKeysInterface $contextualTuples = null,
    172                 ?Consistency $consistency = null,
    173             ): FailureInterface | SuccessInterface {
    174                 try {
+   175     4x              $request = new ListObjectsRequest(
+   176     4x                  type: $type,
+   177     4x                  relation: $relation,
+   178     4x                  user: $user,
+   179     4x                  context: $context,
+   180     4x                  contextualTuples: $contextualTuples,
+   181     4x                  store: $this->getStoreId($store),
+   182     4x                  model: $this->getModelId($model),
+   183     4x                  consistency: $consistency,
+   184     4x              );
    185
+   186     4x              $response = $this->httpService->send($request);
+   187     1x              $lastRequest = $this->httpService->getLastRequest();
    188
+   189     1x              if (! $lastRequest instanceof HttpRequestInterface) {
    190                         throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::NO_LAST_REQUEST_FOUND), ]);
    191                     }
    192
+   193     1x              return new Success(ListObjectsResponse::fromResponse($response, $lastRequest, $this->getValidator()));
+   194     3x          } catch (Throwable $throwable) {
+   195     3x              return new Failure($throwable);
    196                 }
    197             }
    198
    199             /**
    200              * @inheritDoc
    201              *
    202              * @throws Throwable If the request fails
    203              */
    204             #[Override]
    205             public function listUsers(
    206                 StoreInterface | string $store,
    207                 AuthorizationModelInterface | string $model,
    208                 string $object,
    209                 string $relation,
    210                 UserTypeFiltersInterface $userFilters,
    211                 ?object $context = null,
    212                 ?TupleKeysInterface $contextualTuples = null,
    213                 ?Consistency $consistency = null,
    214             ): FailureInterface | SuccessInterface {
    215                 try {
+   216     5x              $request = new ListUsersRequest(
+   217     5x                  object: $object,
+   218     5x                  relation: $relation,
+   219     5x                  userFilters: $userFilters,
+   220     5x                  context: $context,
+   221     5x                  contextualTuples: $contextualTuples,
+   222     5x                  store: $this->getStoreId($store),
+   223     5x                  model: $this->getModelId($model),
+   224     5x                  consistency: $consistency,
+   225     5x              );
    226
+   227     5x              $response = $this->httpService->send($request);
+   228     2x              $lastRequest = $this->httpService->getLastRequest();
    229
+   230     2x              if (! $lastRequest instanceof HttpRequestInterface) {
    231                         throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::NO_LAST_REQUEST_FOUND), ]);
    232                     }
    233
+   234     2x              return new Success(ListUsersResponse::fromResponse($response, $lastRequest, $this->getValidator()));
+   235     4x          } catch (Throwable $throwable) {
+   236     4x              return new Failure($throwable);
    237                 }
    238             }
    239
    240             /**
    241              * @inheritDoc
    242              *
    243              * @throws Throwable If the request fails
    244              */
    245             #[Override]
    246             public function streamedListObjects(
    247                 StoreInterface | string $store,
    248                 AuthorizationModelInterface | string $model,
    249                 string $type,
    250                 string $relation,
    251                 string $user,
    252                 ?object $context = null,
    253                 ?TupleKeysInterface $contextualTuples = null,
    254                 ?Consistency $consistency = null,
    255             ): FailureInterface | SuccessInterface {
    256                 try {
+   257    10x              $request = new StreamedListObjectsRequest(
+   258    10x                  type: $type,
+   259    10x                  relation: $relation,
+   260    10x                  user: $user,
+   261    10x                  context: $context,
+   262    10x                  contextualTuples: $contextualTuples,
+   263    10x                  store: $this->getStoreId($store),
+   264    10x                  model: $this->getModelId($model),
+   265    10x                  consistency: $consistency,
+   266    10x              );
    267
+   268    10x              $response = $this->httpService->send($request);
+   269     6x              $lastRequest = $this->httpService->getLastRequest();
    270
+   271     6x              if (! $lastRequest instanceof HttpRequestInterface) {
    272                         throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::NO_LAST_REQUEST_FOUND), ]);
    273                     }
    274
+   275     6x              return new Success(StreamedListObjectsResponse::fromResponse($response, $lastRequest, $this->getValidator()));
+   276     8x          } catch (Throwable $throwable) {
+   277     8x              return new Failure($throwable);
    278                 }
    279             }
    280
    281             /**
    282              * Get the authorization model ID from a given authorization model.
    283              *
    284              * If an instance of AuthorizationModelInterface is provided, the ID will be
    285              * retrieved from the object using the getId() method. Otherwise, the value
    286              * will be used as the authorization model ID.
    287              *
    288              * @param  AuthorizationModelInterface|string $model The authorization model to get the ID from
    289              * @return string                             The authorization model ID
    290              */
    291             private function getModelId(AuthorizationModelInterface | string $model): string
    292             {
+   293    42x          if ($model instanceof AuthorizationModelInterface) {
+   294     1x              return $model->getId();
    295                 }
    296
+   297    41x          return $model;
    298             }
    299
    300             /**
    301              * Get the store ID from the given store.
    302              *
    303              * If the given store is an instance of StoreInterface, the ID will be retrieved
    304              * from the object using the getId() method. Otherwise, the given value will be
    305              * used as the store ID.
    306              *
    307              * @param  StoreInterface|string $store The store to get the ID from
    308              * @return string                The store ID
    309              */
    310             private function getStoreId(StoreInterface | string $store): string
    311             {
+   312    45x          if ($store instanceof StoreInterface) {
+   313     2x              return $store->getId();
    314                 }
    315
+   316    43x          return $store;
    317             }
    318
    319             /**
    320              * Get the schema validator instance.
    321              *
    322              * @return SchemaValidator The validator instance
    323              */
    324             private function getValidator(): SchemaValidator
    325             {
+   326    20x          return $this->validator;
    327             }
    328         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
