# ResourceSearchResponseInterface

The resources an AuthZEN resource search found, a page at a time.

Read `getResults()` for the resources in this page and `getPage()` for the token of the next one. An empty next token means this is the last page. The SDK does not fetch further pages for you.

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

[View source code](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/ResourceSearchResponseInterface.php)

## Implements

- [`ResponseInterface`](../../Responses/ResponseInterface.md)

## Related Classes

- [ResourceSearchResponse](../../AuthZen/Responses/ResourceSearchResponse.md) (implementation)
- [ResourceSearchRequestInterface](../../AuthZen/Requests/ResourceSearchRequestInterface.md) (request)

## Methods

### fromResponse

```php
public static function fromResponse(
    Psr\Http\Message\ResponseInterface $response,
    Psr\Http\Message\RequestInterface $request,
    SchemaValidatorInterface $validator,
): static
```

Create a response instance from an HTTP response.

This method transforms a raw HTTP response from the OpenFGA API into a structured response object, validating and parsing the response data according to the expected schema. It handles both successful responses by parsing and validating the data, and error responses by throwing appropriate exceptions.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/ResponseInterface.php#L44)

#### Parameters

| Name         | Type                                                                    | Description                                               |
| ------------ | ----------------------------------------------------------------------- | --------------------------------------------------------- |
| `$response`  | `Psr\Http\Message\ResponseInterface`                                    | The raw HTTP response from the OpenFGA API                |
| `$request`   | `Psr\Http\Message\RequestInterface`                                     | The original HTTP request that generated this response    |
| `$validator` | [`SchemaValidatorInterface`](../../Schemas/SchemaValidatorInterface.md) | Schema validator for parsing and validating response data |

#### Returns

`static` — The parsed and validated response instance containing the API response data

#### Throws

- [`ClientThrowable`](../../Exceptions/ClientThrowable.md) — When network-related errors, client-side errors, or response parsing failures occur

### getPage

```php
public function getPage(): PageInterface|null
```

Get the paging details of this page.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/ResourceSearchResponseInterface.php#L42)

#### Returns

[`PageInterface`](../../AuthZen/Models/PageInterface.md) &#124; `null` — The page, whose next token is empty on the last page, or null when the server does not page its results

### getResults

```php
public function getResults(): ResourcesInterface
```

Get the resources in this page.

The searched subject may perform the searched action on each resource.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/ResourceSearchResponseInterface.php#L53)

#### Returns

[`ResourcesInterface`](../../AuthZen/Models/Collections/ResourcesInterface.md) — The resources, empty when nothing matched

### schema

```php
public static function schema(): SchemaInterface
```

Get the schema definition for this response.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/ResourceSearchResponseInterface.php#L32)

#### Returns

[`SchemaInterface`](../../Schemas/SchemaInterface.md) — The schema that validates the response body
