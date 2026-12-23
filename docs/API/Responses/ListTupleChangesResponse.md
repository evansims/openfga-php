# ListTupleChangesResponse

Response containing a paginated list of tuple changes from the store.

This response provides a collection of tuple changes (additions, deletions) along with pagination information for retrieving additional pages of results. Use this to track the history of relationship changes in your authorization store.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`fromResponse()`](#fromresponse)
  - [`getChanges()`](#getchanges)
  - [`getContinuationToken()`](#getcontinuationtoken)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\Responses`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Responses/ListTupleChangesResponse.php)

## Implements

- [`ListTupleChangesResponseInterface`](ListTupleChangesResponseInterface.md)
- [`ResponseInterface`](ResponseInterface.md)

## Related Classes

- [ListTupleChangesResponseInterface](../Responses/ListTupleChangesResponseInterface.md) (interface)
- [ListTupleChangesRequest](../Requests/ListTupleChangesRequest.md) (request)

## Methods

### Constructor

```php
public function __construct(TupleChangesInterface $changes, ?string $continuationToken)
```

Create a new list tuple changes response instance.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/ListTupleChangesResponse.php#L38)

#### Parameters

| Name                 | Type                                                                      | Description                                                                      |
| -------------------- | ------------------------------------------------------------------------- | -------------------------------------------------------------------------------- |
| `$changes`           | [`TupleChangesInterface`](../Models/Collections/TupleChangesInterface.md) | The collection of tuple changes for the current page                             |
| `$continuationToken` | `string` &#124; `null`                                                    | Pagination token for fetching additional results, or null if no more pages exist |

### fromResponse

```php
public static function fromResponse(
    Psr\Http\Message\ResponseInterface $response,
    Psr\Http\Message\RequestInterface $request,
    OpenFGA\Schemas\SchemaValidatorInterface $validator,
): OpenFGA\Responses\ListTupleChangesResponseInterface
```

Create a response instance from an HTTP response.

This method transforms a raw HTTP response from the OpenFGA API into a structured response object, validating and parsing the response data according to the expected schema. It handles both successful responses by parsing and validating the data, and error responses by throwing appropriate exceptions.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/ListTupleChangesResponse.php#L53)

#### Parameters

| Name         | Type                                                                 | Description                                               |
| ------------ | -------------------------------------------------------------------- | --------------------------------------------------------- |
| `$response`  | `Psr\Http\Message\ResponseInterface`                                 | The raw HTTP response from the OpenFGA API                |
| `$request`   | `Psr\Http\Message\RequestInterface`                                  | The original HTTP request that generated this response    |
| `$validator` | [`SchemaValidatorInterface`](../Schemas/SchemaValidatorInterface.md) | Schema validator for parsing and validating response data |

#### Returns

[`ListTupleChangesResponseInterface`](ListTupleChangesResponseInterface.md) — The parsed and validated response instance containing the API response data

#### Throws

- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If the response format is invalid or status code indicates an error
- `InvalidArgumentException` — If message translation parameters are invalid
- `JsonException` — If the response body is not valid JSON
- `ReflectionException` — If exception location capture fails

### getChanges

```php
public function getChanges(): OpenFGA\Models\Collections\TupleChangesInterface
```

Get the collection of tuple changes.

Returns a type-safe collection containing the tuple change objects from the current page of results. Each change represents a modification (insert or delete) to the relationship data, including timestamps and operation details.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/ListTupleChangesResponse.php#L95)

#### Returns

[`TupleChangesInterface`](../Models/Collections/TupleChangesInterface.md) — The collection of tuple changes

### getContinuationToken

```php
public function getContinuationToken(): ?string
```

Get the continuation token for pagination.

Returns a token that can be used to retrieve the next page of results when the total number of tuple changes exceeds the page size limit. If null, there are no more results to fetch.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/ListTupleChangesResponse.php#L104)

#### Returns

`string` &#124; `null` — The continuation token for fetching more results, or null if no more pages exist

### schema

```php
public static function schema(): OpenFGA\Schemas\SchemaInterface
```

Get the schema definition for this response.

Returns the schema that defines the structure and validation rules for tuple changes listing response data, ensuring consistent parsing and validation of API responses.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/ListTupleChangesResponse.php#L80)

#### Returns

[`SchemaInterface`](../Schemas/SchemaInterface.md) — The schema definition for response validation
