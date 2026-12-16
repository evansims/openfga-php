[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Network](README.md) / `BatchRequestProcessor.php`

# `src/Network/BatchRequestProcessor.php`

**100.0%** of lines covered: 68 of 68.

[View on GitHub](https://github.com/evansims/openfga-php/blob/a1facae8b7c2b4e4a88c76ad9fb6703f5464a8f7/src/Network/BatchRequestProcessor.php) at `a1facae`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-16 | no change | 100.0% | [#160 fix: retry refused responses, honor Retry-After and bound result-less streams](https://github.com/evansims/openfga-php/pull/160) |

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Network;
      6
      7         use InvalidArgumentException;
      8         use JsonException;
      9         use OpenFGA\Exceptions\{
     10             AuthenticationException,
     11             ClientError,
     12             ClientThrowable,
     13             NetworkException,
     14             SerializationException,
     15         };
     16         use OpenFGA\Requests\WriteTuplesRequest;
     17         use OpenFGA\Responses\{WriteTuplesResponse, WriteTuplesResponseInterface};
     18         use OpenFGA\Results\{Failure, FailureInterface, Success, SuccessInterface};
     19         use OpenFGA\Schemas\SchemaValidator;
     20         use OpenFGA\Services\HttpService;
     21         use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface as HttpResponseInterface};
     22         use ReflectionException;
     23         use Throwable;
     24
     25         use function count;
     26         use function usleep;
     27
     28         /**
     29          * Handles batch processing of write tuple requests.
     30          *
     31          * This class encapsulates the logic for processing write tuple requests
     32          * in both transactional and non-transactional modes. It handles chunking,
     33          * parallel execution, retries, and error aggregation, and follows the same
     34          * contract as Client::writeTuples(): a write the server did not confirm is a
     35          * Failure, a chunk is sent again only when the server asks for it, and the
     36          * request it keeps has its credentials redacted.
     37          */
     38         final class BatchRequestProcessor
     39         {
     40             private ?HttpRequestInterface $lastRequest = null;
     41
     42             private ?HttpResponseInterface $lastResponse = null;
     43
     44             public function __construct(
     45                 private readonly RequestManagerFactory $requestManagerFactory,
     46             ) {
+    47    39x      }
     48
     49             /**
     50              * Get the last HTTP request made, with its credential headers redacted.
     51              */
     52             public function getLastRequest(): ?HttpRequestInterface
     53             {
+    54     5x          return $this->lastRequest;
     55             }
     56
     57             /**
     58              * Get the last HTTP response received.
     59              */
     60             public function getLastResponse(): ?HttpResponseInterface
     61             {
+    62     5x          return $this->lastResponse;
     63             }
     64
     65             /**
     66              * Process a write tuples request.
     67              *
     68              * An empty request is a Success with zero counts and sends nothing. A
     69              * transactional write is sent again only when the server refuses it with
     70              * 429, and is a Failure unless the server confirms it. A non-transactional write is sent in chunks, and a chunk is
     71              * sent again only after a 409, 429, or 5xx answer. It is a Failure with the
     72              * first error when no chunk was confirmed, a Failure with the authentication
     73              * error when any chunk failed authentication, and otherwise a Success that
     74              * counts the chunks and lists the errors of those that failed.
     75              *
     76              * @param  WriteTuplesRequest                $request The request to process
     77              * @return FailureInterface|SuccessInterface Success with a WriteTuplesResponse when the server confirmed the
     78              *                                           write, or Failure with the error
     79              */
     80             public function process(WriteTuplesRequest $request): FailureInterface | SuccessInterface
     81             {
+    82    36x          if ($request->isEmpty()) {
+    83     2x              return new Success(new WriteTuplesResponse(
+    84     2x                  transactional: $request->isTransactional(),
+    85     2x                  totalOperations: 0,
+    86     2x                  totalChunks: 0,
+    87     2x                  successfulChunks: 0,
+    88     2x                  failedChunks: 0,
+    89     2x              ));
     90                 }
     91
     92                 try {
+    93    34x              if ($request->isTransactional()) {
+    94     4x                  return new Success($this->send($this->requestManagerFactory->create(), $request));
     95                     }
     96
+    97    30x              return $this->processNonTransactional($request);
+    98     3x          } catch (Throwable $throwable) {
+    99     3x              return new Failure($throwable);
    100                 }
    101             }
    102
    103             /**
    104              * Create a task for processing a single chunk.
    105              *
    106              * Each attempt is one request through a request manager built for batches.
    107              * The chunk is sent again, after a growing wait, only when the server
    108              * answered 409, 429, or 5xx and retries remain. Any other failure is
    109              * returned at once: a transport error leaves the outcome unknown, since the
    110              * server may have applied the chunk, and any other answer would not change
    111              * on a second try.
    112              *
    113              * @param  WriteTuplesRequest                              $chunk           The chunk to send
    114              * @param  WriteTuplesRequest                              $originalRequest The original request for retry settings
    115              * @return callable(): (FailureInterface|SuccessInterface) A task that sends the chunk and reports its outcome
    116              */
    117             private function createChunkTask(WriteTuplesRequest $chunk, WriteTuplesRequest $originalRequest): callable
    118             {
+   119    30x          return function () use ($chunk, $originalRequest): FailureInterface | SuccessInterface {
+   120    29x              $maxRetries = $originalRequest->getMaxRetries();
+   121    29x              $attempt = 0;
    122
+   123    29x              while (true) {
    124                         try {
+   125    29x                      return new Success($this->send($this->requestManagerFactory->createForBatch(), $chunk));
+   126    21x                  } catch (Throwable $throwable) {
+   127    21x                      if ($attempt >= $maxRetries || ! ChunkRetry::shouldRetry($throwable)) {
+   128    19x                          return new Failure($throwable);
    129                             }
    130
+   131     7x                      usleep(ChunkRetry::delayMicroseconds(
+   132     7x                          $originalRequest->getRetryDelaySeconds(),
+   133     7x                          $attempt,
+   134     7x                          $throwable instanceof NetworkException ? $throwable->response() : null,
+   135     7x                      ));
    136                         }
    137
+   138     7x                  ++$attempt;
    139                     }
+   140    30x          };
    141             }
    142
    143             /**
    144              * Process a non-transactional write request in chunks.
    145              *
    146              * The write succeeds when the server confirmed at least one chunk; the
    147              * response then lists every chunk that failed. When no chunk was confirmed,
    148              * the write fails with the first error, and when any chunk failed
    149              * authentication it fails with that error, whatever the other chunks did.
    150              *
    151              * @param WriteTuplesRequest $request The request to process
    152              *
    153              * @throws InvalidArgumentException If chunk size is invalid
    154              * @throws Throwable                If task execution fails
    155              *
    156              * @return FailureInterface|SuccessInterface Success with the per-chunk counts, or Failure with the error
    157              */
    158             private function processNonTransactional(WriteTuplesRequest $request): FailureInterface | SuccessInterface
    159             {
+   160    30x          $chunks = $request->chunk($request->getMaxTuplesPerChunk());
+   161    30x          $tasks = [];
    162
+   163    30x          foreach ($chunks as $chunk) {
+   164    30x              $tasks[] = $this->createChunkTask($chunk, $request);
    165                 }
    166
+   167    30x          $executor = new ParallelTaskExecutor($this->requestManagerFactory);
+   168    30x          $results = $executor->execute(
+   169    30x              $tasks,
+   170    30x              $request->getMaxParallelRequests(),
+   171    30x              $request->getStopOnFirstError(),
+   172    30x          );
    173
+   174    30x          $successfulChunks = 0;
    175
    176                 /** @var list<Throwable> $errors */
+   177    30x          $errors = [];
    178
+   179    30x          foreach ($results as $result) {
+   180    30x              if ($result instanceof SuccessInterface) {
+   181    15x                  ++$successfulChunks;
    182
+   183    15x                  continue;
    184                     }
    185
+   186    20x              $error = $result->err();
    187
+   188    20x              if ($error instanceof AuthenticationException) {
+   189     1x                  return new Failure($error);
    190                     }
    191
+   192    19x              $errors[] = $error;
    193                 }
    194
+   195    29x          if (0 === $successfulChunks && [] !== $errors) {
+   196    17x              return new Failure($errors[0]);
    197                 }
    198
+   199    14x          return new Success(new WriteTuplesResponse(
+   200    14x              transactional: false,
+   201    14x              totalOperations: $request->getTotalOperations(),
+   202    14x              totalChunks: count($chunks),
+   203    14x              successfulChunks: $successfulChunks,
+   204    14x              failedChunks: count($errors),
+   205    14x              errors: $errors,
+   206    14x          ));
    207             }
    208
    209             /**
    210              * Send one write and check that the server confirmed it.
    211              *
    212              * The write goes through an HttpService, so the request kept here and the
    213              * one any exception carries have their credentials redacted, and the
    214              * response body is read only up to the size limit.
    215              *
    216              * @param RequestManagerInterface $requestManager The request manager from the factory
    217              * @param WriteTuplesRequest      $request        The transactional write, or one chunk of a non-transactional one
    218              *
    219              * @throws ClientThrowable          If the request cannot be built or the redacted request was not kept
    220              * @throws InvalidArgumentException If message translation parameters are invalid
    221              * @throws JsonException            If request serialization fails
    222              * @throws NetworkException         If the request fails, the body is too large, or the server rejects the write
    223              * @throws ReflectionException      If exception location capture fails
    224              * @throws SerializationException   If the response cannot be parsed
    225              * @throws Throwable                If an unexpected error occurs
    226              *
    227              * @return WriteTuplesResponseInterface The confirmed write
    228              */
    229             private function send(
    230                 RequestManagerInterface $requestManager,
    231                 WriteTuplesRequest $request,
    232             ): WriteTuplesResponseInterface {
+   233    33x          $service = new HttpService($requestManager);
    234
    235                 try {
+   236    33x              $response = $service->send($request);
    237                 } finally {
+   238    33x              $this->lastRequest = $service->getLastRequest();
+   239    33x              $this->lastResponse = $service->getLastResponse();
    240                 }
    241
+   242    30x          $sent = $service->getLastRequest();
    243
+   244    30x          if (! $sent instanceof HttpRequestInterface) {
    245                     throw ClientError::Network->exception(context: ['message' => 'Failed to capture HTTP request']);
    246                 }
    247
+   248    30x          return WriteTuplesResponse::fromResponse($response, $sent, new SchemaValidator);
    249             }
    250         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
