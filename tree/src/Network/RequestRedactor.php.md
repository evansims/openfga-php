[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Network](README.md) / `RequestRedactor.php`

# `src/Network/RequestRedactor.php`

**100.0%** of lines covered: 30 of 30.

[View on GitHub](https://github.com/evansims/openfga-php/blob/fab9cf94edd8760e45355f90fc00991942305e7b/src/Network/RequestRedactor.php) at `fab9cf9`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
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
      9         use Psr\Http\Message\{RequestInterface, StreamFactoryInterface, UriInterface};
     10         use SensitiveParameter;
     11
     12         use function array_keys;
     13         use function in_array;
     14         use function preg_quote;
     15         use function preg_replace;
     16         use function str_replace;
     17         use function strtolower;
     18         use function substr;
     19
     20         /**
     21          * Make copies of HTTP requests that are safe to hand back to an application.
     22          *
     23          * The SDK sends the real request, credentials included, only to the PSR-18 client.
     24          * Everything it returns, throws, dispatches or passes to a retry strategy or
     25          * telemetry provider holds a copy made here instead, so the Authorization,
     26          * Proxy-Authorization and Cookie values never leave the transport layer.
     27          *
     28          * @internal
     29          */
     30         final class RequestRedactor
     31         {
     32             /**
     33              * The value shown in place of a withheld credential.
     34              */
     35             public const string PLACEHOLDER = '[redacted]';
     36
     37             /**
     38              * Lowercase names of the headers whose values are withheld.
     39              */
     40             private const array CREDENTIAL_HEADERS = ['authorization', 'proxy-authorization', 'cookie'];
     41
     42             /**
     43              * The most of a third-party message searched for the request's URL, in bytes.
     44              */
     45             private const int MAX_SEARCHED_BYTES = 4 * ErrorText::MAX_BYTES;
     46
     47             /**
     48              * Show the message of a failed request without the secrets the request's own URL may hold.
     49              *
     50              * HTTP clients quote the URL they could not reach, query string and user info included. Where
     51              * the message quotes this request's URL it is shown as url() shows it. The same goes for any
     52              * other URL on its host, because a client may re-encode the URL or follow a redirect, and for
     53              * the URL's query string or fragment behind a bare path. The result has its control
     54              * characters escaped and is at most 8 KiB.
     55              *
     56              * @param  string $message What was thrown said (for example 'Could not resolve "https://auth.example/token?key=abc"')
     57              * @param  string $url     The URL the request was sent to (for example 'https://auth.example/token?key=abc')
     58              * @return string The message to show (for example 'Could not resolve "https://auth.example/token"')
     59              */
     60             public static function failureText(
     61                 #[SensitiveParameter]
     62                 string $message,
     63                 #[SensitiveParameter]
     64                 string $url,
     65             ): string {
+    66   167x          $text = str_replace($url, self::urlString($url), substr($message, 0, self::MAX_SEARCHED_BYTES));
+    67   167x          $parts = HttpUrl::parse($url);
     68
+    69   167x          if (null === $parts) {
+    70     3x              return ErrorText::cut($text);
     71                 }
     72
+    73   164x          $query = '' === ($parts['query'] ?? '') ? '' : '?' . $parts['query'];
+    74   164x          $fragment = '' === ($parts['fragment'] ?? '') ? '' : '#' . $parts['fragment'];
+    75   164x          $sameHost = '~(' . preg_quote($parts['scheme'] . '://', '~') . ')(?:[^\s/?#"]*@)?('
+    76   164x              . preg_quote($parts['host'], '~') . '[^\s?#"]*)(?:[?#][^\s"]*)?~i';
     77
+    78   164x          return ErrorText::cut(preg_replace($sameHost, '$1$2', str_replace([$query, $fragment], '', $text)) ?? '');
     79             }
     80
     81             /**
     82              * Replace the values of credential headers with the placeholder.
     83              *
     84              * Header names are matched case-insensitively and keep their original spelling and
     85              * order. A header with several values is reduced to a single placeholder value.
     86              *
     87              * @param  array<array<string>> $headers The request headers, keyed by name
     88              *                                       (for example `['Authorization' => ['Bearer abc']]`)
     89              * @return array<array<string>> The headers with every credential value replaced by '[redacted]'
     90              */
     91             public static function headers(#[SensitiveParameter] array $headers): array
     92             {
+    93   895x          $redacted = [];
     94
+    95   895x          foreach ($headers as $name => $values) {
+    96   869x              $sensitive = in_array(strtolower((string) $name), self::CREDENTIAL_HEADERS, true);
+    97   869x              $redacted[$name] = $sensitive ? [self::PLACEHOLDER] : $values;
     98                 }
     99
+   100   895x          return $redacted;
    101             }
    102
    103             /**
    104              * Copy a request with its credential header values replaced by the placeholder.
    105              *
    106              * Use this before a request is stored, returned, thrown or dispatched. The original
    107              * request is left untouched, and a request with no credential header (or one that
    108              * is already redacted) is returned as the same instance.
    109              *
    110              * @param RequestInterface $request The request as it is sent on the wire
    111              *
    112              * @throws InvalidArgumentException If the PSR-7 implementation rejects a header it returned itself
    113              *
    114              * @return RequestInterface The request with 'Authorization', 'Proxy-Authorization' and 'Cookie'
    115              *                          shown as '[redacted]'
    116              */
    117             public static function request(#[SensitiveParameter] RequestInterface $request): RequestInterface
    118             {
+   119   895x          $headers = $request->getHeaders();
+   120   895x          $redacted = self::headers($headers);
    121
+   122   895x          if ($redacted === $headers) {
+   123   857x              return $request;
    124                 }
    125
+   126   162x          foreach (array_keys($headers) as $name) {
+   127   162x              $request = $request->withoutHeader((string) $name);
    128                 }
    129
+   130   162x          foreach ($redacted as $name => $values) {
+   131   162x              $request = $request->withHeader((string) $name, $values);
    132                 }
    133
+   134   162x          return $request;
    135             }
    136
    137             /**
    138              * Show a URI without its user info, query string or fragment.
    139              *
    140              * Use this for a URL recorded in telemetry or an event payload, where a password or a
    141              * continuation token in the query string must not appear. The URI itself is left untouched.
    142              *
    143              * @param UriInterface $uri The request URI (for example 'https://fga.example/stores?continuation_token=abc')
    144              *
    145              * @throws InvalidArgumentException If the PSR-7 implementation rejects an emptied part
    146              *
    147              * @return string The URI without those parts (for example 'https://fga.example/stores')
    148              */
    149             public static function url(#[SensitiveParameter] UriInterface $uri): string
    150             {
+   151   768x          return (string) $uri->withUserInfo('')->withQuery('')->withFragment('');
    152             }
    153
    154             /**
    155              * Show a URL held as a string as url() shows a URI.
    156              *
    157              * A string that is not a valid http or https URL is shown as HttpUrl::shown() shows it, because
    158              * where its user info ends cannot be known.
    159              *
    160              * @param  string $url The URL (for example 'https://auth.example/token?key=abc')
    161              * @return string The URL without user info, query or fragment (for example 'https://auth.example/token')
    162              */
    163             public static function urlString(#[SensitiveParameter] string $url): string
    164             {
+   165   176x          $parts = HttpUrl::parse($url);
    166
+   167   176x          if (null === $parts) {
+   168     7x              return HttpUrl::shown($url);
    169                 }
    170
+   171   169x          $port = isset($parts['port']) ? ':' . $parts['port'] : '';
    172
+   173   169x          return $parts['scheme'] . '://' . $parts['host'] . $port . ($parts['path'] ?? '');
    174             }
    175
    176             /**
    177              * Copy a request with its credential headers redacted and its body emptied.
    178              *
    179              * Use this for a token request, whose body carries the client secret.
    180              *
    181              * @param RequestInterface       $request The request as it is sent on the wire
    182              *                                        (for example a client credentials token request)
    183              * @param StreamFactoryInterface $streams The factory that creates the empty body
    184              *
    185              * @throws InvalidArgumentException If the PSR-7 implementation rejects a header or the empty body
    186              *
    187              * @return RequestInterface The redacted request with an empty body
    188              */
    189             public static function withoutBody(
    190                 #[SensitiveParameter]
    191                 RequestInterface $request,
    192                 StreamFactoryInterface $streams,
    193             ): RequestInterface {
+   194   109x          return self::request($request)->withBody($streams->createStream(''));
    195             }
    196         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
