[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Network](README.md) / `ContinuationTokens.php`

# `src/Network/ContinuationTokens.php`

**100.0%** of lines covered: 17 of 17.

[View on GitHub](https://github.com/evansims/openfga-php/blob/693d5ea7a7f6c6546f2ea14cc1a25b66ecb7a769/src/Network/ContinuationTokens.php) at `693d5ea`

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
      8         use OpenFGA\Exceptions\{NetworkError, NetworkException};
      9         use OpenFGA\{Language, Messages};
     10         use OpenFGA\Translation\Translator;
     11         use ReflectionException;
     12
     13         use function array_key_exists;
     14         use function hash;
     15
     16         /**
     17          * Watch the pages one listing receives, so a server that never ends the listing fails it.
     18          *
     19          * A listing follows each token the server returns until a page comes back without one. A server that
     20          * returns a token it already returned would send the listing round the same pages for ever, so every
     21          * loop that pages through results records each token here and stops with the exception built by
     22          * repeatedTokenException() when one comes back. A server may also return a new token on every page and
     23          * no results, so each loop reports how many results a page held too, and stops with the exception built
     24          * by withoutResultsException() after too many pages in a row without one. Use one instance per listing.
     25          *
     26          * @internal
     27          */
     28         final class ContinuationTokens
     29         {
     30             /**
     31              * The number of pages in a row with a continuation token but no results after which a listing fails.
     32              */
     33             private const int MAX_PAGES_WITHOUT_RESULT = 100;
     34
     35             /**
     36              * The number of pages in a row, up to the latest, that held no results.
     37              */
     38             private int $pagesWithoutResult = 0;
     39
     40             /**
     41              * The SHA-256 digests of the tokens this listing has received, as keys, so a token of any size takes 32 bytes.
     42              *
     43              * @var array<array-key, true>
     44              */
     45             private array $received = [];
     46
     47             /**
     48              * Build the exception that fails a listing whose server returned a token it had already returned.
     49              *
     50              * The token itself is left out of the message and the context.
     51              *
     52              * @param ?Language $language The language for the message (for example Language::German); null uses the default
     53              *
     54              * @throws InvalidArgumentException If message translation parameters are invalid
     55              * @throws ReflectionException      If exception location capture fails
     56              *
     57              * @return NetworkException A NetworkError::Unexpected exception with the translated message in its context
     58              */
     59             public static function repeatedTokenException(?Language $language = null): NetworkException
     60             {
+    61    21x          return NetworkError::Unexpected->exception(
+    62    21x              context: ['message' => Translator::trans(Messages::NETWORK_CONTINUATION_TOKEN_REPEATED, [], $language)],
+    63    21x          );
     64             }
     65
     66             /**
     67              * Build the exception that fails a listing whose server returned too many pages in a row without results.
     68              *
     69              * @param ?Language $language The language for the message (for example Language::German); null uses the default
     70              *
     71              * @throws InvalidArgumentException If message translation parameters are invalid
     72              * @throws ReflectionException      If exception location capture fails
     73              *
     74              * @return NetworkException A NetworkError::Unexpected exception whose context message names the page limit
     75              */
     76             public static function withoutResultsException(?Language $language = null): NetworkException
     77             {
+    78    10x          return NetworkError::Unexpected->exception(
+    79    10x              context: ['message' => Translator::trans(
+    80    10x                  Messages::NETWORK_LISTING_NO_RESULTS,
+    81    10x                  ['count' => self::MAX_PAGES_WITHOUT_RESULT],
+    82    10x                  $language,
+    83    10x              )],
+    84    10x          );
     85             }
     86
     87             /**
     88              * Record a token the server returned and say whether this listing had received it before.
     89              *
     90              * @param  string $token The non-empty continuation token from the latest page (for example 'eyJwayI6...')
     91              * @return bool   True when the listing had already received this exact token, false the first time
     92              */
     93             public function repeated(string $token): bool
     94             {
+    95    51x          $digest = hash('sha256', $token, true);
     96
+    97    51x          if (array_key_exists($digest, $this->received)) {
+    98    21x              return true;
     99                 }
    100
+   101    51x          $this->received[$digest] = true;
    102
+   103    51x          return false;
    104             }
    105
    106             /**
    107              * Count a page that carried a continuation token and say whether the listing has had too many without results.
    108              *
    109              * A page with at least one result starts the count again.
    110              *
    111              * @param  int  $results The number of results on the latest page (for example 0)
    112              * @return bool True when this is at least the 100th page in a row without results, false otherwise
    113              */
    114             public function tooManyWithoutResults(int $results): bool
    115             {
+   116    38x          $this->pagesWithoutResult = 0 === $results ? $this->pagesWithoutResult + 1 : 0;
    117
+   118    38x          return self::MAX_PAGES_WITHOUT_RESULT <= $this->pagesWithoutResult;
    119             }
    120         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
