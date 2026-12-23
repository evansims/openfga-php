# ConfigurationResponse

A store's AuthZEN configuration, decoded from the server's response.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`fromResponse()`](#fromresponse)
  - [`getAccessEvaluationEndpoint()`](#getaccessevaluationendpoint)
  - [`getAccessEvaluationsEndpoint()`](#getaccessevaluationsendpoint)
  - [`getCapabilities()`](#getcapabilities)
  - [`getPolicyDecisionPoint()`](#getpolicydecisionpoint)
  - [`getSearchActionEndpoint()`](#getsearchactionendpoint)
  - [`getSearchResourceEndpoint()`](#getsearchresourceendpoint)
  - [`getSearchSubjectEndpoint()`](#getsearchsubjectendpoint)
  - [`getSignedMetadata()`](#getsignedmetadata)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\AuthZen\Responses`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/ConfigurationResponse.php)

## Implements

- [`ConfigurationResponseInterface`](ConfigurationResponseInterface.md)
- [`ResponseInterface`](../../Responses/ResponseInterface.md)

## Related Classes

- [ConfigurationResponseInterface](../../AuthZen/Responses/ConfigurationResponseInterface.md) (interface)
- [ConfigurationRequest](../../AuthZen/Requests/ConfigurationRequest.md) (request)

## Methods

### Constructor

```php
public function __construct(
    string $policyDecisionPoint,
    string $accessEvaluationEndpoint,
    string|null $accessEvaluationsEndpoint = null,
    string|null $searchSubjectEndpoint = null,
    string|null $searchResourceEndpoint = null,
    string|null $searchActionEndpoint = null,
    list<string> $capabilities = [],
    string|null $signedMetadata = null,
)
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/ConfigurationResponse.php#L40)

#### Parameters

| Name                         | Type                   | Description                                                 |
| ---------------------------- | ---------------------- | ----------------------------------------------------------- |
| `$policyDecisionPoint`       | `string`               | The PDP identifier, an HTTPS URL                            |
| `$accessEvaluationEndpoint`  | `string`               | The URL of the access evaluation endpoint                   |
| `$accessEvaluationsEndpoint` | `string` &#124; `null` | The URL of the batch evaluations endpoint, or null for none |
| `$searchSubjectEndpoint`     | `string` &#124; `null` | The URL of the subject search endpoint, or null for none    |
| `$searchResourceEndpoint`    | `string` &#124; `null` | The URL of the resource search endpoint, or null for none   |
| `$searchActionEndpoint`      | `string` &#124; `null` | The URL of the action search endpoint, or null for none     |
| `$capabilities`              | `list`&lt;`string`&gt; | The capabilities the server supports, as URNs               |
| `$signedMetadata`            | `string` &#124; `null` | The signed metadata JWT, or null for none                   |

### fromResponse

```php
public static function fromResponse(
    Psr\Http\Message\ResponseInterface $response,
    Psr\Http\Message\RequestInterface $request,
    OpenFGA\Schemas\SchemaValidatorInterface $validator,
): OpenFGA\AuthZen\Responses\ConfigurationResponseInterface
```

Create a response instance from an HTTP response.

This method transforms a raw HTTP response from the OpenFGA API into a structured response object, validating and parsing the response data according to the expected schema. It handles both successful responses by parsing and validating the data, and error responses by throwing appropriate exceptions.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/ConfigurationResponse.php#L63)

#### Parameters

| Name         | Type                                                                    | Description                                               |
| ------------ | ----------------------------------------------------------------------- | --------------------------------------------------------- |
| `$response`  | `Psr\Http\Message\ResponseInterface`                                    | The raw HTTP response from the OpenFGA API                |
| `$request`   | `Psr\Http\Message\RequestInterface`                                     | The original HTTP request that generated this response    |
| `$validator` | [`SchemaValidatorInterface`](../../Schemas/SchemaValidatorInterface.md) | Schema validator for parsing and validating response data |

#### Returns

[`ConfigurationResponseInterface`](ConfigurationResponseInterface.md) — The parsed and validated response instance containing the API response data

#### Throws

- `InvalidArgumentException` — If message translation parameters are invalid
- [`NetworkException`](../../Exceptions/NetworkException.md) — If the API returns an error response, such as 404 when AuthZEN is not enabled
- `ReflectionException` — If exception location capture fails
- [`SerializationException`](../../Exceptions/SerializationException.md) — If JSON parsing or schema validation fails
- [`ClientThrowable`](../../Exceptions/ClientThrowable.md) — When network-related errors, client-side errors, or response parsing failures occur

### getAccessEvaluationEndpoint

```php
public function getAccessEvaluationEndpoint(): string
```

Get the URL of the access evaluation endpoint.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/ConfigurationResponse.php#L117)

#### Returns

`string` — The URL, for example `https://fga.example.com/stores/01ARZ3NDEKTSV4RRFFQ69G5FAV/access/v1/evaluation`

### getAccessEvaluationsEndpoint

```php
public function getAccessEvaluationsEndpoint(): ?string
```

Get the URL of the batch evaluations endpoint.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/ConfigurationResponse.php#L128)

#### Returns

`string` &#124; `null` — The URL, or null when the server does not advertise one

### getCapabilities

```php
public function getCapabilities(): array
```

Get the capabilities the server supports.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/ConfigurationResponse.php#L139)

#### Returns

`list`&lt;`string`&gt; — The capabilities as URNs, empty when the server lists none

### getPolicyDecisionPoint

```php
public function getPolicyDecisionPoint(): string
```

Get the identifier of the Policy Decision Point.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/ConfigurationResponse.php#L150)

#### Returns

`string` — The PDP identifier, an HTTPS URL such as `https://fga.example.com/stores/01ARZ3NDEKTSV4RRFFQ69G5FAV`

### getSearchActionEndpoint

```php
public function getSearchActionEndpoint(): ?string
```

Get the URL of the action search endpoint.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/ConfigurationResponse.php#L161)

#### Returns

`string` &#124; `null` — The URL, or null when the server does not advertise one

### getSearchResourceEndpoint

```php
public function getSearchResourceEndpoint(): ?string
```

Get the URL of the resource search endpoint.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/ConfigurationResponse.php#L172)

#### Returns

`string` &#124; `null` — The URL, or null when the server does not advertise one

### getSearchSubjectEndpoint

```php
public function getSearchSubjectEndpoint(): ?string
```

Get the URL of the subject search endpoint.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/ConfigurationResponse.php#L183)

#### Returns

`string` &#124; `null` — The URL, or null when the server does not advertise one

### getSignedMetadata

```php
public function getSignedMetadata(): ?string
```

Get the signed metadata the server published.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/ConfigurationResponse.php#L194)

#### Returns

`string` &#124; `null` — The signed metadata JWT, or null when the server publishes none

### schema

```php
public static function schema(): OpenFGA\Schemas\SchemaInterface
```

Get the schema definition for this response.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/ConfigurationResponse.php#L88)

#### Returns

[`SchemaInterface`](../../Schemas/SchemaInterface.md) — The schema that validates the response body
