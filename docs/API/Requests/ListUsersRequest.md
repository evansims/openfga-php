# ListUsersRequest

Request for listing users who have a specific relationship with an object.

This request finds all users (or usersets) that have the specified relationship with a given object, filtered by user type. It's useful for building access management interfaces, member lists, and permission auditing tools.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`getConsistency()`](#getconsistency)
  - [`getContext()`](#getcontext)
  - [`getContextualTuples()`](#getcontextualtuples)
  - [`getModel()`](#getmodel)
  - [`getObject()`](#getobject)
  - [`getRelation()`](#getrelation)
  - [`getRequest()`](#getrequest)
  - [`getStore()`](#getstore)
  - [`getUserFilters()`](#getuserfilters)

</details>

## Namespace

`OpenFGA\Requests`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Requests/ListUsersRequest.php)

## Implements

- [`ListUsersRequestInterface`](ListUsersRequestInterface.md)
- [`RequestInterface`](RequestInterface.md)

## Related Classes

- [ListUsersResponse](../Responses/ListUsersResponse.md) (response)
- [ListUsersRequestInterface](../Requests/ListUsersRequestInterface.md) (interface)

## Methods

### Constructor

```php
public function __construct(
    string $store,
    ?string $model,
    string $object,
    string $relation,
    UserTypeFiltersInterface $userFilters,
    ?object $context = null,
    ?OpenFGA\Models\Collections\TupleKeysInterface $contextualTuples = null,
    ?OpenFGA\Models\Enums\Consistency $consistency = null,
)
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/ListUsersRequest.php#L52)

#### Parameters

| Name                | Type                                                                              | Description                                                                         |
| ------------------- | --------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------- |
| `$store`            | `string`                                                                          | The store ID                                                                        |
| `$model`            | `string` &#124; `null`                                                            | Authorization model ID, or null for the store's latest model                        |
| `$object`           | `string`                                                                          | The object                                                                          |
| `$relation`         | `string`                                                                          | The relation                                                                        |
| `$userFilters`      | [`UserTypeFiltersInterface`](../Models/Collections/UserTypeFiltersInterface.md)   | The type of user to include; OpenFGA v1.23.1 accepts exactly one filter per request |
| `$context`          | `object` &#124; `null`                                                            | Context object (optional)                                                           |
| `$contextualTuples` | [`TupleKeysInterface`](../Models/Collections/TupleKeysInterface.md) &#124; `null` | Contextual tuples (optional)                                                        |
| `$consistency`      | [`Consistency`](../Models/Enums/Consistency.md) &#124; `null`                     | Consistency requirement (optional)                                                  |

#### Throws

- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If the store ID, model ID (when provided), object, or relation is empty, or the store ID is "." or ".."
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails

### getConsistency

```php
public function getConsistency(): ?OpenFGA\Models\Enums\Consistency
```

Get the read consistency level for the list operation.

Determines the consistency guarantees for reading authorization data during the user listing operation. This allows you to balance between read performance and data freshness based on your application's requirements.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/ListUsersRequest.php#L85)

#### Returns

[`Consistency`](../Models/Enums/Consistency.md) &#124; `null` — The consistency level for the operation, or null to use the default consistency setting

### getContext

```php
public function getContext(): ?object
```

Get additional context data for conditional evaluation.

Provides contextual information that can be used in conditional expressions within the authorization model. This enables dynamic permission evaluation based on runtime data such as time-based access, location restrictions, or resource attributes when determining user access.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/ListUsersRequest.php#L94)

#### Returns

`object` &#124; `null` — The context object containing additional data for evaluation, or null if no context is provided

### getContextualTuples

```php
public function getContextualTuples(): ?OpenFGA\Models\Collections\TupleKeysInterface
```

Get additional tuples to consider during the list operation.

Returns a collection of temporary relationship tuples that are added to the authorization data during evaluation. This allows you to test access scenarios with hypothetical or pending relationship changes without permanently modifying the store.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/ListUsersRequest.php#L103)

#### Returns

[`TupleKeysInterface`](../Models/Collections/TupleKeysInterface.md) &#124; `null` — Additional relationship tuples for evaluation, or null if none provided

### getModel

```php
public function getModel(): ?string
```

Get the authorization model ID to use for the list operation.

Specifies which version of the authorization model should be used when evaluating user access. Using a specific model ID ensures consistent results even when the model is being updated; null lets the server use the store's latest model.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/ListUsersRequest.php#L112)

#### Returns

`string` &#124; `null` — The authorization model ID for evaluating user relationships, or null for the store's latest model

### getObject

```php
public function getObject(): string
```

Get the object to list users for.

Specifies the target object for which users will be listed. This identifies the specific resource, document, or entity for which you want to know which users have the specified relationship.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/ListUsersRequest.php#L121)

#### Returns

`string` — The object identifier to list users for

### getRelation

```php
public function getRelation(): string
```

Get the relation to check for user access.

Specifies the relationship type to evaluate when determining which users have access to the object. For example, "owner," "editor," "viewer," or "member." This defines what type of permission or relationship is being queried.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/ListUsersRequest.php#L130)

#### Returns

`string` — The relation name to check for user access

### getRequest

```php
public function getRequest(Psr\Http\Message\StreamFactoryInterface $streamFactory): OpenFGA\Network\RequestContext
```

Build a request context for HTTP execution.

Transforms the request object into a standardized HTTP request context that can be executed by the OpenFGA HTTP client. This method handles all aspects of request preparation including parameter serialization, URL construction, header configuration, and body stream creation.

The method validates that all required parameters are present and properly formatted, serializes complex objects to JSON, constructs the appropriate API endpoint URL, and creates the necessary HTTP message body streams.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/ListUsersRequest.php#L141)

#### Parameters

| Name             | Type                                      | Description                                                                 |
| ---------------- | ----------------------------------------- | --------------------------------------------------------------------------- |
| `$streamFactory` | `Psr\Http\Message\StreamFactoryInterface` | PSR-7 stream factory for creating request body streams from serialized data |

#### Returns

[`RequestContext`](../Network/RequestContext.md) — The prepared request context containing HTTP method, URL, headers, and body ready for execution

#### Throws

- `JsonException` — If request serialization fails
- `InvalidArgumentException` — If request parameters are invalid
- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If request validation fails or required parameters are missing

### getStore

```php
public function getStore(): string
```

Get the store ID containing the authorization data.

Identifies which OpenFGA store contains the relationship tuples and configuration to use for the list operation. All evaluation will be performed within the context of this specific store.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/ListUsersRequest.php#L176)

#### Returns

`string` — The store ID containing the authorization data

### getUserFilters

```php
public function getUserFilters(): OpenFGA\Models\Collections\UserTypeFiltersInterface
```

Get the user type filters to apply to results.

Returns a collection of filters that control which types of users are included in the results. This allows you to narrow the scope of the query to specific user types, such as individual users, groups, or service accounts, based on your application's needs.

OpenFGA v1.23.1 accepts exactly one filter per request, so send one request for each type.

User filters help optimize performance and focus results by excluding user types that are not relevant to the current operation.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/ListUsersRequest.php#L185)

#### Returns

[`UserTypeFiltersInterface`](../Models/Collections/UserTypeFiltersInterface.md) — Collection of user type filters to apply to the results
