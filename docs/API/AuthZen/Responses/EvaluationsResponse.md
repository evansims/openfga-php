# EvaluationsResponse

The answers to a batch of AuthZEN access evaluations, decoded from the server's response.

A response without evaluations reads as no results.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`fromResponse()`](#fromresponse)
  - [`getEvaluations()`](#getevaluations)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\AuthZen\Responses`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/EvaluationsResponse.php)

## Implements

- [`EvaluationsResponseInterface`](EvaluationsResponseInterface.md)
- [`ResponseInterface`](../../Responses/ResponseInterface.md)

## Related Classes

- [EvaluationsResponseInterface](../../AuthZen/Responses/EvaluationsResponseInterface.md) (interface)
- [EvaluationsRequest](../../AuthZen/Requests/EvaluationsRequest.md) (request)

## Methods

### Constructor

```php
public function __construct(EvaluationResultsInterface|null $evaluations = null)
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/EvaluationsResponse.php#L40)

#### Parameters

| Name           | Type                                                                                                         | Description                                                         |
| -------------- | ------------------------------------------------------------------------------------------------------------ | ------------------------------------------------------------------- |
| `$evaluations` | [`EvaluationResultsInterface`](../../AuthZen/Models/Collections/EvaluationResultsInterface.md) &#124; `null` | The results in the order the server returned them, or null for none |

### fromResponse

```php
public static function fromResponse(
    Psr\Http\Message\ResponseInterface $response,
    Psr\Http\Message\RequestInterface $request,
    OpenFGA\Schemas\SchemaValidatorInterface $validator,
): OpenFGA\AuthZen\Responses\EvaluationsResponseInterface
```

Create a response instance from an HTTP response.

This method transforms a raw HTTP response from the OpenFGA API into a structured response object, validating and parsing the response data according to the expected schema. It handles both successful responses by parsing and validating the data, and error responses by throwing appropriate exceptions.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/EvaluationsResponse.php#L56)

#### Parameters

| Name         | Type                                                                    | Description                                               |
| ------------ | ----------------------------------------------------------------------- | --------------------------------------------------------- |
| `$response`  | `Psr\Http\Message\ResponseInterface`                                    | The raw HTTP response from the OpenFGA API                |
| `$request`   | `Psr\Http\Message\RequestInterface`                                     | The original HTTP request that generated this response    |
| `$validator` | [`SchemaValidatorInterface`](../../Schemas/SchemaValidatorInterface.md) | Schema validator for parsing and validating response data |

#### Returns

[`EvaluationsResponseInterface`](EvaluationsResponseInterface.md) — The parsed and validated response instance containing the API response data

#### Throws

- `InvalidArgumentException` — If message translation parameters are invalid
- [`NetworkException`](../../Exceptions/NetworkException.md) — If the API returns an error response, such as 404 when AuthZEN is not enabled
- `ReflectionException` — If exception location capture fails
- [`SerializationException`](../../Exceptions/SerializationException.md) — If JSON parsing or schema validation fails
- [`ClientThrowable`](../../Exceptions/ClientThrowable.md) — When network-related errors, client-side errors, or response parsing failures occur

### getEvaluations

```php
public function getEvaluations(): OpenFGA\AuthZen\Models\Collections\EvaluationResultsInterface
```

Get the answer to each evaluation.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/EvaluationsResponse.php#L104)

#### Returns

[`EvaluationResultsInterface`](../../AuthZen/Models/Collections/EvaluationResultsInterface.md) — The results, in the order the server returned them, which is the order of the evaluations

### schema

```php
public static function schema(): OpenFGA\Schemas\SchemaInterface
```

Get the schema definition for this response.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/EvaluationsResponse.php#L83)

#### Returns

[`SchemaInterface`](../../Schemas/SchemaInterface.md) — The schema that validates the response body
