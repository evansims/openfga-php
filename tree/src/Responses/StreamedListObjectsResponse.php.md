[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Responses](README.md) / `StreamedListObjectsResponse.php`

# `src/Responses/StreamedListObjectsResponse.php`

**100.0%** of lines covered: 90 of 90.

[View on GitHub](https://github.com/evansims/openfga-php/blob/3e3e6b4db0466c6a253835d5cd7c16b6f6e3e693/src/Responses/StreamedListObjectsResponse.php) at `3e3e6b4`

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
     14         use OpenFGA\Network\{ErrorText, RequestManager};
     15         use OpenFGA\Schemas\SchemaValidatorInterface;
     16         use OpenFGA\Translation\Translator;
     17         use Override;
     18         use Psr\Http\Message\{
     19             RequestInterface as HttpRequestInterface,
     20             ResponseInterface as HttpResponseInterface,
     21             StreamInterface,
     22         };
     23         use ReflectionException;
     24         use Throwable;
     25
     26         use function array_key_exists;
     27         use function is_array;
     28         use function is_int;
     29         use function is_string;
     30         use function json_decode;
     31         use function strlen;
     32         use function strpos;
     33         use function substr;
     34         use function trim;
     35
     36         /**
     37          * Response containing streaming objects that a user has a specific relationship with.
     38          *
     39          * This response processes a streaming HTTP response and yields object identifiers
     40          * as they are received from the server. This allows for memory-efficient processing
     41          * of large result sets without loading the entire dataset into memory.
     42          *
     43          * @see StreamedListObjectsResponseInterface For the complete API specification
     44          * @see https://openfga.dev/api/service#/Relationship%20Queries/StreamedListObjects
     45          */
     46         final readonly class StreamedListObjectsResponse implements StreamedListObjectsResponseInterface
     47         {
     48             /**
     49              * The number of empty reads in a row after which a stream that has not ended counts as stalled.
     50              */
     51             private const int MAX_EMPTY_READS = 100;
     52
     53             /**
     54              * The longest line the stream may send, in bytes, not counting its newline.
     55              */
     56             private const int MAX_LINE_BYTES = 1_048_576;
     57
     58             /**
     59              * The number of complete lines in a row without a result after which the stream fails.
     60              */
     61             private const int MAX_LINES_WITHOUT_RESULT = 100;
     62
     63             /**
     64              * Create a new streamed list objects response instance.
     65              *
     66              * @param string $object The object identifier from the streamed response
     67              */
     68             public function __construct(
     69                 private string $object,
     70             ) {
+    71    27x      }
     72
     73             /**
     74              * @inheritDoc
     75              *
     76              * @throws ClientThrowable          If the response handling fails
     77              * @throws InvalidArgumentException If message translation parameters are invalid
     78              * @throws NetworkException         If the API returns an error response, or, while iterating, the stream carries
     79              *                                  an error frame, stalls, sends 100 lines in a row without a result, or fails
     80              *                                  while it is read
     81              * @throws ReflectionException      If exception location capture fails
     82              * @throws SerializationException   While iterating, if JSON parsing fails or a line is longer than 1 MiB
     83              */
     84             #[Override]
     85             public static function fromResponse(
     86                 HttpResponseInterface $response,
     87                 HttpRequestInterface $request,
     88                 SchemaValidatorInterface $validator,
     89             ): Generator {
+    90    46x          if (200 !== $response->getStatusCode()) {
+    91     9x              RequestManager::handleResponseException(
+    92     9x                  response: $response,
+    93     9x                  request: $request,
+    94     9x              );
     95                 }
     96
+    97    37x          return self::stream($response, $request);
     98             }
     99
    100             /**
    101              * @inheritDoc
    102              */
    103             #[Override]
    104             public function getObject(): string
    105             {
+   106    25x          return $this->object;
    107             }
    108
    109             /**
    110              * Decode one line of the stream into a streamed object.
    111              *
    112              * The server sends one JSON document per line: a result carrying an object
    113              * identifier, or an error frame when it stops part-way through the stream.
    114              * An error frame becomes an exception so a failed stream is never mistaken
    115              * for the end of the results. The frame's message and string code, or the line
    116              * itself when it is not JSON, are cut to 8 KiB before they go into the exception's context.
    117              *
    118              * @param string                $line     The raw line from the stream, with or without surrounding whitespace
    119              * @param HttpRequestInterface  $request  The request that produced the stream, attached to any exception
    120              * @param HttpResponseInterface $response The streaming response, attached to any exception
    121              *
    122              * @throws InvalidArgumentException If message translation parameters are invalid
    123              * @throws NetworkException         If the line is an error frame sent by the server
    124              * @throws ReflectionException      If exception location capture fails
    125              * @throws SerializationException   If the line is not valid JSON
    126              *
    127              * @return ?self The streamed object, or null for a line that is neither a result nor an error
    128              */
    129             private static function decodeLine(string $line, HttpRequestInterface $request, HttpResponseInterface $response): ?self
    130             {
+   131    34x          $line = trim($line);
    132
+   133    34x          if ('' === $line) {
+   134    14x              return null;
    135                 }
    136
    137                 try {
+   138    32x              $data = json_decode($line, true, 512, JSON_THROW_ON_ERROR);
+   139     2x          } catch (JsonException $jsonException) {
+   140     2x              $failure = SerializationError::Response->exception(
+   141     2x                  request: $request,
+   142     2x                  response: $response,
+   143     2x                  context: ['line' => ErrorText::cut($line), 'error' => $jsonException->getMessage()],
+   144     2x                  prev: $jsonException,
+   145     2x              );
    146
+   147     2x              throw $failure;
    148                 }
    149
+   150    31x          if (! is_array($data)) {
    151                     return null;
    152                 }
    153
+   154    31x          if (array_key_exists('error', $data)) {
+   155     8x              $error = is_array($data['error']) ? $data['error'] : [];
+   156     8x              $message = '';
+   157     8x              $code = null;
    158
+   159     8x              if (isset($error['message']) && is_string($error['message'])) {
+   160     7x                  $message = ErrorText::cut($error['message']);
    161                     }
    162
+   163     8x              if (isset($error['code']) && (is_string($error['code']) || is_int($error['code']))) {
+   164     8x                  $code = is_string($error['code']) ? ErrorText::cut($error['code']) : $error['code'];
    165                     }
    166
+   167     8x              $context = ['message' => $message, 'code' => $code];
    168
+   169     8x              throw NetworkError::Unexpected->exception(request: $request, response: $response, context: $context);
    170                 }
    171
+   172    27x          if (isset($data['result']) && is_array($data['result']) && isset($data['result']['object']) && is_string($data['result']['object'])) {
+   173    26x              return new self($data['result']['object']);
    174                 }
    175
+   176     3x          return null;
    177             }
    178
    179             /**
    180              * Build the failure for a line longer than the limit.
    181              *
    182              * @param HttpRequestInterface  $request  The request that produced the stream
    183              * @param HttpResponseInterface $response The streaming response
    184              *
    185              * @throws InvalidArgumentException If message translation parameters are invalid
    186              * @throws ReflectionException      If exception location capture fails
    187              *
    188              * @return SerializationException A Response failure whose context message names the line limit
    189              */
    190             private static function lineTooLong(
    191                 HttpRequestInterface $request,
    192                 HttpResponseInterface $response,
    193             ): SerializationException {
+   194     4x          return SerializationError::Response->exception(request: $request, response: $response, context: [
+   195     4x              'message' => Translator::trans(Messages::NETWORK_STREAM_LINE_TOO_LARGE, ['limit' => self::MAX_LINE_BYTES]),
+   196     4x          ]);
    197             }
    198
    199             /**
    200              * Read the next chunk of the stream, or null once the stream has ended.
    201              *
    202              * An empty chunk means the stream has not ended but had nothing to give. When the
    203              * stream also reports that its read timed out, the stream counts as stalled at once.
    204              * Whatever the stream throws becomes a Request failure that carries the thrown class
    205              * name and its message cut to 8 KiB, and not the thrown exception itself.
    206              *
    207              * @param StreamInterface       $body     The body of the streaming response
    208              * @param HttpRequestInterface  $request  The request that produced the stream
    209              * @param HttpResponseInterface $response The streaming response
    210              *
    211              * @throws InvalidArgumentException If message translation parameters are invalid
    212              * @throws NetworkException         If the stream throws, or reports a timeout on an empty read
    213              * @throws ReflectionException      If exception location capture fails
    214              *
    215              * @return ?string The bytes read, possibly none, or null at the end of the stream
    216              */
    217             private static function nextChunk(
    218                 StreamInterface $body,
    219                 HttpRequestInterface $request,
    220                 HttpResponseInterface $response,
    221             ): ?string {
    222                 try {
+   223    37x              if ($body->eof()) {
+   224    14x                  return null;
    225                     }
    226
+   227    36x              $chunk = $body->read(1024);
+   228    36x              $timedOut = '' === $chunk && true === $body->getMetadata('timed_out');
+   229     5x          } catch (Throwable $throwable) {
+   230     5x              throw self::unreadable($request, $response, $throwable::class, $throwable->getMessage());
    231                 }
    232
+   233    36x          if ($timedOut) {
+   234     1x              throw self::stalled($request, $response);
    235                 }
    236
+   237    36x          return $chunk;
    238             }
    239
    240             /**
    241              * Build the failure for a stream that stopped sending before it ended.
    242              *
    243              * @param HttpRequestInterface  $request  The request that produced the stream
    244              * @param HttpResponseInterface $response The streaming response
    245              *
    246              * @throws InvalidArgumentException If message translation parameters are invalid
    247              * @throws ReflectionException      If exception location capture fails
    248              *
    249              * @return NetworkException A Request failure whose message says the stream stopped
    250              */
    251             private static function stalled(HttpRequestInterface $request, HttpResponseInterface $response): NetworkException
    252             {
+   253     3x          return NetworkError::Request->exception(request: $request, response: $response, context: [
+   254     3x              'message' => Translator::trans(Messages::NETWORK_STREAM_STALLED),
+   255     3x          ]);
    256             }
    257
    258             /**
    259              * Read the stream line by line and yield each result as it arrives.
    260              *
    261              * Results already yielded stay delivered when the stream fails later. A stream that
    262              * returns nothing 100 times in a row without ending counts as stalled, and one that sends 100 complete
    263              * lines in a row without a result fails.
    264              *
    265              * @param HttpResponseInterface $response The streaming response, answered with 200
    266              * @param HttpRequestInterface  $request  The request that produced the stream, attached to any exception
    267              *
    268              * @throws InvalidArgumentException If message translation parameters are invalid
    269              * @throws NetworkException         If the stream carries an error frame, stalls, sends 100 lines in a row
    270              *                                  without a result, or fails while it is read
    271              * @throws ReflectionException      If exception location capture fails
    272              * @throws SerializationException   If JSON parsing fails or a line is longer than 1 MiB
    273              *
    274              * @return Generator<int, StreamedListObjectsResponseInterface> The streamed objects, in the order received
    275              */
    276             private static function stream(HttpResponseInterface $response, HttpRequestInterface $request): Generator
    277             {
+   278    37x          $body = $response->getBody();
+   279    37x          $buffer = '';
+   280    37x          $searched = 0;
+   281    37x          $emptyReads = 0;
+   282    37x          $linesWithoutResult = 0;
    283
+   284    37x          while (null !== ($chunk = self::nextChunk($body, $request, $response))) {
+   285    36x              if ('' === $chunk) {
+   286     4x                  ++$emptyReads;
    287
+   288     4x                  if (self::MAX_EMPTY_READS <= $emptyReads) {
+   289     2x                      throw self::stalled($request, $response);
    290                         }
    291
+   292     4x                  continue;
    293                     }
    294
+   295    36x              $emptyReads = 0;
+   296    36x              $buffer .= $chunk;
    297
+   298    36x              while (false !== ($pos = strpos($buffer, "\n", $searched))) {
+   299    34x                  if (self::MAX_LINE_BYTES < $pos) {
+   300     2x                      throw self::lineTooLong($request, $response);
    301                         }
    302
+   303    33x                  $item = self::decodeLine(substr($buffer, 0, $pos), $request, $response);
+   304    28x                  $buffer = substr($buffer, $pos + 1);
+   305    28x                  $searched = 0;
    306
+   307    28x                  if ($item instanceof self) {
+   308    26x                      $linesWithoutResult = 0;
    309
+   310    26x                      yield $item;
    311
+   312    26x                      continue;
    313                         }
    314
+   315     5x                  ++$linesWithoutResult;
    316
+   317     5x                  if (self::MAX_LINES_WITHOUT_RESULT <= $linesWithoutResult) {
+   318     2x                      throw self::withoutResults($request, $response);
    319                         }
    320                     }
    321
+   322    28x              $searched = strlen($buffer);
    323
+   324    28x              if (self::MAX_LINE_BYTES < $searched) {
+   325     2x                  throw self::lineTooLong($request, $response);
    326                     }
    327                 }
    328
+   329    14x          $item = self::decodeLine($buffer, $request, $response);
    330
+   331    13x          if ($item instanceof self) {
    332                     yield $item;
    333                 }
    334             }
    335
    336             /**
    337              * Build the failure for a stream that threw while it was read.
    338              *
    339              * @param HttpRequestInterface  $request  The request that produced the stream
    340              * @param HttpResponseInterface $response The streaming response
    341              * @param string                $class    The class name of what the stream threw (for example RuntimeException)
    342              * @param string                $message  The message of what the stream threw, cut to 8 KiB here
    343              *
    344              * @throws InvalidArgumentException If message translation parameters are invalid
    345              * @throws ReflectionException      If exception location capture fails
    346              *
    347              * @return NetworkException A Request failure whose context holds `message` and `exception`
    348              */
    349             private static function unreadable(
    350                 HttpRequestInterface $request,
    351                 HttpResponseInterface $response,
    352                 string $class,
    353                 string $message,
    354             ): NetworkException {
+   355     5x          return NetworkError::Request->exception(request: $request, response: $response, context: [
+   356     5x              'message' => ErrorText::cut($message),
+   357     5x              'exception' => $class,
+   358     5x          ]);
    359             }
    360
    361             /**
    362              * Build the failure for a stream that sent too many lines in a row without a result.
    363              *
    364              * @param HttpRequestInterface  $request  The request that produced the stream
    365              * @param HttpResponseInterface $response The streaming response
    366              *
    367              * @throws InvalidArgumentException If message translation parameters are invalid
    368              * @throws ReflectionException      If exception location capture fails
    369              *
    370              * @return NetworkException An Unexpected failure whose context message names the line limit
    371              */
    372             private static function withoutResults(
    373                 HttpRequestInterface $request,
    374                 HttpResponseInterface $response,
    375             ): NetworkException {
+   376     2x          return NetworkError::Unexpected->exception(request: $request, response: $response, context: [
+   377     2x              'message' => Translator::trans(
+   378     2x                  Messages::NETWORK_STREAM_NO_RESULTS,
+   379     2x                  ['count' => self::MAX_LINES_WITHOUT_RESULT],
+   380     2x              ),
+   381     2x          ]);
    382             }
    383         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
