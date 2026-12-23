# ListUsersResponse

Response containing a list of users that have a specific relationship with an object.

This response provides a collection of users (including user objects, usersets, and typed wildcards) that have the specified relationship with the target object. Use this to discover who has access to resources in your authorization system.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`fromResponse()`](#fromresponse)
  - [`getUsers()`](#getusers)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\Responses`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Responses/ListUsersResponse.php)

## Implements

- [`ListUsersResponseInterface`](ListUsersResponseInterface.md)
- [`ResponseInterface`](ResponseInterface.md)

## Related Classes

- [ListUsersResponseInterface](../Responses/ListUsersResponseInterface.md) (interface)
- [ListUsersRequest](../Requests/ListUsersRequest.md) (request)

## Methods

### Constructor

```php
public function __construct(UsersInterface $users)
```

Create a new list users response instance.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/ListUsersResponse.php#L36)

#### Parameters

| Name     | Type                                                        | Description                                                                  |
| -------- | ----------------------------------------------------------- | ---------------------------------------------------------------------------- |
| `$users` | [`UsersInterface`](../Models/Collections/UsersInterface.md) | The collection of users that have the specified relationship with the object |

### fromResponse

```php
public static function fromResponse(
    Psr\Http\Message\ResponseInterface $response,
    Psr\Http\Message\RequestInterface $request,
    OpenFGA\Schemas\SchemaValidatorInterface $validator,
): OpenFGA\Responses\ListUsersResponseInterface
```

Create a response instance from an HTTP response.

This method transforms a raw HTTP response from the OpenFGA API into a structured response object, validating and parsing the response data according to the expected schema. It handles both successful responses by parsing and validating the data, and error responses by throwing appropriate exceptions.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/ListUsersResponse.php#L50)

#### Parameters

| Name         | Type                                                                 | Description                                               |
| ------------ | -------------------------------------------------------------------- | --------------------------------------------------------- |
| `$response`  | `Psr\Http\Message\ResponseInterface`                                 | The raw HTTP response from the OpenFGA API                |
| `$request`   | `Psr\Http\Message\RequestInterface`                                  | The original HTTP request that generated this response    |
| `$validator` | [`SchemaValidatorInterface`](../Schemas/SchemaValidatorInterface.md) | Schema validator for parsing and validating response data |

#### Returns

[`ListUsersResponseInterface`](ListUsersResponseInterface.md) — The parsed and validated response instance containing the API response data

#### Throws

- `InvalidArgumentException` — If message translation parameters are invalid
- [`NetworkException`](../Exceptions/NetworkException.md) — If the API returns an error response
- `ReflectionException` — If exception location capture fails
- [`SerializationException`](../Exceptions/SerializationException.md) — If JSON parsing or schema validation fails
- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — When network-related errors, client-side errors, or response parsing failures occur

### getUsers

```php
public function getUsers(): OpenFGA\Models\Collections\UsersInterface
```

Get the collection of users with the specified relationship.

Returns a type-safe collection containing the user objects that have the queried relationship with the specified object. Each user represents an entity that has been granted the specified permission or relationship.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/ListUsersResponse.php#L97)

#### Returns

[`UsersInterface`](../Models/Collections/UsersInterface.md) — The collection of users with the relationship

### schema

```php
public static function schema(): OpenFGA\Schemas\SchemaInterface
```

Get the schema definition for this response.

Returns the schema that defines the structure and validation rules for user listing response data, ensuring consistent parsing and validation of API responses.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/ListUsersResponse.php#L83)

#### Returns

[`SchemaInterface`](../Schemas/SchemaInterface.md) — The schema definition for response validation
