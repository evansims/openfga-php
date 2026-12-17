# BatchCheckSingleResultInterface

Represents the result of a single check within a batch check response. Each result contains whether the check was allowed and, when the check could not be answered, the server&#039;s error as a CheckError with a message and an input error or internal error code.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)

- [`getAllowed()`](#getallowed)
  - [`getError()`](#geterror)
  - [`jsonSerialize()`](#jsonserialize)

</details>

## Namespace

`OpenFGA\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/BatchCheckSingleResultInterface.php)

## Implements

- [`ModelInterface`](ModelInterface.md)
- `JsonSerializable`

## Related Classes

- [BatchCheckSingleResult](../Models/BatchCheckSingleResult.md) (implementation)

## Methods

### getAllowed

```php
public function getAllowed(): ?bool

```

Get whether this check was allowed. Returns true if the user has the specified relationship with the object, false if they don&#039;t, or null if the check encountered an error.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/BatchCheckSingleResultInterface.php#L26)

#### Returns

`bool` &#124; `null`

### getError

```php
public function getError(): ?OpenFGA\Models\CheckErrorInterface

```

Get any error that occurred during this check. Returns the server&#039;s error if the check failed to complete successfully, or null if the check completed without errors. Read the text with `getMessage()`, such as &quot;invalid relation: relation &#039;document#approver&#039; not found&quot;, and the code with `getInputError()` or `getInternalError()`, such as &quot;validation_error&quot;.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/BatchCheckSingleResultInterface.php#L38)

#### Returns

[`CheckErrorInterface`](CheckErrorInterface.md) &#124; `null`

### jsonSerialize

```php
public function jsonSerialize()

```

