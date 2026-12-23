# GetStoreResponse

Response containing detailed information about a specific store.

This response provides comprehensive store metadata including its unique identifier, name, and timestamps for creation, updates, and deletion (if applicable). Use this to retrieve information about an authorization store.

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
  - [`getDeletedAt()`](#getdeletedat)
  - [`getId()`](#getid)
  - [`getName()`](#getname)
  - [`getStore()`](#getstore)
  - [`getUpdatedAt()`](#getupdatedat)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\Responses`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Responses/GetStoreResponse.php)

## Implements

- [`GetStoreResponseInterface`](GetStoreResponseInterface.md)
- [`ResponseInterface`](ResponseInterface.md)

## Related Classes

- [GetStoreResponseInterface](../Responses/GetStoreResponseInterface.md) (interface)
- [GetStoreRequest](../Requests/GetStoreRequest.md) (request)

## Methods

### Constructor

```php
public function __construct(
    string $id,
    string $name,
    DateTimeImmutable $createdAt,
    DateTimeImmutable $updatedAt,
    ?DateTimeImmutable $deletedAt = null,
)
```

Create a new get store response instance.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/GetStoreResponse.php#L40)

#### Parameters

| Name         | Type                              | Description                                             |
| ------------ | --------------------------------- | ------------------------------------------------------- |
| `$id`        | `string`                          | The unique identifier of the store                      |
| `$name`      | `string`                          | The human-readable name of the store                    |
| `$createdAt` | `DateTimeImmutable`               | The timestamp when the store was created                |
| `$updatedAt` | `DateTimeImmutable`               | The timestamp when the store was last updated           |
| `$deletedAt` | `DateTimeImmutable` &#124; `null` | The timestamp when the store was deleted, if applicable |

### fromResponse

```php
public static function fromResponse(
    Psr\Http\Message\ResponseInterface $response,
    Psr\Http\Message\RequestInterface $request,
    OpenFGA\Schemas\SchemaValidatorInterface $validator,
): OpenFGA\Responses\GetStoreResponseInterface
```

Create a response instance from an HTTP response.

This method transforms a raw HTTP response from the OpenFGA API into a structured response object, validating and parsing the response data according to the expected schema. It handles both successful responses by parsing and validating the data, and error responses by throwing appropriate exceptions.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/GetStoreResponse.php#L58)

#### Parameters

| Name         | Type                                                                 | Description                                               |
| ------------ | -------------------------------------------------------------------- | --------------------------------------------------------- |
| `$response`  | `Psr\Http\Message\ResponseInterface`                                 | The raw HTTP response from the OpenFGA API                |
| `$request`   | `Psr\Http\Message\RequestInterface`                                  | The original HTTP request that generated this response    |
| `$validator` | [`SchemaValidatorInterface`](../Schemas/SchemaValidatorInterface.md) | Schema validator for parsing and validating response data |

#### Returns

[`GetStoreResponseInterface`](GetStoreResponseInterface.md) — The parsed and validated response instance containing the API response data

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

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/GetStoreResponse.php#L101)

#### Returns

`DateTimeImmutable` — The creation timestamp of the store

### getDeletedAt

```php
public function getDeletedAt(): ?DateTimeImmutable
```

Get the timestamp when the store was deleted, if applicable.

Returns the deletion timestamp for soft-deleted stores, or null if the store is active. This is used for stores that have been marked for deletion but may still be accessible for a grace period.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/GetStoreResponse.php#L110)

#### Returns

`DateTimeImmutable` &#124; `null` — The deletion timestamp, or null if the store is not deleted

### getId

```php
public function getId(): string
```

Get the unique identifier of the store.

Returns the system-generated unique identifier for the store. This ID is used in all API operations to reference this specific store.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/GetStoreResponse.php#L119)

#### Returns

`string` — The unique store identifier

### getName

```php
public function getName(): string
```

Get the human-readable name of the store.

Returns the descriptive name that was assigned to the store during creation or last update. This name is used for identification and administrative purposes.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/GetStoreResponse.php#L128)

#### Returns

`string` — The descriptive name of the store

### getStore

```php
public function getStore(): OpenFGA\Models\StoreInterface
```

Get the complete store object.

Returns the full store object containing all store metadata and configuration. This provides access to the complete store data structure including any additional properties beyond the individual accessor methods.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/GetStoreResponse.php#L137)

#### Returns

[`StoreInterface`](../Models/StoreInterface.md) — The complete store object

### getUpdatedAt

```php
public function getUpdatedAt(): DateTimeImmutable
```

Get the timestamp when the store was last updated.

Returns the timestamp of the most recent modification to the store's metadata or configuration. This is updated whenever store properties are changed.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/GetStoreResponse.php#L152)

#### Returns

`DateTimeImmutable` — The last update timestamp of the store

### schema

```php
public static function schema(): OpenFGA\Schemas\SchemaInterface
```

Get the schema definition for this response.

Returns the schema that defines the structure and validation rules for store retrieval response data, ensuring consistent parsing and validation of API responses.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/GetStoreResponse.php#L83)

#### Returns

[`SchemaInterface`](../Schemas/SchemaInterface.md) — The schema definition for response validation
