[evansims/openfga-php](../../../../README.md) / [src](../../README.md) / [AuthZen](../README.md) / [Models](README.md) / `Page.php`

# `src/AuthZen/Models/Page.php`

**100.0%** of lines covered: 18 of 18.

[View on GitHub](https://github.com/evansims/openfga-php/blob/6b05b0c9bc98adc36c0397a55ae741ee5c1a706e/src/AuthZen/Models/Page.php) at `6b05b0c`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-17 | added | 100.0% | [#162 feat: add an experimental AuthZEN client](https://github.com/evansims/openfga-php/pull/162) |

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\AuthZen\Models;
      6
      7         use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty};
      8         use Override;
      9
     10         /**
     11          * The paging details an AuthZEN search returns with its results.
     12          *
     13          * An empty next token means there are no more results. The SDK does not fetch further pages for you: pass
     14          * the next token to the same search when you want the next page.
     15          *
     16          * @experimental Experimental in OpenFGA; may change in a minor release.
     17          *
     18          * @see PageInterface
     19          * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
     20          */
     21         final class Page implements PageInterface
     22         {
     23             public const string OPENAPI_MODEL = 'PageResponse';
     24
     25             private static ?SchemaInterface $schema = null;
     26
     27             /**
     28              * @param string $nextToken The token that fetches the next page, or an empty string on the last page
     29              * @param int    $count     The number of results in this page
     30              * @param int    $total     The total number of results, or 0 when the server does not know it
     31              *
     32              * @experimental Experimental in OpenFGA; may change in a minor release.
     33              */
     34             public function __construct(
     35                 private readonly string $nextToken = '',
     36                 private readonly int $count = 0,
     37                 private readonly int $total = 0,
     38             ) {
+    39    35x      }
     40
     41             /**
     42              * @inheritDoc
     43              *
     44              * @experimental Experimental in OpenFGA; may change in a minor release.
     45              */
     46             #[Override]
     47             public static function schema(): SchemaInterface
     48             {
+    49    46x          return self::$schema ??= new Schema(
+    50    46x              className: self::class,
+    51    46x              properties: [
+    52    46x                  new SchemaProperty(name: 'next_token', type: 'string', required: false, default: ''),
+    53    46x                  new SchemaProperty(name: 'count', type: 'integer', required: false, default: 0),
+    54    46x                  new SchemaProperty(name: 'total', type: 'integer', required: false, default: 0),
+    55    46x              ],
+    56    46x          );
     57             }
     58
     59             /**
     60              * @inheritDoc
     61              *
     62              * @experimental Experimental in OpenFGA; may change in a minor release.
     63              */
     64             #[Override]
     65             public function getCount(): int
     66             {
+    67     8x          return $this->count;
     68             }
     69
     70             /**
     71              * @inheritDoc
     72              *
     73              * @experimental Experimental in OpenFGA; may change in a minor release.
     74              */
     75             #[Override]
     76             public function getNextToken(): string
     77             {
+    78    10x          return $this->nextToken;
     79             }
     80
     81             /**
     82              * @inheritDoc
     83              *
     84              * @experimental Experimental in OpenFGA; may change in a minor release.
     85              */
     86             #[Override]
     87             public function getTotal(): int
     88             {
+    89     8x          return $this->total;
     90             }
     91
     92             /**
     93              * @inheritDoc
     94              *
     95              * @experimental Experimental in OpenFGA; may change in a minor release.
     96              */
     97             #[Override]
     98             public function hasMore(): bool
     99             {
+   100     8x          return '' !== $this->nextToken;
    101             }
    102
    103             /**
    104              * @inheritDoc
    105              *
    106              * @experimental Experimental in OpenFGA; may change in a minor release.
    107              */
    108             #[Override]
    109             public function jsonSerialize(): array
    110             {
+   111     1x          return [
+   112     1x              'next_token' => $this->nextToken,
+   113     1x              'count' => $this->count,
+   114     1x              'total' => $this->total,
+   115     1x          ];
    116             }
    117         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
