[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Network](README.md) / `HttpUrl.php`

# `src/Network/HttpUrl.php`

**100.0%** of lines covered: 14 of 14.

[View on GitHub](https://github.com/evansims/openfga-php/blob/36b41588429b6af8d07943855eab7631f2f965bc/src/Network/HttpUrl.php) at `36b4158`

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
      7         use SensitiveParameter;
      8
      9         use function in_array;
     10         use function is_array;
     11         use function parse_url;
     12         use function preg_match;
     13         use function strrpos;
     14         use function strtolower;
     15         use function substr;
     16
     17         /**
     18          * Check and redact the http and https URLs an application configures.
     19          *
     20          * The client's base URL and the client credentials issuer are both checked here, so they
     21          * accept the same URLs, and both are shown here without the user info they may carry.
     22          *
     23          * @internal
     24          */
     25         final class HttpUrl
     26         {
     27             /**
     28              * Parse a URL when it is an http or https URL with a host.
     29              *
     30              * The URL is rejected when it holds whitespace or a control character anywhere, cannot
     31              * be parsed, has a scheme other than http or https (compared case-insensitively), or has
     32              * no host. User info, a query string and a fragment are left for the caller to judge.
     33              *
     34              * @param string $url The configured URL (for example 'https://api.fga.example/fga')
     35              * @return array{
     36              *     scheme: string,
     37              *     host: string,
     38              *     port?: int,
     39              *     user?: string,
     40              *     pass?: string,
     41              *     path?: string,
     42              *     query?: string,
     43              *     fragment?: string,
     44              * }|null The URL's parts, or null when it is rejected
     45              */
     46             public static function parse(#[SensitiveParameter] string $url): ?array
     47             {
+    48   628x          if (1 === preg_match('/[\x00-\x20\x7F]/', $url)) {
+    49    17x              return null;
     50                 }
     51
+    52   614x          $parts = parse_url($url);
     53
     54                 if (
+    55   614x              ! is_array($parts)
+    56   614x              || ! isset($parts['scheme'], $parts['host'])
+    57   614x              || ! in_array(strtolower($parts['scheme']), ['http', 'https'], true)
+    58   614x              || '' === $parts['host']
     59                 ) {
+    60    21x              return null;
     61                 }
     62
+    63   596x          return $parts;
     64             }
     65
     66             /**
     67              * Return the scheme:// prefix a URL starts with, if any.
     68              *
     69              * @param  string $url The URL to read (for example 'https://user:pass@auth.example.com/x')
     70              * @return string The prefix (for example 'https://'), or an empty string when the URL has none
     71              */
     72             public static function schemePrefix(#[SensitiveParameter] string $url): string
     73             {
+    74   106x          return 1 === preg_match('#^[a-z][a-z0-9+.\-]*://#i', $url, $match) ? $match[0] : '';
     75             }
     76
     77             /**
     78              * Show a URL with any user info it may carry replaced by the placeholder.
     79              *
     80              * When the URL contains an @, everything before the last @ is replaced with [redacted],
     81              * keeping only a leading scheme:// prefix, so a username or password is never shown
     82              * however it is written.
     83              *
     84              * @param  string $url The URL to show (for example 'https://user:pass@auth.example.com/x')
     85              * @return string The URL without user info (for example 'https://[redacted]@auth.example.com/x')
     86              */
     87             public static function withoutUserInfo(#[SensitiveParameter] string $url): string
     88             {
+    89    52x          $at = strrpos($url, '@');
     90
+    91    52x          if (false === $at) {
+    92    38x              return $url;
     93                 }
     94
+    95    14x          return self::schemePrefix($url) . RequestRedactor::PLACEHOLDER . '@' . substr($url, $at + 1);
     96             }
     97         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
