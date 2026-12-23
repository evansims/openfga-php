# GetAuthorizationModelResponse

Response containing a specific authorization model from the store.

This response provides the complete authorization model including type definitions, relationships, and conditions. Use this to retrieve and examine the authorization schema that defines how permissions work in your application.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`fromResponse()`](#fromresponse)
  - [`getModel()`](#getmodel)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\Responses`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Responses/GetAuthorizationModelResponse.php)

## Implements

- [`GetAuthorizationModelResponseInterface`](GetAuthorizationModelResponseInterface.md)
- [`ResponseInterface`](ResponseInterface.md)

## Related Classes

- [GetAuthorizationModelResponseInterface](../Responses/GetAuthorizationModelResponseInterface.md) (interface)
- [GetAuthorizationModelRequest](../Requests/GetAuthorizationModelRequest.md) (request)

## Methods

### Constructor

```php
public function __construct(?OpenFGA\Models\AuthorizationModelInterface $model = null)
```

Create a new get authorization model response instance.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/GetAuthorizationModelResponse.php#L35)

#### Parameters

| Name     | Type                                                                                    | Description                                    |
| -------- | --------------------------------------------------------------------------------------- | ---------------------------------------------- |
| `$model` | [`AuthorizationModelInterface`](../Models/AuthorizationModelInterface.md) &#124; `null` | The authorization model retrieved from the API |

### fromResponse

```php
public static function fromResponse(
    Psr\Http\Message\ResponseInterface $response,
    Psr\Http\Message\RequestInterface $request,
    OpenFGA\Schemas\SchemaValidatorInterface $validator,
): OpenFGA\Responses\GetAuthorizationModelResponseInterface
```

Create a response instance from an HTTP response.

This method transforms a raw HTTP response from the OpenFGA API into a structured response object, validating and parsing the response data according to the expected schema. It handles both successful responses by parsing and validating the data, and error responses by throwing appropriate exceptions.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/GetAuthorizationModelResponse.php#L49)

#### Parameters

| Name         | Type                                                                 | Description                                               |
| ------------ | -------------------------------------------------------------------- | --------------------------------------------------------- |
| `$response`  | `Psr\Http\Message\ResponseInterface`                                 | The raw HTTP response from the OpenFGA API                |
| `$request`   | `Psr\Http\Message\RequestInterface`                                  | The original HTTP request that generated this response    |
| `$validator` | [`SchemaValidatorInterface`](../Schemas/SchemaValidatorInterface.md) | Schema validator for parsing and validating response data |

#### Returns

[`GetAuthorizationModelResponseInterface`](GetAuthorizationModelResponseInterface.md) — The parsed and validated response instance containing the API response data

#### Throws

- `InvalidArgumentException` — If message translation parameters are invalid
- [`NetworkException`](../Exceptions/NetworkException.md) — If the API returns an error response
- `ReflectionException` — If exception location capture fails
- [`SerializationException`](../Exceptions/SerializationException.md) — If JSON parsing or schema validation fails
- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — When network-related errors, client-side errors, or response parsing failures occur

### getModel

```php
public function getModel(): ?OpenFGA\Models\AuthorizationModelInterface
```

Get the retrieved authorization model.

Returns the complete authorization model including its type definitions, schema version, and any conditions. The model defines the relationship types and permission logic that govern authorization decisions within the store.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/GetAuthorizationModelResponse.php#L89)

#### Returns

[`AuthorizationModelInterface`](../Models/AuthorizationModelInterface.md) &#124; `null` — The authorization model, or null if not found

### schema

```php
public static function schema(): OpenFGA\Schemas\SchemaInterface
```

Get the schema definition for this response.

Returns the schema that defines the structure and validation rules for authorization model response data, ensuring consistent parsing and validation of API responses.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/GetAuthorizationModelResponse.php#L75)

#### Returns

[`SchemaInterface`](../Schemas/SchemaInterface.md) — The schema definition for response validation
