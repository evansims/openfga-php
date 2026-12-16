[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Responses](README.md) / `StreamedListObjectsResponse.php`

# `src/Responses/StreamedListObjectsResponse.php`

**100.0%** of lines covered: 78 of 78.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Responses/StreamedListObjectsResponse.php) at `47f6198`

## Uncovered lines

None.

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
     59              * Create a new streamed list objects response instance.
     60              *
     61              * @param string $object The object identifier from the streamed response
     62              */
     63             public function __construct(
     64                 private string $object,
     65             ) {
+    66    24x      }
     67
     68             /**
     69              * @inheritDoc
     70              *
     71              * @throws ClientThrowable          If the response handling fails
     72              * @throws InvalidArgumentException If message translation parameters are invalid
     73              * @throws NetworkException         If the API returns an error response, or, while iterating, the stream carries
     74              *                                  an error frame, stalls, or fails while it is read
     75              * @throws ReflectionException      If exception location capture fails
     76              * @throws SerializationException   While iterating, if JSON parsing fails or a line is longer than 1 MiB
     77              */
     78             #[Override]
     79             public static function fromResponse(
     80                 HttpResponseInterface $response,
     81                 HttpRequestInterface $request,
     82                 SchemaValidatorInterface $validator,
     83             ): Generator {
+    84    39x          if (200 !== $response->getStatusCode()) {
+    85     7x              RequestManager::handleResponseException(
+    86     7x                  response: $response,
+    87     7x                  request: $request,
+    88     7x              );
     89                 }
     90
+    91    32x          return self::stream($response, $request);
     92             }
     93
     94             /**
     95              * @inheritDoc
     96              */
     97             #[Override]
     98             public function getObject(): string
     99             {
+   100    23x          return $this->object;
    101             }
    102
    103             /**
    104              * Decode one line of the stream into a streamed object.
    105              *
    106              * The server sends one JSON document per line: a result carrying an object
    107              * identifier, or an error frame when it stops part-way through the stream.
    108              * An error frame becomes an exception so a failed stream is never mistaken
    109              * for the end of the results. The frame's message and string code, or the line
    110              * itself when it is not JSON, are cut to 8 KiB before they go into the exception's context.
    111              *
    112              * @param string                $line     The raw line from the stream, with or without surrounding whitespace
    113              * @param HttpRequestInterface  $request  The request that produced the stream, attached to any exception
    114              * @param HttpResponseInterface $response The streaming response, attached to any exception
    115              *
    116              * @throws InvalidArgumentException If message translation parameters are invalid
    117              * @throws NetworkException         If the line is an error frame sent by the server
    118              * @throws ReflectionException      If exception location capture fails
    119              * @throws SerializationException   If the line is not valid JSON
    120              *
    121              * @return ?self The streamed object, or null for a line that is neither a result nor an error
    122              */
    123             private static function decodeLine(string $line, HttpRequestInterface $request, HttpResponseInterface $response): ?self
    124             {
+   125    29x          $line = trim($line);
    126
+   127    29x          if ('' === $line) {
+   128    10x              return null;
    129                 }
    130
    131                 try {
+   132    28x              $data = json_decode($line, true, 512, JSON_THROW_ON_ERROR);
+   133     2x          } catch (JsonException $jsonException) {
+   134     2x              $failure = SerializationError::Response->exception(
+   135     2x                  request: $request,
+   136     2x                  response: $response,
+   137     2x                  context: ['line' => ErrorText::cut($line), 'error' => $jsonException->getMessage()],
+   138     2x                  prev: $jsonException,
+   139     2x              );
    140
+   141     2x              throw $failure;
    142                 }
    143
+   144    27x          if (! is_array($data)) {
    145                     return null;
    146                 }
    147
+   148    27x          if (array_key_exists('error', $data)) {
+   149     8x              $error = is_array($data['error']) ? $data['error'] : [];
+   150     8x              $message = '';
+   151     8x              $code = null;
    152
+   153     8x              if (isset($error['message']) && is_string($error['message'])) {
+   154     7x                  $message = ErrorText::cut($error['message']);
    155                     }
    156
+   157     8x              if (isset($error['code']) && (is_string($error['code']) || is_int($error['code']))) {
+   158     8x                  $code = is_string($error['code']) ? ErrorText::cut($error['code']) : $error['code'];
    159                     }
    160
+   161     8x              $context = ['message' => $message, 'code' => $code];
    162
+   163     8x              throw NetworkError::Unexpected->exception(request: $request, response: $response, context: $context);
    164                 }
    165
+   166    23x          if (isset($data['result']) && is_array($data['result']) && isset($data['result']['object']) && is_string($data['result']['object'])) {
+   167    23x              return new self($data['result']['object']);
    168                 }
    169
+   170     1x          return null;
    171             }
    172
    173             /**
    174              * Build the failure for a line longer than the limit.
    175              *
    176              * @param HttpRequestInterface  $request  The request that produced the stream
    177              * @param HttpResponseInterface $response The streaming response
    178              *
    179              * @throws InvalidArgumentException If message translation parameters are invalid
    180              * @throws ReflectionException      If exception location capture fails
    181              *
    182              * @return SerializationException A Response failure whose context message names the line limit
    183              */
    184             private static function lineTooLong(
    185                 HttpRequestInterface $request,
    186                 HttpResponseInterface $response,
    187             ): SerializationException {
+   188     4x          return SerializationError::Response->exception(request: $request, response: $response, context: [
+   189     4x              'message' => Translator::trans(Messages::NETWORK_STREAM_LINE_TOO_LARGE, ['limit' => self::MAX_LINE_BYTES]),
+   190     4x          ]);
    191             }
    192
    193             /**
    194              * Read the next chunk of the stream, or null once the stream has ended.
    195              *
    196              * An empty chunk means the stream has not ended but had nothing to give. When the
    197              * stream also reports that its read timed out, the stream counts as stalled at once.
    198              * Whatever the stream throws becomes a Request failure that carries the thrown class
    199              * name and its message cut to 8 KiB, and not the thrown exception itself.
    200              *
    201              * @param StreamInterface       $body     The body of the streaming response
    202              * @param HttpRequestInterface  $request  The request that produced the stream
    203              * @param HttpResponseInterface $response The streaming response
    204              *
    205              * @throws InvalidArgumentException If message translation parameters are invalid
    206              * @throws NetworkException         If the stream throws, or reports a timeout on an empty read
    207              * @throws ReflectionException      If exception location capture fails
    208              *
    209              * @return ?string The bytes read, possibly none, or null at the end of the stream
    210              */
    211             private static function nextChunk(
    212                 StreamInterface $body,
    213                 HttpRequestInterface $request,
    214                 HttpResponseInterface $response,
    215             ): ?string {
    216                 try {
+   217    32x              if ($body->eof()) {
+   218    11x                  return null;
    219                     }
    220
+   221    31x              $chunk = $body->read(1024);
+   222    31x              $timedOut = '' === $chunk && true === $body->getMetadata('timed_out');
+   223     5x          } catch (Throwable $throwable) {
+   224     5x              throw self::unreadable($request, $response, $throwable::class, $throwable->getMessage());
    225                 }
    226
+   227    31x          if ($timedOut) {
+   228     1x              throw self::stalled($request, $response);
    229                 }
    230
+   231    31x          return $chunk;
    232             }
    233
    234             /**
    235              * Build the failure for a stream that stopped sending before it ended.
    236              *
    237              * @param HttpRequestInterface  $request  The request that produced the stream
    238              * @param HttpResponseInterface $response The streaming response
    239              *
    240              * @throws InvalidArgumentException If message translation parameters are invalid
    241              * @throws ReflectionException      If exception location capture fails
    242              *
    243              * @return NetworkException A Request failure whose message says the stream stopped
    244              */
    245             private static function stalled(HttpRequestInterface $request, HttpResponseInterface $response): NetworkException
    246             {
+   247     3x          return NetworkError::Request->exception(request: $request, response: $response, context: [
+   248     3x              'message' => Translator::trans(Messages::NETWORK_STREAM_STALLED),
+   249     3x          ]);
    250             }
    251
    252             /**
    253              * Read the stream line by line and yield each result as it arrives.
    254              *
    255              * Results already yielded stay delivered when the stream fails later. A stream that
    256              * returns nothing 100 times in a row without ending counts as stalled.
    257              *
    258              * @param HttpResponseInterface $response The streaming response, answered with 200
    259              * @param HttpRequestInterface  $request  The request that produced the stream, attached to any exception
    260              *
    261              * @throws InvalidArgumentException If message translation parameters are invalid
    262              * @throws NetworkException         If the stream carries an error frame, stalls, or fails while it is read
    263              * @throws ReflectionException      If exception location capture fails
    264              * @throws SerializationException   If JSON parsing fails or a line is longer than 1 MiB
    265              *
    266              * @return Generator<int, StreamedListObjectsResponseInterface> The streamed objects, in the order received
    267              */
    268             private static function stream(HttpResponseInterface $response, HttpRequestInterface $request): Generator
    269             {
+   270    32x          $body = $response->getBody();
+   271    32x          $buffer = '';
+   272    32x          $searched = 0;
+   273    32x          $emptyReads = 0;
    274
+   275    32x          while (null !== ($chunk = self::nextChunk($body, $request, $response))) {
+   276    31x              if ('' === $chunk) {
+   277     4x                  ++$emptyReads;
    278
+   279     4x                  if (self::MAX_EMPTY_READS <= $emptyReads) {
+   280     2x                      throw self::stalled($request, $response);
    281                         }
    282
+   283     4x                  continue;
    284                     }
    285
+   286    31x              $emptyReads = 0;
+   287    31x              $buffer .= $chunk;
    288
+   289    31x              while (false !== ($pos = strpos($buffer, "\n", $searched))) {
+   290    29x                  if (self::MAX_LINE_BYTES < $pos) {
+   291     2x                      throw self::lineTooLong($request, $response);
    292                         }
    293
+   294    28x                  $item = self::decodeLine(substr($buffer, 0, $pos), $request, $response);
+   295    23x                  $buffer = substr($buffer, $pos + 1);
+   296    23x                  $searched = 0;
    297
+   298    23x                  if ($item instanceof self) {
+   299    23x                      yield $item;
    300                         }
    301                     }
    302
+   303    25x              $searched = strlen($buffer);
    304
+   305    25x              if (self::MAX_LINE_BYTES < $searched) {
+   306     2x                  throw self::lineTooLong($request, $response);
    307                     }
    308                 }
    309
+   310    11x          $item = self::decodeLine($buffer, $request, $response);
    311
+   312    10x          if ($item instanceof self) {
    313                     yield $item;
    314                 }
    315             }
    316
    317             /**
    318              * Build the failure for a stream that threw while it was read.
    319              *
    320              * @param HttpRequestInterface  $request  The request that produced the stream
    321              * @param HttpResponseInterface $response The streaming response
    322              * @param string                $class    The class name of what the stream threw (for example RuntimeException)
    323              * @param string                $message  The message of what the stream threw, cut to 8 KiB here
    324              *
    325              * @throws InvalidArgumentException If message translation parameters are invalid
    326              * @throws ReflectionException      If exception location capture fails
    327              *
    328              * @return NetworkException A Request failure whose context holds `message` and `exception`
    329              */
    330             private static function unreadable(
    331                 HttpRequestInterface $request,
    332                 HttpResponseInterface $response,
    333                 string $class,
    334                 string $message,
    335             ): NetworkException {
+   336     5x          return NetworkError::Request->exception(request: $request, response: $response, context: [
+   337     5x              'message' => ErrorText::cut($message),
+   338     5x              'exception' => $class,
+   339     5x          ]);
    340             }
    341         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
