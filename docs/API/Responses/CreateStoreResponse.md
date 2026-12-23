# CreateStoreResponse

Response confirming successful creation of a new store.

This response provides the details of the newly created authorization store, including its unique identifier, name, and creation timestamps. Use the store ID for subsequent operations like managing authorization models and tuples.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`fromResponse()`](#fromresponse)
  - [`getCreatedAt()`](#getcreatedat)
  - [`getId()`](#getid)
  - [`getName()`](#getname)
  - [`getUpdatedAt()`](#getupdatedat)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\Responses`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Responses/CreateStoreResponse.php)

## Implements

- [`CreateStoreResponseInterface`](CreateStoreResponseInterface.md)
- [`ResponseInterface`](ResponseInterface.md)

## Related Classes

- [CreateStoreResponseInterface](../Responses/CreateStoreResponseInterface.md) (interface)
- [CreateStoreRequest](../Requests/CreateStoreRequest.md) (request)

## Methods

### Constructor

```php
public function __construct(
    string $id,
    string $name,
    DateTimeImmutable $createdAt,
    DateTimeImmutable $updatedAt,
)
```

Create a new store creation response instance.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/CreateStoreResponse.php#L38)

#### Parameters

| Name         | Type                | Description                                   |
| ------------ | ------------------- | --------------------------------------------- |
| `$id`        | `string`            | The unique identifier of the created store    |
| `$name`      | `string`            | The human-readable name of the created store  |
| `$createdAt` | `DateTimeImmutable` | The timestamp when the store was created      |
| `$updatedAt` | `DateTimeImmutable` | The timestamp when the store was last updated |

### fromResponse

```php
public static function fromResponse(
    Psr\Http\Message\ResponseInterface $response,
    Psr\Http\Message\RequestInterface $request,
    OpenFGA\Schemas\SchemaValidatorInterface $validator,
): OpenFGA\Responses\CreateStoreResponseInterface
```

Create a response instance from an HTTP response.

This method transforms a raw HTTP response from the OpenFGA API into a structured response object, validating and parsing the response data according to the expected schema. It handles both successful responses by parsing and validating the data, and error responses by throwing appropriate exceptions.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/CreateStoreResponse.php#L55)

#### Parameters

| Name         | Type                                                                 | Description                                               |
| ------------ | -------------------------------------------------------------------- | --------------------------------------------------------- |
| `$response`  | `Psr\Http\Message\ResponseInterface`                                 | The raw HTTP response from the OpenFGA API                |
| `$request`   | `Psr\Http\Message\RequestInterface`                                  | The original HTTP request that generated this response    |
| `$validator` | [`SchemaValidatorInterface`](../Schemas/SchemaValidatorInterface.md) | Schema validator for parsing and validating response data |

#### Returns

[`CreateStoreResponseInterface`](CreateStoreResponseInterface.md) — The parsed and validated response instance containing the API response data

#### Throws

- `InvalidArgumentException` — If message translation parameters are invalid
- [`NetworkException`](../Exceptions/NetworkException.md) — If the API returns an error response
- `ReflectionException` — If exception location capture fails
- [`SerializationException`](../Exceptions/SerializationException.md) — If JSON parsing or schema validation fails
- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — When network-related errors, client-side errors, or response parsing failures occur

### getCreatedAt

```php
public function getCreatedAt(): DateTimeImmutable
```

Get the timestamp when the store was created.

Returns the exact moment when the store was successfully created in the OpenFGA system. This timestamp is immutable and set by the server upon store creation.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/CreateStoreResponse.php#L97)

#### Returns

`DateTimeImmutable` — The creation timestamp of the store

### getId

```php
public function getId(): string
```

Get the unique identifier of the created store.

Returns the system-generated unique identifier for the newly created store. This ID is used in all subsequent API operations to reference this specific store.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/CreateStoreResponse.php#L106)

#### Returns

`string` — The unique store identifier

### getName

```php
public function getName(): string
```

Get the human-readable name of the created store.

Returns the descriptive name that was assigned to the store during creation. This name is used for identification and administrative purposes.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/CreateStoreResponse.php#L115)

#### Returns

`string` — The descriptive name of the store

### getUpdatedAt

```php
public function getUpdatedAt(): DateTimeImmutable
```

Get the timestamp when the store was last updated.

Returns the timestamp of the most recent modification to the store's metadata. For newly created stores, this will typically match the creation timestamp.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/CreateStoreResponse.php#L124)

#### Returns

`DateTimeImmutable` — The last update timestamp of the store

### schema

```php
public static function schema(): OpenFGA\Schemas\SchemaInterface
```

Get the schema definition for this response.

Returns the schema that defines the structure and validation rules for store creation response data, ensuring consistent parsing and validation of API responses.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/CreateStoreResponse.php#L80)

#### Returns

[`SchemaInterface`](../Schemas/SchemaInterface.md) — The schema definition for response validation
