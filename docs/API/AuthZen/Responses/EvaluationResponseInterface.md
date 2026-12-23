# EvaluationResponseInterface

The answer to an AuthZEN access evaluation.

Read `getDecision()` to learn whether the subject may perform the action on the resource, and `getContext()` for any details the server returned with it.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [`fromResponse()`](#fromresponse)
  - [`getContext()`](#getcontext)
  - [`getDecision()`](#getdecision)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\AuthZen\Responses`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/EvaluationResponseInterface.php)

## Implements

- [`ResponseInterface`](../../Responses/ResponseInterface.md)

## Related Classes

- [EvaluationResponse](../../AuthZen/Responses/EvaluationResponse.md) (implementation)
- [EvaluationRequestInterface](../../AuthZen/Requests/EvaluationRequestInterface.md) (request)

## Methods

### fromResponse

```php
public static function fromResponse(
    Psr\Http\Message\ResponseInterface $response,
    Psr\Http\Message\RequestInterface $request,
    SchemaValidatorInterface $validator,
): static
```

Create a response instance from an HTTP response.

This method transforms a raw HTTP response from the OpenFGA API into a structured response object, validating and parsing the response data according to the expected schema. It handles both successful responses by parsing and validating the data, and error responses by throwing appropriate exceptions.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/ResponseInterface.php#L44)

#### Parameters

| Name         | Type                                                                    | Description                                               |
| ------------ | ----------------------------------------------------------------------- | --------------------------------------------------------- |
| `$response`  | `Psr\Http\Message\ResponseInterface`                                    | The raw HTTP response from the OpenFGA API                |
| `$request`   | `Psr\Http\Message\RequestInterface`                                     | The original HTTP request that generated this response    |
| `$validator` | [`SchemaValidatorInterface`](../../Schemas/SchemaValidatorInterface.md) | Schema validator for parsing and validating response data |

#### Returns

`static` — The parsed and validated response instance containing the API response data

#### Throws

- [`ClientThrowable`](../../Exceptions/ClientThrowable.md) — When network-related errors, client-side errors, or response parsing failures occur

### getContext

```php
public function getContext(): array<string, mixed>|null
```

Get the details the server returned with the decision.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/EvaluationResponseInterface.php#L40)

#### Returns

`array`&lt;`string`, `mixed`&gt; &#124; `null` — The context, for example `['id' => 'evaluation-1']`, or null when none was returned

### getDecision

```php
public function getDecision(): bool
```

Get whether the subject may perform the action on the resource.

A response without a decision reads as a denial.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/EvaluationResponseInterface.php#L51)

#### Returns

`bool` — True when access is permitted, false when it is denied

### schema

```php
public static function schema(): SchemaInterface
```

Get the schema definition for this response.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/EvaluationResponseInterface.php#L30)

#### Returns

[`SchemaInterface`](../../Schemas/SchemaInterface.md) — The schema that validates the response body
