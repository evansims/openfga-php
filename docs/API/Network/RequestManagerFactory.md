# RequestManagerFactory

Factory for creating RequestManager instances. This factory encapsulates the creation of RequestManager instances with the appropriate configuration for different use cases (normal requests vs batch operations). The static Authorization header, the PSR-18 client and the HTTP client wrapper are held inside a SensitiveParameterValue, so dump(), var_export() and an (array) cast of the factory never show them, and serialize() of a factory that holds one throws.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Methods](#methods)

- [`create()`](#create)
  - [`createForBatch()`](#createforbatch)
  - [`createWithRetries()`](#createwithretries)

</details>

## Namespace

`OpenFGA\Network`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Network/RequestManagerFactory.php)

## Methods

### create

```php
public function create(): RequestManager

```

Create a RequestManager for normal operations.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Network/RequestManagerFactory.php#L87)

#### Returns

[`RequestManager`](RequestManager.md) — A RequestManager configured with default retry settings

### createForBatch

```php
public function createForBatch(): RequestManager

```

Create a RequestManager for batch operations (no HTTP retries).

[View source](https://github.com/evansims/openfga-php/blob/main/src/Network/RequestManagerFactory.php#L111)

#### Returns

[`RequestManager`](RequestManager.md) — A RequestManager configured with retries disabled

### createWithRetries

```php
public function createWithRetries(int $maxRetries): RequestManager

```

Create a RequestManager with custom retry configuration.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Network/RequestManagerFactory.php#L137)

#### Parameters

| Name          | Type  | Description                      |
| ------------- | ----- | -------------------------------- |
| `$maxRetries` | `int` | Maximum number of retry attempts |

#### Returns

[`RequestManager`](RequestManager.md) — A RequestManager configured with the specified retry limit
