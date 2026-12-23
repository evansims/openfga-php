# CheckErrorInterface

Represents the error OpenFGA reports for one check of a batch check. When a single check inside `batchCheck()` cannot be answered, the server returns this error in place of an answer, while the other checks of the batch still complete. Read it to tell a check the server refused, such as one naming a relation the model does not define, from a check the server could not finish. It carries a message and one of two codes: an input error when the check itself was wrong, or an internal error when the server failed. The codes are strings rather than enums, because the server adds codes over time.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)

- [`getInputError()`](#getinputerror)
  - [`getInternalError()`](#getinternalerror)
  - [`getMessage()`](#getmessage)
  - [`jsonSerialize()`](#jsonserialize)

</details>

## Namespace

`OpenFGA\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/CheckErrorInterface.php)

## Implements

- [`ModelInterface`](ModelInterface.md)
- `JsonSerializable`

## Related Classes

- [CheckError](../Models/CheckError.md) (implementation)

## Methods

### getInputError

```php
public function getInputError(): string|null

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

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/CheckErrorInterface.php#L56)

#### Returns

`string` &#124; `null` — The input error code, such as &quot;validation_error&quot;, or null when the server sent none

### getInternalError

```php
public function getInternalError(): string|null

```

Get the code the server gives when it failed to answer the check. The server sets this code when the check was valid but the server could not finish it, for example because it ran out of time or hit an internal fault. The same check may succeed when you send it again.

**Collect the checks of a batch that the server failed to answer, to send again:**

```php
if (null !== $result->getError()?->getInternalError()) {
    $retry[] = $correlationId;
}

```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/CheckErrorInterface.php#L75)

#### Returns

`string` &#124; `null`

```php
The internal error code, such as &quot;internal_error&quot; or &quot;deadline_exceeded&quot;,
or null when the server sent none

```

### getMessage

```php
public function getMessage(): string|null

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

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/CheckErrorInterface.php#L99)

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

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/CheckErrorInterface.php#L105)

#### Returns

`array`
