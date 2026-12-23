# ConditionGenericTypes

The generic types of a condition parameter's list or map type, in order.

A `list<string>` parameter has one generic type, `string`; a `map<int>` parameter has one, `int`. The API sends and receives them as a list, so build this collection from a list such as `[new ConditionParameter(TypeName::STRING)]`.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [Constructor](#constructor)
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

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/ConditionGenericTypes.php)

## Implements

- [`IndexedCollectionInterface`](IndexedCollectionInterface.md)
- `Traversable`
- `JsonSerializable`
- `Iterator`
- `Countable`
- `ArrayAccess`
- [`ConditionGenericTypesInterface`](ConditionGenericTypesInterface.md)

## Related Classes

- [ConditionGenericTypesInterface](../../Models/Collections/ConditionGenericTypesInterface.md) (interface)

## Methods

### Constructor

```php
public function __construct(
    iterable<OpenFGA\Models\ConditionParameterInterface>|OpenFGA\Models\ConditionParameterInterface ...$items,
)
```

Create a collection from models, in order.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollection.php#L77)

#### Parameters

| Name     | Type                                                                                                                                                                               | Description                                                    |
| -------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------- |
| `$items` | `iterable`&lt;[`ConditionParameterInterface`](../../Models/ConditionParameterInterface.md)&gt; &#124; [`ConditionParameterInterface`](../../Models/ConditionParameterInterface.md) | The models, each on its own or in an iterable such as an array |

#### Throws

- [`ClientThrowable`](../../Exceptions/ClientThrowable.md) — If an item is not of the type the collection holds
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails

### add

```php
public function add(mixed $item): static
```

Add an item to the end of the collection.

This method appends a new model object to the collection, automatically assigning it the next available integer index. The item is validated to ensure it matches the expected type for this collection, maintaining type safety throughout the authorization data processing pipeline.

This operation modifies the current collection instance directly, making it suitable for building collections incrementally. For immutable operations, use the `withItems()` method instead, which creates new collection instances without modifying the original.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollection.php#L151)

#### Parameters

| Name    | Type                                                                         | Description                                       |
| ------- | ---------------------------------------------------------------------------- | ------------------------------------------------- |
| `$item` | [`ConditionParameterInterface`](../../Models/ConditionParameterInterface.md) | The OpenFGA model object to add to the collection |

#### Returns

`$this` — The same collection instance for method chaining

#### Throws

- [`ClientThrowable`](../../Exceptions/ClientThrowable.md) — If the item is not an instance of the expected type
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails

### clear

```php
public function clear(): void
```

Remove all items from the collection.

This method empties the collection, resetting it to its initial state with no items and a count of zero.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollection.php#L167)

#### Returns

`void`

### count

```php
public function count(): int<0, max>
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollection.php#L180)

#### Returns

`int`&lt;`0`, `max`&gt;

### current

```php
public function current(): OpenFGA\Models\ModelInterface
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollection.php#L193)

#### Returns

[`ConditionParameterInterface`](../../Models/ConditionParameterInterface.md)

#### Throws

- [`ClientThrowable`](../../Exceptions/ClientThrowable.md) — If the current position key is not an integer
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails

### every

```php
public function every(callable $callback): bool
```

Check if all items in the collection match the given condition.

This method tests whether all items in the collection satisfy the provided callback function. Returns true if all items pass the test, false if any item fails.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollection.php#L204)

#### Parameters

| Name        | Type                                          | Description                                           |
| ----------- | --------------------------------------------- | ----------------------------------------------------- |
| `$callback` | `callable(ConditionParameterInterface): bool` | A function that tests each item and returns a boolean |

#### Returns

`bool` — True if all items match the condition, false otherwise

### filter

```php
public function filter(callable $callback): static
```

Create a new collection containing only items that match the condition.

This method creates a new collection containing only the items from the current collection that satisfy the provided callback function.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollection.php#L225)

#### Parameters

