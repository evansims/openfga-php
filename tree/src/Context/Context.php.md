[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Context](README.md) / `Context.php`

# `src/Context/Context.php`

**100.0%** of lines covered: 38 of 38.

[View on GitHub](https://github.com/evansims/openfga-php/blob/693d5ea7a7f6c6546f2ea14cc1a25b66ecb7a769/src/Context/Context.php) at `693d5ea`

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
     65          *     $result = context(function() {
     66          *         // If no context is active and helpers are called without params,
     67          *         // they will throw descriptive exceptions
     68          *         return allowed(tuple: tuple('user:test', 'viewer', 'doc:1'));
     69          *     }, client: $client); // Missing store/model will cause error
     70          * } catch (ClientException $e) {
     71          *     // Handle missing context parameters
     72          * }
     73          */
     74         final class Context implements ContextInterface
     75         {
     76             private const string NO_CONTEXT = 'No context is currently active. '
     77                 . 'Wrap your code in Context::with() or use the context helper method.';
     78
     79             private static ?self $current = null;
     80
     81             /**
     82              * @var WeakMap<object, self>|null
     83              */
     84             private static ?WeakMap $fibers = null;
     85
     86             private function __construct(
     87                 private readonly ?ClientInterface $client = null,
     88                 private readonly StoreInterface | string | null $store = null,
     89                 private readonly AuthorizationModelInterface | string | null $model = null,
     90                 private readonly ?self $previous = null,
     91                 private readonly int $level = 0,
     92             ) {
+    93    28x      }
     94
     95             /**
     96              * @inheritDoc
     97              */
     98             #[Override]
     99             public static function current(): self
    100             {
    101                 return self::active() ?? throw new RuntimeException(self::NO_CONTEXT);
    102             }
    103
    104             /**
    105              * @inheritDoc
    106              */
    107             #[Override]
    108             public static function depth(): int
    109             {
+   110     7x          return self::active()->level ?? 0;
    111             }
    112
    113             /**
    114              * @inheritDoc
    115              */
    116             #[Override]
    117             public static function getClient(): ?ClientInterface
    118             {
+   119    26x          return self::active()?->client;
    120             }
    121
    122             /**
    123              * @inheritDoc
    124              */
    125             #[Override]
    126             public static function getModel(): AuthorizationModelInterface | string | null
    127             {
+   128    26x          return self::active()?->model;
    129             }
    130
    131             /**
    132              * Get the previous context in the stack.
    133              */
    134             #[Override]
    135             public static function getPrevious(): ?self
    136             {
    137                 return self::active()?->previous;
    138             }
    139
    140             /**
    141              * @inheritDoc
    142              */
    143             #[Override]
    144             public static function getStore(): StoreInterface | string | null
    145             {
+   146    23x          return self::active()?->store;
    147             }
    148
    149             /**
    150              * @inheritDoc
    151              */
    152             #[Override]
    153             public static function hasContext(): bool
    154             {
+   155     6x          return self::active() instanceof self;
    156             }
    157
    158             /**
    159              * @inheritDoc
    160              */
    161             #[Override]
    162             public static function with(
    163                 callable $fn,
    164                 ?ClientInterface $client = null,
    165                 StoreInterface | string | null $store = null,
    166                 AuthorizationModelInterface | string | null $model = null,
    167             ): mixed {
+   168    28x          $previous = self::active();
+   169    28x          $inherited = $previous?->store;
+   170    28x          $switchesStore = null !== $store
+   171    28x              && null !== $inherited
+   172    28x              && self::storeId($store) !== self::storeId($inherited);
+   173    28x          $context = new self(
+   174    28x              client: $client ?? $previous?->client,
+   175    28x              store: $store ?? $inherited,
+   176    28x              model: $model ?? ($switchesStore ? null : $previous?->model),
+   177    28x              previous: $previous,
+   178    28x              level: ($previous->level ?? 0) + 1,
+   179    28x          );
+   180    28x          $fiber = Fiber::getCurrent();
    181
+   182    28x          if (! $fiber instanceof Fiber) {
+   183    22x              self::$current = $context;
    184
    185                     try {
+   186    22x                  return $fn();
    187                     } finally {
+   188    22x                  self::$current = $previous;
    189                     }
    190                 }
    191
+   192    10x          $fibers = self::$fibers ??= new WeakMap;
+   193    10x          $entered = isset($fibers[$fiber]);
+   194    10x          $fibers[$fiber] = $context;
+   195    10x          unset($fiber);
    196
    197                 try {
+   198    10x              return $fn();
    199                 } finally {
+   200    10x              $fiber = Fiber::getCurrent();
    201
+   202    10x              if ($fiber instanceof Fiber) {
+   203    10x                  if ($entered && $previous instanceof self) {
+   204     1x                      $fibers[$fiber] = $previous;
    205                         } else {
+   206    10x                      unset($fibers[$fiber]);
    207                         }
    208                     }
    209                 }
    210             }
    211
    212             /**
    213              * Get the context that the running code reads.
    214              *
    215              * Inside a Fiber that has entered a context of its own, this is that Fiber's
    216              * innermost context; everywhere else it is the context of the code outside
    217              * any Fiber.
    218              *
    219              * @return self|null The active context, or null when none is active
    220              */
    221             private static function active(): ?self
    222             {
+   223    52x          $fiber = Fiber::getCurrent();
    224
+   225    52x          if (! $fiber instanceof Fiber || ! self::$fibers instanceof WeakMap) {
+   226    49x              return self::$current;
    227                 }
    228
+   229    11x          return self::$fibers[$fiber] ?? self::$current;
    230             }
    231
    232             /**
    233              * Get the ID of a store given as a store object or as an ID.
    234              *
    235              * @param  StoreInterface|string|null $store The store object, store ID, or null
    236              * @return string|null                The store ID, or null when no store is given
    237              */
    238             private static function storeId(StoreInterface | string | null $store): ?string
    239             {
+   240     8x          return $store instanceof StoreInterface ? $store->getId() : $store;
    241             }
    242         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
