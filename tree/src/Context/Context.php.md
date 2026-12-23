[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Context](README.md) / `Context.php`

# `src/Context/Context.php`

**100.0%** of lines covered: 38 of 38.

[View on GitHub](https://github.com/evansims/openfga-php/blob/8352251b8c127e6a5a3ce16f39105a971ec8e7e1/src/Context/Context.php) at `8352251`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-17 | no change | 100.0% | [#167 fix: correct nine SDK bugs found by the docs pass](https://github.com/evansims/openfga-php/pull/167) |

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Context;
      6
      7         use Fiber;
      8         use OpenFGA\ClientInterface;
      9         use OpenFGA\Models\{AuthorizationModelInterface, StoreInterface};
     10         use Override;
     11         use RuntimeException;
     12         use WeakMap;
     13
     14         /**
     15          * Ambient Context Manager.
     16          *
     17          * Provides Python-style context management for PHP, allowing functions
     18          * to access shared context without explicit parameter passing. This enables
     19          * a more ergonomic API where client, store, and model can be set once and
     20          * used implicitly by helper functions.
     21          *
     22          * Contexts support inheritance - child contexts automatically inherit values
     23          * from their parent context unless explicitly overridden. This allows for
     24          * flexible nesting where you can override just the pieces you need.
     25          *
     26          * Each Fiber keeps its own context, so concurrent Fibers never read or replace
     27          * each other's client, store or model. A Fiber that has not entered a context
     28          * of its own reads the context of the code outside any Fiber. A Fiber started
     29          * inside another Fiber's context does not inherit that context. Runtimes whose
     30          * coroutines are not Fibers share one context, so pass the client, store and
     31          * model to the helpers explicitly there.
     32          *
     33          * @example Basic usage with all parameters
     34          * context(function() {
     35          *     // All helper functions can now omit client/store/model parameters
     36          *     $allowed = allowed(tuple: tuple('user:anne', 'viewer', 'doc:1'));
     37          *     $users = users('doc:1', 'viewer', filter('user'));
     38          *     write(tuple('user:bob', 'editor', 'doc:1'));
     39          * }, client: $client, store: $store, model: $model);
     40          * @example Nested contexts with inheritance
     41          * context(function() {
     42          *     // Uses outer context's client and store
     43          *     $users1 = users('doc:1', 'viewer', filter('user')); // Uses model1
     44          *
     45          *     context(function() {
     46          *         // Inherits client/store, but uses different model
     47          *         $users2 = users('doc:2', 'editor', filter('user')); // Uses model2
     48          *     }, model: $model2);
     49          *
     50          * }, client: $client, store: $store, model: $model1);
     51          * @example Switching store in a nested context
     52          * context(function() {
     53          *     context(function() {
     54          *         // A different store and no model: uses $adminStore's latest model
     55          *         $allowed = allowed(tuple: tuple('user:anne', 'admin', 'store:settings'));
     56          *     }, store: $adminStore);
     57          *
     58          *     context(function() {
     59          *         // A different store with a model: uses $adminModel
     60          *         $allowed = allowed(tuple: tuple('user:anne', 'admin', 'store:settings'));
     61          *     }, store: $adminStore, model: $adminModel);
     62          * }, client: $client, store: $userStore, model: $model);
     63          * @example Error handling
     64          * try {
     65          *     // read() needs a store, and this context sets none
     66          *     $tuples = context(fn() => read(), client: $client);
     67          * } catch (ClientException $e) {
     68          *     echo $e->getMessage();
     69          * }
     70          */
     71         final class Context implements ContextInterface
     72         {
     73             private const string NO_CONTEXT = 'No context is currently active. '
     74                 . 'Wrap your code in Context::with() or use the context helper method.';
     75
     76             private static ?self $current = null;
     77
     78             /**
     79              * @var WeakMap<object, self>|null
     80              */
     81             private static ?WeakMap $fibers = null;
     82
     83             private function __construct(
     84                 private readonly ?ClientInterface $client = null,
     85                 private readonly StoreInterface | string | null $store = null,
     86                 private readonly AuthorizationModelInterface | string | null $model = null,
     87                 private readonly ?self $previous = null,
     88                 private readonly int $level = 0,
     89             ) {
+    90    29x      }
     91
     92             /**
     93              * @inheritDoc
     94              */
     95             #[Override]
     96             public static function current(): self
     97             {
     98                 return self::active() ?? throw new RuntimeException(self::NO_CONTEXT);
     99             }
    100
    101             /**
    102              * @inheritDoc
    103              */
    104             #[Override]
    105             public static function depth(): int
    106             {
+   107     7x          return self::active()->level ?? 0;
    108             }
    109
    110             /**
    111              * @inheritDoc
    112              */
    113             #[Override]
    114             public static function getClient(): ?ClientInterface
    115             {
+   116    30x          return self::active()?->client;
    117             }
    118
    119             /**
    120              * @inheritDoc
    121              */
    122             #[Override]
    123             public static function getModel(): AuthorizationModelInterface | string | null
    124             {
+   125    35x          return self::active()?->model;
    126             }
    127
    128             /**
    129              * @inheritDoc
    130              */
    131             #[Override]
    132             public static function getPrevious(): ?self
    133             {
    134                 return self::active()?->previous;
    135             }
    136
    137             /**
    138              * @inheritDoc
    139              */
    140             #[Override]
    141             public static function getStore(): StoreInterface | string | null
    142             {
+   143    28x          return self::active()?->store;
    144             }
    145
    146             /**
    147              * @inheritDoc
    148              */
    149             #[Override]
    150             public static function hasContext(): bool
    151             {
+   152     6x          return self::active() instanceof self;
    153             }
    154
    155             /**
    156              * @inheritDoc
    157              */
    158             #[Override]
    159             public static function with(
    160                 callable $fn,
    161                 ?ClientInterface $client = null,
    162                 StoreInterface | string | null $store = null,
    163                 AuthorizationModelInterface | string | null $model = null,
    164             ): mixed {
+   165    29x          $previous = self::active();
+   166    29x          $inherited = $previous?->store;
+   167    29x          $switchesStore = null !== $store
+   168    29x              && null !== $inherited
+   169    29x              && self::storeId($store) !== self::storeId($inherited);
+   170    29x          $context = new self(
+   171    29x              client: $client ?? $previous?->client,
+   172    29x              store: $store ?? $inherited,
+   173    29x              model: $model ?? ($switchesStore ? null : $previous?->model),
+   174    29x              previous: $previous,
+   175    29x              level: ($previous->level ?? 0) + 1,
+   176    29x          );
+   177    29x          $fiber = Fiber::getCurrent();
    178
+   179    29x          if (! $fiber instanceof Fiber) {
+   180    23x              self::$current = $context;
    181
    182                     try {
+   183    23x                  return $fn();
    184                     } finally {
+   185    23x                  self::$current = $previous;
    186                     }
    187                 }
    188
+   189    10x          $fibers = self::$fibers ??= new WeakMap;
+   190    10x          $entered = isset($fibers[$fiber]);
+   191    10x          $fibers[$fiber] = $context;
+   192    10x          unset($fiber);
    193
    194                 try {
+   195    10x              return $fn();
    196                 } finally {
+   197    10x              $fiber = Fiber::getCurrent();
    198
+   199    10x              if ($fiber instanceof Fiber) {
+   200    10x                  if ($entered && $previous instanceof self) {
+   201     1x                      $fibers[$fiber] = $previous;
    202                         } else {
+   203    10x                      unset($fibers[$fiber]);
    204                         }
    205                     }
    206                 }
    207             }
    208
    209             /**
    210              * Get the context that the running code reads.
    211              *
    212              * Inside a Fiber that has entered a context of its own, this is that Fiber's
    213              * innermost context; everywhere else it is the context of the code outside
    214              * any Fiber.
    215              *
    216              * @return self|null The active context, or null when none is active
    217              */
    218             private static function active(): ?self
    219             {
+   220    69x          $fiber = Fiber::getCurrent();
    221
+   222    69x          if (! $fiber instanceof Fiber || ! self::$fibers instanceof WeakMap) {
+   223    66x              return self::$current;
    224                 }
    225
+   226    11x          return self::$fibers[$fiber] ?? self::$current;
    227             }
    228
    229             /**
    230              * Get the ID of a store given as a store object or as an ID.
    231              *
    232              * @param  StoreInterface|string|null $store The store object, store ID, or null
    233              * @return string|null                The store ID, or null when no store is given
    234              */
    235             private static function storeId(StoreInterface | string | null $store): ?string
    236             {
+   237     8x          return $store instanceof StoreInterface ? $store->getId() : $store;
    238             }
    239         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