| Name        | Type                                          | Description                                           |
| ----------- | --------------------------------------------- | ----------------------------------------------------- |
| `$callback` | `callable(ConditionParameterInterface): bool` | A function that tests each item and returns a boolean |

#### Returns

`static` — A new collection containing only the matching items

#### Throws

- [`ClientThrowable`](../../Exceptions/ClientThrowable.md) — If the filtered items fail validation during construction
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails

### first

```php
public function first(?callable $callback = null)
```

Get the first item in the collection, optionally matching a condition.

When called without a callback, returns the first item in the collection. When called with a callback, returns the first item that satisfies the condition.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollection.php#L242)

#### Parameters

| Name        | Type                                                        | Description                         |
| ----------- | ----------------------------------------------------------- | ----------------------------------- |
| `$callback` | `callable(ConditionParameterInterface): bool` &#124; `null` | Optional function to test each item |

#### Returns

[`ConditionParameterInterface`](../../Models/ConditionParameterInterface.md) &#124; `null` — The first matching item, or null if none found

### get

```php
public function get(int $offset)
```

Get an item by its position in the collection.

This method retrieves the item at the specified index position. Returns null if the index is out of bounds.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollection.php#L261)

#### Parameters

| Name      | Type  | Description                                |
| --------- | ----- | ------------------------------------------ |
| `$offset` | `int` | The index position of the item to retrieve |

#### Returns

[`ConditionParameterInterface`](../../Models/ConditionParameterInterface.md) &#124; `null` — The item at the specified position, or null if not found

### isEmpty

```php
public function isEmpty(): bool
```

Check if the collection contains no items.

This method provides a convenient way to test whether the collection is empty without needing to check the count.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollection.php#L270)

#### Returns

`bool` — True if the collection is empty, false otherwise

### jsonSerialize

```php
public function jsonSerialize(): array
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollection.php#L279)

#### Returns

`array`&lt;`int` &#124; `string`, `mixed`&gt;

### key

```php
public function key(): int
```

Get the current iterator key.

This method returns the current position in the collection iteration, which is always an integer for indexed collections.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollection.php#L295)

#### Returns

`int` — The current iterator position

#### Throws

- [`ClientThrowable`](../../Exceptions/ClientThrowable.md) — If the current position key is not an integer
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails

### next

```php
public function next(): void
```

Move the iterator to the next position.

This method advances the internal iterator pointer to the next item in the collection sequence.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollection.php#L310)

#### Returns

`void`

### offsetExists

```php
public function offsetExists(mixed $offset): bool
```

Check if an offset exists in the collection.

This method determines whether the collection contains an item at the specified offset position.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollection.php#L323)

#### Parameters

| Name      | Type    | Description                       |
| --------- | ------- | --------------------------------- |
| `$offset` | `mixed` | The offset to check for existence |

#### Returns

`bool` — True if the offset exists, false otherwise

### offsetGet

```php
public function offsetGet(mixed $offset): ?OpenFGA\Models\ModelInterface
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollection.php#L336)

#### Parameters

| Name      | Type    | Description |
| --------- | ------- | ----------- |
| `$offset` | `mixed` |             |

#### Returns

[`ConditionParameterInterface`](../../Models/ConditionParameterInterface.md) &#124; `null`

### offsetSet

```php
public function offsetSet(mixed $offset, mixed $value): void
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollection.php#L353)

#### Parameters

| Name      | Type                                                                         | Description |
| --------- | ---------------------------------------------------------------------------- | ----------- |
| `$offset` | `int` &#124; `string` &#124; `null`                                          |             |
| `$value`  | [`ConditionParameterInterface`](../../Models/ConditionParameterInterface.md) |             |

#### Returns

`void`

#### Throws

- [`ClientThrowable`](../../Exceptions/ClientThrowable.md) — If the value is not an instance of the expected type
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails

### offsetUnset

```php
public function offsetUnset(mixed $offset): void
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollection.php#L372)

