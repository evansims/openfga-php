[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Network](README.md) / `RequestRedactor.php`

# `src/Network/RequestRedactor.php`

**100.0%** of lines covered: 30 of 30.

[View on GitHub](https://github.com/evansims/openfga-php/blob/693d5ea7a7f6c6546f2ea14cc1a25b66ecb7a769/src/Network/RequestRedactor.php) at `693d5ea`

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
      8         use Psr\Http\Message\{RequestInterface, StreamFactoryInterface, UriInterface};
      9         use SensitiveParameter;
     10
     11         use function array_keys;
     12         use function in_array;
     13         use function preg_quote;
     14         use function preg_replace;
     15         use function str_replace;
     16         use function strtolower;
     17         use function substr;
     18
     19         /**
     20          * Make copies of HTTP requests that are safe to hand back to an application.
     21          *
     22          * The SDK sends the real request, credentials included, only to the PSR-18 client.
     23          * Everything it returns, throws, dispatches or passes to a retry strategy or
     24          * telemetry provider holds a copy made here instead, so the Authorization,
     25          * Proxy-Authorization and Cookie values never leave the transport layer.
     26          *
     27          * @internal
     28          */
     29         final class RequestRedactor
     30         {
     31             /**
     32              * The value shown in place of a withheld credential.
     33              */
     34             public const string PLACEHOLDER = '[redacted]';
     35
     36             /**
     37              * Lowercase names of the headers whose values are withheld.
     38              */
     39             private const array CREDENTIAL_HEADERS = ['authorization', 'proxy-authorization', 'cookie'];
     40
     41             /**
     42              * The most of a third-party message searched for the request's URL, in bytes.
     43              */
     44             private const int MAX_SEARCHED_BYTES = 4 * ErrorText::MAX_BYTES;
     45
     46             /**
     47              * Show the message of a failed request without the secrets the request's own URL may hold.
     48              *
     49              * HTTP clients quote the URL they could not reach, query string and user info included. Where
     50              * the message quotes this request's URL it is shown as url() shows it. The same goes for any
     51              * other URL on its host, because a client may re-encode the URL or follow a redirect, and for
     52              * the URL's query string or fragment behind a bare path. The result has its control
     53              * characters escaped and is at most 8 KiB.
     54              *
     55              * @param  string $message What was thrown said (for example 'Could not resolve "https://auth.example/token?key=abc"')
     56              * @param  string $url     The URL the request was sent to (for example 'https://auth.example/token?key=abc')
     57              * @return string The message to show (for example 'Could not resolve "https://auth.example/token"')
     58              */
     59             public static function failureText(
     60                 #[SensitiveParameter]
     61                 string $message,
     62                 #[SensitiveParameter]
     63                 string $url,
     64             ): string {
+    65   168x          $text = str_replace($url, self::urlString($url), substr($message, 0, self::MAX_SEARCHED_BYTES));
+    66   168x          $parts = HttpUrl::parse($url);
     67
+    68   168x          if (null === $parts) {
+    69     3x              return ErrorText::cut($text);
     70                 }
     71
+    72   165x          $query = '' === ($parts['query'] ?? '') ? '' : '?' . $parts['query'];
+    73   165x          $fragment = '' === ($parts['fragment'] ?? '') ? '' : '#' . $parts['fragment'];
+    74   165x          $sameHost = '~(' . preg_quote($parts['scheme'] . '://', '~') . ')(?:[^\s/?#"]*@)?('
+    75   165x              . preg_quote($parts['host'], '~') . '[^\s?#"]*)(?:[?#][^\s"]*)?~i';
     76
+    77   165x          return ErrorText::cut(preg_replace($sameHost, '$1$2', str_replace([$query, $fragment], '', $text)) ?? '');
     78             }
     79
     80             /**
     81              * Replace the values of credential headers with the placeholder.
     82              *
     83              * Header names are matched case-insensitively and keep their original spelling and
     84              * order. A header with several values is reduced to a single placeholder value.
     85              *
     86              * @param  array<array<string>> $headers The request headers, keyed by name
     87              *                                       (for example `['Authorization' => ['Bearer abc']]`)
     88              * @return array<array<string>> The headers with every credential value replaced by '[redacted]'
     89              */
     90             public static function headers(#[SensitiveParameter] array $headers): array
     91             {
+    92   868x          $redacted = [];
     93
+    94   868x          foreach ($headers as $name => $values) {
+    95   842x              $sensitive = in_array(strtolower((string) $name), self::CREDENTIAL_HEADERS, true);
+    96   842x              $redacted[$name] = $sensitive ? [self::PLACEHOLDER] : $values;
     97                 }
     98
+    99   868x          return $redacted;
    100             }
    101
    102             /**
    103              * Copy a request with its credential header values replaced by the placeholder.
    104              *
    105              * Use this before a request is stored, returned, thrown or dispatched. The original
    106              * request is left untouched, and a request with no credential header (or one that
    107              * is already redacted) is returned as the same instance.
    108              *
    109              * @param RequestInterface $request The request as it is sent on the wire
    110              *
    111              * @throws InvalidArgumentException If the PSR-7 implementation rejects a header it returned itself
    112              *
    113              * @return RequestInterface The request with 'Authorization', 'Proxy-Authorization' and 'Cookie'
    114              *                          shown as '[redacted]'
    115              */
    116             public static function request(#[SensitiveParameter] RequestInterface $request): RequestInterface
    117             {
+   118   868x          $headers = $request->getHeaders();
+   119   868x          $redacted = self::headers($headers);
    120
+   121   868x          if ($redacted === $headers) {
+   122   827x              return $request;
    123                 }
    124
+   125   149x          foreach (array_keys($headers) as $name) {
+   126   149x              $request = $request->withoutHeader((string) $name);
    127                 }
    128
+   129   149x          foreach ($redacted as $name => $values) {
+   130   149x              $request = $request->withHeader((string) $name, $values);
    131                 }
    132
+   133   149x          return $request;
    134             }
    135
    136             /**
    137              * Show a URI without its user info, query string or fragment.
    138              *
    139              * Use this for a URL recorded in telemetry or an event payload, where a password or a
    140              * continuation token in the query string must not appear. The URI itself is left untouched.
    141              *
    142              * @param UriInterface $uri The request URI (for example 'https://fga.example/stores?continuation_token=abc')
    143              *
    144              * @throws InvalidArgumentException If the PSR-7 implementation rejects an emptied part
    145              *
    146              * @return string The URI without those parts (for example 'https://fga.example/stores')
    147              */
    148             public static function url(#[SensitiveParameter] UriInterface $uri): string
    149             {
+   150   715x          return (string) $uri->withUserInfo('')->withQuery('')->withFragment('');
    151             }
    152
    153             /**
    154              * Show a URL held as a string as url() shows a URI.
    155              *
    156              * A string that is not a valid http or https URL is shown as HttpUrl::shown() shows it, because
    157              * where its user info ends cannot be known.
    158              *
    159              * @param  string $url The URL (for example 'https://auth.example/token?key=abc')
    160              * @return string The URL without user info, query or fragment (for example 'https://auth.example/token')
    161              */
    162             public static function urlString(#[SensitiveParameter] string $url): string
    163             {
+   164   177x          $parts = HttpUrl::parse($url);
    165
+   166   177x          if (null === $parts) {
+   167     7x              return HttpUrl::shown($url);
    168                 }
    169
+   170   170x          $port = isset($parts['port']) ? ':' . $parts['port'] : '';
    171
+   172   170x          return $parts['scheme'] . '://' . $parts['host'] . $port . ($parts['path'] ?? '');
    173             }
    174
    175             /**
    176              * Copy a request with its credential headers redacted and its body emptied.
    177              *
    178              * Use this for a token request, whose body carries the client secret.
    179              *
    180              * @param RequestInterface       $request The request as it is sent on the wire
    181              *                                        (for example a client credentials token request)
    182              * @param StreamFactoryInterface $streams The factory that creates the empty body
    183              *
    184              * @throws InvalidArgumentException If the PSR-7 implementation rejects a header or the empty body
    185              *
    186              * @return RequestInterface The redacted request with an empty body
    187              */
    188             public static function withoutBody(
    189                 #[SensitiveParameter]
    190                 RequestInterface $request,
    191                 StreamFactoryInterface $streams,
    192             ): RequestInterface {
+   193    95x          return self::request($request)->withBody($streams->createStream(''));
    194             }
    195         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
