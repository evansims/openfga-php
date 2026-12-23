# ExpandResponse

Response containing the expanded userset tree for a relationship query.

This response provides a hierarchical tree structure showing how a relationship is computed, including all the users, usersets, and computed relationships that contribute to the final authorization decision.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`fromResponse()`](#fromresponse)
  - [`getTree()`](#gettree)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\Responses`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Responses/ExpandResponse.php)

## Implements

- [`ExpandResponseInterface`](ExpandResponseInterface.md)
- [`ResponseInterface`](ResponseInterface.md)

## Related Classes

- [ExpandResponseInterface](../Responses/ExpandResponseInterface.md) (interface)
- [ExpandRequest](../Requests/ExpandRequest.md) (request)

## Methods

### Constructor

```php
public function __construct(?OpenFGA\Models\UsersetTreeInterface $tree = null)
```

Create a new expand response instance.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/ExpandResponse.php#L35)

#### Parameters

| Name    | Type                                                                      | Description                         |
| ------- | ------------------------------------------------------------------------- | ----------------------------------- |
| `$tree` | [`UsersetTreeInterface`](../Models/UsersetTreeInterface.md) &#124; `null` | The expanded userset tree structure |

### fromResponse

```php
public static function fromResponse(
    Psr\Http\Message\ResponseInterface $response,
    Psr\Http\Message\RequestInterface $request,
    OpenFGA\Schemas\SchemaValidatorInterface $validator,
): OpenFGA\Responses\ExpandResponseInterface
```

Create a response instance from an HTTP response.

This method transforms a raw HTTP response from the OpenFGA API into a structured response object, validating and parsing the response data according to the expected schema. It handles both successful responses by parsing and validating the data, and error responses by throwing appropriate exceptions.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/ExpandResponse.php#L49)

#### Parameters

| Name         | Type                                                                 | Description                                               |
| ------------ | -------------------------------------------------------------------- | --------------------------------------------------------- |
| `$response`  | `Psr\Http\Message\ResponseInterface`                                 | The raw HTTP response from the OpenFGA API                |
| `$request`   | `Psr\Http\Message\RequestInterface`                                  | The original HTTP request that generated this response    |
| `$validator` | [`SchemaValidatorInterface`](../Schemas/SchemaValidatorInterface.md) | Schema validator for parsing and validating response data |

#### Returns

[`ExpandResponseInterface`](ExpandResponseInterface.md) — The parsed and validated response instance containing the API response data

#### Throws

- `InvalidArgumentException` — If message translation parameters are invalid
- [`NetworkException`](../Exceptions/NetworkException.md) — If the API returns an error response
- `ReflectionException` — If exception location capture fails
- [`SerializationException`](../Exceptions/SerializationException.md) — If JSON parsing or schema validation fails
- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — When network-related errors, client-side errors, or response parsing failures occur

### getTree

```php
public function getTree(): ?OpenFGA\Models\UsersetTreeInterface
```

Get the expansion tree for the queried relationship.

Returns a hierarchical tree structure that represents all users and usersets that have the specified relationship with the target object. The tree shows both direct relationships and computed relationships through other relations.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/ExpandResponse.php#L107)

#### Returns

[`UsersetTreeInterface`](../Models/UsersetTreeInterface.md) &#124; `null` — The relationship expansion tree, or null if no relationships found

### schema

```php
public static function schema(): OpenFGA\Schemas\SchemaInterface
```

Get the schema definition for this response.

Returns the schema that defines the structure and validation rules for relationship expansion response data, ensuring consistent parsing and validation of API responses.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/ExpandResponse.php#L93)

#### Returns

[`SchemaInterface`](../Schemas/SchemaInterface.md) — The schema definition for response validation
