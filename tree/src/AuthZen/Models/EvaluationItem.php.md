[evansims/openfga-php](../../../../README.md) / [src](../../README.md) / [AuthZen](../README.md) / [Models](README.md) / `EvaluationItem.php`

# `src/AuthZen/Models/EvaluationItem.php`

**100.0%** of lines covered: 21 of 21.

[View on GitHub](https://github.com/evansims/openfga-php/blob/3e3e6b4db0466c6a253835d5cd7c16b6f6e3e693/src/AuthZen/Models/EvaluationItem.php) at `3e3e6b4`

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
      9         use stdClass;
     10
     11         /**
     12          * One evaluation in an AuthZEN batch request, setting only what differs from the request's defaults.
     13          *
     14          * Set any of a subject, action, resource and context, such as `new EvaluationItem(action: new Action('can_write'))`
     15          * to ask the same question as the request with another action. The results come back in the order of the items.
     16          *
     17          * @experimental Experimental in OpenFGA; may change in a minor release.
     18          *
     19          * @see EvaluationItemInterface
     20          * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
     21          */
     22         final class EvaluationItem implements EvaluationItemInterface
     23         {
     24             public const string OPENAPI_MODEL = 'EvaluationsItemRequest';
     25
     26             private static ?SchemaInterface $schema = null;
     27
     28             /**
     29              * @param SubjectInterface|null  $subject  The subject to ask about, or null to use the request's
     30              * @param ActionInterface|null   $action   The action to ask about, or null to use the request's
     31              * @param ResourceInterface|null $resource The resource to ask about, or null to use the request's
     32              * @param object|null            $context  Values for conditions, for example `(object) ['ip' => '10.0.0.1']`,
     33              *                                         or null to use the request's; sent as `json_encode()` writes it, as
     34              *                                         for `check()`
     35              *
     36              * @experimental Experimental in OpenFGA; may change in a minor release.
     37              */
     38             public function __construct(
     39                 private readonly ?SubjectInterface $subject = null,
     40                 private readonly ?ActionInterface $action = null,
     41                 private readonly ?ResourceInterface $resource = null,
     42                 private readonly ?object $context = null,
     43             ) {
+    44    26x      }
     45
     46             /**
     47              * @inheritDoc
     48              *
     49              * @experimental Experimental in OpenFGA; may change in a minor release.
     50              */
     51             #[Override]
     52             public static function schema(): SchemaInterface
     53             {
+    54     3x          return self::$schema ??= new Schema(
+    55     3x              className: self::class,
+    56     3x              properties: [
+    57     3x                  new SchemaProperty(name: 'subject', type: 'object', required: false, className: Subject::class),
+    58     3x                  new SchemaProperty(name: 'action', type: 'object', required: false, className: Action::class),
+    59     3x                  new SchemaProperty(name: 'resource', type: 'object', required: false, className: Resource::class),
+    60     3x                  new SchemaProperty(name: 'context', type: 'object', format: 'map', required: false),
+    61     3x              ],
+    62     3x          );
     63             }
     64
     65             /**
     66              * @inheritDoc
     67              *
     68              * @experimental Experimental in OpenFGA; may change in a minor release.
     69              */
     70             #[Override]
     71             public function getAction(): ?ActionInterface
     72             {
+    73     2x          return $this->action;
     74             }
     75
     76             /**
     77              * @inheritDoc
     78              *
     79              * @experimental Experimental in OpenFGA; may change in a minor release.
     80              */
     81             #[Override]
     82             public function getContext(): ?object
     83             {
+    84     2x          return $this->context;
     85             }
     86
     87             /**
     88              * @inheritDoc
     89              *
     90              * @experimental Experimental in OpenFGA; may change in a minor release.
     91              */
     92             #[Override]
     93             public function getResource(): ?ResourceInterface
     94             {
+    95     2x          return $this->resource;
     96             }
     97
     98             /**
     99              * @inheritDoc
    100              *
    101              * @experimental Experimental in OpenFGA; may change in a minor release.
    102              */
    103             #[Override]
    104             public function getSubject(): ?SubjectInterface
    105             {
+   106     2x          return $this->subject;
    107             }
    108
    109             /**
    110              * @inheritDoc
    111              *
    112              * @experimental Experimental in OpenFGA; may change in a minor release.
    113              */
    114             #[Override]
    115             public function jsonSerialize(): array | stdClass
    116             {
+   117    20x          $item = array_filter([
+   118    20x              'subject' => $this->subject?->jsonSerialize(),
+   119    20x              'action' => $this->action?->jsonSerialize(),
+   120    20x              'resource' => $this->resource?->jsonSerialize(),
+   121    20x              'context' => $this->context,
+   122    20x          ], static fn ($value): bool => null !== $value);
    123
+   124    20x          return [] === $item ? new stdClass : $item;
    125             }
    126         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
