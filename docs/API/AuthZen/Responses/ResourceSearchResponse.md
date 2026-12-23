# ResourceSearchResponse

The resources an AuthZEN resource search found, decoded from the server's response.

A response without results reads as no results, and one without a page as unpaged.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`fromResponse()`](#fromresponse)
  - [`getPage()`](#getpage)
  - [`getResults()`](#getresults)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\AuthZen\Responses`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/ResourceSearchResponse.php)

## Implements

- [`ResourceSearchResponseInterface`](ResourceSearchResponseInterface.md)
- [`ResponseInterface`](../../Responses/ResponseInterface.md)

## Related Classes

- [ResourceSearchResponseInterface](../../AuthZen/Responses/ResourceSearchResponseInterface.md) (interface)
- [ResourceSearchRequest](../../AuthZen/Requests/ResourceSearchRequest.md) (request)

## Methods

### Constructor

```php
public function __construct(ResourcesInterface|null $results = null, PageInterface|null $page = null)
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/ResourceSearchResponse.php#L40)

#### Parameters

| Name       | Type                                                                                         | Description                                                           |
| ---------- | -------------------------------------------------------------------------------------------- | --------------------------------------------------------------------- |
| `$results` | [`ResourcesInterface`](../../AuthZen/Models/Collections/ResourcesInterface.md) &#124; `null` | The resources in this page, or null for none                          |
| `$page`    | [`PageInterface`](../../AuthZen/Models/PageInterface.md) &#124; `null`                       | The paging details, or null when the server does not page its results |

### fromResponse

```php
public static function fromResponse(
    Psr\Http\Message\ResponseInterface $response,
    Psr\Http\Message\RequestInterface $request,
    OpenFGA\Schemas\SchemaValidatorInterface $validator,
): OpenFGA\AuthZen\Responses\ResourceSearchResponseInterface
```

Create a response instance from an HTTP response.

This method transforms a raw HTTP response from the OpenFGA API into a structured response object, validating and parsing the response data according to the expected schema. It handles both successful responses by parsing and validating the data, and error responses by throwing appropriate exceptions.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/ResourceSearchResponse.php#L58)

#### Parameters

| Name         | Type                                                                    | Description                                               |
| ------------ | ----------------------------------------------------------------------- | --------------------------------------------------------- |
| `$response`  | `Psr\Http\Message\ResponseInterface`                                    | The raw HTTP response from the OpenFGA API                |
| `$request`   | `Psr\Http\Message\RequestInterface`                                     | The original HTTP request that generated this response    |
| `$validator` | [`SchemaValidatorInterface`](../../Schemas/SchemaValidatorInterface.md) | Schema validator for parsing and validating response data |

#### Returns

[`ResourceSearchResponseInterface`](ResourceSearchResponseInterface.md) — The parsed and validated response instance containing the API response data

#### Throws

- `InvalidArgumentException` — If message translation parameters are invalid
- [`NetworkException`](../../Exceptions/NetworkException.md) — If the API returns an error response, such as 404 when AuthZEN is not enabled
- `ReflectionException` — If exception location capture fails
- [`SerializationException`](../../Exceptions/SerializationException.md) — If JSON parsing or schema validation fails
- [`ClientThrowable`](../../Exceptions/ClientThrowable.md) — When network-related errors, client-side errors, or response parsing failures occur

### getPage

```php
public function getPage(): ?OpenFGA\AuthZen\Models\PageInterface
```

Get the paging details of this page.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/ResourceSearchResponse.php#L103)

#### Returns

[`PageInterface`](../../AuthZen/Models/PageInterface.md) &#124; `null` — The page, whose next token is empty on the last page, or null when the server does not page its results

### getResults

```php
public function getResults(): OpenFGA\AuthZen\Models\Collections\ResourcesInterface
```

Get the resources in this page.

The searched subject may perform the searched action on each resource.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/ResourceSearchResponse.php#L114)

#### Returns

[`ResourcesInterface`](../../AuthZen/Models/Collections/ResourcesInterface.md) — The resources, empty when nothing matched

### schema

```php
public static function schema(): OpenFGA\Schemas\SchemaInterface
```

Get the schema definition for this response.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/ResourceSearchResponse.php#L86)

#### Returns

[`SchemaInterface`](../../Schemas/SchemaInterface.md) — The schema that validates the response body
