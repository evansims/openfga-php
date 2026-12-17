[evansims/openfga-php](../../../README.md) / [src](../README.md) / [AuthZen](README.md) / `AuthZen.php`

# `src/AuthZen/AuthZen.php`

**100.0%** of lines covered: 103 of 103.

[View on GitHub](https://github.com/evansims/openfga-php/blob/3e3e6b4db0466c6a253835d5cd7c16b6f6e3e693/src/AuthZen/AuthZen.php) at `3e3e6b4`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-17 | no change | 100.0% | [#166 fix: record operation telemetry and export correct span status](https://github.com/evansims/openfga-php/pull/166) |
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
     42              * @param Closure(): HttpServiceInterface                                                                                                                                       $getHttpService     The client's HTTP service getter, called inside each call
     43              * @param Closure(): SchemaValidatorInterface                                                                                                                                   $getSchemaValidator The client's schema validator getter, called inside each call
     44              * @param Closure(string, StoreInterface|string, AuthorizationModelInterface|string|null, callable(): (FailureInterface|SuccessInterface)): (FailureInterface|SuccessInterface) $runCall            The client's call wrapper, which records each call as an operation and runs it in the client's language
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
+    55    79x      }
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
+    67     8x          return $this->call(
+    68     8x              'authZenConfiguration',
+    69     8x              $store,
+    70     8x              null,
+    71     8x              static fn (): ConfigurationRequest => new ConfigurationRequest(store: self::storeId($store)),
+    72     8x              ConfigurationResponse::fromResponse(...),
+    73     8x          );
     74             }
     75
     76             /**
     77              * @inheritDoc
     78              *
     79              * @throws Throwable If the client's call wrapper throws
     80              *
     81              * @experimental Experimental in OpenFGA; may change in a minor release.
     82              */
     83             #[Override]
     84             public function evaluate(
     85                 StoreInterface | string $store,
     86                 SubjectInterface $subject,
     87                 ActionInterface $action,
     88                 ResourceInterface $resource,
     89                 ?object $context = null,
     90                 AuthorizationModelInterface | string | null $model = null,
     91             ): FailureInterface | SuccessInterface {
+    92    11x          return $this->call(
+    93    11x              'authZenEvaluation',
+    94    11x              $store,
+    95    11x              $model,
+    96    11x              static fn (): EvaluationRequest => new EvaluationRequest(
+    97    11x                  store: self::storeId($store),
+    98    11x                  subject: $subject,
+    99    11x                  action: $action,
+   100    11x                  resource: $resource,
+   101    11x                  context: $context,
+   102    11x                  model: self::modelId($model),
+   103    11x              ),
+   104    11x              EvaluationResponse::fromResponse(...),
+   105    11x          );
    106             }
    107
    108             /**
    109              * @inheritDoc
    110              *
    111              * @throws Throwable If the client's call wrapper throws
    112              *
    113              * @experimental Experimental in OpenFGA; may change in a minor release.
    114              */
    115             #[Override]
    116             public function evaluations(
    117                 StoreInterface | string $store,
    118                 EvaluationItemsInterface $evaluations,
    119                 ?SubjectInterface $subject = null,
    120                 ?ActionInterface $action = null,
    121                 ?ResourceInterface $resource = null,
    122                 ?object $context = null,
    123                 ?EvaluationsSemantic $semantic = null,
    124                 AuthorizationModelInterface | string | null $model = null,
    125             ): FailureInterface | SuccessInterface {
+   126    10x          return $this->call(
+   127    10x              'authZenEvaluations',
+   128    10x              $store,
+   129    10x              $model,
+   130    10x              static fn (): EvaluationsRequest => new EvaluationsRequest(
+   131    10x                  store: self::storeId($store),
+   132    10x                  evaluations: $evaluations,
+   133    10x                  subject: $subject,
+   134    10x                  action: $action,
+   135    10x                  resource: $resource,
+   136    10x                  context: $context,
+   137    10x                  semantic: $semantic,
+   138    10x                  model: self::modelId($model),
+   139    10x              ),
+   140    10x              EvaluationsResponse::fromResponse(...),
+   141    10x          );
    142             }
    143
    144             /**
    145              * @inheritDoc
    146              *
    147              * @throws Throwable If the client's call wrapper throws
    148              *
    149              * @experimental Experimental in OpenFGA; may change in a minor release.
    150              */
    151             #[Override]
    152             public function searchActions(
    153                 StoreInterface | string $store,
    154                 SubjectInterface $subject,
    155                 ResourceInterface $resource,
    156                 ?object $context = null,
    157                 ?string $pageToken = null,
    158                 ?int $pageLimit = null,
    159                 AuthorizationModelInterface | string | null $model = null,
    160             ): FailureInterface | SuccessInterface {
+   161    16x          return $this->call(
+   162    16x              'authZenSearchActions',
+   163    16x              $store,
+   164    16x              $model,
+   165    16x              static fn (): ActionSearchRequest => new ActionSearchRequest(
+   166    16x                  store: self::storeId($store),
+   167    16x                  subject: $subject,
+   168    16x                  resource: $resource,
+   169    16x                  context: $context,
+   170    16x                  pageToken: $pageToken,
+   171    16x                  pageLimit: $pageLimit,
+   172    16x                  model: self::modelId($model),
+   173    16x              ),
+   174    16x              ActionSearchResponse::fromResponse(...),
+   175    16x          );
    176             }
    177
    178             /**
    179              * @inheritDoc
    180              *
    181              * @throws Throwable If the client's call wrapper throws
    182              *
    183              * @experimental Experimental in OpenFGA; may change in a minor release.
    184              */
    185             #[Override]
    186             public function searchResources(
    187                 StoreInterface | string $store,
    188                 SubjectInterface $subject,
    189                 ActionInterface $action,
    190                 ResourceFilterInterface $resource,
    191                 ?object $context = null,
    192                 ?string $pageToken = null,
    193                 ?int $pageLimit = null,
    194                 AuthorizationModelInterface | string | null $model = null,
    195             ): FailureInterface | SuccessInterface {
+   196    15x          return $this->call(
+   197    15x              'authZenSearchResources',
+   198    15x              $store,
+   199    15x              $model,
+   200    15x              static fn (): ResourceSearchRequest => new ResourceSearchRequest(
+   201    15x                  store: self::storeId($store),
+   202    15x                  subject: $subject,
+   203    15x                  action: $action,
+   204    15x                  resource: $resource,
+   205    15x                  context: $context,
+   206    15x                  pageToken: $pageToken,
+   207    15x                  pageLimit: $pageLimit,
+   208    15x                  model: self::modelId($model),
+   209    15x              ),
+   210    15x              ResourceSearchResponse::fromResponse(...),
+   211    15x          );
    212             }
    213
    214             /**
    215              * @inheritDoc
    216              *
    217              * @throws Throwable If the client's call wrapper throws
    218              *
    219              * @experimental Experimental in OpenFGA; may change in a minor release.
    220              */
    221             #[Override]
    222             public function searchSubjects(
    223                 StoreInterface | string $store,
    224                 ResourceInterface $resource,
    225                 ActionInterface $action,
    226                 SubjectFilterInterface $subject,
    227                 ?object $context = null,
    228                 ?string $pageToken = null,
    229                 ?int $pageLimit = null,
    230                 AuthorizationModelInterface | string | null $model = null,
    231             ): FailureInterface | SuccessInterface {
+   232    15x          return $this->call(
+   233    15x              'authZenSearchSubjects',
+   234    15x              $store,
+   235    15x              $model,
+   236    15x              static fn (): SubjectSearchRequest => new SubjectSearchRequest(
+   237    15x                  store: self::storeId($store),
+   238    15x                  resource: $resource,
+   239    15x                  action: $action,
+   240    15x                  subject: $subject,
+   241    15x                  context: $context,
+   242    15x                  pageToken: $pageToken,
+   243    15x                  pageLimit: $pageLimit,
+   244    15x                  model: self::modelId($model),
+   245    15x              ),
+   246    15x              SubjectSearchResponse::fromResponse(...),
+   247    15x          );
    248             }
    249
    250             /**
    251              * Read the ID of an authorization model given as an object or an ID.
    252              *
    253              * @param  AuthorizationModelInterface|string|null $model The model, its ID (for example '01JMODEL'), or null
    254              * @return string|null                             The model ID, or null when no model was given
    255              */
    256             private static function modelId(AuthorizationModelInterface | string | null $model): ?string
    257             {
+   258    67x          return $model instanceof AuthorizationModelInterface ? $model->getId() : $model;
    259             }
    260
    261             /**
    262              * Read the ID of a store given as an object or an ID.
    263              *
    264              * @param  StoreInterface|string $store The store, or its ID (for example '01JABCDEF')
    265              * @return string                The store ID
    266              */
    267             private static function storeId(StoreInterface | string $store): string
    268             {
+   269    75x          return $store instanceof StoreInterface ? $store->getId() : $store;
    270             }
    271
    272             /**
    273              * Run one AuthZEN call through the client's call wrapper: build the request, send it, decode the response.
    274              *
    275              * The wrapper records the call as a telemetry operation under the given name, store and model, and runs it in
    276              * the client's language. Building the request inside the wrapper means its validation messages use the client's
    277              * language. The HTTP service and schema validator are fetched only after the request is built. Anything thrown
    278              * while building the request, fetching the services, sending or decoding becomes the Failure.
    279              *
    280              * @param string                                                                                            $operation    The operation name (for example 'authZenEvaluation')
    281              * @param StoreInterface|string                                                                             $store        The store the call targets
    282              * @param AuthorizationModelInterface|string|null                                                           $model        The model the call targets, if any
    283              * @param Closure(): RequestInterface                                                                       $buildRequest The request to send, built when the call runs
    284              * @param Closure(HttpResponseInterface, HttpRequestInterface, SchemaValidatorInterface): ResponseInterface $decode       The response's decoder, for example
    285              *                                                                                                                        `EvaluationResponse::fromResponse(...)`
    286              *
    287              * @throws Throwable If the client's call wrapper throws
    288              *
    289              * @return FailureInterface|SuccessInterface Success with the decoded response, or Failure with the error
    290              */
    291             private function call(
    292                 string $operation,
    293                 StoreInterface | string $store,
    294                 AuthorizationModelInterface | string | null $model,
    295                 Closure $buildRequest,
    296                 Closure $decode,
    297             ): FailureInterface | SuccessInterface {
+   298    75x          return ($this->runCall)(
+   299    75x              $operation,
+   300    75x              $store,
+   301    75x              $model,
+   302    75x              function () use ($buildRequest, $decode): FailureInterface | SuccessInterface {
    303                         try {
+   304    75x                      $request = $buildRequest();
+   305    53x                      $httpService = ($this->getHttpService)();
+   306    53x                      $validator = ($this->getSchemaValidator)();
+   307    53x                      $response = $httpService->send($request);
+   308    52x                      $lastRequest = $httpService->getLastRequest();
    309
+   310    52x                      if (! $lastRequest instanceof HttpRequestInterface) {
    311                                 return new Failure(ClientError::Validation->exception(context: [
    312                                     'message' => Translator::trans(Messages::NO_LAST_REQUEST_FOUND),
    313                                 ]));
    314                             }
    315
+   316    52x                      return new Success($decode($response, $lastRequest, $validator));
+   317    35x                  } catch (Throwable $throwable) {
+   318    35x                      return new Failure($throwable);
    319                         }
+   320    75x              },
+   321    75x          );
    322             }
    323         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
