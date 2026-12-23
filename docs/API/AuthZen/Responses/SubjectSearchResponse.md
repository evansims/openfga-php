# SubjectSearchResponse

The subjects an AuthZEN subject search found, decoded from the server's response.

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

[View source code](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/SubjectSearchResponse.php)

## Implements

- [`SubjectSearchResponseInterface`](SubjectSearchResponseInterface.md)
- [`ResponseInterface`](../../Responses/ResponseInterface.md)

## Related Classes

- [SubjectSearchResponseInterface](../../AuthZen/Responses/SubjectSearchResponseInterface.md) (interface)
- [SubjectSearchRequest](../../AuthZen/Requests/SubjectSearchRequest.md) (request)

## Methods

### Constructor

```php
public function __construct(SubjectsInterface|null $results = null, PageInterface|null $page = null)
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/SubjectSearchResponse.php#L40)

#### Parameters

| Name       | Type                                                                                       | Description                                                           |
| ---------- | ------------------------------------------------------------------------------------------ | --------------------------------------------------------------------- |
| `$results` | [`SubjectsInterface`](../../AuthZen/Models/Collections/SubjectsInterface.md) &#124; `null` | The subjects in this page, or null for none                           |
| `$page`    | [`PageInterface`](../../AuthZen/Models/PageInterface.md) &#124; `null`                     | The paging details, or null when the server does not page its results |

### fromResponse

```php
public static function fromResponse(
    Psr\Http\Message\ResponseInterface $response,
    Psr\Http\Message\RequestInterface $request,
    OpenFGA\Schemas\SchemaValidatorInterface $validator,
): OpenFGA\AuthZen\Responses\SubjectSearchResponseInterface
```

Create a response instance from an HTTP response.

This method transforms a raw HTTP response from the OpenFGA API into a structured response object, validating and parsing the response data according to the expected schema. It handles both successful responses by parsing and validating the data, and error responses by throwing appropriate exceptions.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/SubjectSearchResponse.php#L58)

#### Parameters

| Name         | Type                                                                    | Description                                               |
| ------------ | ----------------------------------------------------------------------- | --------------------------------------------------------- |
| `$response`  | `Psr\Http\Message\ResponseInterface`                                    | The raw HTTP response from the OpenFGA API                |
| `$request`   | `Psr\Http\Message\RequestInterface`                                     | The original HTTP request that generated this response    |
| `$validator` | [`SchemaValidatorInterface`](../../Schemas/SchemaValidatorInterface.md) | Schema validator for parsing and validating response data |

#### Returns

[`SubjectSearchResponseInterface`](SubjectSearchResponseInterface.md) — The parsed and validated response instance containing the API response data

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

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/SubjectSearchResponse.php#L103)

#### Returns

[`PageInterface`](../../AuthZen/Models/PageInterface.md) &#124; `null` — The page, whose next token is empty on the last page, or null when the server does not page its results

### getResults

```php
public function getResults(): OpenFGA\AuthZen\Models\Collections\SubjectsInterface
```

Get the subjects in this page.

Each subject may perform the searched action on the searched resource.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/SubjectSearchResponse.php#L114)

#### Returns

[`SubjectsInterface`](../../AuthZen/Models/Collections/SubjectsInterface.md) — The subjects, empty when nothing matched

### schema

```php
public static function schema(): OpenFGA\Schemas\SchemaInterface
```

Get the schema definition for this response.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/SubjectSearchResponse.php#L86)

#### Returns

[`SchemaInterface`](../../Schemas/SchemaInterface.md) — The schema that validates the response body
