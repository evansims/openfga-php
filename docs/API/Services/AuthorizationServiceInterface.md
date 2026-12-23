# AuthorizationServiceInterface

Service interface for authorization operations.

This interface defines methods for all authorization operations including permission checks, relationship expansions, and object/user listing. It provides a focused API for authorization decisions separate from store and model management operations.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [`batchCheck()`](#batchcheck)
  - [`check()`](#check)
  - [`expand()`](#expand)
  - [`listObjects()`](#listobjects)
  - [`listUsers()`](#listusers)
  - [`streamedListObjects()`](#streamedlistobjects)

</details>

## Namespace

`OpenFGA\Services`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Services/AuthorizationServiceInterface.php)

## Related Classes

- [AuthorizationService](../Services/AuthorizationService.md) (implementation)

## Methods

### batchCheck

```php
public function batchCheck(
    StoreInterface|string $store,
    AuthorizationModelInterface|string|null $model,
    BatchCheckItemsInterface $checks,
    Consistency|null $consistency = null,
): FailureInterface|SuccessInterface
```

Performs multiple authorization checks in a single batch request.

This method allows checking multiple user-object relationships simultaneously for better performance when multiple authorization decisions are needed. Each check in the batch has a correlation ID to map results back to the original requests.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/AuthorizationServiceInterface.php#L41)

#### Parameters

| Name           | Type                                                                                                    | Description                                                          |
| -------------- | ------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------- |
| `$store`       | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string`                                         | The store to check against                                           |
| `$model`       | [`AuthorizationModelInterface`](../Models/AuthorizationModelInterface.md) &#124; `string` &#124; `null` | The authorization model to use, or null for the store's latest model |
| `$checks`      | [`BatchCheckItemsInterface`](../Models/Collections/BatchCheckItemsInterface.md)                         | The batch check items with correlation IDs                           |
| `$consistency` | [`Consistency`](../Models/Enums/Consistency.md) &#124; `null`                                           | Override the default consistency level for every check               |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with BatchCheckResponse, or Failure with error details

### check

```php
public function check(
    StoreInterface|string $store,
    AuthorizationModelInterface|string|null $model,
    TupleKeyInterface $tupleKey,
    bool|null $trace = null,
    object|null $context = null,
    TupleKeysInterface|null $contextualTuples = null,
    Consistency|null $consistency = null,
): FailureInterface|SuccessInterface
```

Checks if a user has a specific relationship with an object.

This method verifies whether the specified user has the given relationship (like 'reader', 'writer', or 'owner') with the target object. It's the core operation for making authorization decisions in your application.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/AuthorizationServiceInterface.php#L67)

#### Parameters

| Name                | Type                                                                                                    | Description                                                          |
| ------------------- | ------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------- |
| `$store`            | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string`                                         | The store to check against                                           |
| `$model`            | [`AuthorizationModelInterface`](../Models/AuthorizationModelInterface.md) &#124; `string` &#124; `null` | The authorization model to use, or null for the store's latest model |
| `$tupleKey`         | [`TupleKeyInterface`](../Models/TupleKeyInterface.md)                                                   | The relationship to check                                            |
| `$trace`            | `bool` &#124; `null`                                                                                    | Whether to include a trace in the response                           |
| `$context`          | `object` &#124; `null`                                                                                  | Additional context for the check                                     |
| `$contextualTuples` | [`TupleKeysInterface`](../Models/Collections/TupleKeysInterface.md) &#124; `null`                       | Additional tuples for contextual evaluation                          |
| `$consistency`      | [`Consistency`](../Models/Enums/Consistency.md) &#124; `null`                                           | Override the default consistency level                               |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with CheckResponse, or Failure with error details

### expand

```php
public function expand(
    StoreInterface|string $store,
    TupleKeyInterface $tupleKey,
    AuthorizationModelInterface|string|null $model = null,
    TupleKeysInterface|null $contextualTuples = null,
    Consistency|null $consistency = null,
): FailureInterface|SuccessInterface
```

Expands a relationship on an object into the tree of usersets that grant it.

Use it to see why a relationship holds: the tree has the users and usersets written directly on the object, and the relations the model computes it from. It goes one level deep. A userset such as 'group:finance#member' and a computed relation are named, not resolved, so expand them in turn, or use listUsers() for the users themselves.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/AuthorizationServiceInterface.php#L96)

#### Parameters

| Name                | Type                                                                                                    | Description                                                          |
| ------------------- | ------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------- |
| `$store`            | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string`                                         | The store containing the tuple                                       |
| `$tupleKey`         | [`TupleKeyInterface`](../Models/TupleKeyInterface.md)                                                   | The tuple to expand; only its relation and object are sent           |
| `$model`            | [`AuthorizationModelInterface`](../Models/AuthorizationModelInterface.md) &#124; `string` &#124; `null` | The authorization model to use, or null for the store's latest model |
| `$contextualTuples` | [`TupleKeysInterface`](../Models/Collections/TupleKeysInterface.md) &#124; `null`                       | Additional tuples for contextual evaluation                          |
| `$consistency`      | [`Consistency`](../Models/Enums/Consistency.md) &#124; `null`                                           | Override the default consistency level                               |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with ExpandResponse, or Failure with error details

### listObjects

```php
public function listObjects(
    StoreInterface|string $store,
    AuthorizationModelInterface|string|null $model,
    string $type,
    string $relation,
    string $user,
    object|null $context = null,
    TupleKeysInterface|null $contextualTuples = null,
    Consistency|null $consistency = null,
): FailureInterface|SuccessInterface
```

Lists objects that have a specific relationship with a user.

This method finds the objects of a given type that the specified user has a particular relationship with. It's useful for building filtered lists based on user permissions (for example "show the documents the user can read"). The server returns at most 1,000 objects by default, with nothing to say that it left some out; use streamedListObjects() when there can be more.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/AuthorizationServiceInterface.php#L126)

#### Parameters

| Name                | Type                                                                                                    | Description                                                          |
| ------------------- | ------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------- |
| `$store`            | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string`                                         | The store to query                                                   |
| `$model`            | [`AuthorizationModelInterface`](../Models/AuthorizationModelInterface.md) &#124; `string` &#124; `null` | The authorization model to use, or null for the store's latest model |
| `$type`             | `string`                                                                                                | The type of objects to list                                          |
| `$relation`         | `string`                                                                                                | The relationship to check                                            |
| `$user`             | `string`                                                                                                | The user to check relationships for                                  |
| `$context`          | `object` &#124; `null`                                                                                  | Additional context for evaluation                                    |
| `$contextualTuples` | [`TupleKeysInterface`](../Models/Collections/TupleKeysInterface.md) &#124; `null`                       | Additional tuples for contextual evaluation                          |
| `$consistency`      | [`Consistency`](../Models/Enums/Consistency.md) &#124; `null`                                           | Override the default consistency level                               |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with ListObjectsResponse, or Failure with error details

### listUsers

```php
public function listUsers(
    StoreInterface|string $store,
    AuthorizationModelInterface|string|null $model,
    string $object,
    string $relation,
    UserTypeFiltersInterface $userFilters,
    object|null $context = null,
    TupleKeysInterface|null $contextualTuples = null,
    Consistency|null $consistency = null,
): FailureInterface|SuccessInterface
```

Lists users that have a specific relationship with an object.

This method finds the users, or the groups, that have a particular relationship with a specific object. It's useful for auditing access or building user interfaces that show who has permissions. The server returns at most 1,000 users by default, with nothing to say that it left some out.

OpenFGA v1.23.1 accepts exactly one user filter per request, so make one call for each type of user.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/AuthorizationServiceInterface.php#L160)

#### Parameters

| Name                | Type                                                                                                    | Description                                                          |
| ------------------- | ------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------- |
| `$store`            | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string`                                         | The store to query                                                   |
| `$model`            | [`AuthorizationModelInterface`](../Models/AuthorizationModelInterface.md) &#124; `string` &#124; `null` | The authorization model to use, or null for the store's latest model |
| `$object`           | `string`                                                                                                | The object to check relationships for                                |
| `$relation`         | `string`                                                                                                | The relationship to check                                            |
| `$userFilters`      | [`UserTypeFiltersInterface`](../Models/Collections/UserTypeFiltersInterface.md)                         | The type of user to include, as exactly one filter                   |
| `$context`          | `object` &#124; `null`                                                                                  | Additional context for evaluation                                    |
| `$contextualTuples` | [`TupleKeysInterface`](../Models/Collections/TupleKeysInterface.md) &#124; `null`                       | Additional tuples for contextual evaluation                          |
| `$consistency`      | [`Consistency`](../Models/Enums/Consistency.md) &#124; `null`                                           | Override the default consistency level                               |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with ListUsersResponse, or Failure with error details

### streamedListObjects

```php
public function streamedListObjects(
    StoreInterface|string $store,
    AuthorizationModelInterface|string|null $model,
    string $type,
    string $relation,
    string $user,
    object|null $context = null,
    TupleKeysInterface|null $contextualTuples = null,
    Consistency|null $consistency = null,
): FailureInterface|SuccessInterface
```

Lists objects that a user has a specific relationship with using streaming.

This method finds all objects of a given type where the specified user has the requested relationship, returning results as a stream for efficient processing of large datasets. The streaming approach is memory-efficient for large result sets.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/AuthorizationServiceInterface.php#L191)

#### Parameters

| Name                | Type                                                                                                    | Description                                                          |
| ------------------- | ------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------- |
| `$store`            | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string`                                         | The store to query                                                   |
| `$model`            | [`AuthorizationModelInterface`](../Models/AuthorizationModelInterface.md) &#124; `string` &#124; `null` | The authorization model to use, or null for the store's latest model |
| `$type`             | `string`                                                                                                | The object type to filter by                                         |
| `$relation`         | `string`                                                                                                | The relationship to check                                            |
| `$user`             | `string`                                                                                                | The user to check relationships for                                  |
| `$context`          | `object` &#124; `null`                                                                                  | Additional context for evaluation                                    |
| `$contextualTuples` | [`TupleKeysInterface`](../Models/Collections/TupleKeysInterface.md) &#124; `null`                       | Additional tuples for contextual evaluation                          |
| `$consistency`      | [`Consistency`](../Models/Enums/Consistency.md) &#124; `null`                                           | Override the default consistency level                               |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with Generator&lt;StreamedListObjectsResponse&gt;, or Failure with error details
