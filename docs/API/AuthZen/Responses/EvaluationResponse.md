# EvaluationResponse

The answer to an AuthZEN access evaluation, decoded from the server&#039;s response.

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

[View source code](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/EvaluationResponse.php)

## Implements

- [`EvaluationResponseInterface`](EvaluationResponseInterface.md)
- [`ResponseInterface`](../../Responses/ResponseInterface.md)

## Related Classes

- [EvaluationResponseInterface](../../AuthZen/Responses/EvaluationResponseInterface.md) (interface)
- [EvaluationRequest](../../AuthZen/Requests/EvaluationRequest.md) (request)

## Methods

### fromResponse

*<small>Implements AuthZen\Responses\EvaluationResponseInterface</small>*

```php
public function fromResponse(
    HttpResponseInterface $response,
    HttpRequestInterface $request,
    SchemaValidatorInterface $validator,
): static

```

Create a response instance from an HTTP response. This method transforms a raw HTTP response from the OpenFGA API into a structured response object, validating and parsing the response data according to the expected schema. It handles both successful responses by parsing and validating the data, and error responses by throwing appropriate exceptions.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/ResponseInterface.php#L44)

#### Parameters

| Name         | Type                       | Description                                               |
| ------------ | -------------------------- | --------------------------------------------------------- |
| `$response`  | `HttpResponseInterface`    | The raw HTTP response from the OpenFGA API                |
| `$request`   | `HttpRequestInterface`     | The original HTTP request that generated this response    |
| `$validator` | `SchemaValidatorInterface` | Schema validator for parsing and validating response data |

#### Returns

`static` — The parsed and validated response instance containing the API response data

### getContext

```php
public function getContext(): ?array

```

Get the details the server returned with the decision.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/EvaluationResponse.php#L93)

#### Returns

`array` &#124; `null`

```php
The context, for example `[&#039;id&#039; =&gt; &#039;evaluation-1&#039;]`, or null when none was
returned

```

### getDecision

```php
public function getDecision(): bool

```

Get whether the subject may perform the action on the resource. A response without a decision reads as a denial.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/EvaluationResponse.php#L104)

#### Returns

`bool` — True when access is permitted, false when it is denied

### schema

*<small>Implements AuthZen\Responses\EvaluationResponseInterface</small>*

```php
public function schema(): SchemaInterface

```

Get the schema definition for this response.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/EvaluationResponseInterface.php#L30)

#### Returns

`SchemaInterface` — The schema that validates the response body
