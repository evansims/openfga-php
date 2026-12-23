# CheckError

The error OpenFGA reports for one check of a batch check. A check inside `batchCheck()` that the server cannot answer comes back with this error in place of an answer. It holds the server&#039;s message and an input error or internal error code, each as the server sent it.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Constants](#constants)
- [Methods](#methods)

- [`getInputError()`](#getinputerror)
  - [`getInternalError()`](#getinternalerror)
  - [`getMessage()`](#getmessage)
  - [`jsonSerialize()`](#jsonserialize)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/CheckError.php)

## Implements

- [`CheckErrorInterface`](CheckErrorInterface.md)
- `JsonSerializable`
- [`ModelInterface`](ModelInterface.md)

## Related Classes

- [CheckErrorInterface](../Models/CheckErrorInterface.md) (interface)

## Constants

| Name            | Value        | Description |
| --------------- | ------------ | ----------- |
| `OPENAPI_MODEL` | `CheckError` |             |

## Methods

### getInputError

```php
public function getInputError(): ?string

```

Get the code the server gives when the check itself was wrong. The server sets this code when it rejects the check as asked, for example because it names a relation the model does not define, or a type the model does not know. Retrying the same check fails the same way; correct the check or the model instead.

**Report a check of a batch that the server refused:**

```php
$code = $result->getError()?->getInputError();

if (null !== $code) {
    $code = json_encode(substr($code, 0, 1_000), JSON_INVALID_UTF8_SUBSTITUTE);
    $id = json_encode(substr((string) $correlationId, 0, 1_000), JSON_INVALID_UTF8_SUBSTITUTE);
    echo "Check {$id} was refused ({$code}); correct the check or the model\n";
}

```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/CheckError.php#L86)

#### Returns

`string` &#124; `null` — The input error code, such as &quot;validation_error&quot;, or null when the server sent none

### getInternalError

```php
public function getInternalError(): ?string

```

Get the code the server gives when it failed to answer the check. The server sets this code when the check was valid but the server could not finish it, for example because it ran out of time or hit an internal fault. The same check may succeed when you send it again.

**Collect the checks of a batch that the server failed to answer, to send again:**

```php
if (null !== $result->getError()?->getInternalError()) {
    $retry[] = $correlationId;
}

```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/CheckError.php#L95)

#### Returns

`string` &#124; `null`

```php
The internal error code, such as &quot;internal_error&quot; or &quot;deadline_exceeded&quot;,
or null when the server sent none

```

### getMessage

```php
public function getMessage(): ?string

```

Get the server&#039;s description of what went wrong. Use this text in logs and diagnostics. It explains the failure in words, for example which relation was not found, while the codes say what kind of failure it was. It is the server&#039;s text exactly as sent, so it can be long and can hold control characters, such as line breaks and terminal escape sequences: cut and escape it before it goes to a log or a terminal.

**Log why a check of a batch failed:**

```php
$id = json_encode(substr((string) $correlationId, 0, 1_000), JSON_INVALID_UTF8_SUBSTITUTE);
$message = $result->getError()?->getMessage() ?? 'no message from the server';

$logger->warning("Check {$id} failed: " . json_encode(
    substr($message, 0, 1_000),
    JSON_INVALID_UTF8_SUBSTITUTE,
));

```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/CheckError.php#L104)

#### Returns

`string` &#124; `null`

```php
The message, such as &quot;relation &#039;document#approver&#039; not found&quot;,
or null when the server sent none

```

### jsonSerialize

```php
public function jsonSerialize(): array

```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/CheckError.php#L115)

#### Returns

`array`

### schema

*<small>Implements Models\CheckErrorInterface</small>*

```php
public function schema(): SchemaInterface

```

Get the schema definition for this model. This method returns the schema that defines the structure, validation rules, and serialization behavior for this model class. The schema is used for data validation, transformation, and ensuring consistency across API operations with the OpenFGA service. Each model&#039;s schema defines: - Required and optional properties - Data types and format constraints - Nested object relationships - Validation rules and business logic constraints The schema system enables the SDK to automatically validate incoming data, transform between different representations, and ensure compliance with the OpenFGA API specification.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/ModelInterface.php#L52)

#### Returns

`SchemaInterface` — The schema definition containing validation rules and property specifications for this model
