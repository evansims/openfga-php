# BatchTupleOperation

Represents a batch tuple operation containing both writes and deletes.

This model organizes tuple operations for batch processing, allowing you to specify both tuples to write and tuples to delete in a single operation. The batch processor will automatically chunk these operations to respect API limits while maintaining the grouping of related changes.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Constants](#constants)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`chunk()`](#chunk)
  - [`getDeletes()`](#getdeletes)
  - [`getTotalOperations()`](#gettotaloperations)
  - [`getWrites()`](#getwrites)
  - [`isEmpty()`](#isempty)
  - [`jsonSerialize()`](#jsonserialize)
  - [`requiresChunking()`](#requireschunking)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/BatchTupleOperation.php)

## Implements

- [`BatchTupleOperationInterface`](BatchTupleOperationInterface.md)
- `JsonSerializable`
- [`ModelInterface`](ModelInterface.md)

## Related Classes

- [BatchTupleOperationInterface](../Models/BatchTupleOperationInterface.md) (interface)

## Constants

| Name                     | Value                 | Description                                       |
| ------------------------ | --------------------- | ------------------------------------------------- |
| `MAX_TUPLES_PER_REQUEST` | `100`                 | Maximum number of tuples allowed per API request. |
| `OPENAPI_MODEL`          | `BatchTupleOperation` |                                                   |

## Methods

### Constructor

```php
public function __construct(TupleKeysInterface|null $writes = null, TupleKeysInterface|null $deletes = null)
```

Create a new batch tuple operation.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/BatchTupleOperation.php#L42)

#### Parameters

| Name       | Type                                                                              | Description                    |
| ---------- | --------------------------------------------------------------------------------- | ------------------------------ |
| `$writes`  | [`TupleKeysInterface`](../Models/Collections/TupleKeysInterface.md) &#124; `null` | Collection of tuples to write  |
| `$deletes` | [`TupleKeysInterface`](../Models/Collections/TupleKeysInterface.md) &#124; `null` | Collection of tuples to delete |

### chunk

```php
public function chunk(int $chunkSize = 100): array
```

Split this operation into smaller chunks that respect API limits.

If the operation doesn't require chunking, returns an array containing only this operation. Otherwise, splits the writes and deletes across multiple operations to stay within the specified chunk size.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/BatchTupleOperation.php#L71)

#### Parameters

| Name         | Type  | Description                                   |
| ------------ | ----- | --------------------------------------------- |
| `$chunkSize` | `int` | Maximum tuples per chunk (default: API limit) |

#### Returns

`array`&lt;[`BatchTupleOperationInterface`](BatchTupleOperationInterface.md)&gt; — Array of operations, each within the chunk size

#### Throws

- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If chunk size is invalid
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails

### getDeletes

```php
public function getDeletes(): ?OpenFGA\Models\Collections\TupleKeysInterface
```

Get the tuples to delete in this operation.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/BatchTupleOperation.php#L107)

#### Returns

[`TupleKeysInterface`](../Models/Collections/TupleKeysInterface.md) &#124; `null` — Collection of tuples to delete, or null if none

### getTotalOperations

```php
public function getTotalOperations(): int
```

Get the total number of operations (writes + deletes).

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/BatchTupleOperation.php#L116)

#### Returns

`int` — Total count of tuples to be processed

### getWrites

```php
public function getWrites(): ?OpenFGA\Models\Collections\TupleKeysInterface
```

Get the tuples to write in this operation.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/BatchTupleOperation.php#L128)

#### Returns

[`TupleKeysInterface`](../Models/Collections/TupleKeysInterface.md) &#124; `null` — Collection of tuples to write, or null if none

### isEmpty

```php
public function isEmpty(): bool
```

Check if this operation is empty (no writes or deletes).

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/BatchTupleOperation.php#L137)

#### Returns

`bool` — True if no operations are defined

### jsonSerialize

```php
public function jsonSerialize(): array<string, mixed>
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/BatchTupleOperation.php#L151)

#### Returns

`array`&lt;`string`, `mixed`&gt;

### requiresChunking

```php
public function requiresChunking(int $chunkSize = 100): bool
```

Check if this operation requires chunking due to size limits.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/BatchTupleOperation.php#L163)

#### Parameters

| Name         | Type  | Description                                   |
| ------------ | ----- | --------------------------------------------- |
| `$chunkSize` | `int` | Maximum tuples per chunk (default: API limit) |

#### Returns

`bool` — True if the operation exceeds the specified chunk size

### schema

```php
public static function schema(): OpenFGA\Schemas\SchemaInterface
```

Get the JSON schema for this model.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/BatchTupleOperation.php#L52)

#### Returns

[`SchemaInterface`](../Schemas/SchemaInterface.md) — The schema definition
