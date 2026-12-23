# ListStoresResponse

Response containing a paginated list of available stores.

This response provides access to stores that the authenticated user or application can access, with pagination support for handling large numbers of stores. Each store includes its ID, name, and creation metadata.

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
  - [`getStores()`](#getstores)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\Responses`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Responses/ListStoresResponse.php)

## Implements

- [`ListStoresResponseInterface`](ListStoresResponseInterface.md)
- [`ResponseInterface`](ResponseInterface.md)

## Related Classes

- [ListStoresResponseInterface](../Responses/ListStoresResponseInterface.md) (interface)
- [ListStoresRequest](../Requests/ListStoresRequest.md) (request)

## Methods

### Constructor

```php
public function __construct(StoresInterface $stores, ?string $continuationToken = null)
```

Create a new list stores response instance.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/ListStoresResponse.php#L37)

#### Parameters

| Name                 | Type                                                          | Description                                                                      |
| -------------------- | ------------------------------------------------------------- | -------------------------------------------------------------------------------- |
| `$stores`            | [`StoresInterface`](../Models/Collections/StoresInterface.md) | The collection of stores for the current page                                    |
| `$continuationToken` | `string` &#124; `null`                                        | Pagination token for fetching additional results, or null if no more pages exist |

### fromResponse

```php
public static function fromResponse(
    Psr\Http\Message\ResponseInterface $response,
    Psr\Http\Message\RequestInterface $request,
    OpenFGA\Schemas\SchemaValidatorInterface $validator,
): OpenFGA\Responses\ListStoresResponseInterface
```

Create a response instance from an HTTP response.

This method transforms a raw HTTP response from the OpenFGA API into a structured response object, validating and parsing the response data according to the expected schema. It handles both successful responses by parsing and validating the data, and error responses by throwing appropriate exceptions.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/ListStoresResponse.php#L52)

#### Parameters

| Name         | Type                                                                 | Description                                               |
| ------------ | -------------------------------------------------------------------- | --------------------------------------------------------- |
| `$response`  | `Psr\Http\Message\ResponseInterface`                                 | The raw HTTP response from the OpenFGA API                |
| `$request`   | `Psr\Http\Message\RequestInterface`                                  | The original HTTP request that generated this response    |
| `$validator` | [`SchemaValidatorInterface`](../Schemas/SchemaValidatorInterface.md) | Schema validator for parsing and validating response data |

#### Returns

[`ListStoresResponseInterface`](ListStoresResponseInterface.md) — The parsed and validated response instance containing the API response data

#### Throws

- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If the response format is invalid or status code indicates an error
- `InvalidArgumentException` — If message translation parameters are invalid
- `JsonException` — If the response body is not valid JSON
- `ReflectionException` — If exception location capture fails

### getContinuationToken

```php
public function getContinuationToken(): ?string
```

Get the continuation token for pagination.

Returns a token that can be used to retrieve the next page of results when the total number of stores exceeds the page size limit. If null, there are no more results to fetch.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/ListStoresResponse.php#L92)

#### Returns

`string` &#124; `null` — The continuation token for fetching more results, or null if no more pages exist

### getStores

```php
public function getStores(): OpenFGA\Models\Collections\StoresInterface
```

Get the collection of stores.

Returns a type-safe collection containing the store objects from the current page of results. Each store includes its metadata such as ID, name, and timestamps.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/ListStoresResponse.php#L101)

#### Returns

[`StoresInterface`](../Models/Collections/StoresInterface.md) — The collection of stores

### schema

```php
public static function schema(): OpenFGA\Schemas\SchemaInterface
```

Get the schema definition for this response.

Returns the schema that defines the structure and validation rules for store listing response data, ensuring consistent parsing and validation of API responses.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/ListStoresResponse.php#L77)

#### Returns

[`SchemaInterface`](../Schemas/SchemaInterface.md) — The schema definition for response validation
