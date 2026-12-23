# AuthorizationModelsInterface

Collection interface for OpenFGA authorization model objects.

This interface defines a collection that holds authorization model objects, which define the relationship structure and permissions within an OpenFGA store. Each model contains type definitions, relations, and optionally conditions.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [`add()`](#add)
  - [`clear()`](#clear)
  - [`count()`](#count)
  - [`current()`](#current)
  - [`every()`](#every)
  - [`filter()`](#filter)
  - [`first()`](#first)
  - [`get()`](#get)
  - [`isEmpty()`](#isempty)
  - [`jsonSerialize()`](#jsonserialize)
  - [`key()`](#key)
  - [`next()`](#next)
  - [`offsetExists()`](#offsetexists)
  - [`offsetGet()`](#offsetget)
  - [`offsetSet()`](#offsetset)
  - [`offsetUnset()`](#offsetunset)
  - [`reduce()`](#reduce)
  - [`rewind()`](#rewind)
  - [`schema()`](#schema)
  - [`some()`](#some)
  - [`toArray()`](#toarray)
  - [`valid()`](#valid)
  - [`withItems()`](#withitems)

</details>

## Namespace

`OpenFGA\Models\Collections`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/AuthorizationModelsInterface.php)

## Implements

- [`IndexedCollectionInterface`](IndexedCollectionInterface.md)
- `Traversable`
- `JsonSerializable`
- `Iterator`
- `Countable`
- `ArrayAccess`

## Related Classes

- [AuthorizationModels](../../Models/Collections/AuthorizationModels.md) (implementation)

## Methods

### add

```php
public function add(OpenFGA\Models\AuthorizationModelInterface $item): static
```

Add an item to the end of the collection.

This method appends a new model object to the collection, automatically assigning it the next available integer index. The item is validated to ensure it matches the expected type for this collection, maintaining type safety throughout the authorization data processing pipeline.

This operation modifies the current collection instance directly, making it suitable for building collections incrementally. For immutable operations, use the `withItems()` method instead, which creates new collection instances without modifying the original.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollectionInterface.php#L95)

#### Parameters

| Name    | Type                                                                         | Description                                       |
| ------- | ---------------------------------------------------------------------------- | ------------------------------------------------- |
| `$item` | [`AuthorizationModelInterface`](../../Models/AuthorizationModelInterface.md) | The OpenFGA model object to add to the collection |

#### Returns

`$this` — The same collection instance for method chaining

#### Throws

- [`ClientThrowable`](../../Exceptions/ClientThrowable.md) — If the item is not of the expected type or fails validation

### clear

```php
public function clear(): void
```

Remove all items from the collection.

This method empties the collection, resetting it to its initial state with no items and a count of zero.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollectionInterface.php#L103)

#### Returns

`void`

### count

```php
public function count(): int<0, max>
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollectionInterface.php#L109)

#### Returns

`int`&lt;`0`, `max`&gt;

### current

```php
public function current(): OpenFGA\Models\AuthorizationModelInterface
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollectionInterface.php#L116)

#### Returns

[`AuthorizationModelInterface`](../../Models/AuthorizationModelInterface.md)

### every

```php
public function every(callable $callback): bool
```

Check if all items in the collection match the given condition.

This method tests whether all items in the collection satisfy the provided callback function. Returns true if all items pass the test, false if any item fails.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollectionInterface.php#L128)

#### Parameters

| Name        | Type                                          | Description                                           |
| ----------- | --------------------------------------------- | ----------------------------------------------------- |
| `$callback` | `callable(AuthorizationModelInterface): bool` | A function that tests each item and returns a boolean |

#### Returns

`bool` — True if all items match the condition, false otherwise

### filter

```php
public function filter(callable $callback): static
```

Create a new collection containing only items that match the condition.

This method creates a new collection containing only the items from the current collection that satisfy the provided callback function.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollectionInterface.php#L139)

#### Parameters

| Name        | Type                                          | Description                                           |
| ----------- | --------------------------------------------- | ----------------------------------------------------- |
| `$callback` | `callable(AuthorizationModelInterface): bool` | A function that tests each item and returns a boolean |

#### Returns

`static` — A new collection containing only the matching items

### first

```php
public function first(?callable $callback = null): OpenFGA\Models\AuthorizationModelInterface|null
```

Get the first item in the collection, optionally matching a condition.

When called without a callback, returns the first item in the collection. When called with a callback, returns the first item that satisfies the condition.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollectionInterface.php#L150)

#### Parameters

| Name        | Type                                                        | Description                         |
| ----------- | ----------------------------------------------------------- | ----------------------------------- |
| `$callback` | `callable(AuthorizationModelInterface): bool` &#124; `null` | Optional function to test each item |

#### Returns

[`AuthorizationModelInterface`](../../Models/AuthorizationModelInterface.md) &#124; `null` — The first matching item, or null if none found

### get

```php
public function get(int $offset): OpenFGA\Models\AuthorizationModelInterface|null
```

Get an item by its position in the collection.

This method retrieves the item at the specified index position. Returns null if the index is out of bounds.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollectionInterface.php#L161)

#### Parameters

| Name      | Type  | Description                                |
| --------- | ----- | ------------------------------------------ |
| `$offset` | `int` | The index position of the item to retrieve |

#### Returns

[`AuthorizationModelInterface`](../../Models/AuthorizationModelInterface.md) &#124; `null` — The item at the specified position, or null if not found

### isEmpty

```php
public function isEmpty(): bool
```

Check if the collection contains no items.

This method provides a convenient way to test whether the collection is empty without needing to check the count.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollectionInterface.php#L171)

#### Returns

`bool` — True if the collection is empty, false otherwise

### jsonSerialize

```php
public function jsonSerialize(): array
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/AuthorizationModelsInterface.php#L41)

#### Returns

`array`&lt;`int`, `array{id: string, schema_version: string, type_definitions: array<int, array{type: string, relations: array<string, mixed>|stdClass, metadata?: array<string, mixed>}>, conditions?: array<string, array{name: string, expression: string, parameters?: array<string, mixed>|stdClass, metadata?: array<string, mixed>}>}`&gt;

### key

```php
public function key(): int
```

Get the current iterator key.

This method returns the current position in the collection iteration, which is always an integer for indexed collections.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollectionInterface.php#L188)

#### Returns

`int` — The current iterator position

### next

```php
public function next(): void
```

Move the iterator to the next position.

This method advances the internal iterator pointer to the next item in the collection sequence.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollectionInterface.php#L197)

#### Returns

`void`

### offsetExists

```php
public function offsetExists(mixed $offset): bool
```

Check if an offset exists in the collection.

This method determines whether the collection contains an item at the specified offset position.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollectionInterface.php#L209)

#### Parameters

| Name      | Type    | Description                       |
| --------- | ------- | --------------------------------- |
| `$offset` | `mixed` | The offset to check for existence |

#### Returns

`bool` — True if the offset exists, false otherwise

### offsetGet

```php
public function offsetGet(mixed $offset): OpenFGA\Models\AuthorizationModelInterface|null
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollectionInterface.php#L217)

#### Parameters

| Name      | Type    | Description |
| --------- | ------- | ----------- |
| `$offset` | `mixed` |             |

#### Returns

[`AuthorizationModelInterface`](../../Models/AuthorizationModelInterface.md) &#124; `null`

### offsetSet

```php
public function offsetSet(int|string|null $offset, OpenFGA\Models\AuthorizationModelInterface $value): void
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollectionInterface.php#L226)

#### Parameters

| Name      | Type                                                                         | Description |
| --------- | ---------------------------------------------------------------------------- | ----------- |
| `$offset` | `int` &#124; `string` &#124; `null`                                          |             |
| `$value`  | [`AuthorizationModelInterface`](../../Models/AuthorizationModelInterface.md) |             |

#### Returns

`void`

#### Throws

- [`ClientThrowable`](../../Exceptions/ClientThrowable.md) — If the value is not of the expected type

### offsetUnset

```php
public function offsetUnset(mixed $offset): void
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollectionInterface.php#L232)

#### Parameters

| Name      | Type    | Description |
| --------- | ------- | ----------- |
| `$offset` | `mixed` |             |

#### Returns

`void`

### reduce

```php
public function reduce(U $initial, callable $callback): U
```

Reduce the collection to a single value using a callback function.

This method iteratively applies a callback function to accumulate the collection items into a single value, starting with an initial value.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollectionInterface.php#L246)

#### Parameters

| Name        | Type                                          | Description                                              |
| ----------- | --------------------------------------------- | -------------------------------------------------------- |
| `$initial`  | `U`                                           | The initial value to start the reduction                 |
| `$callback` | `callable(U, AuthorizationModelInterface): U` | A function that accepts the accumulator and current item |

#### Returns

`U` — The final accumulated value

### rewind

```php
public function rewind(): void
```

Reset the iterator to the beginning of the collection.

This method moves the internal iterator pointer back to the first item in the collection.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollectionInterface.php#L255)

#### Returns

`void`

### schema

```php
public static function schema(): CollectionSchemaInterface
```

Get the schema definition for this collection type.

Returns the schema that defines the structure, validation rules, and serialization behavior for this collection type. The schema specifies the expected item type, validation constraints, and transformation rules that ensure all items in the collection conform to OpenFGA data requirements.

Collection schemas enable:

- Type validation for all added items
- Consistent serialization across different contexts
- API compatibility verification
- Runtime type checking and error reporting

The schema system ensures that authorization data maintains integrity throughout processing, preventing type mismatches that could lead to authorization failures or security vulnerabilities.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollectionInterface.php#L74)

#### Returns

[`CollectionSchemaInterface`](../../Schemas/CollectionSchemaInterface.md) — The schema definition containing validation rules and type constraints for this collection

#### Throws

- [`ClientThrowable`](../../Exceptions/ClientThrowable.md) — If the item type is not properly defined or schema configuration is invalid

### some

```php
public function some(callable $callback): bool
```

Check if at least one item in the collection matches the given condition.

This method tests whether at least one item in the collection satisfies the provided callback function. Returns true if any item passes the test, false if all items fail.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollectionInterface.php#L267)

#### Parameters

| Name        | Type                                          | Description                                           |
| ----------- | --------------------------------------------- | ----------------------------------------------------- |
| `$callback` | `callable(AuthorizationModelInterface): bool` | A function that tests each item and returns a boolean |

#### Returns

`bool` — True if any item matches the condition, false otherwise

### toArray

```php
public function toArray(): array<int|string, OpenFGA\Models\AuthorizationModelInterface>
```

Convert the collection to a standard PHP array.

This method creates a native PHP array containing all items in the collection, preserving their order and indexes.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollectionInterface.php#L277)

#### Returns

`array`&lt;`int` &#124; `string`, [`AuthorizationModelInterface`](../../Models/AuthorizationModelInterface.md)&gt; — A standard PHP array containing all collection items

### valid

```php
public function valid(): bool
```

Check if the current iterator position is valid.

This method determines whether the current iterator position points to a valid item in the collection.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollectionInterface.php#L288)

#### Returns

`bool` — True if the current position is valid, false otherwise

### withItems

```php
public function withItems(
    iterable<OpenFGA\Models\AuthorizationModelInterface>|OpenFGA\Models\AuthorizationModelInterface ...$items,
): static
```

Copy the collection and add items to the copy.

The copy holds this collection's items followed by the provided ones. Unlike add(), this leaves the collection itself unchanged.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollectionInterface.php#L302)

#### Parameters

| Name     | Type                                                                                                                                                                               | Description              |
| -------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------ |
| `$items` | `iterable`&lt;[`AuthorizationModelInterface`](../../Models/AuthorizationModelInterface.md)&gt; &#124; [`AuthorizationModelInterface`](../../Models/AuthorizationModelInterface.md) | Items to add to the copy |

#### Returns

`static` — A new collection holding the items of both

#### Throws

- [`ClientException`](../../Exceptions/ClientException.md) — If any item is not of the expected type
