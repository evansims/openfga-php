[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Responses](README.md) / `StreamedListObjectsResponse.php`

# `src/Responses/StreamedListObjectsResponse.php`

**100.0%** of lines covered: 90 of 90.

[View on GitHub](https://github.com/evansims/openfga-php/blob/15127cddcf7bde5100df88922aa482040319b7bf/src/Responses/StreamedListObjectsResponse.php) at `15127cd`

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
+    79    28x      }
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
+    98    50x          if (200 !== $response->getStatusCode()) {
+    99     9x              RequestManager::handleResponseException(
+   100     9x                  response: $response,
+   101     9x                  request: $request,
+   102     9x              );
    103                 }
    104
+   105    41x          return self::stream($response, $request);
    106             }
    107
    108             /**
    109              * @inheritDoc
    110              */
    111             #[Override]
    112             public function getObject(): string
    113             {
+   114    26x          return $this->object;
    115             }
    116
    117             /**
    118              * Decode one line of the stream into a streamed object.
    119              *
    120              * The server sends one JSON document per line: a result carrying an object
    121              * identifier, or an error frame when it stops part-way through the stream.
    122              * An error frame becomes an exception so a failed stream is never mistaken
    123              * for the end of the results. The frame's message and string code, or the line
    124              * itself when it is not JSON, have their control characters escaped and are cut to 8 KiB before
    125              * they go into the exception.
    126              *
    127              * @param string                $line     The raw line from the stream, with or without surrounding whitespace
    128              * @param HttpRequestInterface  $request  The request that produced the stream, attached to any exception
    129              * @param HttpResponseInterface $response The streaming response, attached to any exception
    130              *
    131              * @throws InvalidArgumentException If message translation parameters are invalid
    132              * @throws NetworkException         If the line is an error frame sent by the server
    133              * @throws ReflectionException      If exception location capture fails
    134              * @throws SerializationException   If the line is not valid JSON
    135              *
    136              * @return ?self The streamed object, or null for a line that is neither a result nor an error
    137              */
    138             private static function decodeLine(string $line, HttpRequestInterface $request, HttpResponseInterface $response): ?self
    139             {
+   140    37x          $line = trim($line);
    141
+   142    37x          if ('' === $line) {
+   143    15x              return null;
    144                 }
    145
    146                 try {
+   147    35x              $data = json_decode($line, true, 512, JSON_THROW_ON_ERROR);
+   148     3x          } catch (JsonException $jsonException) {
+   149     3x              $failure = SerializationError::Response->exception(
+   150     3x                  request: $request,
+   151     3x                  response: $response,
+   152     3x                  context: ['line' => ErrorText::cut($line), 'error' => $jsonException->getMessage()],
+   153     3x                  prev: $jsonException,
+   154     3x              );
    155
+   156     3x              throw $failure;
    157                 }
    158
+   159    33x          if (! is_array($data)) {
    160                     return null;
    161                 }
    162
+   163    33x          if (array_key_exists('error', $data)) {
+   164     9x              $error = is_array($data['error']) ? $data['error'] : [];
+   165     9x              $message = '';
+   166     9x              $code = null;
    167
+   168     9x              if (isset($error['message']) && is_string($error['message'])) {
+   169     8x                  $message = ErrorText::cut($error['message']);
    170                     }
    171
+   172     9x              if (isset($error['code']) && (is_string($error['code']) || is_int($error['code']))) {
+   173     9x                  $code = is_string($error['code']) ? ErrorText::cut($error['code']) : $error['code'];
    174                     }
    175
+   176     9x              $context = ['message' => $message, 'code' => $code];
    177
+   178     9x              throw NetworkError::Unexpected->exception(request: $request, response: $response, context: $context);
    179                 }
    180
+   181    28x          if (isset($data['result']) && is_array($data['result']) && isset($data['result']['object']) && is_string($data['result']['object'])) {
+   182    27x              return new self($data['result']['object']);
    183                 }
    184
+   185     3x          return null;
    186             }
    187
    188             /**
    189              * Build the failure for a line longer than the limit.
    190              *
    191              * @param HttpRequestInterface  $request  The request that produced the stream
    192              * @param HttpResponseInterface $response The streaming response
    193              *
    194              * @throws InvalidArgumentException If message translation parameters are invalid
    195              * @throws ReflectionException      If exception location capture fails
    196              *
    197              * @return SerializationException A Response failure whose context message names the line limit
    198              */
    199             private static function lineTooLong(
    200                 HttpRequestInterface $request,
    201                 HttpResponseInterface $response,
    202             ): SerializationException {
+   203     4x          return SerializationError::Response->exception(request: $request, response: $response, context: [
+   204     4x              'message' => Translator::trans(Messages::NETWORK_STREAM_LINE_TOO_LARGE, ['limit' => self::MAX_LINE_BYTES]),
+   205     4x          ]);
    206             }
    207
    208             /**
    209              * Read the next chunk of the stream, or null once the stream has ended.
    210              *
    211              * An empty chunk means the stream has not ended but had nothing to give. When the
    212              * stream also reports that its read timed out, the stream counts as stalled at once.
    213              * Whatever the stream throws becomes a Request failure that carries the thrown class
    214              * name and its message cut to 8 KiB, and not the thrown exception itself.
    215              *
    216              * @param StreamInterface       $body     The body of the streaming response
    217              * @param HttpRequestInterface  $request  The request that produced the stream
    218              * @param HttpResponseInterface $response The streaming response
    219              *
    220              * @throws InvalidArgumentException If message translation parameters are invalid
    221              * @throws NetworkException         If the stream throws, or reports a timeout on an empty read
    222              * @throws ReflectionException      If exception location capture fails
    223              *
    224              * @return ?string The bytes read, possibly none, or null at the end of the stream
    225              */
    226             private static function nextChunk(
    227                 StreamInterface $body,
    228                 HttpRequestInterface $request,
    229                 HttpResponseInterface $response,
    230             ): ?string {
    231                 try {
+   232    41x              if ($body->eof()) {
+   233    17x                  return null;
    234                     }
    235
+   236    40x              $chunk = $body->read(1024);
+   237    39x              $timedOut = '' === $chunk && true === $body->getMetadata('timed_out');
+   238     6x          } catch (Throwable $throwable) {
+   239     6x              throw self::unreadable($request, $response, $throwable::class, $throwable->getMessage());
    240                 }
    241
+   242    39x          if ($timedOut) {
+   243     1x              throw self::stalled($request, $response);
    244                 }
    245
+   246    39x          return $chunk;
    247             }
    248
    249             /**
    250              * Build the failure for a stream that stopped sending before it ended.
    251              *
    252              * @param HttpRequestInterface  $request  The request that produced the stream
    253              * @param HttpResponseInterface $response The streaming response
    254              *
    255              * @throws InvalidArgumentException If message translation parameters are invalid
    256              * @throws ReflectionException      If exception location capture fails
    257              *
    258              * @return NetworkException A Request failure whose message says the stream stopped
    259              */
    260             private static function stalled(HttpRequestInterface $request, HttpResponseInterface $response): NetworkException
    261             {
+   262     3x          return NetworkError::Request->exception(request: $request, response: $response, context: [
+   263     3x              'message' => Translator::trans(Messages::NETWORK_STREAM_STALLED),
+   264     3x          ]);
    265             }
    266
    267             /**
    268              * Read the stream line by line and yield each result as it arrives.
    269              *
    270              * Results already yielded stay delivered when the stream fails later. A stream that
    271              * returns nothing 100 times in a row without ending counts as stalled, and one that sends 100 complete
    272              * lines in a row without a result fails.
    273              *
    274              * @param HttpResponseInterface $response The streaming response, answered with 200
    275              * @param HttpRequestInterface  $request  The request that produced the stream, attached to any exception
    276              *
    277              * @throws InvalidArgumentException If message translation parameters are invalid
    278              * @throws NetworkException         If the stream carries an error frame, stalls, sends 100 lines in a row
    279              *                                  without a result, or fails while it is read
    280              * @throws ReflectionException      If exception location capture fails
    281              * @throws SerializationException   If JSON parsing fails or a line is longer than 1 MiB
    282              *
    283              * @return Generator<int, StreamedListObjectsResponseInterface> The streamed objects, in the order received
    284              */
    285             private static function stream(HttpResponseInterface $response, HttpRequestInterface $request): Generator
    286             {
+   287    41x          $body = $response->getBody();
+   288    41x          $buffer = '';
+   289    41x          $searched = 0;
+   290    41x          $emptyReads = 0;
+   291    41x          $linesWithoutResult = 0;
    292
+   293    41x          while (null !== ($chunk = self::nextChunk($body, $request, $response))) {
+   294    39x              if ('' === $chunk) {
+   295     4x                  ++$emptyReads;
    296
+   297     4x                  if (self::MAX_EMPTY_READS <= $emptyReads) {
+   298     2x                      throw self::stalled($request, $response);
    299                         }
    300
+   301     4x                  continue;
    302                     }
    303
+   304    39x              $emptyReads = 0;
+   305    39x              $buffer .= $chunk;
    306
+   307    39x              while (false !== ($pos = strpos($buffer, "\n", $searched))) {
+   308    35x                  if (self::MAX_LINE_BYTES < $pos) {
+   309     2x                      throw self::lineTooLong($request, $response);
    310                         }
    311
+   312    34x                  $item = self::decodeLine(substr($buffer, 0, $pos), $request, $response);
+   313    29x                  $buffer = substr($buffer, $pos + 1);
+   314    29x                  $searched = 0;
    315
+   316    29x                  if ($item instanceof self) {
+   317    27x                      $linesWithoutResult = 0;
    318
+   319    27x                      yield $item;
    320
+   321    27x                      continue;
    322                         }
    323
+   324     5x                  ++$linesWithoutResult;
    325
+   326     5x                  if (self::MAX_LINES_WITHOUT_RESULT <= $linesWithoutResult) {
+   327     2x                      throw self::withoutResults($request, $response);
    328                         }
    329                     }
    330
+   331    31x              $searched = strlen($buffer);
    332
+   333    31x              if (self::MAX_LINE_BYTES < $searched) {
+   334     2x                  throw self::lineTooLong($request, $response);
    335                     }
    336                 }
    337
+   338    17x          $item = self::decodeLine($buffer, $request, $response);
    339
+   340    14x          if ($item instanceof self) {
    341                     yield $item;
    342                 }
    343             }
    344
    345             /**
    346              * Build the failure for a stream that threw while it was read.
    347              *
    348              * @param HttpRequestInterface  $request  The request that produced the stream
    349              * @param HttpResponseInterface $response The streaming response
    350              * @param string                $class    The class name of what the stream threw (for example RuntimeException)
    351              * @param string                $message  The message of what the stream threw, cut to 8 KiB here
    352              *
    353              * @throws InvalidArgumentException If message translation parameters are invalid
    354              * @throws ReflectionException      If exception location capture fails
    355              *
    356              * @return NetworkException A Request failure whose context holds `message` and `exception`
    357              */
    358             private static function unreadable(
    359                 HttpRequestInterface $request,
    360                 HttpResponseInterface $response,
    361                 string $class,
    362                 #[SensitiveParameter]
    363                 string $message,
    364             ): NetworkException {
+   365     6x          return NetworkError::Request->exception(request: $request, response: $response, context: [
+   366     6x              'message' => RequestRedactor::failureText($message, (string) $request->getUri()),
+   367     6x              'exception' => $class,
+   368     6x          ]);
    369             }
    370
    371             /**
    372              * Build the failure for a stream that sent too many lines in a row without a result.
    373              *
    374              * @param HttpRequestInterface  $request  The request that produced the stream
    375              * @param HttpResponseInterface $response The streaming response
    376              *
    377              * @throws InvalidArgumentException If message translation parameters are invalid
    378              * @throws ReflectionException      If exception location capture fails
    379              *
    380              * @return NetworkException An Unexpected failure whose context message names the line limit
    381              */
    382             private static function withoutResults(
    383                 HttpRequestInterface $request,
    384                 HttpResponseInterface $response,
    385             ): NetworkException {
+   386     2x          return NetworkError::Unexpected->exception(request: $request, response: $response, context: [
+   387     2x              'message' => Translator::trans(
+   388     2x                  Messages::NETWORK_STREAM_NO_RESULTS,
+   389     2x                  ['count' => self::MAX_LINES_WITHOUT_RESULT],
+   390     2x              ),
+   391     2x          ]);
    392             }
    393         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
