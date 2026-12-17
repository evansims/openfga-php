# Context

Ambient Context Manager. Provides Python-style context management for PHP, allowing functions to access shared context without explicit parameter passing. This enables a more ergonomic API where client, store, and model can be set once and used implicitly by helper functions. Contexts support inheritance - child contexts automatically inherit values from their parent context unless explicitly overridden. This allows for flexible nesting where you can override just the pieces you need. Each Fiber keeps its own context, so concurrent Fibers never read or replace each other&#039;s client, store or model. A Fiber that has not entered a context of its own reads the context of the code outside any Fiber. A Fiber started inside another Fiber&#039;s context does not inherit that context. Runtimes whose coroutines are not Fibers share one context, so pass the client, store and model to the helpers explicitly there.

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

*<small>Implements Context\ContextInterface</small>*

```php
public function current(): OpenFGA\Context\ContextInterface

```

Get the current ambient context.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Context/ContextInterface.php#L28)

#### Returns

[`ContextInterface`](ContextInterface.md)

### depth

*<small>Implements Context\ContextInterface</small>*

```php
public function depth(): int

```

Get the current nesting depth of contexts.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Context/ContextInterface.php#L35)

#### Returns

`int` — The number of active contexts in the stack

### getClient

*<small>Implements Context\ContextInterface</small>*

```php
public function getClient(): ClientInterface|null

```

Get the current client.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Context/ContextInterface.php#L42)

#### Returns

[`ClientInterface`](../ClientInterface.md) &#124; `null` — The current client instance or null if not set

### getModel

*<small>Implements Context\ContextInterface</small>*

```php
public function getModel(): AuthorizationModelInterface|string|null

```

Get the current authorization model.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Context/ContextInterface.php#L49)

#### Returns

[`AuthorizationModelInterface`](../Models/AuthorizationModelInterface.md) &#124; `string` &#124; `null` — The current model instance, model ID, or null if not set

### getPrevious

*<small>Implements Context\ContextInterface</small>*

```php
public function getPrevious(): ?OpenFGA\Context\ContextInterface

```

Get the previous context in the stack.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Context/ContextInterface.php#L54)

#### Returns

[`ContextInterface`](ContextInterface.md) &#124; `null`

### getStore

*<small>Implements Context\ContextInterface</small>*

```php
public function getStore(): StoreInterface|string|null

```

Get the current store.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Context/ContextInterface.php#L61)

#### Returns

[`StoreInterface`](../Models/StoreInterface.md) &#124; `string` &#124; `null` — The current store instance, store ID, or null if not set

### hasContext

*<small>Implements Context\ContextInterface</small>*

```php
public function hasContext(): bool

```

Check if an ambient context is currently active.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Context/ContextInterface.php#L68)

#### Returns

`bool` — True if at least one context is active, false otherwise

### with

*<small>Implements Context\ContextInterface</small>*

```php
public function with(
    callable $fn,
    ?OpenFGA\ClientInterface $client = NULL,
    StoreInterface|string|null $store = NULL,
    AuthorizationModelInterface|string|null $model = NULL,
): T

```

Execute a callable within a new ambient context. An inner context that sets a different store (compared by ID) and no model does not inherit the outer model, so the server uses that store&#039;s latest model. Inside a context that sets a model, passing `null` as a helper&#039;s model does not select the store&#039;s latest model; pass the model ID explicitly.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Context/ContextInterface.php#L90)

#### Parameters

| Name      | Type                                                                                                    | Description                     |
| --------- | ------------------------------------------------------------------------------------------------------- | ------------------------------- |
| `$fn`     | `callable`                                                                                              |                                 |
| `$client` | [`ClientInterface`](../ClientInterface.md) &#124; `null`                                                | Optional client for the context |
| `$store`  | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string` &#124; `null`                           | Optional store for the context  |
| `$model`  | [`AuthorizationModelInterface`](../Models/AuthorizationModelInterface.md) &#124; `string` &#124; `null` | Optional model for the context  |

#### Returns

`T` — The result of the callable execution
