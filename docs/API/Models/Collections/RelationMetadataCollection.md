# RelationMetadataCollection

Collection implementation for OpenFGA relation metadata objects.

This class provides a concrete implementation for managing keyed collections of relation metadata objects. Relation metadata provides additional context about relations defined in authorization model type definitions, including module information and source file details.

The collection uses relation names as keys, enabling efficient retrieval of metadata for specific relations within a type definition.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`add()`](#add)
  - [`count()`](#count)
  - [`current()`](#current)
  - [`get()`](#get)
  - [`has()`](#has)
  - [`isEmpty()`](#isempty)
  - [`jsonSerialize()`](#jsonserialize)
  - [`key()`](#key)
  - [`next()`](#next)
  - [`offsetExists()`](#offsetexists)
  - [`offsetGet()`](#offsetget)
  - [`offsetSet()`](#offsetset)
  - [`offsetUnset()`](#offsetunset)
  - [`rewind()`](#rewind)
  - [`schema()`](#schema)
  - [`toArray()`](#toarray)
  - [`valid()`](#valid)

</details>

## Namespace

`OpenFGA\Models\Collections`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/RelationMetadataCollection.php)

## Implements

- [`KeyedCollectionInterface`](KeyedCollectionInterface.md)
- `Traversable`
- `JsonSerializable`
- `Iterator`
- `Countable`
- `ArrayAccess`
- [`RelationMetadataCollectionInterface`](RelationMetadataCollectionInterface.md)

## Related Classes

- [RelationMetadata](../../Models/RelationMetadata.md) (item)
- [RelationMetadataCollectionInterface](../../Models/Collections/RelationMetadataCollectionInterface.md) (interface)

## Methods

### Constructor

```php
public function __construct(array<int|string, OpenFGA\Models\RelationMetadataInterface> $items)
```

Create a collection from models by key.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/KeyedCollection.php#L74)

#### Parameters

| Name     | Type                                                                                                           | Description                                                     |
| -------- | -------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------- |
| `$items` | `array`&lt;`int` &#124; `string`, [`RelationMetadataInterface`](../../Models/RelationMetadataInterface.md)&gt; | The models by key; the keys of a list become '0', '1' and so on |

#### Throws

- [`ClientThrowable`](../../Exceptions/ClientThrowable.md) — If an item is not of the type the collection holds
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails

### add

```php
public function add(string $key, OpenFGA\Models\ModelInterface $item): static
```

Add an item to the collection with the specified key.

This method associates an item with a string key, allowing for named access to collection elements similar to an associative array.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/KeyedCollection.php#L145)

#### Parameters

| Name    | Type                                                                     | Description                               |
| ------- | ------------------------------------------------------------------------ | ----------------------------------------- |
| `$key`  | `string`                                                                 | The string key to associate with the item |
| `$item` | [`RelationMetadataInterface`](../../Models/RelationMetadataInterface.md) | The item to add to the collection         |

#### Returns

`$this` — The collection instance for method chaining

#### Throws

- [`ClientThrowable`](../../Exceptions/ClientThrowable.md) — If the item is not an instance of the expected type
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails

### count

```php
public function count(): int<0, max>
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/KeyedCollection.php#L163)

#### Returns

`int`&lt;`0`, `max`&gt;

### current

```php
public function current(): OpenFGA\Models\ModelInterface
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/KeyedCollection.php#L176)

#### Returns

[`RelationMetadataInterface`](../../Models/RelationMetadataInterface.md)

#### Throws

- [`ClientThrowable`](../../Exceptions/ClientThrowable.md) — If the current key is not a string
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails

### get

```php
public function get(string $key)
```

Get an item by its string key.

This method retrieves the item associated with the specified key. Returns null if no item is found with the given key.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/KeyedCollection.php#L187)

#### Parameters

| Name   | Type     | Description                     |
| ------ | -------- | ------------------------------- |
| `$key` | `string` | The key of the item to retrieve |

#### Returns

[`RelationMetadataInterface`](../../Models/RelationMetadataInterface.md) &#124; `null` — The item associated with the key, or null if not found

### has

```php
public function has(string $key): bool
```

Check if a key exists in the collection.

This method determines whether the collection contains an item associated with the specified key.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/KeyedCollection.php#L196)

#### Parameters

| Name   | Type     | Description                    |
| ------ | -------- | ------------------------------ |
| `$key` | `string` | The key to check for existence |

#### Returns

`bool` — True if the key exists, false otherwise

### isEmpty

```php
public function isEmpty(): bool
```

Check if the collection contains no items.

This method provides a convenient way to test whether the collection is empty without needing to check the count.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/KeyedCollection.php#L205)

#### Returns

`bool` — True if the collection is empty, false otherwise

### jsonSerialize

```php
public function jsonSerialize(): array<string, mixed>
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/KeyedCollection.php#L216)

#### Returns

`array`&lt;`string`, `mixed`&gt;

### key

```php
public function key(): string
```

Get the current iterator key.

This method returns the current string key in the collection iteration. For keyed collections, this is always a string identifier.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/KeyedCollection.php#L240)

#### Returns

`string` — The current iterator key

#### Throws

- [`ClientThrowable`](../../Exceptions/ClientThrowable.md) — If the current key is not a string
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails

### next

```php
public function next(): void
```

Move the iterator to the next position.

This method advances the internal iterator pointer to the next key-value pair in the collection.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/KeyedCollection.php#L255)

#### Returns

`void`

### offsetExists

```php
public function offsetExists(mixed $offset): bool
```

Check if an offset exists in the collection.

This method determines whether the collection contains an item with the specified key.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/KeyedCollection.php#L268)

#### Parameters

| Name      | Type    | Description                    |
| --------- | ------- | ------------------------------ |
| `$offset` | `mixed` | The key to check for existence |

#### Returns

`bool` — True if the key exists, false otherwise

### offsetGet

```php
public function offsetGet(mixed $offset): ?OpenFGA\Models\ModelInterface
```

Get an item by its offset key.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/KeyedCollection.php#L281)

#### Parameters

| Name      | Type    | Description |
| --------- | ------- | ----------- |
| `$offset` | `mixed` |             |

#### Returns

[`RelationMetadataInterface`](../../Models/RelationMetadataInterface.md) &#124; `null`

### offsetSet

```php
public function offsetSet(mixed $offset, mixed $value): void
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/KeyedCollection.php#L298)

#### Parameters

| Name      | Type                                                                     | Description |
| --------- | ------------------------------------------------------------------------ | ----------- |
| `$offset` | `string` &#124; `null`                                                   |             |
| `$value`  | [`RelationMetadataInterface`](../../Models/RelationMetadataInterface.md) |             |

#### Returns

`void`

#### Throws

- [`ClientThrowable`](../../Exceptions/ClientThrowable.md) — If the value is not an instance of the expected type or offset is not a string
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails

### offsetUnset

```php
public function offsetUnset(mixed $offset): void
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/KeyedCollection.php#L316)

#### Parameters

| Name      | Type    | Description |
| --------- | ------- | ----------- |
| `$offset` | `mixed` |             |

#### Returns

`void`

### rewind

```php
public function rewind(): void
```

Reset the iterator to the beginning of the collection.

This method moves the internal iterator pointer back to the first key-value pair in the collection.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/KeyedCollection.php#L328)

#### Returns

`void`

### schema

```php
public static function schema(): OpenFGA\Schemas\CollectionSchemaInterface
```

Get the schema definition for this collection type.

Returns the schema that defines the structure and validation rules for this collection, including the expected item type and constraints.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/RelationMetadataCollection.php#L41)

#### Returns

[`CollectionSchemaInterface`](../../Schemas/CollectionSchemaInterface.md) — The collection schema

#### Throws

- [`ClientThrowable`](../../Exceptions/ClientThrowable.md) — If the item type is not properly defined

### toArray

```php
public function toArray(): array
```

Convert the collection to a standard PHP associative array.

This method creates a native PHP associative array containing all items in the collection, preserving their string keys and values.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/KeyedCollection.php#L338)

#### Returns

`array`&lt;`string`, [`RelationMetadataInterface`](../../Models/RelationMetadataInterface.md)&gt; — An associative array containing all collection items

### valid

```php
public function valid(): bool
```

Check if the current iterator position is valid.

This method determines whether the current iterator position points to a valid key-value pair in the collection.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Collections/KeyedCollection.php#L357)

#### Returns

`bool` — True if the current position is valid, false otherwise
