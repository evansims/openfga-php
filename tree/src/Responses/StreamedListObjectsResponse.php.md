[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Responses](README.md) / `StreamedListObjectsResponse.php`

# `src/Responses/StreamedListObjectsResponse.php`

**100.0%** of lines covered: 95 of 95.

[View on GitHub](https://github.com/evansims/openfga-php/blob/fab9cf94edd8760e45355f90fc00991942305e7b/src/Responses/StreamedListObjectsResponse.php) at `fab9cf9`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-23 | no change | 100.0% | [#199 feat: item limits on listings; escape server text; correct examples](https://github.com/evansims/openfga-php/pull/199) |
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
     12         use OpenFGA\Exceptions\{
     13             ClientThrowable,
     14             ErrorText,
     15             NetworkError,
     16             NetworkException,
     17             SerializationError,
     18             SerializationException,
     19         };
     20         use OpenFGA\Messages;
     21         use OpenFGA\Network\{RequestManager, RequestRedactor};
     22         use OpenFGA\Schemas\SchemaValidatorInterface;
     23         use OpenFGA\Translation\Translator;
     24         use Override;
     25         use Psr\Http\Message\{
     26             RequestInterface as HttpRequestInterface,
     27             ResponseInterface as HttpResponseInterface,
     28             StreamInterface,
     29         };
     30         use ReflectionException;
     31         use SensitiveParameter;
     32         use Throwable;
     33
     34         use function array_key_exists;
     35         use function is_array;
     36         use function is_int;
     37         use function is_string;
     38         use function json_decode;
     39         use function strlen;
     40         use function strpos;
     41         use function substr;
     42         use function trim;
     43
     44         /**
     45          * Response containing streaming objects that a user has a specific relationship with.
     46          *
     47          * This response processes a streaming HTTP response and yields object identifiers
     48          * as they are received from the server. This allows for memory-efficient processing
     49          * of large result sets without loading the entire dataset into memory.
     50          *
     51          * @see StreamedListObjectsResponseInterface For the complete API specification
     52          * @see https://openfga.dev/api/service#/Relationship%20Queries/StreamedListObjects
     53          */
     54         final readonly class StreamedListObjectsResponse implements StreamedListObjectsResponseInterface
     55         {
     56             /**
     57              * The number of empty reads in a row after which a stream that has not ended counts as stalled.
     58              */
     59             private const int MAX_EMPTY_READS = 100;
     60
     61             /**
     62              * The longest line the stream may send, in bytes, not counting its newline.
     63              */
     64             private const int MAX_LINE_BYTES = 1_048_576;
     65
     66             /**
     67              * The number of complete lines in a row without a result after which the stream fails.
     68              */
     69             private const int MAX_LINES_WITHOUT_RESULT = 100;
     70
     71             /**
     72              * Create a new streamed list objects response instance.
     73              *
     74              * @param string $object The object identifier from the streamed response
     75              */
     76             public function __construct(
     77                 private string $object,
     78             ) {
+    79    38x      }
     80
     81             /**
     82              * @inheritDoc
     83              *
     84              * @throws ClientThrowable          If the response handling fails
     85              * @throws InvalidArgumentException If message translation parameters are invalid
     86              * @throws NetworkException         If the API returns an error response, or, while iterating, the stream carries
     87              *                                  an error frame, stalls, sends 100 lines in a row without a result, or fails
     88              *                                  while it is read
     89              * @throws ReflectionException      If exception location capture fails
     90              * @throws SerializationException   While iterating, if JSON parsing fails or a line is longer than 1 MiB
     91              */
     92             #[Override]
     93             public static function fromResponse(
     94                 HttpResponseInterface $response,
     95                 HttpRequestInterface $request,
     96                 SchemaValidatorInterface $validator,
     97             ): Generator {
+    98    60x          if (200 !== $response->getStatusCode()) {
+    99     9x              RequestManager::handleResponseException(
+   100     9x                  response: $response,
+   101     9x                  request: $request,
+   102     9x              );
    103                 }
    104
+   105    51x          return self::closeWhenAbandoned($response, $request);
    106             }
    107
    108             /**
    109              * @inheritDoc
    110              */
    111             #[Override]
    112             public function getObject(): string
    113             {
+   114    35x          return $this->object;
    115             }
    116
    117             /**
    118              * Yield the streamed objects, and close the response body when the consumer stops early.
    119              *
    120              * The HTTP service keeps the last response, so dropping the generator alone would leave the body, and the
    121              * connection behind it, open until the next request. A stream that was read to its end or that failed is
    122              * left as it is, because the exception carries the response. An exception from close() is dropped: the
    123              * objects already delivered are valid, and there is nothing left to read.
    124              *
    125              * @param HttpResponseInterface $response The streaming response, answered with 200
    126              * @param HttpRequestInterface  $request  The request that produced the stream, attached to any exception
    127              *
    128              * @throws InvalidArgumentException If message translation parameters are invalid
    129              * @throws NetworkException         If the stream carries an error frame, stalls, sends 100 lines in a row
    130              *                                  without a result, or fails while it is read
    131              * @throws ReflectionException      If exception location capture fails
    132              * @throws SerializationException   If JSON parsing fails or a line is longer than 1 MiB
    133              *
    134              * @return Generator<int, StreamedListObjectsResponseInterface> The streamed objects, in the order received
    135              */
    136             private static function closeWhenAbandoned(
    137                 HttpResponseInterface $response,
    138                 HttpRequestInterface $request,
    139             ): Generator {
+   140    51x          $objects = self::stream($response, $request);
    141
    142                 try {
+   143    51x              yield from $objects;
    144                 } finally {
+   145    51x              if ($objects->valid()) {
    146                         try {
+   147     5x                      $response->getBody()->close();
+   148     1x                  } catch (Throwable) {
    149                         }
    150                     }
    151                 }
    152             }
    153
    154             /**
    155              * Decode one line of the stream into a streamed object.
    156              *
    157              * The server sends one JSON document per line: a result carrying an object
    158              * identifier, or an error frame when it stops part-way through the stream.
    159              * An error frame becomes an exception so a failed stream is never mistaken
    160              * for the end of the results. The frame's message and string code, or the line
    161              * itself when it is not JSON, have their control characters escaped and are cut to 8 KiB before
    162              * they go into the exception.
    163              *
    164              * @param string                $line     The raw line from the stream, with or without surrounding whitespace
    165              * @param HttpRequestInterface  $request  The request that produced the stream, attached to any exception
    166              * @param HttpResponseInterface $response The streaming response, attached to any exception
    167              *
    168              * @throws InvalidArgumentException If message translation parameters are invalid
    169              * @throws NetworkException         If the line is an error frame sent by the server
    170              * @throws ReflectionException      If exception location capture fails
    171              * @throws SerializationException   If the line is not valid JSON
    172              *
    173              * @return ?self The streamed object, or null for a line that is neither a result nor an error
    174              */
    175             private static function decodeLine(string $line, HttpRequestInterface $request, HttpResponseInterface $response): ?self
    176             {
+   177    47x          $line = trim($line);
    178
+   179    47x          if ('' === $line) {
+   180    18x              return null;
    181                 }
    182
    183                 try {
+   184    45x              $data = json_decode($line, true, 512, JSON_THROW_ON_ERROR);
+   185     3x          } catch (JsonException $jsonException) {
+   186     3x              $failure = SerializationError::Response->exception(
+   187     3x                  request: $request,
+   188     3x                  response: $response,
+   189     3x                  context: ['line' => ErrorText::cut($line), 'error' => $jsonException->getMessage()],
+   190     3x                  prev: $jsonException,
+   191     3x              );
    192
+   193     3x              throw $failure;
    194                 }
    195
+   196    43x          if (! is_array($data)) {
    197                     return null;
    198                 }
    199
+   200    43x          if (array_key_exists('error', $data)) {
+   201     9x              $error = is_array($data['error']) ? $data['error'] : [];
+   202     9x              $message = '';
+   203     9x              $code = null;
    204
+   205     9x              if (isset($error['message']) && is_string($error['message'])) {
+   206     8x                  $message = ErrorText::cut($error['message']);
    207                     }
    208
+   209     9x              if (isset($error['code']) && (is_string($error['code']) || is_int($error['code']))) {
+   210     9x                  $code = is_string($error['code']) ? ErrorText::cut($error['code']) : $error['code'];
    211                     }
    212
+   213     9x              $context = ['message' => $message, 'code' => $code];
    214
+   215     9x              throw NetworkError::Unexpected->exception(request: $request, response: $response, context: $context);
    216                 }
    217
+   218    38x          if (isset($data['result']) && is_array($data['result']) && isset($data['result']['object']) && is_string($data['result']['object'])) {
+   219    37x              return new self($data['result']['object']);
    220                 }
    221
+   222     3x          return null;
    223             }
    224
    225             /**
    226              * Build the failure for a line longer than the limit.
    227              *
    228              * @param HttpRequestInterface  $request  The request that produced the stream
    229              * @param HttpResponseInterface $response The streaming response
    230              *
    231              * @throws InvalidArgumentException If message translation parameters are invalid
    232              * @throws ReflectionException      If exception location capture fails
    233              *
    234              * @return SerializationException A Response failure whose context message names the line limit
    235              */
    236             private static function lineTooLong(
    237                 HttpRequestInterface $request,
    238                 HttpResponseInterface $response,
    239             ): SerializationException {
+   240     4x          return SerializationError::Response->exception(request: $request, response: $response, context: [
+   241     4x              'message' => Translator::trans(Messages::NETWORK_STREAM_LINE_TOO_LARGE, ['limit' => self::MAX_LINE_BYTES]),
+   242     4x          ]);
    243             }
    244
    245             /**
    246              * Read the next chunk of the stream, or null once the stream has ended.
    247              *
    248              * An empty chunk means the stream has not ended but had nothing to give. When the
    249              * stream also reports that its read timed out, the stream counts as stalled at once.
    250              * Whatever the stream throws becomes a Request failure that carries the thrown class
    251              * name and its message cut to 8 KiB, and not the thrown exception itself.
    252              *
    253              * @param StreamInterface       $body     The body of the streaming response
    254              * @param HttpRequestInterface  $request  The request that produced the stream
    255              * @param HttpResponseInterface $response The streaming response
    256              *
    257              * @throws InvalidArgumentException If message translation parameters are invalid
    258              * @throws NetworkException         If the stream throws, or reports a timeout on an empty read
    259              * @throws ReflectionException      If exception location capture fails
    260              *
    261              * @return ?string The bytes read, possibly none, or null at the end of the stream
    262              */
    263             private static function nextChunk(
    264                 StreamInterface $body,
    265                 HttpRequestInterface $request,
    266                 HttpResponseInterface $response,
    267             ): ?string {
    268                 try {
+   269    51x              if ($body->eof()) {
+   270    20x                  return null;
    271                     }
    272
+   273    50x              $chunk = $body->read(1024);
+   274    49x              $timedOut = '' === $chunk && true === $body->getMetadata('timed_out');
+   275     8x          } catch (Throwable $throwable) {
+   276     8x              throw self::unreadable($request, $response, $throwable::class, $throwable->getMessage());
    277                 }
    278
+   279    49x          if ($timedOut) {
+   280     1x              throw self::stalled($request, $response);
    281                 }
    282
+   283    49x          return $chunk;
    284             }
    285
    286             /**
    287              * Build the failure for a stream that stopped sending before it ended.
    288              *
    289              * @param HttpRequestInterface  $request  The request that produced the stream
    290              * @param HttpResponseInterface $response The streaming response
    291              *
    292              * @throws InvalidArgumentException If message translation parameters are invalid
    293              * @throws ReflectionException      If exception location capture fails
    294              *
    295              * @return NetworkException A Request failure whose message says the stream stopped
    296              */
    297             private static function stalled(HttpRequestInterface $request, HttpResponseInterface $response): NetworkException
    298             {
+   299     3x          return NetworkError::Request->exception(request: $request, response: $response, context: [
+   300     3x              'message' => Translator::trans(Messages::NETWORK_STREAM_STALLED),
+   301     3x          ]);
    302             }
    303
    304             /**
    305              * Read the stream line by line and yield each result as it arrives.
    306              *
    307              * Results already yielded stay delivered when the stream fails later. A stream that
    308              * returns nothing 100 times in a row without ending counts as stalled, and one that sends 100 complete
    309              * lines in a row without a result fails.
    310              *
    311              * @param HttpResponseInterface $response The streaming response, answered with 200
    312              * @param HttpRequestInterface  $request  The request that produced the stream, attached to any exception
    313              *
    314              * @throws InvalidArgumentException If message translation parameters are invalid
    315              * @throws NetworkException         If the stream carries an error frame, stalls, sends 100 lines in a row
    316              *                                  without a result, or fails while it is read
    317              * @throws ReflectionException      If exception location capture fails
    318              * @throws SerializationException   If JSON parsing fails or a line is longer than 1 MiB
    319              *
    320              * @return Generator<int, StreamedListObjectsResponseInterface> The streamed objects, in the order received
    321              */
    322             private static function stream(HttpResponseInterface $response, HttpRequestInterface $request): Generator
    323             {
+   324    51x          $body = $response->getBody();
+   325    51x          $buffer = '';
+   326    51x          $searched = 0;
+   327    51x          $emptyReads = 0;
+   328    51x          $linesWithoutResult = 0;
    329
+   330    51x          while (null !== ($chunk = self::nextChunk($body, $request, $response))) {
+   331    49x              if ('' === $chunk) {
+   332     4x                  ++$emptyReads;
    333
+   334     4x                  if (self::MAX_EMPTY_READS <= $emptyReads) {
+   335     2x                      throw self::stalled($request, $response);
    336                         }
    337
+   338     4x                  continue;
    339                     }
    340
+   341    49x              $emptyReads = 0;
+   342    49x              $buffer .= $chunk;
    343
+   344    49x              while (false !== ($pos = strpos($buffer, "\n", $searched))) {
+   345    45x                  if (self::MAX_LINE_BYTES < $pos) {
+   346     2x                      throw self::lineTooLong($request, $response);
    347                         }
    348
+   349    44x                  $item = self::decodeLine(substr($buffer, 0, $pos), $request, $response);
+   350    39x                  $buffer = substr($buffer, $pos + 1);
+   351    39x                  $searched = 0;
    352
+   353    39x                  if ($item instanceof self) {
+   354    37x                      $linesWithoutResult = 0;
    355
+   356    37x                      yield $item;
    357
+   358    34x                      continue;
    359                         }
    360
+   361     5x                  ++$linesWithoutResult;
    362
+   363     5x                  if (self::MAX_LINES_WITHOUT_RESULT <= $linesWithoutResult) {
+   364     2x                      throw self::withoutResults($request, $response);
    365                         }
    366                     }
    367
+   368    37x              $searched = strlen($buffer);
    369
+   370    37x              if (self::MAX_LINE_BYTES < $searched) {
+   371     2x                  throw self::lineTooLong($request, $response);
    372                     }
    373                 }
    374
+   375    20x          $item = self::decodeLine($buffer, $request, $response);
    376
+   377    17x          if ($item instanceof self) {
    378                     yield $item;
    379                 }
    380             }
    381
    382             /**
    383              * Build the failure for a stream that threw while it was read.
    384              *
    385              * @param HttpRequestInterface  $request  The request that produced the stream
    386              * @param HttpResponseInterface $response The streaming response
    387              * @param string                $class    The class name of what the stream threw (for example RuntimeException)
    388              * @param string                $message  The message of what the stream threw, cut to 8 KiB here
    389              *
    390              * @throws InvalidArgumentException If message translation parameters are invalid
    391              * @throws ReflectionException      If exception location capture fails
    392              *
    393              * @return NetworkException A Request failure whose context holds `message` and `exception`
    394              */
    395             private static function unreadable(
    396                 HttpRequestInterface $request,
    397                 HttpResponseInterface $response,
    398                 string $class,
    399                 #[SensitiveParameter]
    400                 string $message,
    401             ): NetworkException {
+   402     8x          return NetworkError::Request->exception(request: $request, response: $response, context: [
+   403     8x              'message' => RequestRedactor::failureText($message, (string) $request->getUri()),
+   404     8x              'exception' => $class,
+   405     8x          ]);
    406             }
    407
    408             /**
    409              * Build the failure for a stream that sent too many lines in a row without a result.
    410              *
    411              * @param HttpRequestInterface  $request  The request that produced the stream
    412              * @param HttpResponseInterface $response The streaming response
    413              *
    414              * @throws InvalidArgumentException If message translation parameters are invalid
    415              * @throws ReflectionException      If exception location capture fails
    416              *
    417              * @return NetworkException An Unexpected failure whose context message names the line limit
    418              */
    419             private static function withoutResults(
    420                 HttpRequestInterface $request,
    421                 HttpResponseInterface $response,
    422             ): NetworkException {
+   423     2x          return NetworkError::Unexpected->exception(request: $request, response: $response, context: [
+   424     2x              'message' => Translator::trans(
+   425     2x                  Messages::NETWORK_STREAM_NO_RESULTS,
+   426     2x                  ['count' => self::MAX_LINES_WITHOUT_RESULT],
+   427     2x              ),
+   428     2x          ]);
    429             }
    430         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
