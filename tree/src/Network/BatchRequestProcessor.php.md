[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Network](README.md) / `BatchRequestProcessor.php`

# `src/Network/BatchRequestProcessor.php`

**100.0%** of lines covered: 64 of 64.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Network/BatchRequestProcessor.php) at `47f6198`

## Uncovered lines

None.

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
+    47    38x      }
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
     69              * transactional write is sent once and is a Failure unless the server
     70              * confirms it. A non-transactional write is sent in chunks, and a chunk is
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
+    82    35x          if ($request->isEmpty()) {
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
+    93    33x              if ($request->isTransactional()) {
+    94     4x                  return new Success($this->send($this->requestManagerFactory->create(), $request));
     95                     }
     96
+    97    29x              return $this->processNonTransactional($request);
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
+   119    29x          return function () use ($chunk, $originalRequest): FailureInterface | SuccessInterface {
+   120    28x              $maxRetries = $originalRequest->getMaxRetries();
+   121    28x              $attempt = 0;
    122
+   123    28x              while (true) {
    124                         try {
+   125    28x                      return new Success($this->send($this->requestManagerFactory->createForBatch(), $chunk));
+   126    20x                  } catch (Throwable $throwable) {
+   127    20x                      if ($attempt >= $maxRetries || ! ChunkRetry::shouldRetry($throwable)) {
+   128    19x                          return new Failure($throwable);
    129                             }
    130                         }
    131
+   132     6x                  usleep(ChunkRetry::delayMicroseconds($originalRequest->getRetryDelaySeconds(), $attempt));
    133
+   134     6x                  ++$attempt;
    135                     }
+   136    29x          };
    137             }
    138
    139             /**
    140              * Process a non-transactional write request in chunks.
    141              *
    142              * The write succeeds when the server confirmed at least one chunk; the
    143              * response then lists every chunk that failed. When no chunk was confirmed,
    144              * the write fails with the first error, and when any chunk failed
    145              * authentication it fails with that error, whatever the other chunks did.
    146              *
    147              * @param WriteTuplesRequest $request The request to process
    148              *
    149              * @throws InvalidArgumentException If chunk size is invalid
    150              * @throws Throwable                If task execution fails
    151              *
    152              * @return FailureInterface|SuccessInterface Success with the per-chunk counts, or Failure with the error
    153              */
    154             private function processNonTransactional(WriteTuplesRequest $request): FailureInterface | SuccessInterface
    155             {
+   156    29x          $chunks = $request->chunk($request->getMaxTuplesPerChunk());
+   157    29x          $tasks = [];
    158
+   159    29x          foreach ($chunks as $chunk) {
+   160    29x              $tasks[] = $this->createChunkTask($chunk, $request);
    161                 }
    162
+   163    29x          $executor = new ParallelTaskExecutor($this->requestManagerFactory);
+   164    29x          $results = $executor->execute(
+   165    29x              $tasks,
+   166    29x              $request->getMaxParallelRequests(),
+   167    29x              $request->getStopOnFirstError(),
+   168    29x          );
    169
+   170    29x          $successfulChunks = 0;
    171
    172                 /** @var list<Throwable> $errors */
+   173    29x          $errors = [];
    174
+   175    29x          foreach ($results as $result) {
+   176    29x              if ($result instanceof SuccessInterface) {
+   177    14x                  ++$successfulChunks;
    178
+   179    14x                  continue;
    180                     }
    181
+   182    20x              $error = $result->err();
    183
+   184    20x              if ($error instanceof AuthenticationException) {
+   185     1x                  return new Failure($error);
    186                     }
    187
+   188    19x              $errors[] = $error;
    189                 }
    190
+   191    28x          if (0 === $successfulChunks && [] !== $errors) {
+   192    17x              return new Failure($errors[0]);
    193                 }
    194
+   195    13x          return new Success(new WriteTuplesResponse(
+   196    13x              transactional: false,
+   197    13x              totalOperations: $request->getTotalOperations(),
+   198    13x              totalChunks: count($chunks),
+   199    13x              successfulChunks: $successfulChunks,
+   200    13x              failedChunks: count($errors),
+   201    13x              errors: $errors,
+   202    13x          ));
    203             }
    204
    205             /**
    206              * Send one write and check that the server confirmed it.
    207              *
    208              * The write goes through an HttpService, so the request kept here and the
    209              * one any exception carries have their credentials redacted, and the
    210              * response body is read only up to the size limit.
    211              *
    212              * @param RequestManagerInterface $requestManager The request manager from the factory
    213              * @param WriteTuplesRequest      $request        The transactional write, or one chunk of a non-transactional one
    214              *
    215              * @throws ClientThrowable          If the request cannot be built or the redacted request was not kept
    216              * @throws InvalidArgumentException If message translation parameters are invalid
    217              * @throws JsonException            If request serialization fails
    218              * @throws NetworkException         If the request fails, the body is too large, or the server rejects the write
    219              * @throws ReflectionException      If exception location capture fails
    220              * @throws SerializationException   If the response cannot be parsed
    221              * @throws Throwable                If an unexpected error occurs
    222              *
    223              * @return WriteTuplesResponseInterface The confirmed write
    224              */
    225             private function send(
    226                 RequestManagerInterface $requestManager,
    227                 WriteTuplesRequest $request,
    228             ): WriteTuplesResponseInterface {
+   229    32x          $service = new HttpService($requestManager);
    230
    231                 try {
+   232    32x              $response = $service->send($request);
    233                 } finally {
+   234    32x              $this->lastRequest = $service->getLastRequest();
+   235    32x              $this->lastResponse = $service->getLastResponse();
    236                 }
    237
+   238    29x          $sent = $service->getLastRequest();
    239
+   240    29x          if (! $sent instanceof HttpRequestInterface) {
    241                     throw ClientError::Network->exception(context: ['message' => 'Failed to capture HTTP request']);
    242                 }
    243
+   244    29x          return WriteTuplesResponse::fromResponse($response, $sent, new SchemaValidator);
    245             }
    246         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
