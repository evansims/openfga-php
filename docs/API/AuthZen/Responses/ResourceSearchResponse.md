# ResourceSearchResponse

The resources an AuthZEN resource search found, decoded from the server&#039;s response. A response without results reads as no results, and one without a page as unpaged.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)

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

### fromResponse

*<small>Implements AuthZen\Responses\ResourceSearchResponseInterface</small>*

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

### getPage

```php
public function getPage(): ?OpenFGA\AuthZen\Models\PageInterface

```

Get the paging details of this page.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/ResourceSearchResponse.php#L103)

#### Returns

[`PageInterface`](../../AuthZen/Models/PageInterface.md) &#124; `null`

```php
The page, whose next token is empty on the last page, or null when the server does
not page its results

```

### getResults

```php
public function getResults(): OpenFGA\AuthZen\Models\Collections\ResourcesInterface

```

Get the resources in this page. The searched subject may perform the searched action on each resource.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/ResourceSearchResponse.php#L114)

#### Returns

[`ResourcesInterface`](../../AuthZen/Models/Collections/ResourcesInterface.md) — The resources, empty when nothing matched

### schema

*<small>Implements AuthZen\Responses\ResourceSearchResponseInterface</small>*

```php
public function schema(): SchemaInterface

```

Get the schema definition for this response.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/ResourceSearchResponseInterface.php#L32)

#### Returns

`SchemaInterface` — The schema that validates the response body
