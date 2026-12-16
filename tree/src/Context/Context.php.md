[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Context](README.md) / `Context.php`

# `src/Context/Context.php`

**100.0%** of lines covered: 33 of 33.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Context/Context.php) at `47f6198`

## Uncovered lines

None.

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
     51          * @example Partial context override
     52          * context(function() {
     53          *     // Set base client and store
     54          *     context(function() {
     55          *         // Override just the store for this operation
     56          *         $allowed = allowed(tuple: tuple('user:anne', 'admin', 'store:settings'));
     57          *     }, store: $adminStore);
     58          * }, client: $client, store: $userStore, model: $model);
     59          * @example Error handling
     60          * try {
     61          *     $result = context(function() {
     62          *         // If no context is active and helpers are called without params,
     63          *         // they will throw descriptive exceptions
     64          *         return allowed(tuple: tuple('user:test', 'viewer', 'doc:1'));
     65          *     }, client: $client); // Missing store/model will cause error
     66          * } catch (ClientException $e) {
     67          *     // Handle missing context parameters
     68          * }
     69          */
     70         final class Context implements ContextInterface
     71         {
     72             private const string NO_CONTEXT = 'No context is currently active. '
     73                 . 'Wrap your code in Context::with() or use the context helper method.';
     74
     75             private static ?self $current = null;
     76
     77             /**
     78              * @var WeakMap<object, self>|null
     79              */
     80             private static ?WeakMap $fibers = null;
     81
     82             private function __construct(
     83                 private readonly ?ClientInterface $client = null,
     84                 private readonly StoreInterface | string | null $store = null,
     85                 private readonly AuthorizationModelInterface | string | null $model = null,
     86                 private readonly ?self $previous = null,
     87                 private readonly int $level = 0,
     88             ) {
+    89    11x      }
     90
     91             /**
     92              * @inheritDoc
     93              */
     94             #[Override]
     95             public static function current(): self
     96             {
     97                 return self::active() ?? throw new RuntimeException(self::NO_CONTEXT);
     98             }
     99
    100             /**
    101              * @inheritDoc
    102              */
    103             #[Override]
    104             public static function depth(): int
    105             {
+   106     7x          return self::active()->level ?? 0;
    107             }
    108
    109             /**
    110              * @inheritDoc
    111              */
    112             #[Override]
    113             public static function getClient(): ?ClientInterface
    114             {
+   115     1x          return self::active()?->client;
    116             }
    117
    118             /**
    119              * @inheritDoc
    120              */
    121             #[Override]
    122             public static function getModel(): AuthorizationModelInterface | string | null
    123             {
+   124     2x          return self::active()?->model;
    125             }
    126
    127             /**
    128              * Get the previous context in the stack.
    129              */
    130             #[Override]
    131             public static function getPrevious(): ?self
    132             {
    133                 return self::active()?->previous;
    134             }
    135
    136             /**
    137              * @inheritDoc
    138              */
    139             #[Override]
    140             public static function getStore(): StoreInterface | string | null
    141             {
+   142     8x          return self::active()?->store;
    143             }
    144
    145             /**
    146              * @inheritDoc
    147              */
    148             #[Override]
    149             public static function hasContext(): bool
    150             {
+   151     6x          return self::active() instanceof self;
    152             }
    153
    154             /**
    155              * @inheritDoc
    156              */
    157             #[Override]
    158             public static function with(
    159                 callable $fn,
    160                 ?ClientInterface $client = null,
    161                 StoreInterface | string | null $store = null,
    162                 AuthorizationModelInterface | string | null $model = null,
    163             ): mixed {
+   164    11x          $previous = self::active();
+   165    11x          $context = new self(
+   166    11x              client: $client ?? $previous?->client,
+   167    11x              store: $store ?? $previous?->store,
+   168    11x              model: $model ?? $previous?->model,
+   169    11x              previous: $previous,
+   170    11x              level: ($previous->level ?? 0) + 1,
+   171    11x          );
+   172    11x          $fiber = Fiber::getCurrent();
    173
+   174    11x          if (! $fiber instanceof Fiber) {
+   175     5x              self::$current = $context;
    176
    177                     try {
+   178     5x                  return $fn();
    179                     } finally {
+   180     5x                  self::$current = $previous;
    181                     }
    182                 }
    183
+   184    10x          $fibers = self::$fibers ??= new WeakMap;
+   185    10x          $entered = isset($fibers[$fiber]);
+   186    10x          $fibers[$fiber] = $context;
+   187    10x          unset($fiber);
    188
    189                 try {
+   190    10x              return $fn();
    191                 } finally {
+   192    10x              $fiber = Fiber::getCurrent();
    193
+   194    10x              if ($fiber instanceof Fiber) {
+   195    10x                  if ($entered && $previous instanceof self) {
+   196     1x                      $fibers[$fiber] = $previous;
    197                         } else {
+   198    10x                      unset($fibers[$fiber]);
    199                         }
    200                     }
    201                 }
    202             }
    203
    204             /**
    205              * Get the context that the running code reads.
    206              *
    207              * Inside a Fiber that has entered a context of its own, this is that Fiber's
    208              * innermost context; everywhere else it is the context of the code outside
    209              * any Fiber.
    210              *
    211              * @return self|null The active context, or null when none is active
    212              */
    213             private static function active(): ?self
    214             {
+   215    12x          $fiber = Fiber::getCurrent();
    216
+   217    12x          if (! $fiber instanceof Fiber || ! self::$fibers instanceof WeakMap) {
+   218     9x              return self::$current;
    219                 }
    220
+   221    11x          return self::$fibers[$fiber] ?? self::$current;
    222             }
    223         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
