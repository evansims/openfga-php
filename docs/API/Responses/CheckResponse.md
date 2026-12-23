# CheckResponse

Response containing the result of an authorization check.

This response indicates whether a user has a specific relationship with an object, along with optional resolution details explaining how the decision was reached. Use this to make authorization decisions in your application.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`fromResponse()`](#fromresponse)
  - [`getAllowed()`](#getallowed)
  - [`getResolution()`](#getresolution)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\Responses`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Responses/CheckResponse.php)

## Implements

- [`CheckResponseInterface`](CheckResponseInterface.md)
- [`ResponseInterface`](ResponseInterface.md)

## Related Classes

- [CheckResponseInterface](../Responses/CheckResponseInterface.md) (interface)
- [CheckRequest](../Requests/CheckRequest.md) (request)

## Methods

### Constructor

```php
public function __construct(?bool $allowed = null, ?string $resolution = null)
```

Create a new check response instance.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/CheckResponse.php#L35)

#### Parameters

| Name          | Type                   | Description                                     |
| ------------- | ---------------------- | ----------------------------------------------- |
| `$allowed`    | `bool` &#124; `null`   | Whether the check request was allowed or not    |
| `$resolution` | `string` &#124; `null` | The resolution explanation for the check result |

### fromResponse

```php
public static function fromResponse(
    Psr\Http\Message\ResponseInterface $response,
    Psr\Http\Message\RequestInterface $request,
    OpenFGA\Schemas\SchemaValidatorInterface $validator,
): OpenFGA\Responses\CheckResponseInterface
```

Create a response instance from an HTTP response.

This method transforms a raw HTTP response from the OpenFGA API into a structured response object, validating and parsing the response data according to the expected schema. It handles both successful responses by parsing and validating the data, and error responses by throwing appropriate exceptions.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/CheckResponse.php#L50)

#### Parameters

| Name         | Type                                                                 | Description                                               |
| ------------ | -------------------------------------------------------------------- | --------------------------------------------------------- |
| `$response`  | `Psr\Http\Message\ResponseInterface`                                 | The raw HTTP response from the OpenFGA API                |
| `$request`   | `Psr\Http\Message\RequestInterface`                                  | The original HTTP request that generated this response    |
| `$validator` | [`SchemaValidatorInterface`](../Schemas/SchemaValidatorInterface.md) | Schema validator for parsing and validating response data |

#### Returns

[`CheckResponseInterface`](CheckResponseInterface.md) — The parsed and validated response instance containing the API response data

#### Throws

- `InvalidArgumentException` — If message translation parameters are invalid
- [`NetworkException`](../Exceptions/NetworkException.md) — If the API returns an error response
- `ReflectionException` — If exception location capture fails
- [`SerializationException`](../Exceptions/SerializationException.md) — If JSON parsing or schema validation fails
- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — When network-related errors, client-side errors, or response parsing failures occur

### getAllowed

```php
public function getAllowed(): ?bool
```

Get whether the permission check was allowed.

This is the primary result of the permission check operation, indicating whether the specified user has the requested permission on the given object according to the authorization model and current relationship data.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/CheckResponse.php#L88)

#### Returns

`bool` &#124; `null` — True if permission is granted, false if denied, or null if the result is indeterminate

### getResolution

```php
public function getResolution(): ?string
```

Get the resolution details for the permission decision.

This provides additional information about how the permission decision was reached, which can be useful for understanding complex authorization logic or debugging permission issues.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/CheckResponse.php#L97)

#### Returns

`string` &#124; `null` — The resolution details explaining the permission decision, or null if not provided

### schema

```php
public static function schema(): OpenFGA\Schemas\SchemaInterface
```

Get the schema definition for this response.

This method returns the schema that defines the structure and validation rules for check response data, ensuring consistent parsing and validation.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/CheckResponse.php#L73)

#### Returns

[`SchemaInterface`](../Schemas/SchemaInterface.md) — The schema definition for check response validation
