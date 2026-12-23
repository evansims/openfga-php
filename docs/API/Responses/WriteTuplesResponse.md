# WriteTuplesResponse

Response for tuple writing operations supporting both transactional and non-transactional modes.

This response handles results from both transactional writes (all-or-nothing) and non-transactional writes (independent operations with detailed tracking).

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`fromResponse()`](#fromresponse)
  - [`getErrors()`](#geterrors)
  - [`getFailedChunks()`](#getfailedchunks)
  - [`getFirstError()`](#getfirsterror)
  - [`getSuccessRate()`](#getsuccessrate)
  - [`getSuccessfulChunks()`](#getsuccessfulchunks)
  - [`getTotalChunks()`](#gettotalchunks)
  - [`getTotalOperations()`](#gettotaloperations)
  - [`isCompleteFailure()`](#iscompletefailure)
  - [`isCompleteSuccess()`](#iscompletesuccess)
  - [`isPartialSuccess()`](#ispartialsuccess)
  - [`isTransactional()`](#istransactional)
  - [`throwOnFailure()`](#throwonfailure)

</details>

## Namespace

`OpenFGA\Responses`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Responses/WriteTuplesResponse.php)

## Implements

- [`WriteTuplesResponseInterface`](WriteTuplesResponseInterface.md)
- [`ResponseInterface`](ResponseInterface.md)

## Related Classes

- [WriteTuplesResponseInterface](../Responses/WriteTuplesResponseInterface.md) (interface)
- [WriteTuplesRequest](../Requests/WriteTuplesRequest.md) (request)

## Methods

### Constructor

```php
public function __construct(
    bool $transactional = true,
    int $totalOperations = 0,
    int $totalChunks = 1,
    int $successfulChunks = 1,
    int $failedChunks = 0,
    array<Throwable> $errors = [],
)
```

Create a new WriteTuplesResponse.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/WriteTuplesResponse.php#L40)

#### Parameters

| Name                | Type                       | Description                             |
| ------------------- | -------------------------- | --------------------------------------- |
| `$transactional`    | `bool`                     | Whether the operation was transactional |
| `$totalOperations`  | `int`                      | Total number of operations              |
| `$totalChunks`      | `int`                      | Total number of chunks processed        |
| `$successfulChunks` | `int`                      | Number of successful chunks             |
| `$failedChunks`     | `int`                      | Number of failed chunks                 |
| `$errors`           | `array`&lt;`Throwable`&gt; | Errors from failed operations           |

### fromResponse

```php
public static function fromResponse(
    Psr\Http\Message\ResponseInterface $response,
    Psr\Http\Message\RequestInterface $request,
    OpenFGA\Schemas\SchemaValidatorInterface $validator,
): OpenFGA\Responses\WriteTuplesResponseInterface
```

Create a response instance from an HTTP response.

This method transforms a raw HTTP response from the OpenFGA API into a structured response object, validating and parsing the response data according to the expected schema. It handles both successful responses by parsing and validating the data, and error responses by throwing appropriate exceptions.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/WriteTuplesResponse.php#L62)

#### Parameters

| Name         | Type                                                                 | Description                                               |
| ------------ | -------------------------------------------------------------------- | --------------------------------------------------------- |
| `$response`  | `Psr\Http\Message\ResponseInterface`                                 | The raw HTTP response from the OpenFGA API                |
| `$request`   | `Psr\Http\Message\RequestInterface`                                  | The original HTTP request that generated this response    |
| `$validator` | [`SchemaValidatorInterface`](../Schemas/SchemaValidatorInterface.md) | Schema validator for parsing and validating response data |

#### Returns

[`WriteTuplesResponseInterface`](WriteTuplesResponseInterface.md) — The parsed and validated response instance containing the API response data

#### Throws

- `InvalidArgumentException` — If message translation parameters are invalid
- [`NetworkException`](../Exceptions/NetworkException.md) — If the API returns an error response
- `ReflectionException` — If exception location capture fails
- [`SerializationException`](../Exceptions/SerializationException.md) — If JSON parsing or schema validation fails
- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — When network-related errors, client-side errors, or response parsing failures occur

### getErrors

```php
public function getErrors(): array
```

Get all errors that occurred during processing.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/WriteTuplesResponse.php#L82)

#### Returns

`array`&lt;`Throwable`&gt; — Array of exceptions from failed operations

### getFailedChunks

```php
public function getFailedChunks(): int
```

Get the number of failed chunks.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/WriteTuplesResponse.php#L91)

#### Returns

`int` — The number of failed chunks

### getFirstError

```php
public function getFirstError(): ?Throwable
```

Get the first error that occurred.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/WriteTuplesResponse.php#L100)

#### Returns

`Throwable` &#124; `null` — The first error, or null if no errors

### getSuccessRate

```php
public function getSuccessRate(): float
```

Calculate the success rate of the operation.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/WriteTuplesResponse.php#L118)

#### Returns

`float` — Success rate between 0.0 and 1.0

### getSuccessfulChunks

```php
public function getSuccessfulChunks(): int
```

Get the number of successfully processed chunks.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/WriteTuplesResponse.php#L109)

#### Returns

`int` — The number of successful chunks

### getTotalChunks

```php
public function getTotalChunks(): int
```

Get the total number of chunks processed (non-transactional mode).

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/WriteTuplesResponse.php#L131)

#### Returns

`int` — The number of chunks, or 1 for transactional mode

### getTotalOperations

```php
public function getTotalOperations(): int
```

Get the total number of tuple operations processed.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/WriteTuplesResponse.php#L140)

#### Returns

`int` — The total number of write and delete operations

### isCompleteFailure

```php
public function isCompleteFailure(): bool
```

Check if all operations failed.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/WriteTuplesResponse.php#L149)

#### Returns

`bool` — True if all operations failed

### isCompleteSuccess

```php
public function isCompleteSuccess(): bool
```

Check if all operations completed successfully.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/WriteTuplesResponse.php#L158)

#### Returns

`bool` — True if all operations succeeded

### isPartialSuccess

```php
public function isPartialSuccess(): bool
```

Check if some operations succeeded and some failed.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/WriteTuplesResponse.php#L167)

#### Returns

`bool` — True if partial success (non-transactional mode only)

### isTransactional

```php
public function isTransactional(): bool
```

Check if the operation was executed in transactional mode.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/WriteTuplesResponse.php#L176)

#### Returns

`bool` — True if transactional, false if non-transactional

### throwOnFailure

```php
public function throwOnFailure(): void
```

Throw an exception if any operations failed.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/WriteTuplesResponse.php#L185)

#### Returns

`void`

#### Throws

- `Throwable` — The first error that occurred
