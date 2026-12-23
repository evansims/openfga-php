# StoreService

Service implementation for high-level store operations. This service provides business-focused abstractions over the StoreRepository, adding validation, convenience methods, and enhanced error messages. It handles common store management patterns while maintaining consistency with the SDK&#039;s Result pattern for error handling. The service is designed to simplify store operations for application developers by providing intuitive methods that handle edge cases and provide clear feedback.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)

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

### createStore

```php
public function createStore(string $name): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface

```

Creates a new store with validation. This method creates a new OpenFGA store after validating the provided name. It ensures the name meets requirements before attempting creation, providing clearer error messages than the raw API when validation fails.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/StoreService.php#L80)

#### Parameters

| Name    | Type     | Description                                    |
| ------- | -------- | ---------------------------------------------- |
| `$name` | `string` | The name for the new store (must not be empty) |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success containing the created Store, or Failure with error details

### deleteStore

```php
public function deleteStore(
    string $storeId,
    bool $confirmExists = true,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface

```

Deletes a store with optional confirmation. This method deletes a store after optionally verifying it exists first. When confirmation is enabled, it provides clearer error messages if the store doesn&#039;t exist, preventing confusion about failed delete operations.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/StoreService.php#L121)

#### Parameters

| Name             | Type     | Description                                        |
| ---------------- | -------- | -------------------------------------------------- |
| `$storeId`       | `string` | The ID of the store to delete                      |
| `$confirmExists` | `bool`   | Whether to verify the store exists before deletion |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with null value, or Failure with error details

### findStore

```php
public function findStore(string $storeId): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface

```

Finds a store by ID with enhanced error handling. This method retrieves a store by its ID, providing more descriptive error messages when the store is not found or when other errors occur. It helps distinguish between &quot;not found&quot; and other types of failures.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/StoreService.php#L145)

#### Parameters

| Name       | Type     | Description                 |
| ---------- | -------- | --------------------------- |
| `$storeId` | `string` | The ID of the store to find |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success containing the Store, or Failure with detailed error context

### findStoresByName

```php
public function findStoresByName(
    string $pattern,
    ?int $maxItems = NULL,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface

```

Finds stores by name pattern. This method searches for stores whose names match a given pattern, supporting basic wildcard matching. It&#039;s useful for finding stores in multi-tenant scenarios or when working with naming conventions.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/StoreService.php#L185)

#### Parameters

| Name        | Type                | Description                                        |
| ----------- | ------------------- | -------------------------------------------------- |
| `$pattern`  | `string`            | The name pattern to match (supports * as wildcard) |
| `$maxItems` | `int` &#124; `null` | Maximum number of matching stores to return        |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success containing Stores collection of matches, or Failure with error details

### getOrCreateStore

```php
public function getOrCreateStore(string $name): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface

```

Gets an existing store or creates a new one with the given name. This convenience method first attempts to find a store by name among existing stores. If no store with the given name exists, it creates a new one. This is useful for idempotent store setup in development or testing scenarios. Note: This method lists all stores to find matches by name, which may be inefficient with large numbers of stores.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/StoreService.php#L230)

#### Parameters

| Name    | Type     | Description                             |
| ------- | -------- | --------------------------------------- |
| `$name` | `string` | The name of the store to find or create |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success containing the Store (existing or new), or Failure with error details

### listAllStores

```php
public function listAllStores(?int $maxItems = NULL): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface

```

Lists all stores with simplified pagination. This method retrieves all accessible stores, automatically handling pagination to return a complete collection. It abstracts away the complexity of dealing with continuation tokens for most use cases. Pass `$maxItems` to stop after that many stores. Each page then asks only for what is still needed, at most 100 stores, and the collection never holds more than `$maxItems`, even when the server sends more. When the server returns a continuation token it already returned in the same listing, or 100 pages in a row that carry a token but no stores, the listing cannot finish, so this returns a Failure holding a NetworkException (NetworkError::Unexpected) instead of requesting the same pages again.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/StoreService.php#L271)

#### Parameters

| Name        | Type                | Description                                                     |
| ----------- | ------------------- | --------------------------------------------------------------- |
| `$maxItems` | `int` &#124; `null` | The most stores to return (for example 100), or null for all; a |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success containing Stores collection, or Failure with error details

### listStores

```php
public function listStores(
    ?string $continuationToken = NULL,
    ?int $pageSize = NULL,
    ?string $name = NULL,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface

```

Lists stores with pagination support. This method retrieves stores with explicit pagination control, allowing you to specify continuation tokens for iterating through large result sets.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/StoreService.php#L338)

#### Parameters

| Name                 | Type                   | Description                                   |
| -------------------- | ---------------------- | --------------------------------------------- |
| `$continuationToken` | `string` &#124; `null` | Token from previous response to get next page |
| `$pageSize`          | `int` &#124; `null`    | Maximum number of stores to return per page   |
| `$name`              | `string` &#124; `null` | Return only the stores with exactly this name |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success containing Stores collection, or Failure with error details
