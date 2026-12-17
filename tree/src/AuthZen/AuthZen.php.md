[evansims/openfga-php](../../../README.md) / [src](../README.md) / [AuthZen](README.md) / `AuthZen.php`

# `src/AuthZen/AuthZen.php`

**100.0%** of lines covered: 80 of 80.

[View on GitHub](https://github.com/evansims/openfga-php/blob/6b05b0c9bc98adc36c0397a55ae741ee5c1a706e/src/AuthZen/AuthZen.php) at `6b05b0c`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-17 | added | 100.0% | [#162 feat: add an experimental AuthZEN client](https://github.com/evansims/openfga-php/pull/162) |

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\AuthZen;
      6
      7         use Closure;
      8         use OpenFGA\AuthZen\Models\{ActionInterface, ResourceFilterInterface, ResourceInterface, SubjectFilterInterface, SubjectInterface};
      9         use OpenFGA\AuthZen\Models\Collections\EvaluationItemsInterface;
     10         use OpenFGA\AuthZen\Models\Enums\EvaluationsSemantic;
     11         use OpenFGA\AuthZen\Requests\{ActionSearchRequest, ConfigurationRequest, EvaluationRequest, EvaluationsRequest, ResourceSearchRequest, SubjectSearchRequest};
     12         use OpenFGA\AuthZen\Responses\{ActionSearchResponse, ConfigurationResponse, EvaluationResponse, EvaluationsResponse, ResourceSearchResponse, SubjectSearchResponse};
     13         use OpenFGA\Exceptions\ClientError;
     14         use OpenFGA\Messages;
     15         use OpenFGA\Models\{AuthorizationModelInterface, StoreInterface};
     16         use OpenFGA\Requests\RequestInterface;
     17         use OpenFGA\Responses\ResponseInterface;
     18         use OpenFGA\Results\{Failure, FailureInterface, Success, SuccessInterface};
     19         use OpenFGA\Schemas\SchemaValidatorInterface;
     20         use OpenFGA\Services\HttpServiceInterface;
     21         use OpenFGA\Translation\Translator;
     22         use Override;
     23         use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface as HttpResponseInterface};
     24         use Throwable;
     25
     26         /**
     27          * The client's AuthZEN calls, sent through the client's own HTTP service and schema validator.
     28          *
     29          * Get it from `$client->authZen()`. Each call runs inside the client's call wrapper, so it uses the client's
     30          * language and leaves its request in `$client->getLastRequest()`, as every other client call does. The HTTP
     31          * service and schema validator are fetched from the client inside each call, so a failure to build them comes
     32          * back as that call's Failure.
     33          *
     34          * @experimental Experimental in OpenFGA; may change in a minor release.
     35          *
     36          * @see AuthZenInterface
     37          * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
     38          */
     39         final readonly class AuthZen implements AuthZenInterface
     40         {
     41             /**
     42              * @param Closure(): HttpServiceInterface                                                               $getHttpService     The client's HTTP service getter, called inside each call
     43              * @param Closure(): SchemaValidatorInterface                                                           $getSchemaValidator The client's schema validator getter, called inside each call
     44              * @param Closure(callable(): (FailureInterface|SuccessInterface)): (FailureInterface|SuccessInterface) $runCall            The client's call wrapper, which runs each call in the client's language
     45              *
     46              * @internal Built by `Client::authZen()`
     47              *
     48              * @experimental Experimental in OpenFGA; may change in a minor release.
     49              */
     50             public function __construct(
     51                 private Closure $getHttpService,
     52                 private Closure $getSchemaValidator,
     53                 private Closure $runCall,
     54             ) {
+    55    73x      }
     56
     57             /**
     58              * @inheritDoc
     59              *
     60              * @throws Throwable If the client's call wrapper throws
     61              *
     62              * @experimental Experimental in OpenFGA; may change in a minor release.
     63              */
     64             #[Override]
     65             public function configuration(StoreInterface | string $store): FailureInterface | SuccessInterface
     66             {
+    67     7x          return $this->call(
+    68     7x              static fn (): ConfigurationRequest => new ConfigurationRequest(store: self::storeId($store)),
+    69     7x              ConfigurationResponse::fromResponse(...),
+    70     7x          );
     71             }
     72
     73             /**
     74              * @inheritDoc
     75              *
     76              * @throws Throwable If the client's call wrapper throws
     77              *
     78              * @experimental Experimental in OpenFGA; may change in a minor release.
     79              */
     80             #[Override]
     81             public function evaluate(
     82                 StoreInterface | string $store,
     83                 SubjectInterface $subject,
     84                 ActionInterface $action,
     85                 ResourceInterface $resource,
     86                 ?object $context = null,
     87                 AuthorizationModelInterface | string | null $model = null,
     88             ): FailureInterface | SuccessInterface {
+    89    10x          return $this->call(
+    90    10x              static fn (): EvaluationRequest => new EvaluationRequest(
+    91    10x                  store: self::storeId($store),
+    92    10x                  subject: $subject,
+    93    10x                  action: $action,
+    94    10x                  resource: $resource,
+    95    10x                  context: $context,
+    96    10x                  model: self::modelId($model),
+    97    10x              ),
+    98    10x              EvaluationResponse::fromResponse(...),
+    99    10x          );
    100             }
    101
    102             /**
    103              * @inheritDoc
    104              *
    105              * @throws Throwable If the client's call wrapper throws
    106              *
    107              * @experimental Experimental in OpenFGA; may change in a minor release.
    108              */
    109             #[Override]
    110             public function evaluations(
    111                 StoreInterface | string $store,
    112                 EvaluationItemsInterface $evaluations,
    113                 ?SubjectInterface $subject = null,
    114                 ?ActionInterface $action = null,
    115                 ?ResourceInterface $resource = null,
    116                 ?object $context = null,
    117                 ?EvaluationsSemantic $semantic = null,
    118                 AuthorizationModelInterface | string | null $model = null,
    119             ): FailureInterface | SuccessInterface {
+   120     9x          return $this->call(
+   121     9x              static fn (): EvaluationsRequest => new EvaluationsRequest(
+   122     9x                  store: self::storeId($store),
+   123     9x                  evaluations: $evaluations,
+   124     9x                  subject: $subject,
+   125     9x                  action: $action,
+   126     9x                  resource: $resource,
+   127     9x                  context: $context,
+   128     9x                  semantic: $semantic,
+   129     9x                  model: self::modelId($model),
+   130     9x              ),
+   131     9x              EvaluationsResponse::fromResponse(...),
+   132     9x          );
    133             }
    134
    135             /**
    136              * @inheritDoc
    137              *
    138              * @throws Throwable If the client's call wrapper throws
    139              *
    140              * @experimental Experimental in OpenFGA; may change in a minor release.
    141              */
    142             #[Override]
    143             public function searchActions(
    144                 StoreInterface | string $store,
    145                 SubjectInterface $subject,
    146                 ResourceInterface $resource,
    147                 ?object $context = null,
    148                 ?string $pageToken = null,
    149                 ?int $pageLimit = null,
    150                 AuthorizationModelInterface | string | null $model = null,
    151             ): FailureInterface | SuccessInterface {
+   152    15x          return $this->call(
+   153    15x              static fn (): ActionSearchRequest => new ActionSearchRequest(
+   154    15x                  store: self::storeId($store),
+   155    15x                  subject: $subject,
+   156    15x                  resource: $resource,
+   157    15x                  context: $context,
+   158    15x                  pageToken: $pageToken,
+   159    15x                  pageLimit: $pageLimit,
+   160    15x                  model: self::modelId($model),
+   161    15x              ),
+   162    15x              ActionSearchResponse::fromResponse(...),
+   163    15x          );
    164             }
    165
    166             /**
    167              * @inheritDoc
    168              *
    169              * @throws Throwable If the client's call wrapper throws
    170              *
    171              * @experimental Experimental in OpenFGA; may change in a minor release.
    172              */
    173             #[Override]
    174             public function searchResources(
    175                 StoreInterface | string $store,
    176                 SubjectInterface $subject,
    177                 ActionInterface $action,
    178                 ResourceFilterInterface $resource,
    179                 ?object $context = null,
    180                 ?string $pageToken = null,
    181                 ?int $pageLimit = null,
    182                 AuthorizationModelInterface | string | null $model = null,
    183             ): FailureInterface | SuccessInterface {
+   184    14x          return $this->call(
+   185    14x              static fn (): ResourceSearchRequest => new ResourceSearchRequest(
+   186    14x                  store: self::storeId($store),
+   187    14x                  subject: $subject,
+   188    14x                  action: $action,
+   189    14x                  resource: $resource,
+   190    14x                  context: $context,
+   191    14x                  pageToken: $pageToken,
+   192    14x                  pageLimit: $pageLimit,
+   193    14x                  model: self::modelId($model),
+   194    14x              ),
+   195    14x              ResourceSearchResponse::fromResponse(...),
+   196    14x          );
    197             }
    198
    199             /**
    200              * @inheritDoc
    201              *
    202              * @throws Throwable If the client's call wrapper throws
    203              *
    204              * @experimental Experimental in OpenFGA; may change in a minor release.
    205              */
    206             #[Override]
    207             public function searchSubjects(
    208                 StoreInterface | string $store,
    209                 ResourceInterface $resource,
    210                 ActionInterface $action,
    211                 SubjectFilterInterface $subject,
    212                 ?object $context = null,
    213                 ?string $pageToken = null,
    214                 ?int $pageLimit = null,
    215                 AuthorizationModelInterface | string | null $model = null,
    216             ): FailureInterface | SuccessInterface {
+   217    14x          return $this->call(
+   218    14x              static fn (): SubjectSearchRequest => new SubjectSearchRequest(
+   219    14x                  store: self::storeId($store),
+   220    14x                  resource: $resource,
+   221    14x                  action: $action,
+   222    14x                  subject: $subject,
+   223    14x                  context: $context,
+   224    14x                  pageToken: $pageToken,
+   225    14x                  pageLimit: $pageLimit,
+   226    14x                  model: self::modelId($model),
+   227    14x              ),
+   228    14x              SubjectSearchResponse::fromResponse(...),
+   229    14x          );
    230             }
    231
    232             /**
    233              * Read the ID of an authorization model given as an object or an ID.
    234              *
    235              * @param  AuthorizationModelInterface|string|null $model The model, its ID (for example '01JMODEL'), or null
    236              * @return string|null                             The model ID, or null when no model was given
    237              */
    238             private static function modelId(AuthorizationModelInterface | string | null $model): ?string
    239             {
+   240    62x          return $model instanceof AuthorizationModelInterface ? $model->getId() : $model;
    241             }
    242
    243             /**
    244              * Read the ID of a store given as an object or an ID.
    245              *
    246              * @param  StoreInterface|string $store The store, or its ID (for example '01JABCDEF')
    247              * @return string                The store ID
    248              */
    249             private static function storeId(StoreInterface | string $store): string
    250             {
+   251    69x          return $store instanceof StoreInterface ? $store->getId() : $store;
    252             }
    253
    254             /**
    255              * Run one AuthZEN call through the client's call wrapper: build the request, send it, decode the response.
    256              *
    257              * Building the request inside the wrapper means its validation messages use the client's language. The HTTP
    258              * service and schema validator are fetched only after the request is built. Anything thrown while building the
    259              * request, fetching the services, sending or decoding becomes the Failure.
    260              *
    261              * @param Closure(): RequestInterface                                                                       $buildRequest The request to send, built when the call runs
    262              * @param Closure(HttpResponseInterface, HttpRequestInterface, SchemaValidatorInterface): ResponseInterface $decode       The response's decoder, for example
    263              *                                                                                                                        `EvaluationResponse::fromResponse(...)`
    264              *
    265              * @throws Throwable If the client's call wrapper throws
    266              *
    267              * @return FailureInterface|SuccessInterface Success with the decoded response, or Failure with the error
    268              */
    269             private function call(Closure $buildRequest, Closure $decode): FailureInterface | SuccessInterface
    270             {
+   271    69x          return ($this->runCall)(function () use ($buildRequest, $decode): FailureInterface | SuccessInterface {
    272                     try {
+   273    69x                  $request = $buildRequest();
+   274    47x                  $httpService = ($this->getHttpService)();
+   275    47x                  $validator = ($this->getSchemaValidator)();
+   276    47x                  $response = $httpService->send($request);
+   277    46x                  $lastRequest = $httpService->getLastRequest();
    278
+   279    46x                  if (! $lastRequest instanceof HttpRequestInterface) {
    280                             return new Failure(ClientError::Validation->exception(context: [
    281                                 'message' => Translator::trans(Messages::NO_LAST_REQUEST_FOUND),
    282                             ]));
    283                         }
    284
+   285    46x                  return new Success($decode($response, $lastRequest, $validator));
+   286    29x              } catch (Throwable $throwable) {
+   287    29x                  return new Failure($throwable);
    288                     }
+   289    69x          });
    290             }
    291         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
