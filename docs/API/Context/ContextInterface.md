# ContextInterface

Manages ambient context for OpenFGA operations.

This interface provides a way to manage and access contextual information (client, store, and model) throughout the execution of OpenFGA operations. It implements a stack-based context system that allows nested contexts. Each Fiber keeps its own stack, so concurrent Fibers never see each other's contexts; a Fiber that has not entered a context reads the one outside any Fiber.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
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

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Context/ContextInterface.php)

## Related Classes

- [Context](../Context/Context.md) (implementation)

## Methods

### current

```php
public static function current(): self
```

Get the current ambient context.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Context/ContextInterface.php#L30)

#### Returns

`self` — The innermost active context

#### Throws

- `RuntimeException` — when no context is active

### depth

```php
public static function depth(): int
```

Get the current nesting depth of contexts.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Context/ContextInterface.php#L37)

#### Returns

`int` — The number of active contexts in the stack

### getClient

```php
public static function getClient(): ClientInterface|null
```

Get the current client.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Context/ContextInterface.php#L44)

#### Returns

[`ClientInterface`](../ClientInterface.md) &#124; `null` — The current client instance or null if not set

### getModel

```php
public static function getModel(): AuthorizationModelInterface|string|null
```

Get the current authorization model.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Context/ContextInterface.php#L51)

#### Returns

[`AuthorizationModelInterface`](../Models/AuthorizationModelInterface.md) &#124; `string` &#124; `null` — The current model instance, model ID, or null if not set

### getPrevious

```php
public static function getPrevious(): self|null
```

Get the previous context in the stack.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Context/ContextInterface.php#L58)

#### Returns

`self` &#124; `null` — The context the current one was entered in, or null when there is none

### getStore

```php
public static function getStore(): StoreInterface|string|null
```

Get the current store.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Context/ContextInterface.php#L65)

#### Returns

[`StoreInterface`](../Models/StoreInterface.md) &#124; `string` &#124; `null` — The current store instance, store ID, or null if not set

### hasContext

```php
public static function hasContext(): bool
```

Check if an ambient context is currently active.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Context/ContextInterface.php#L72)

#### Returns

`bool` — True if at least one context is active, false otherwise

### with

```php
public static function with(
    callable $fn,
    ?OpenFGA\ClientInterface $client = null,
    StoreInterface|string|null $store = null,
    AuthorizationModelInterface|string|null $model = null,
): T
```

Execute a callable within a new ambient context.

An inner context that sets a different store (compared by ID) and no model does not inherit the outer model, so the server uses that store's latest model.

Inside a context that sets a model, passing `null` as a helper's model does not select the store's latest model; pass the model ID explicitly.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Context/ContextInterface.php#L94)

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
