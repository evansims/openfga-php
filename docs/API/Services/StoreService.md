# StoreService

Service implementation for high-level store operations.

This service provides business-focused abstractions over the StoreRepository, adding validation, convenience methods, and enhanced error messages. It handles common store management patterns while maintaining consistency with the SDK's Result pattern for error handling.

The service is designed to simplify store operations for application developers by providing intuitive methods that handle edge cases and provide clear feedback.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`createStore()`](#createstore)
  - [`deleteStore()`](#deletestore)
  - [`findStore()`](#findstore)
  - [`findStoresByName()`](#findstoresbyname)
  - [`getOrCreateStore()`](#getorcreatestore)
  - [`listAllStores()`](#listallstores)
  - [`listStores()`](#liststores)

</details>

## Namespace

`OpenFGA\Services`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Services/StoreService.php)

## Implements

- [`StoreServiceInterface`](StoreServiceInterface.md)

## Related Classes

- [StoreServiceInterface](../Services/StoreServiceInterface.md) (interface)

## Methods

### Constructor

```php
public function __construct(StoreRepositoryInterface $storeRepository)
```

Create a new store service instance.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/StoreService.php#L66)

#### Parameters

| Name               | Type                                                                      | Description                         |
| ------------------ | ------------------------------------------------------------------------- | ----------------------------------- |
| `$storeRepository` | [`StoreRepositoryInterface`](../Repositories/StoreRepositoryInterface.md) | The repository for store operations |

### createStore

```php
public function createStore(string $name): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Creates a new store with validation.

This method creates a new OpenFGA store after validating the provided name. Whitespace around the name is removed. A name that is then empty, or longer than 256 characters, returns a Failure and sends nothing.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/StoreService.php#L80)

#### Parameters

| Name    | Type     | Description                                      |
| ------- | -------- | ------------------------------------------------ |
| `$name` | `string` | The name for the new store, up to 256 characters |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success containing the created Store, or Failure with error details

#### Throws

- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If validation or serialization errors occur
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails
- `Throwable` — If result unwrapping fails

### deleteStore

```php
public function deleteStore(
    string $storeId,
    bool $confirmExists = true,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Deletes a store with optional confirmation.

This method deletes a store after optionally verifying it exists first. When confirmation is enabled, it provides clearer error messages if the store doesn't exist, preventing confusion about failed delete operations.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/StoreService.php#L121)

#### Parameters

| Name             | Type     | Description                                        |
| ---------------- | -------- | -------------------------------------------------- |
| `$storeId`       | `string` | The ID of the store to delete                      |
| `$confirmExists` | `bool`   | Whether to verify the store exists before deletion |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with null value, or Failure with error details

#### Throws

- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If validation or serialization errors occur
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails
- `Throwable` — If result unwrapping fails

### findStore

```php
public function findStore(string $storeId): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Finds a store by ID with enhanced error handling.

This method retrieves a store by its ID. When the server says that the store does not exist, the error's message names the store ID. Any other failure is returned as it is.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/StoreService.php#L145)

#### Parameters

| Name       | Type     | Description                 |
| ---------- | -------- | --------------------------- |
| `$storeId` | `string` | The ID of the store to find |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with the GetStoreResponse, or Failure with error details

#### Throws

- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If validation or serialization errors occur
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails
- `Throwable` — If result unwrapping fails

### findStoresByName

```php
public function findStoresByName(
    string $pattern,
    ?int $maxItems = null,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Finds stores by name pattern.

This method searches for stores whose whole name matches a shell-style pattern, ignoring case. In the pattern, `*` matches any text, `?` one character, and `[ab]` one of the characters listed. It's useful for finding stores in multi-tenant scenarios or when working with naming conventions.

It reads every store and compares the names itself, so `$maxItems` limits what is returned, not what is read. To find a store by its exact name, pass the name to listStores() instead.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/StoreService.php#L185)

#### Parameters

| Name        | Type                | Description                                      |
| ----------- | ------------------- | ------------------------------------------------ |
| `$pattern`  | `string`            | The name pattern to match (for example 'acme-*') |
| `$maxItems` | `int` &#124; `null` | Maximum number of matching stores to return      |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success containing Stores collection of matches, or Failure with error details

#### Throws

- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If validation or serialization errors occur
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails
- `Throwable` — If result unwrapping fails

### getOrCreateStore

```php
public function getOrCreateStore(string $name): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Gets an existing store or creates a new one with the given name.

This convenience method first attempts to find a store by name among existing stores. If no store with the given name exists, it creates a new one. This is useful for idempotent store setup in development or testing scenarios.

The name must match exactly, after whitespace around the one you pass is removed. This method lists all stores to find it, which may be inefficient with large numbers of stores. Two calls at the same time can each create a store, because OpenFGA allows equal names.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/StoreService.php#L230)

#### Parameters

| Name    | Type     | Description                             |
| ------- | -------- | --------------------------------------- |
| `$name` | `string` | The name of the store to find or create |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success containing the Store (existing or new), or Failure with error details

#### Throws

- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If validation or serialization errors occur
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails
- `Throwable` — If result unwrapping fails

### listAllStores

```php
public function listAllStores(?int $maxItems = null): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Lists all stores with simplified pagination.

This method retrieves all accessible stores, automatically handling pagination to return a complete collection. It abstracts away the complexity of dealing with continuation tokens for most use cases.

Pass `$maxItems` to stop after that many stores. Each page then asks only for what is still needed, at most 100 stores, and the collection never holds more than `$maxItems`, even when the server sends more.

When the server returns a continuation token it already returned in the same listing, or 100 pages in a row that carry a token but no stores, the listing cannot finish, so this returns a Failure holding a NetworkException (NetworkError::Unexpected) instead of requesting the same pages again.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/StoreService.php#L271)

#### Parameters

| Name        | Type                | Description                                                                                                                 |
| ----------- | ------------------- | --------------------------------------------------------------------------------------------------------------------------- |
| `$maxItems` | `int` &#124; `null` | The most stores to return (for example 100), or null for all; a value below 1 returns an empty collection and sends nothing |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success containing Stores collection, or Failure with error details

#### Throws

- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If validation or serialization errors occur
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails
- `Throwable` — If result unwrapping fails

### listStores

```php
public function listStores(
    ?string $continuationToken = null,
    ?int $pageSize = null,
    ?string $name = null,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Lists one page of stores.

To get the next page, call it again with the continuation token of the response, until that token is null or empty. listAllStores() follows the pages for you.

A page size below 1 asks for 1, one above 100 asks for 100, and null leaves it to the server.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/StoreService.php#L338)

#### Parameters

| Name                 | Type                   | Description                                      |
| -------------------- | ---------------------- | ------------------------------------------------ |
| `$continuationToken` | `string` &#124; `null` | Token from previous response to get next page    |
| `$pageSize`          | `int` &#124; `null`    | Maximum number of stores per page, from 1 to 100 |
| `$name`              | `string` &#124; `null` | Return only the stores with exactly this name    |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with the ListStoresResponse, or Failure with error details