#### Parameters

| Name      | Type    | Description |
| --------- | ------- | ----------- |
| `$offset` | `mixed` |             |

#### Returns

`void`

### reduce

```php
public function reduce(mixed $initial, callable $callback): mixed
```

Reduce the collection to a single value using a callback function.

This method iteratively applies a callback function to accumulate the collection items into a single value, starting with an initial value.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollection.php#L390)

#### Parameters

| Name        | Type                                          | Description                                              |
| ----------- | --------------------------------------------- | -------------------------------------------------------- |
| `$initial`  | `U`                                           | The initial value to start the reduction                 |
| `$callback` | `callable(U, ConditionParameterInterface): U` | A function that accepts the accumulator and current item |

#### Returns

`U` — The final accumulated value

### rewind

```php
public function rewind(): void
```

Reset the iterator to the beginning of the collection.

This method moves the internal iterator pointer back to the first item in the collection.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollection.php#L405)

#### Returns

`void`

### schema

```php
public static function schema(): OpenFGA\Schemas\CollectionSchemaInterface
```

Get the schema definition for this collection type.

Returns the schema that defines the structure, validation rules, and serialization behavior for this collection type. The schema specifies the expected item type, validation constraints, and transformation rules that ensure all items in the collection conform to OpenFGA data requirements.

Collection schemas enable:

- Type validation for all added items
- Consistent serialization across different contexts
- API compatibility verification
- Runtime type checking and error reporting

The schema system ensures that authorization data maintains integrity throughout processing, preventing type mismatches that could lead to authorization failures or security vulnerabilities.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollection.php#L108)

#### Returns

[`CollectionSchemaInterface`](../../Schemas/CollectionSchemaInterface.md) — The schema definition containing validation rules and type constraints for this collection

#### Throws

- [`ClientThrowable`](../../Exceptions/ClientThrowable.md) — If item type is not defined or invalid
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails

### some

```php
public function some(callable $callback): bool
```

Check if at least one item in the collection matches the given condition.

This method tests whether at least one item in the collection satisfies the provided callback function. Returns true if any item passes the test, false if all items fail.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollection.php#L415)

#### Parameters

| Name        | Type                                          | Description                                           |
| ----------- | --------------------------------------------- | ----------------------------------------------------- |
| `$callback` | `callable(ConditionParameterInterface): bool` | A function that tests each item and returns a boolean |

#### Returns

`bool` — True if any item matches the condition, false otherwise

### toArray

```php
public function toArray(): array
```

Convert the collection to a standard PHP array.

This method creates a native PHP array containing all items in the collection, preserving their order and indexes.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollection.php#L430)

#### Returns

`array`&lt;`int` &#124; `string`, [`ConditionParameterInterface`](../../Models/ConditionParameterInterface.md)&gt; — A standard PHP array containing all collection items

### valid

```php
public function valid(): bool
```

Check if the current iterator position is valid.

This method determines whether the current iterator position points to a valid item in the collection.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollection.php#L439)

#### Returns

`bool` — True if the current position is valid, false otherwise

### withItems

```php
public function withItems(mixed ...$items): static
```

Copy the collection and add items to the copy.

The copy holds this collection's items followed by the provided ones. Unlike add(), this leaves the collection itself unchanged.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/IndexedCollection.php#L452)

#### Parameters

| Name     | Type                                                                                                                                                                               | Description              |
| -------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------ |
| `$items` | `iterable`&lt;[`ConditionParameterInterface`](../../Models/ConditionParameterInterface.md)&gt; &#124; [`ConditionParameterInterface`](../../Models/ConditionParameterInterface.md) | Items to add to the copy |

#### Returns

`static` — A new collection holding the items of both

#### Throws

- [`ClientThrowable`](../../Exceptions/ClientThrowable.md) — If any items fail validation during addition
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails
- [`ClientException`](../../Exceptions/ClientException.md) — If any item is not of the expected type
