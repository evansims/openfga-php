# TupleFilterServiceInterface

Service for filtering and deduplicating tuple operations.

Use it before sending a write request so that the request sends no write twice, deletes no tuple twice, and holds no write that a delete of the same tuple and condition undoes. Writes and deletes are compared on what the API sends for each:

- Writes are deduplicated on user, relation, object and condition (name and context)
- Deletes are deduplicated on user, relation and object, since a delete sends no condition
- A write is dropped when a delete has the same user, relation, object and condition
- A write is refused when its tuple is deleted only with other conditions, or without one, since the request could not say whether the tuple should end up written or deleted
- A write is refused when an earlier write of its tuple has another condition, or none, since the request could not say which condition the stored tuple should carry
- Order is preserved based on first occurrence

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [`filterDuplicates()`](#filterduplicates)

</details>

## Namespace

`OpenFGA\Services`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Services/TupleFilterServiceInterface.php)

## Related Classes

- [TupleFilterService](../Services/TupleFilterService.md) (implementation)

## Methods

### filterDuplicates

```php
public function filterDuplicates(TupleKeysInterface|null $writes, TupleKeysInterface|null $deletes): array
```

Filter duplicate tuples from writes and deletes collections.

Two writes with the same user, relation, object and condition become one, the first kept, while two writes of one tuple with different conditions, or one with a condition and one without, are refused: write the tuple once. Two deletes with the same user, relation and object become one, the first kept, whatever their conditions. A write is removed when a delete has the same user, relation, object and condition, so the final state is deletion, even when that delete is a duplicate that is not sent. A write whose tuple is deleted only with other conditions, or without a condition, is refused: delete the tuple in one request and write it in the next. Empty results are returned as null.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/TupleFilterServiceInterface.php#L50)

#### Parameters

| Name       | Type                                                                              | Description                   |
| ---------- | --------------------------------------------------------------------------------- | ----------------------------- |
| `$writes`  | [`TupleKeysInterface`](../Models/Collections/TupleKeysInterface.md) &#124; `null` | The writes, such as user:anne |
| `$deletes` | [`TupleKeysInterface`](../Models/Collections/TupleKeysInterface.md) &#124; `null` | The deletes, such as user:bob |

#### Returns

`array{0: TupleKeysInterface|null, 1: TupleKeysInterface|null}` — Filtered writes and deletes, null if empty

#### Throws

- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If a write and a delete, or two writes, share user, relation and object but differ in condition, such as user:anne viewer document:1 written with in_region and deleted without it
