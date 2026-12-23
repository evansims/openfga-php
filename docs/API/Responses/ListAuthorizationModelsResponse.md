# ListAuthorizationModelsResponse

Response containing a paginated list of authorization models.

This response provides access to authorization models within a store, including pagination support for handling large numbers of models. Each model includes its ID, schema version, and complete type definitions.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`fromResponse()`](#fromresponse)
  - [`getContinuationToken()`](#getcontinuationtoken)
  - [`getModels()`](#getmodels)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\Responses`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Responses/ListAuthorizationModelsResponse.php)

## Implements

- [`ListAuthorizationModelsResponseInterface`](ListAuthorizationModelsResponseInterface.md)
- [`ResponseInterface`](ResponseInterface.md)

## Related Classes

- [ListAuthorizationModelsResponseInterface](../Responses/ListAuthorizationModelsResponseInterface.md) (interface)
- [ListAuthorizationModelsRequest](../Requests/ListAuthorizationModelsRequest.md) (request)

## Methods

### Constructor

```php
public function __construct(AuthorizationModelsInterface $models, ?string $continuationToken = null)
```

Create a new list authorization models response instance.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/ListAuthorizationModelsResponse.php#L35)

#### Parameters

| Name                 | Type                                                                                    | Description                                                                      |
| -------------------- | --------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------- |
| `$models`            | [`AuthorizationModelsInterface`](../Models/Collections/AuthorizationModelsInterface.md) | The collection of authorization models for the current page                      |
| `$continuationToken` | `string` &#124; `null`                                                                  | Pagination token for fetching additional results, or null if no more pages exist |

### fromResponse

```php
public static function fromResponse(
    Psr\Http\Message\ResponseInterface $response,
    Psr\Http\Message\RequestInterface $request,
    OpenFGA\Schemas\SchemaValidatorInterface $validator,
): OpenFGA\Responses\ListAuthorizationModelsResponseInterface
```

Create a response instance from an HTTP response.

This method transforms a raw HTTP response from the OpenFGA API into a structured response object, validating and parsing the response data according to the expected schema. It handles both successful responses by parsing and validating the data, and error responses by throwing appropriate exceptions.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/ListAuthorizationModelsResponse.php#L50)

#### Parameters

| Name         | Type                                                                 | Description                                               |
| ------------ | -------------------------------------------------------------------- | --------------------------------------------------------- |
| `$response`  | `Psr\Http\Message\ResponseInterface`                                 | The raw HTTP response from the OpenFGA API                |
| `$request`   | `Psr\Http\Message\RequestInterface`                                  | The original HTTP request that generated this response    |
| `$validator` | [`SchemaValidatorInterface`](../Schemas/SchemaValidatorInterface.md) | Schema validator for parsing and validating response data |

#### Returns

[`ListAuthorizationModelsResponseInterface`](ListAuthorizationModelsResponseInterface.md) — The parsed and validated response instance containing the API response data

#### Throws

- `InvalidArgumentException` — If message translation parameters are invalid
- [`NetworkException`](../Exceptions/NetworkException.md) — If the API returns an error response
- `ReflectionException` — If exception location capture fails
- [`SerializationException`](../Exceptions/SerializationException.md) — If JSON parsing or schema validation fails
- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — When network-related errors, client-side errors, or response parsing failures occur

### getContinuationToken

```php
public function getContinuationToken(): ?string
```

Get the continuation token for pagination.

Returns a token that can be used to retrieve the next page of results when the total number of authorization models exceeds the page size limit. If null, there are no more results to fetch.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/ListAuthorizationModelsResponse.php#L89)

#### Returns

`string` &#124; `null` — The continuation token for fetching more results, or null if no more pages exist

### getModels

```php
public function getModels(): OpenFGA\Models\Collections\AuthorizationModelsInterface
```

Get the collection of authorization models.

Returns a type-safe collection containing the authorization model objects from the current page of results. Each model includes its ID, type definitions, schema version, and any conditions.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/ListAuthorizationModelsResponse.php#L98)

#### Returns

[`AuthorizationModelsInterface`](../Models/Collections/AuthorizationModelsInterface.md) — The collection of authorization models

### schema

```php
public static function schema(): OpenFGA\Schemas\SchemaInterface
```

Get the schema definition for this response.

Returns the schema that defines the structure and validation rules for authorization models listing response data, ensuring consistent parsing and validation of API responses.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/ListAuthorizationModelsResponse.php#L74)

#### Returns

[`SchemaInterface`](../Schemas/SchemaInterface.md) — The schema definition for response validation
