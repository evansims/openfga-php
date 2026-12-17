[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Network](README.md) / `RetryAfter.php`

# `src/Network/RetryAfter.php`

**100.0%** of lines covered: 14 of 14.

[View on GitHub](https://github.com/evansims/openfga-php/blob/23954728a8bdd4d60fa11e75cd64014fbaca01a0/src/Network/RetryAfter.php) at `2395472`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-16 | added | 100.0% | [#160 fix: retry refused responses, honor Retry-After and bound result-less streams](https://github.com/evansims/openfga-php/pull/160) |

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Network;
      6
      7         use const CASE_LOWER;
      8
      9         use DateTimeImmutable;
     10         use DateTimeZone;
     11         use Psr\Http\Message\ResponseInterface;
     12
     13         use function array_change_key_case;
     14         use function is_string;
     15         use function max;
     16         use function min;
     17         use function preg_match;
     18
     19         /**
     20          * Read how long a server asks a client to wait before it tries again.
     21          *
     22          * The `Retry-After` header of a 429 or 503 response says when the server will accept
     23          * another request: a number of seconds, or an HTTP date. Every retry of a refused
     24          * response and every chunk retry reads it here, so they all honor it the same way and
     25          * none of those waits is longer than 30 seconds, whatever the header says. Waits a
     26          * retry strategy makes after a transport error are its own and are not limited here.
     27          *
     28          * @internal
     29          *
     30          * @see https://www.rfc-editor.org/rfc/rfc9110#field.retry-after RFC 9110, Retry-After
     31          */
     32         final class RetryAfter
     33         {
     34             /**
     35              * The longest wait before a retry, in milliseconds.
     36              */
     37             public const int MAX_DELAY_MS = 30_000;
     38
     39             /**
     40              * The format of an IMF-fixdate, for example `Sun, 06 Nov 1994 08:49:37 GMT`.
     41              */
     42             private const string IMF_FIXDATE = 'D, d M Y H:i:s \G\M\T';
     43
     44             /**
     45              * The shape of an IMF-fixdate, checked before the date is parsed.
     46              */
     47             private const string IMF_FIXDATE_PATTERN = '/\A[A-Za-z]{3}, [0-9]{2} [A-Za-z]{3} [0-9]{4} '
     48                 . '[0-9]{2}:[0-9]{2}:[0-9]{2} GMT\z/';
     49
     50             /**
     51              * Static helpers only; there is nothing to construct.
     52              */
     53             private function __construct()
     54             {
     55             }
     56
     57             /**
     58              * Limit a wait to 0 through 30 seconds.
     59              *
     60              * It is safe to sleep on the result, whatever the wait was read from.
     61              *
     62              * @param  int $milliseconds The wait to limit (for example 45000)
     63              * @return int The wait raised to 0 or lowered to 30,000 when outside that range
     64              *
     65              * @psalm-return int<0, 30000>
     66              *
     67              * @psalm-taint-escape sleep
     68              */
     69             public static function cap(int $milliseconds): int
     70             {
+    71   109x          return max(0, min(self::MAX_DELAY_MS, $milliseconds));
     72             }
     73
     74             /**
     75              * The wait a response asks for in its `Retry-After` header, limited to 30 seconds.
     76              *
     77              * Only the first value of the header counts, and its name is matched in any case.
     78              * The value is read strictly: delay-seconds as 1 to 9 ASCII digits, or an HTTP date
     79              * in the IMF-fixdate format of RFC 9110. A date in the past asks for no wait.
     80              *
     81              * @param  ResponseInterface      $response The response to read (for example a 429)
     82              * @param  DateTimeImmutable|null $now      The time to measure a date from; the current time when null
     83              * @return int|null               The wait in milliseconds from 0 to 30,000, or null when the header
     84              *                                is absent or unreadable
     85              *
     86              * @psalm-return int<0, 30000>|null
     87              */
     88             public static function milliseconds(ResponseInterface $response, ?DateTimeImmutable $now = null): ?int
     89             {
+    90   163x          $headers = array_change_key_case($response->getHeaders(), CASE_LOWER);
+    91   163x          $value = $headers['retry-after'][0] ?? null;
     92
+    93   163x          if (! is_string($value)) {
+    94    52x              return null;
     95                 }
     96
+    97   111x          if (1 === preg_match('/\A[0-9]{1,9}\z/', $value)) {
+    98    63x              return self::cap((int) $value * 1000);
     99                 }
    100
+   101    48x          if (1 !== preg_match(self::IMF_FIXDATE_PATTERN, $value)) {
+   102    32x              return null;
    103                 }
    104
+   105    16x          $date = DateTimeImmutable::createFromFormat('!' . self::IMF_FIXDATE, $value, new DateTimeZone('UTC'));
    106
+   107    16x          if (false === $date || $date->format(self::IMF_FIXDATE) !== $value) {
+   108     3x              return null;
    109                 }
    110
+   111    13x          $now ??= new DateTimeImmutable;
    112
+   113    13x          return self::cap(($date->getTimestamp() - $now->getTimestamp()) * 1000);
    114             }
    115         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
