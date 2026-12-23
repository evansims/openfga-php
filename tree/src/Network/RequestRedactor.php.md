[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Network](README.md) / `RequestRedactor.php`

# `src/Network/RequestRedactor.php`

**100.0%** of lines covered: 45 of 45.

[View on GitHub](https://github.com/evansims/openfga-php/blob/8352251b8c127e6a5a3ce16f39105a971ec8e7e1/src/Network/RequestRedactor.php) at `8352251`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-23 | no change | 100.0% | [#201 fix: model calls return a Failure; never redact the live request; correct docblocks](https://github.com/evansims/openfga-php/pull/201) |
| 2026-12-22 | no change | 100.0% | [#192 fix: harden the SDK against hostile servers and credential exposure](https://github.com/evansims/openfga-php/pull/192) |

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
      8         use OpenFGA\Exceptions\ErrorText;
      9         use Psr\Http\Message\{RequestFactoryInterface, RequestInterface, StreamFactoryInterface, StreamInterface, UriInterface};
     10         use RuntimeException;
     11         use SensitiveParameter;
     12         use WeakMap;
     13
     14         use function array_keys;
     15         use function in_array;
     16         use function preg_quote;
     17         use function preg_replace;
     18         use function str_replace;
     19         use function strtolower;
     20         use function substr;
     21
     22         /**
     23          * Make copies of HTTP requests that are safe to hand back to an application.
     24          *
     25          * The SDK sends the real request, credentials included, only to the PSR-18 client.
     26          * Everything it returns, throws, dispatches or passes to a retry strategy or
     27          * telemetry provider holds a copy made here instead, so the Authorization,
     28          * Proxy-Authorization and Cookie values never leave the transport layer.
     29          *
     30          * @internal
     31          */
     32         final class RequestRedactor
     33         {
     34             /**
     35              * The value shown in place of a withheld credential.
     36              */
     37             public const string PLACEHOLDER = '[redacted]';
     38
     39             /**
     40              * Lowercase names of the headers whose values are withheld.
     41              */
     42             private const array CREDENTIAL_HEADERS = ['authorization', 'proxy-authorization', 'cookie'];
     43
     44             /**
     45              * The most of a third-party message searched for the request's URL, in bytes.
     46              */
     47             private const int MAX_SEARCHED_BYTES = 4 * ErrorText::MAX_BYTES;
     48
     49             /**
     50              * The copies copy() made, each kept only as long as the request it was made from.
     51              *
     52              * @var WeakMap<RequestInterface, RequestInterface>|null
     53              */
     54             private static ?WeakMap $copies = null;
     55
     56             /**
     57              * Build a separate request that shows what a request sends, with its credentials redacted.
     58              *
     59              * Use this on a request that is still to be sent. The copy is a new request from the factory, so
     60              * the two share nothing, even when the PSR-7 implementation changes a request in place or its clones
     61              * share their headers. The body is copied into a new stream and the original's read position is
     62              * kept. A body that cannot be rewound can be read only once, so the copy holds that same stream.
     63              *
     64              * @param RequestInterface        $request  The request as it is sent on the wire
     65              * @param RequestFactoryInterface $requests The factory that creates the copy
     66              * @param StreamFactoryInterface  $streams  The factory that creates the copy's body
     67              *
     68              * @throws InvalidArgumentException If the PSR-7 implementation rejects a part another one accepted
     69              * @throws RuntimeException         If the body cannot be read
     70              *
     71              * @return RequestInterface The copy, with 'Authorization', 'Proxy-Authorization' and 'Cookie' shown as '[redacted]'
     72              */
     73             public static function copy(
     74                 #[SensitiveParameter]
     75                 RequestInterface $request,
     76                 RequestFactoryInterface $requests,
     77                 StreamFactoryInterface $streams,
     78             ): RequestInterface {
+    79   816x          self::$copies ??= new WeakMap;
     80
+    81   816x          return self::$copies[$request] ??= self::rebuild($request, $requests)
+    82   816x              ->withBody(self::copyBody($request->getBody(), $streams));
     83             }
     84
     85             /**
     86              * Show the message of a failed request without the secrets the request's own URL may hold.
     87              *
     88              * HTTP clients quote the URL they could not reach, query string and user info included. Where
     89              * the message quotes this request's URL it is shown as url() shows it. The same goes for any
     90              * other URL on its host, because a client may re-encode the URL or follow a redirect, and for
     91              * the URL's query string or fragment behind a bare path. The result has its control
     92              * characters escaped and is at most 8 KiB.
     93              *
     94              * @param  string $message What was thrown said (for example 'Could not resolve "https://auth.example/token?key=abc"')
     95              * @param  string $url     The URL the request was sent to (for example 'https://auth.example/token?key=abc')
     96              * @return string The message to show (for example 'Could not resolve "https://auth.example/token"')
     97              */
     98             public static function failureText(
     99                 #[SensitiveParameter]
    100                 string $message,
    101                 #[SensitiveParameter]
    102                 string $url,
    103             ): string {
+   104   166x          $text = str_replace($url, self::urlString($url), substr($message, 0, self::MAX_SEARCHED_BYTES));
+   105   166x          $parts = HttpUrl::parse($url);
    106
+   107   166x          if (null === $parts) {
+   108     3x              return ErrorText::cut($text);
    109                 }
    110
+   111   163x          $query = '' === ($parts['query'] ?? '') ? '' : '?' . $parts['query'];
+   112   163x          $fragment = '' === ($parts['fragment'] ?? '') ? '' : '#' . $parts['fragment'];
+   113   163x          $sameHost = '~(' . preg_quote($parts['scheme'] . '://', '~') . ')(?:[^\s/?#"]*@)?('
+   114   163x              . preg_quote($parts['host'], '~') . '[^\s?#"]*)(?:[?#][^\s"]*)?~i';
    115
+   116   163x          return ErrorText::cut(preg_replace($sameHost, '$1$2', str_replace([$query, $fragment], '', $text)) ?? '');
    117             }
    118
    119             /**
    120              * Replace the values of credential headers with the placeholder.
    121              *
    122              * Header names are matched case-insensitively and keep their original spelling and
    123              * order. A header with several values is reduced to a single placeholder value.
    124              *
    125              * @param  array<array<string>> $headers The request headers, keyed by name
    126              *                                       (for example `['Authorization' => ['Bearer abc']]`)
    127              * @return array<array<string>> The headers with every credential value replaced by '[redacted]'
    128              */
    129             public static function headers(#[SensitiveParameter] array $headers): array
    130             {
+   131   922x          $redacted = [];
    132
+   133   922x          foreach ($headers as $name => $values) {
+   134   896x              $sensitive = in_array(strtolower((string) $name), self::CREDENTIAL_HEADERS, true);
+   135   896x              $redacted[$name] = $sensitive ? [self::PLACEHOLDER] : $values;
    136                 }
    137
+   138   922x          return $redacted;
    139             }
    140
    141             /**
    142              * Copy a request with its credential header values replaced by the placeholder.
    143              *
    144              * Use this before a request is stored, returned, thrown or dispatched, and copy() for one that
    145              * is still to be sent. A request with no credential header (or one that is already redacted) is
    146              * returned as the same instance. Otherwise the original is cloned first, so it keeps its headers
    147              * even when the PSR-7 implementation changes a request in place. Only an implementation whose
    148              * clones share their headers still changes the original.
    149              *
    150              * @param RequestInterface $request The request as it is sent on the wire
    151              *
    152              * @throws InvalidArgumentException If the PSR-7 implementation rejects a header it returned itself
    153              *
    154              * @return RequestInterface The request with 'Authorization', 'Proxy-Authorization' and 'Cookie'
    155              *                          shown as '[redacted]'
    156              */
    157             public static function request(#[SensitiveParameter] RequestInterface $request): RequestInterface
    158             {
+   159   797x          $headers = $request->getHeaders();
+   160   797x          $redacted = self::headers($headers);
    161
+   162   797x          if ($redacted === $headers) {
+   163   786x              return $request;
    164                 }
    165
+   166    11x          return self::withHeaders(clone $request, $redacted);
    167             }
    168
    169             /**
    170              * Show a URI without its user info, query string or fragment.
    171              *
    172              * Use this for a URL recorded in telemetry or an event payload, where a password or a
    173              * continuation token in the query string must not appear. The URI itself is left untouched.
    174              *
    175              * @param UriInterface $uri The request URI (for example 'https://fga.example/stores?continuation_token=abc')
    176              *
    177              * @throws InvalidArgumentException If the PSR-7 implementation rejects an emptied part
    178              *
    179              * @return string The URI without those parts (for example 'https://fga.example/stores')
    180              */
    181             public static function url(#[SensitiveParameter] UriInterface $uri): string
    182             {
+   183   791x          return (string) (clone $uri)->withUserInfo('')->withQuery('')->withFragment('');
    184             }
    185
    186             /**
    187              * Show a URL held as a string as url() shows a URI.
    188              *
    189              * A string that is not a valid http or https URL is shown as HttpUrl::shown() shows it, because
    190              * where its user info ends cannot be known.
    191              *
    192              * @param  string $url The URL (for example 'https://auth.example/token?key=abc')
    193              * @return string The URL without user info, query or fragment (for example 'https://auth.example/token')
    194              */
    195             public static function urlString(#[SensitiveParameter] string $url): string
    196             {
+   197   175x          $parts = HttpUrl::parse($url);
    198
+   199   175x          if (null === $parts) {
+   200     7x              return HttpUrl::shown($url);
    201                 }
    202
+   203   168x          $port = isset($parts['port']) ? ':' . $parts['port'] : '';
    204
+   205   168x          return $parts['scheme'] . '://' . $parts['host'] . $port . ($parts['path'] ?? '');
    206             }
    207
    208             /**
    209              * Build a separate request with its credential headers redacted and an empty body.
    210              *
    211              * Use this for a token request, whose body carries the client secret. The copy shares nothing
    212              * with the request, as copy() describes.
    213              *
    214              * @param RequestInterface        $request  The request as it is sent on the wire
    215              *                                          (for example a client credentials token request)
    216              * @param RequestFactoryInterface $requests The factory that creates the copy
    217              * @param StreamFactoryInterface  $streams  The factory that creates the empty body
    218              *
    219              * @throws InvalidArgumentException If the PSR-7 implementation rejects a header or the empty body
    220              *
    221              * @return RequestInterface The redacted request with an empty body
    222              */
    223             public static function withoutBody(
    224                 #[SensitiveParameter]
    225                 RequestInterface $request,
    226                 RequestFactoryInterface $requests,
    227                 StreamFactoryInterface $streams,
    228             ): RequestInterface {
+   229   112x          return self::rebuild($request, $requests)->withBody($streams->createStream(''));
    230             }
    231
    232             /**
    233              * Copy a body into a new stream, leaving the original where it was read to.
    234              *
    235              * @param StreamInterface        $body    The body of the request as it is sent on the wire
    236              * @param StreamFactoryInterface $streams The factory that creates the new stream
    237              *
    238              * @throws RuntimeException If the body cannot be read
    239              *
    240              * @return StreamInterface The new stream, or the same one when it cannot be rewound
    241              */
    242             private static function copyBody(StreamInterface $body, StreamFactoryInterface $streams): StreamInterface
    243             {
+   244   816x          if (! $body->isSeekable() || ! $body->isReadable()) {
+   245    20x              return $body;
    246                 }
    247
+   248   796x          $position = $body->tell();
+   249   796x          $body->rewind();
+   250   796x          $content = $body->getContents();
+   251   796x          $body->seek($position);
    252
+   253   796x          return $streams->createStream($content);
    254             }
    255
    256             /**
    257              * Build a new request with the method, URI, protocol version and redacted headers of another.
    258              *
    259              * @param RequestInterface        $request  The request as it is sent on the wire
    260              * @param RequestFactoryInterface $requests The factory that creates the new request
    261              *
    262              * @throws InvalidArgumentException If the PSR-7 implementation rejects a part another one accepted
    263              *
    264              * @return RequestInterface The new request, without a body
    265              */
    266             private static function rebuild(
    267                 #[SensitiveParameter]
    268                 RequestInterface $request,
    269                 RequestFactoryInterface $requests,
    270             ): RequestInterface {
+   271   858x          $built = $requests->createRequest($request->getMethod(), (string) $request->getUri());
    272
+   273   858x          if ($built->getProtocolVersion() !== $request->getProtocolVersion()) {
+   274     5x              $built = $built->withProtocolVersion($request->getProtocolVersion());
    275                 }
    276
+   277   858x          return self::withHeaders($built, self::headers($request->getHeaders()));
    278             }
    279
    280             /**
    281              * Give a request exactly these headers, in this order.
    282              *
    283              * @param RequestInterface     $request The request whose own headers are dropped; it may change in place
    284              * @param array<array<string>> $headers The headers, keyed by name (for example `['Cookie' => ['[redacted]']]`)
    285              *
    286              * @throws InvalidArgumentException If the PSR-7 implementation rejects a header another one accepted
    287              *
    288              * @return RequestInterface The request with those headers
    289              */
    290             private static function withHeaders(RequestInterface $request, array $headers): RequestInterface
    291             {
+   292   869x          foreach (array_keys($request->getHeaders()) as $name) {
+   293   792x              $request = $request->withoutHeader((string) $name);
    294                 }
    295
+   296   869x          foreach ($headers as $name => $values) {
+   297   850x              $request = $request->withHeader((string) $name, $values);
    298                 }
    299
+   300   869x          return $request;
    301             }
    302         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
