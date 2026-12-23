# EvaluationResponse

The answer to an AuthZEN access evaluation, decoded from the server's response.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`fromResponse()`](#fromresponse)
  - [`getContext()`](#getcontext)
  - [`getDecision()`](#getdecision)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\AuthZen\Responses`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/EvaluationResponse.php)

## Implements

- [`EvaluationResponseInterface`](EvaluationResponseInterface.md)
- [`ResponseInterface`](../../Responses/ResponseInterface.md)

## Related Classes

- [EvaluationResponseInterface](../../AuthZen/Responses/EvaluationResponseInterface.md) (interface)
- [EvaluationRequest](../../AuthZen/Requests/EvaluationRequest.md) (request)

## Methods

### Constructor

```php
public function __construct(bool $decision, array<string, mixed>|null $context = null)
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/EvaluationResponse.php#L34)

#### Parameters

| Name        | Type                                           | Description                                                     |
| ----------- | ---------------------------------------------- | --------------------------------------------------------------- |
| `$decision` | `bool`                                         | Whether the subject may perform the action on the resource      |
| `$context`  | `array`&lt;`string`, `mixed`&gt; &#124; `null` | Details the server returned with the decision, or null for none |

### fromResponse

```php
public static function fromResponse(
    Psr\Http\Message\ResponseInterface $response,
    Psr\Http\Message\RequestInterface $request,
    OpenFGA\Schemas\SchemaValidatorInterface $validator,
): OpenFGA\AuthZen\Responses\EvaluationResponseInterface
```

Create a response instance from an HTTP response.

This method transforms a raw HTTP response from the OpenFGA API into a structured response object, validating and parsing the response data according to the expected schema. It handles both successful responses by parsing and validating the data, and error responses by throwing appropriate exceptions.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/EvaluationResponse.php#L51)

#### Parameters

| Name         | Type                                                                    | Description                                               |
| ------------ | ----------------------------------------------------------------------- | --------------------------------------------------------- |
| `$response`  | `Psr\Http\Message\ResponseInterface`                                    | The raw HTTP response from the OpenFGA API                |
| `$request`   | `Psr\Http\Message\RequestInterface`                                     | The original HTTP request that generated this response    |
| `$validator` | [`SchemaValidatorInterface`](../../Schemas/SchemaValidatorInterface.md) | Schema validator for parsing and validating response data |

#### Returns

[`EvaluationResponseInterface`](EvaluationResponseInterface.md) — The parsed and validated response instance containing the API response data

#### Throws

- `InvalidArgumentException` — If message translation parameters are invalid
- [`NetworkException`](../../Exceptions/NetworkException.md) — If the API returns an error response, such as 404 when AuthZEN is not enabled
- `ReflectionException` — If exception location capture fails
- [`SerializationException`](../../Exceptions/SerializationException.md) — If JSON parsing or schema validation fails
- [`ClientThrowable`](../../Exceptions/ClientThrowable.md) — When network-related errors, client-side errors, or response parsing failures occur

### getContext

```php
public function getContext(): ?array
```

Get the details the server returned with the decision.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/EvaluationResponse.php#L93)

#### Returns

`array`&lt;`string`, `mixed`&gt; &#124; `null` — The context, for example `['id' => 'evaluation-1']`, or null when none was returned

### getDecision

```php
public function getDecision(): bool
```

Get whether the subject may perform the action on the resource.

A response without a decision reads as a denial.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/EvaluationResponse.php#L104)

#### Returns

`bool` — True when access is permitted, false when it is denied

### schema

```php
public static function schema(): OpenFGA\Schemas\SchemaInterface
```

Get the schema definition for this response.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/EvaluationResponse.php#L76)

#### Returns

[`SchemaInterface`](../../Schemas/SchemaInterface.md) — The schema that validates the response body
