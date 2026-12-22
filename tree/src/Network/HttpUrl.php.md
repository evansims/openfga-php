[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Network](README.md) / `HttpUrl.php`

# `src/Network/HttpUrl.php`

**100.0%** of lines covered: 19 of 19.

[View on GitHub](https://github.com/evansims/openfga-php/blob/15127cddcf7bde5100df88922aa482040319b7bf/src/Network/HttpUrl.php) at `15127cd`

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
      7         use OpenFGA\Exceptions\ErrorText;
      8         use SensitiveParameter;
      9
     10         use function in_array;
     11         use function is_array;
     12         use function parse_url;
     13         use function preg_match;
     14         use function str_contains;
     15         use function strcspn;
     16         use function strrpos;
     17         use function strtolower;
     18         use function strtr;
     19         use function substr;
     20
     21         /**
     22          * Check and redact the http and https URLs an application configures.
     23          *
     24          * The client's base URL and the client credentials issuer are both checked here, so they
     25          * accept the same URLs, and both are shown here without the user info or query they may carry.
     26          *
     27          * @internal
     28          */
     29         final class HttpUrl
     30         {
     31             /**
     32              * Parse a URL when it is an http or https URL with a host.
     33              *
     34              * The URL is rejected when it holds whitespace or a control character anywhere, cannot
     35              * be parsed, has a scheme other than http or https (compared case-insensitively), or has
     36              * no host. User info, a query string and a fragment are left for the caller to judge.
     37              *
     38              * @param string $url The configured URL (for example 'https://api.fga.example/fga')
     39              * @return array{
     40              *     scheme: string,
     41              *     host: string,
     42              *     port?: int,
     43              *     user?: string,
     44              *     pass?: string,
     45              *     path?: string,
     46              *     query?: string,
     47              *     fragment?: string,
     48              * }|null The URL's parts, or null when it is rejected
     49              */
     50             public static function parse(#[SensitiveParameter] string $url): ?array
     51             {
+    52   760x          if (1 === preg_match('/[\x00-\x20\x7F]/', $url)) {
+    53    17x              return null;
     54                 }
     55
+    56   746x          $parts = parse_url($url);
     57
     58                 if (
+    59   746x              ! is_array($parts)
+    60   746x              || ! isset($parts['scheme'], $parts['host'])
+    61   746x              || ! in_array(strtolower($parts['scheme']), ['http', 'https'], true)
+    62   746x              || '' === $parts['host']
     63                 ) {
+    64    28x              return null;
     65                 }
     66
+    67   721x          return $parts;
     68             }
     69
     70             /**
     71              * Return the scheme:// prefix a URL starts with, if any.
     72              *
     73              * @param  string $url The URL to read (for example 'https://user:pass@auth.example.com/x')
     74              * @return string The prefix (for example 'https://'), or an empty string when the URL has none
     75              */
     76             public static function schemePrefix(#[SensitiveParameter] string $url): string
     77             {
+    78   148x          return 1 === preg_match('#^[a-z][a-z0-9+.\-]*://#i', $url, $match) ? $match[0] : '';
     79             }
     80
     81             /**
     82              * Show a configured URL without anything secret or unprintable in it.
     83              *
     84              * When an @ follows the first ? or #, user info holding a raw ? or # cannot be told apart
     85              * from a query holding an @, so only the scheme:// prefix and [redacted] are shown.
     86              * Otherwise the URL is cut at its first ? or #, every space or control character is
     87              * percent-encoded, and any user info is replaced with [redacted]. A URL that leaves
     88              * nothing to show is shown as [redacted].
     89              *
     90              * @param  string $url The URL as configured (for example 'https://user:pass@api.fga.example?api_key=abc')
     91              * @return string The URL to show (for example 'https://[redacted]@api.fga.example')
     92              */
     93             public static function shown(#[SensitiveParameter] string $url): string
     94             {
+    95    73x          $length = strcspn($url, '?#');
     96
+    97    73x          if (str_contains(substr($url, $length), '@')) {
+    98    11x              return self::schemePrefix($url) . RequestRedactor::PLACEHOLDER;
     99                 }
    100
+   101    62x          $shown = self::withoutUserInfo(strtr(ErrorText::escape(substr($url, 0, $length)), [' ' => '%20']));
    102
+   103    62x          return '' === $shown ? RequestRedactor::PLACEHOLDER : $shown;
    104             }
    105
    106             /**
    107              * Show a URL with any user info it may carry replaced by the placeholder.
    108              *
    109              * When the URL contains an @, everything before the last @ is replaced with [redacted],
    110              * keeping only a leading scheme:// prefix, so a username or password is never shown
    111              * however it is written.
    112              *
    113              * @param  string $url The URL to show (for example 'https://user:pass@auth.example.com/x')
    114              * @return string The URL without user info (for example 'https://[redacted]@auth.example.com/x')
    115              */
    116             public static function withoutUserInfo(#[SensitiveParameter] string $url): string
    117             {
+   118    67x          $at = strrpos($url, '@');
    119
+   120    67x          if (false === $at) {
+   121    51x              return $url;
    122                 }
    123
+   124    16x          return self::schemePrefix($url) . RequestRedactor::PLACEHOLDER . '@' . substr($url, $at + 1);
    125             }
    126         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
