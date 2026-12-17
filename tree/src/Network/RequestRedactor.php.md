[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Network](README.md) / `RequestRedactor.php`

# `src/Network/RequestRedactor.php`

**100.0%** of lines covered: 16 of 16.

[View on GitHub](https://github.com/evansims/openfga-php/blob/23954728a8bdd4d60fa11e75cd64014fbaca01a0/src/Network/RequestRedactor.php) at `2395472`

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
      8         use Psr\Http\Message\{RequestInterface, StreamFactoryInterface, UriInterface};
      9         use SensitiveParameter;
     10
     11         use function array_keys;
     12         use function in_array;
     13         use function strtolower;
     14
     15         /**
     16          * Make copies of HTTP requests that are safe to hand back to an application.
     17          *
     18          * The SDK sends the real request, credentials included, only to the PSR-18 client.
     19          * Everything it returns, throws, dispatches or passes to a retry strategy or
     20          * telemetry provider holds a copy made here instead, so the Authorization,
     21          * Proxy-Authorization and Cookie values never leave the transport layer.
     22          *
     23          * @internal
     24          */
     25         final class RequestRedactor
     26         {
     27             /**
     28              * The value shown in place of a withheld credential.
     29              */
     30             public const string PLACEHOLDER = '[redacted]';
     31
     32             /**
     33              * Lowercase names of the headers whose values are withheld.
     34              */
     35             private const array CREDENTIAL_HEADERS = ['authorization', 'proxy-authorization', 'cookie'];
     36
     37             /**
     38              * Replace the values of credential headers with the placeholder.
     39              *
     40              * Header names are matched case-insensitively and keep their original spelling and
     41              * order. A header with several values is reduced to a single placeholder value.
     42              *
     43              * @param  array<array<string>> $headers The request headers, keyed by name
     44              *                                       (for example `['Authorization' => ['Bearer abc']]`)
     45              * @return array<array<string>> The headers with every credential value replaced by '[redacted]'
     46              */
     47             public static function headers(#[SensitiveParameter] array $headers): array
     48             {
+    49   513x          $redacted = [];
     50
+    51   513x          foreach ($headers as $name => $values) {
+    52   487x              $sensitive = in_array(strtolower((string) $name), self::CREDENTIAL_HEADERS, true);
+    53   487x              $redacted[$name] = $sensitive ? [self::PLACEHOLDER] : $values;
     54                 }
     55
+    56   513x          return $redacted;
     57             }
     58
     59             /**
     60              * Copy a request with its credential header values replaced by the placeholder.
     61              *
     62              * Use this before a request is stored, returned, thrown or dispatched. The original
     63              * request is left untouched, and a request with no credential header (or one that
     64              * is already redacted) is returned as the same instance.
     65              *
     66              * @param RequestInterface $request The request as it is sent on the wire
     67              *
     68              * @throws InvalidArgumentException If the PSR-7 implementation rejects a header it returned itself
     69              *
     70              * @return RequestInterface The request with 'Authorization', 'Proxy-Authorization' and 'Cookie'
     71              *                          shown as '[redacted]'
     72              */
     73             public static function request(#[SensitiveParameter] RequestInterface $request): RequestInterface
     74             {
+    75   513x          $headers = $request->getHeaders();
+    76   513x          $redacted = self::headers($headers);
     77
+    78   513x          if ($redacted === $headers) {
+    79   472x              return $request;
     80                 }
     81
+    82   121x          foreach (array_keys($headers) as $name) {
+    83   121x              $request = $request->withoutHeader((string) $name);
     84                 }
     85
+    86   121x          foreach ($redacted as $name => $values) {
+    87   121x              $request = $request->withHeader((string) $name, $values);
     88                 }
     89
+    90   121x          return $request;
     91             }
     92
     93             /**
     94              * Show a URI without its user info, query string or fragment.
     95              *
     96              * Use this for a URL recorded in telemetry or an event payload, where a password or a
     97              * continuation token in the query string must not appear. The URI itself is left untouched.
     98              *
     99              * @param UriInterface $uri The request URI (for example 'https://fga.example/stores?continuation_token=abc')
    100              *
    101              * @throws InvalidArgumentException If the PSR-7 implementation rejects an emptied part
    102              *
    103              * @return string The URI without those parts (for example 'https://fga.example/stores')
    104              */
    105             public static function url(#[SensitiveParameter] UriInterface $uri): string
    106             {
+   107   367x          return (string) $uri->withUserInfo('')->withQuery('')->withFragment('');
    108             }
    109
    110             /**
    111              * Copy a request with its credential headers redacted and its body emptied.
    112              *
    113              * Use this for a token request, whose body carries the client secret.
    114              *
    115              * @param RequestInterface       $request The request as it is sent on the wire
    116              *                                        (for example a client credentials token request)
    117              * @param StreamFactoryInterface $streams The factory that creates the empty body
    118              *
    119              * @throws InvalidArgumentException If the PSR-7 implementation rejects a header or the empty body
    120              *
    121              * @return RequestInterface The redacted request with an empty body
    122              */
    123             public static function withoutBody(
    124                 #[SensitiveParameter]
    125                 RequestInterface $request,
    126                 StreamFactoryInterface $streams,
    127             ): RequestInterface {
+   128    62x          return self::request($request)->withBody($streams->createStream(''));
    129             }
    130         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
