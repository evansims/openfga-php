# Context

Ambient Context Manager.

Provides Python-style context management for PHP, allowing functions to access shared context without explicit parameter passing. This enables a more ergonomic API where client, store, and model can be set once and used implicitly by helper functions.

Contexts support inheritance - child contexts automatically inherit values from their parent context unless explicitly overridden. This allows for flexible nesting where you can override just the pieces you need.

Each Fiber keeps its own context, so concurrent Fibers never read or replace each other's client, store or model. A Fiber that has not entered a context of its own reads the context of the code outside any Fiber. A Fiber started inside another Fiber's context does not inherit that context. Runtimes whose coroutines are not Fibers share one context, so pass the client, store and model to the helpers explicitly there.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [`current()`](#current)
  - [`depth()`](#depth)
  - [`getClient()`](#getclient)
  - [`getModel()`](#getmodel)
  - [`getPrevious()`](#getprevious)
  - [`getStore()`](#getstore)
  - [`hasContext()`](#hascontext)
  - [`with()`](#with)

</details>

## Namespace

`OpenFGA\Context`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Context/Context.php)

## Implements

- [`ContextInterface`](ContextInterface.md)

## Related Classes

- [ContextInterface](../Context/ContextInterface.md) (interface)

## Methods

### current

```php
public static function current(): self
```

Get the current ambient context.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Context/Context.php#L96)

#### Returns

`self` — The innermost active context

#### Throws

- `RuntimeException` — when no context is active

### depth

```php
public static function depth(): int
```

Get the current nesting depth of contexts.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Context/Context.php#L105)

#### Returns

`int` — The number of active contexts in the stack

### getClient

```php
public static function getClient(): ?OpenFGA\ClientInterface
```

Get the current client.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Context/Context.php#L114)

#### Returns

[`ClientInterface`](../ClientInterface.md) &#124; `null` — The current client instance or null if not set

### getModel

```php
public static function getModel(): OpenFGA\Models\AuthorizationModelInterface|string|null
```

Get the current authorization model.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Context/Context.php#L123)

#### Returns

[`AuthorizationModelInterface`](../Models/AuthorizationModelInterface.md) &#124; `string` &#124; `null` — The current model instance, model ID, or null if not set

### getPrevious

```php
public static function getPrevious(): ?self
```

Get the previous context in the stack.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Context/Context.php#L132)

#### Returns

`self` &#124; `null` — The context the current one was entered in, or null when there is none

### getStore

```php
public static function getStore(): OpenFGA\Models\StoreInterface|string|null
```

Get the current store.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Context/Context.php#L141)

#### Returns

[`StoreInterface`](../Models/StoreInterface.md) &#124; `string` &#124; `null` — The current store instance, store ID, or null if not set

### hasContext

```php
public static function hasContext(): bool
```

Check if an ambient context is currently active.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Context/Context.php#L150)

#### Returns

`bool` — True if at least one context is active, false otherwise

### with

```php
public static function with(
    callable $fn,
    ?OpenFGA\ClientInterface $client = null,
    OpenFGA\Models\StoreInterface|string|null $store = null,
    OpenFGA\Models\AuthorizationModelInterface|string|null $model = null,
): mixed
```

Execute a callable within a new ambient context.

An inner context that sets a different store (compared by ID) and no model does not inherit the outer model, so the server uses that store's latest model.

Inside a context that sets a model, passing `null` as a helper's model does not select the store's latest model; pass the model ID explicitly.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Context/Context.php#L159)

#### Parameters

| Name      | Type                                                                                                    | Description                                |
| --------- | ------------------------------------------------------------------------------------------------------- | ------------------------------------------ |
| `$fn`     | `callable(): T`                                                                                         | The callable to execute within the context |
| `$client` | [`ClientInterface`](../ClientInterface.md) &#124; `null`                                                | Optional client for the context            |
| `$store`  | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string` &#124; `null`                           | Optional store for the context             |
| `$model`  | [`AuthorizationModelInterface`](../Models/AuthorizationModelInterface.md) &#124; `string` &#124; `null` | Optional model for the context             |

#### Returns

`T` — The result of the callable execution

#### Throws

- `Throwable` — Re-throws any exception from the callable
