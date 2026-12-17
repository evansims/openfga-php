# OnDuplicateWrites

How a write treats a tuple that is already stored. OpenFGA rejects a write of a tuple that is already stored, failing the whole request. When you replay writes that may have reached the server already, such as after a timeout or while syncing permissions from another system, ignoring duplicates lets the write succeed for every tuple stored exactly as you send it. The server matches on user, relation, object and condition, so a tuple stored with a different condition still fails.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Constants](#constants)
- [Cases](#cases)

</details>

## Namespace

`OpenFGA\Models\Enums`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/Enums/OnDuplicateWrites.php)

## Implements

- `UnitEnum`
- `BackedEnum`

## Constants

| Name     | Value    | Description                                                                                                                                                                                     |
| -------- | -------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `ERROR`  | `error`  | Fail the write when a tuple is already stored. This is the server&#039;s default, so the SDK sends nothing for it. Use it when a duplicate means your application lost track of what it stored. |
| `IGNORE` | `ignore` | Skip a tuple already stored with the same condition and write the rest. One stored with a different condition still fails the write. Use it to make a replayed write safe to repeat.            |

## Cases

| Name     | Value    | Description                                                                                                                                                                                     |
| -------- | -------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `ERROR`  | `error`  | Fail the write when a tuple is already stored. This is the server&#039;s default, so the SDK sends nothing for it. Use it when a duplicate means your application lost track of what it stored. |
| `IGNORE` | `ignore` | Skip a tuple already stored with the same condition and write the rest. One stored with a different condition still fails the write. Use it to make a replayed write safe to repeat.            |
