[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Network](README.md) / `HttpUrl.php`

# `src/Network/HttpUrl.php`

**100.0%** of lines covered: 19 of 19.

[View on GitHub](https://github.com/evansims/openfga-php/blob/693d5ea7a7f6c6546f2ea14cc1a25b66ecb7a769/src/Network/HttpUrl.php) at `693d5ea`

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
      7         use SensitiveParameter;
      8
      9         use function in_array;
     10         use function is_array;
     11         use function parse_url;
     12         use function preg_match;
     13         use function str_contains;
     14         use function strcspn;
     15         use function strrpos;
     16         use function strtolower;
     17         use function strtr;
     18         use function substr;
     19
     20         /**
     21          * Check and redact the http and https URLs an application configures.
     22          *
     23          * The client's base URL and the client credentials issuer are both checked here, so they
     24          * accept the same URLs, and both are shown here without the user info or query they may carry.
     25          *
     26          * @internal
     27          */
     28         final class HttpUrl
     29         {
     30             /**
     31              * Parse a URL when it is an http or https URL with a host.
     32              *
     33              * The URL is rejected when it holds whitespace or a control character anywhere, cannot
     34              * be parsed, has a scheme other than http or https (compared case-insensitively), or has
     35              * no host. User info, a query string and a fragment are left for the caller to judge.
     36              *
     37              * @param string $url The configured URL (for example 'https://api.fga.example/fga')
     38              * @return array{
     39              *     scheme: string,
     40              *     host: string,
     41              *     port?: int,
     42              *     user?: string,
     43              *     pass?: string,
     44              *     path?: string,
     45              *     query?: string,
     46              *     fragment?: string,
     47              * }|null The URL's parts, or null when it is rejected
     48              */
     49             public static function parse(#[SensitiveParameter] string $url): ?array
     50             {
+    51   748x          if (1 === preg_match('/[\x00-\x20\x7F]/', $url)) {
+    52    17x              return null;
     53                 }
     54
+    55   734x          $parts = parse_url($url);
     56
     57                 if (
+    58   734x              ! is_array($parts)
+    59   734x              || ! isset($parts['scheme'], $parts['host'])
+    60   734x              || ! in_array(strtolower($parts['scheme']), ['http', 'https'], true)
+    61   734x              || '' === $parts['host']
     62                 ) {
+    63    28x              return null;
     64                 }
     65
+    66   709x          return $parts;
     67             }
     68
     69             /**
     70              * Return the scheme:// prefix a URL starts with, if any.
     71              *
     72              * @param  string $url The URL to read (for example 'https://user:pass@auth.example.com/x')
     73              * @return string The prefix (for example 'https://'), or an empty string when the URL has none
     74              */
     75             public static function schemePrefix(#[SensitiveParameter] string $url): string
     76             {
+    77   144x          return 1 === preg_match('#^[a-z][a-z0-9+.\-]*://#i', $url, $match) ? $match[0] : '';
     78             }
     79
     80             /**
     81              * Show a configured URL without anything secret or unprintable in it.
     82              *
     83              * When an @ follows the first ? or #, user info holding a raw ? or # cannot be told apart
     84              * from a query holding an @, so only the scheme:// prefix and [redacted] are shown.
     85              * Otherwise the URL is cut at its first ? or #, every space or control character is
     86              * percent-encoded, and any user info is replaced with [redacted]. A URL that leaves
     87              * nothing to show is shown as [redacted].
     88              *
     89              * @param  string $url The URL as configured (for example 'https://user:pass@api.fga.example?api_key=abc')
     90              * @return string The URL to show (for example 'https://[redacted]@api.fga.example')
     91              */
     92             public static function shown(#[SensitiveParameter] string $url): string
     93             {
+    94    73x          $length = strcspn($url, '?#');
     95
+    96    73x          if (str_contains(substr($url, $length), '@')) {
+    97    11x              return self::schemePrefix($url) . RequestRedactor::PLACEHOLDER;
     98                 }
     99
+   100    62x          $shown = self::withoutUserInfo(strtr(ErrorText::escape(substr($url, 0, $length)), [' ' => '%20']));
    101
+   102    62x          return '' === $shown ? RequestRedactor::PLACEHOLDER : $shown;
    103             }
    104
    105             /**
    106              * Show a URL with any user info it may carry replaced by the placeholder.
    107              *
    108              * When the URL contains an @, everything before the last @ is replaced with [redacted],
    109              * keeping only a leading scheme:// prefix, so a username or password is never shown
    110              * however it is written.
    111              *
    112              * @param  string $url The URL to show (for example 'https://user:pass@auth.example.com/x')
    113              * @return string The URL without user info (for example 'https://[redacted]@auth.example.com/x')
    114              */
    115             public static function withoutUserInfo(#[SensitiveParameter] string $url): string
    116             {
+   117    67x          $at = strrpos($url, '@');
    118
+   119    67x          if (false === $at) {
+   120    51x              return $url;
    121                 }
    122
+   123    16x          return self::schemePrefix($url) . RequestRedactor::PLACEHOLDER . '@' . substr($url, $at + 1);
    124             }
    125         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
