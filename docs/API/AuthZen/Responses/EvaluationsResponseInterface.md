# EvaluationsResponseInterface

The answers to a batch of AuthZEN access evaluations.

The results are in the order of the evaluations you sent. When you chose a semantic that stops at the first denial or the first permit, there may be fewer results than evaluations.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [`fromResponse()`](#fromresponse)
  - [`getEvaluations()`](#getevaluations)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\AuthZen\Responses`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/EvaluationsResponseInterface.php)

## Implements

- [`ResponseInterface`](../../Responses/ResponseInterface.md)

## Related Classes

- [EvaluationsResponse](../../AuthZen/Responses/EvaluationsResponse.md) (implementation)
- [EvaluationsRequestInterface](../../AuthZen/Requests/EvaluationsRequestInterface.md) (request)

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

### getEvaluations

```php
public function getEvaluations(): EvaluationResultsInterface
```

Get the answer to each evaluation.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/EvaluationsResponseInterface.php#L41)

#### Returns

[`EvaluationResultsInterface`](../../AuthZen/Models/Collections/EvaluationResultsInterface.md) — The results, in the order the server returned them, which is the order of the evaluations

### schema

```php
public static function schema(): SchemaInterface
```

Get the schema definition for this response.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/EvaluationsResponseInterface.php#L31)

#### Returns

[`SchemaInterface`](../../Schemas/SchemaInterface.md) — The schema that validates the response body
