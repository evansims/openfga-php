[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Responses](README.md) / `StreamedListObjectsResponse.php`

# `src/Responses/StreamedListObjectsResponse.php`

**100.0%** of lines covered: 90 of 90.

[View on GitHub](https://github.com/evansims/openfga-php/blob/693d5ea7a7f6c6546f2ea14cc1a25b66ecb7a769/src/Responses/StreamedListObjectsResponse.php) at `693d5ea`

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
      5         namespace OpenFGA\Responses;
      6
      7         use const JSON_THROW_ON_ERROR;
      8
      9         use Generator;
     10         use InvalidArgumentException;
     11         use JsonException;
     12         use OpenFGA\Exceptions\{ClientThrowable, NetworkError, NetworkException, SerializationError, SerializationException};
     13         use OpenFGA\Messages;
     14         use OpenFGA\Network\{ErrorText, RequestManager, RequestRedactor};
     15         use OpenFGA\Schemas\SchemaValidatorInterface;
     16         use OpenFGA\Translation\Translator;
     17         use Override;
     18         use Psr\Http\Message\{
     19             RequestInterface as HttpRequestInterface,
     20             ResponseInterface as HttpResponseInterface,
     21             StreamInterface,
     22         };
     23         use ReflectionException;
     24         use SensitiveParameter;
     25         use Throwable;
     26
     27         use function array_key_exists;
     28         use function is_array;
     29         use function is_int;
     30         use function is_string;
     31         use function json_decode;
     32         use function strlen;
     33         use function strpos;
     34         use function substr;
     35         use function trim;
     36
     37         /**
     38          * Response containing streaming objects that a user has a specific relationship with.
     39          *
     40          * This response processes a streaming HTTP response and yields object identifiers
     41          * as they are received from the server. This allows for memory-efficient processing
     42          * of large result sets without loading the entire dataset into memory.
     43          *
     44          * @see StreamedListObjectsResponseInterface For the complete API specification
     45          * @see https://openfga.dev/api/service#/Relationship%20Queries/StreamedListObjects
     46          */
     47         final readonly class StreamedListObjectsResponse implements StreamedListObjectsResponseInterface
     48         {
     49             /**
     50              * The number of empty reads in a row after which a stream that has not ended counts as stalled.
     51              */
     52             private const int MAX_EMPTY_READS = 100;
     53
     54             /**
     55              * The longest line the stream may send, in bytes, not counting its newline.
     56              */
     57             private const int MAX_LINE_BYTES = 1_048_576;
     58
     59             /**
     60              * The number of complete lines in a row without a result after which the stream fails.
     61              */
     62             private const int MAX_LINES_WITHOUT_RESULT = 100;
     63
     64             /**
     65              * Create a new streamed list objects response instance.
     66              *
     67              * @param string $object The object identifier from the streamed response
     68              */
     69             public function __construct(
     70                 private string $object,
     71             ) {
+    72    28x      }
     73
     74             /**
     75              * @inheritDoc
     76              *
     77              * @throws ClientThrowable          If the response handling fails
     78              * @throws InvalidArgumentException If message translation parameters are invalid
     79              * @throws NetworkException         If the API returns an error response, or, while iterating, the stream carries
     80              *                                  an error frame, stalls, sends 100 lines in a row without a result, or fails
     81              *                                  while it is read
     82              * @throws ReflectionException      If exception location capture fails
     83              * @throws SerializationException   While iterating, if JSON parsing fails or a line is longer than 1 MiB
     84              */
     85             #[Override]
     86             public static function fromResponse(
     87                 HttpResponseInterface $response,
     88                 HttpRequestInterface $request,
     89                 SchemaValidatorInterface $validator,
     90             ): Generator {
+    91    50x          if (200 !== $response->getStatusCode()) {
+    92     9x              RequestManager::handleResponseException(
+    93     9x                  response: $response,
+    94     9x                  request: $request,
+    95     9x              );
     96                 }
     97
+    98    41x          return self::stream($response, $request);
     99             }
    100
    101             /**
    102              * @inheritDoc
    103              */
    104             #[Override]
    105             public function getObject(): string
    106             {
+   107    26x          return $this->object;
    108             }
    109
    110             /**
    111              * Decode one line of the stream into a streamed object.
    112              *
    113              * The server sends one JSON document per line: a result carrying an object
    114              * identifier, or an error frame when it stops part-way through the stream.
    115              * An error frame becomes an exception so a failed stream is never mistaken
    116              * for the end of the results. The frame's message and string code, or the line
    117              * itself when it is not JSON, have their control characters escaped and are cut to 8 KiB before
    118              * they go into the exception.
    119              *
    120              * @param string                $line     The raw line from the stream, with or without surrounding whitespace
    121              * @param HttpRequestInterface  $request  The request that produced the stream, attached to any exception
    122              * @param HttpResponseInterface $response The streaming response, attached to any exception
    123              *
    124              * @throws InvalidArgumentException If message translation parameters are invalid
    125              * @throws NetworkException         If the line is an error frame sent by the server
    126              * @throws ReflectionException      If exception location capture fails
    127              * @throws SerializationException   If the line is not valid JSON
    128              *
    129              * @return ?self The streamed object, or null for a line that is neither a result nor an error
    130              */
    131             private static function decodeLine(string $line, HttpRequestInterface $request, HttpResponseInterface $response): ?self
    132             {
+   133    37x          $line = trim($line);
    134
+   135    37x          if ('' === $line) {
+   136    15x              return null;
    137                 }
    138
    139                 try {
+   140    35x              $data = json_decode($line, true, 512, JSON_THROW_ON_ERROR);
+   141     3x          } catch (JsonException $jsonException) {
+   142     3x              $failure = SerializationError::Response->exception(
+   143     3x                  request: $request,
+   144     3x                  response: $response,
+   145     3x                  context: ['line' => ErrorText::cut($line), 'error' => $jsonException->getMessage()],
+   146     3x                  prev: $jsonException,
+   147     3x              );
    148
+   149     3x              throw $failure;
    150                 }
    151
+   152    33x          if (! is_array($data)) {
    153                     return null;
    154                 }
    155
+   156    33x          if (array_key_exists('error', $data)) {
+   157     9x              $error = is_array($data['error']) ? $data['error'] : [];
+   158     9x              $message = '';
+   159     9x              $code = null;
    160
+   161     9x              if (isset($error['message']) && is_string($error['message'])) {
+   162     8x                  $message = ErrorText::cut($error['message']);
    163                     }
    164
+   165     9x              if (isset($error['code']) && (is_string($error['code']) || is_int($error['code']))) {
+   166     9x                  $code = is_string($error['code']) ? ErrorText::cut($error['code']) : $error['code'];
    167                     }
    168
+   169     9x              $context = ['message' => $message, 'code' => $code];
    170
+   171     9x              throw NetworkError::Unexpected->exception(request: $request, response: $response, context: $context);
    172                 }
    173
+   174    28x          if (isset($data['result']) && is_array($data['result']) && isset($data['result']['object']) && is_string($data['result']['object'])) {
+   175    27x              return new self($data['result']['object']);
    176                 }
    177
+   178     3x          return null;
    179             }
    180
    181             /**
    182              * Build the failure for a line longer than the limit.
    183              *
    184              * @param HttpRequestInterface  $request  The request that produced the stream
    185              * @param HttpResponseInterface $response The streaming response
    186              *
    187              * @throws InvalidArgumentException If message translation parameters are invalid
    188              * @throws ReflectionException      If exception location capture fails
    189              *
    190              * @return SerializationException A Response failure whose context message names the line limit
    191              */
    192             private static function lineTooLong(
    193                 HttpRequestInterface $request,
    194                 HttpResponseInterface $response,
    195             ): SerializationException {
+   196     4x          return SerializationError::Response->exception(request: $request, response: $response, context: [
+   197     4x              'message' => Translator::trans(Messages::NETWORK_STREAM_LINE_TOO_LARGE, ['limit' => self::MAX_LINE_BYTES]),
+   198     4x          ]);
    199             }
    200
    201             /**
    202              * Read the next chunk of the stream, or null once the stream has ended.
    203              *
    204              * An empty chunk means the stream has not ended but had nothing to give. When the
    205              * stream also reports that its read timed out, the stream counts as stalled at once.
    206              * Whatever the stream throws becomes a Request failure that carries the thrown class
    207              * name and its message cut to 8 KiB, and not the thrown exception itself.
    208              *
    209              * @param StreamInterface       $body     The body of the streaming response
    210              * @param HttpRequestInterface  $request  The request that produced the stream
    211              * @param HttpResponseInterface $response The streaming response
    212              *
    213              * @throws InvalidArgumentException If message translation parameters are invalid
    214              * @throws NetworkException         If the stream throws, or reports a timeout on an empty read
    215              * @throws ReflectionException      If exception location capture fails
    216              *
    217              * @return ?string The bytes read, possibly none, or null at the end of the stream
    218              */
    219             private static function nextChunk(
    220                 StreamInterface $body,
    221                 HttpRequestInterface $request,
    222                 HttpResponseInterface $response,
    223             ): ?string {
    224                 try {
+   225    41x              if ($body->eof()) {
+   226    17x                  return null;
    227                     }
    228
+   229    40x              $chunk = $body->read(1024);
+   230    39x              $timedOut = '' === $chunk && true === $body->getMetadata('timed_out');
+   231     6x          } catch (Throwable $throwable) {
+   232     6x              throw self::unreadable($request, $response, $throwable::class, $throwable->getMessage());
    233                 }
    234
+   235    39x          if ($timedOut) {
+   236     1x              throw self::stalled($request, $response);
    237                 }
    238
+   239    39x          return $chunk;
    240             }
    241
    242             /**
    243              * Build the failure for a stream that stopped sending before it ended.
    244              *
    245              * @param HttpRequestInterface  $request  The request that produced the stream
    246              * @param HttpResponseInterface $response The streaming response
    247              *
    248              * @throws InvalidArgumentException If message translation parameters are invalid
    249              * @throws ReflectionException      If exception location capture fails
    250              *
    251              * @return NetworkException A Request failure whose message says the stream stopped
    252              */
    253             private static function stalled(HttpRequestInterface $request, HttpResponseInterface $response): NetworkException
    254             {
+   255     3x          return NetworkError::Request->exception(request: $request, response: $response, context: [
+   256     3x              'message' => Translator::trans(Messages::NETWORK_STREAM_STALLED),
+   257     3x          ]);
    258             }
    259
    260             /**
    261              * Read the stream line by line and yield each result as it arrives.
    262              *
    263              * Results already yielded stay delivered when the stream fails later. A stream that
    264              * returns nothing 100 times in a row without ending counts as stalled, and one that sends 100 complete
    265              * lines in a row without a result fails.
    266              *
    267              * @param HttpResponseInterface $response The streaming response, answered with 200
    268              * @param HttpRequestInterface  $request  The request that produced the stream, attached to any exception
    269              *
    270              * @throws InvalidArgumentException If message translation parameters are invalid
    271              * @throws NetworkException         If the stream carries an error frame, stalls, sends 100 lines in a row
    272              *                                  without a result, or fails while it is read
    273              * @throws ReflectionException      If exception location capture fails
    274              * @throws SerializationException   If JSON parsing fails or a line is longer than 1 MiB
    275              *
    276              * @return Generator<int, StreamedListObjectsResponseInterface> The streamed objects, in the order received
    277              */
    278             private static function stream(HttpResponseInterface $response, HttpRequestInterface $request): Generator
    279             {
+   280    41x          $body = $response->getBody();
+   281    41x          $buffer = '';
+   282    41x          $searched = 0;
+   283    41x          $emptyReads = 0;
+   284    41x          $linesWithoutResult = 0;
    285
+   286    41x          while (null !== ($chunk = self::nextChunk($body, $request, $response))) {
+   287    39x              if ('' === $chunk) {
+   288     4x                  ++$emptyReads;
    289
+   290     4x                  if (self::MAX_EMPTY_READS <= $emptyReads) {
+   291     2x                      throw self::stalled($request, $response);
    292                         }
    293
+   294     4x                  continue;
    295                     }
    296
+   297    39x              $emptyReads = 0;
+   298    39x              $buffer .= $chunk;
    299
+   300    39x              while (false !== ($pos = strpos($buffer, "\n", $searched))) {
+   301    35x                  if (self::MAX_LINE_BYTES < $pos) {
+   302     2x                      throw self::lineTooLong($request, $response);
    303                         }
    304
+   305    34x                  $item = self::decodeLine(substr($buffer, 0, $pos), $request, $response);
+   306    29x                  $buffer = substr($buffer, $pos + 1);
+   307    29x                  $searched = 0;
    308
+   309    29x                  if ($item instanceof self) {
+   310    27x                      $linesWithoutResult = 0;
    311
+   312    27x                      yield $item;
    313
+   314    27x                      continue;
    315                         }
    316
+   317     5x                  ++$linesWithoutResult;
    318
+   319     5x                  if (self::MAX_LINES_WITHOUT_RESULT <= $linesWithoutResult) {
+   320     2x                      throw self::withoutResults($request, $response);
    321                         }
    322                     }
    323
+   324    31x              $searched = strlen($buffer);
    325
+   326    31x              if (self::MAX_LINE_BYTES < $searched) {
+   327     2x                  throw self::lineTooLong($request, $response);
    328                     }
    329                 }
    330
+   331    17x          $item = self::decodeLine($buffer, $request, $response);
    332
+   333    14x          if ($item instanceof self) {
    334                     yield $item;
    335                 }
    336             }
    337
    338             /**
    339              * Build the failure for a stream that threw while it was read.
    340              *
    341              * @param HttpRequestInterface  $request  The request that produced the stream
    342              * @param HttpResponseInterface $response The streaming response
    343              * @param string                $class    The class name of what the stream threw (for example RuntimeException)
    344              * @param string                $message  The message of what the stream threw, cut to 8 KiB here
    345              *
    346              * @throws InvalidArgumentException If message translation parameters are invalid
    347              * @throws ReflectionException      If exception location capture fails
    348              *
    349              * @return NetworkException A Request failure whose context holds `message` and `exception`
    350              */
    351             private static function unreadable(
    352                 HttpRequestInterface $request,
    353                 HttpResponseInterface $response,
    354                 string $class,
    355                 #[SensitiveParameter]
    356                 string $message,
    357             ): NetworkException {
+   358     6x          return NetworkError::Request->exception(request: $request, response: $response, context: [
+   359     6x              'message' => RequestRedactor::failureText($message, (string) $request->getUri()),
+   360     6x              'exception' => $class,
+   361     6x          ]);
    362             }
    363
    364             /**
    365              * Build the failure for a stream that sent too many lines in a row without a result.
    366              *
    367              * @param HttpRequestInterface  $request  The request that produced the stream
    368              * @param HttpResponseInterface $response The streaming response
    369              *
    370              * @throws InvalidArgumentException If message translation parameters are invalid
    371              * @throws ReflectionException      If exception location capture fails
    372              *
    373              * @return NetworkException An Unexpected failure whose context message names the line limit
    374              */
    375             private static function withoutResults(
    376                 HttpRequestInterface $request,
    377                 HttpResponseInterface $response,
    378             ): NetworkException {
+   379     2x          return NetworkError::Unexpected->exception(request: $request, response: $response, context: [
+   380     2x              'message' => Translator::trans(
+   381     2x                  Messages::NETWORK_STREAM_NO_RESULTS,
+   382     2x                  ['count' => self::MAX_LINES_WITHOUT_RESULT],
+   383     2x              ),
+   384     2x          ]);
    385             }
    386         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
