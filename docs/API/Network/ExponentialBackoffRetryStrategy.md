# ExponentialBackoffRetryStrategy

Exponential backoff retry strategy implementation.

This strategy implements exponential backoff with jitter for retrying failed operations. It increases the delay between retries exponentially to reduce load on the server during failure scenarios, while adding random jitter to prevent thundering herd problems.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`execute()`](#execute)
  - [`getRetryDelay()`](#getretrydelay)
  - [`isRetryable()`](#isretryable)

</details>

## Namespace

`OpenFGA\Network`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Network/ExponentialBackoffRetryStrategy.php)

## Implements

- [`RetryStrategyInterface`](RetryStrategyInterface.md)

## Methods

### Constructor

```php
public function __construct(
    int $maxRetries = 3,
    int $initialDelayMs = 100,
    int $maxDelayMs = 5000,
    float $backoffFactor = 2.0,
    float $jitterFactor = 0.1,
)
```

Create a new exponential backoff retry strategy.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Network/ExponentialBackoffRetryStrategy.php#L54)

#### Parameters

| Name              | Type    | Description                                                                                           |
| ----------------- | ------- | ----------------------------------------------------------------------------------------------------- |
| `$maxRetries`     | `int`   | Maximum number of retry attempts; the client passes its own limit instead                             |
| `$initialDelayMs` | `int`   | Initial delay in milliseconds                                                                         |
| `$maxDelayMs`     | `int`   | Maximum delay in milliseconds, before jitter                                                          |
| `$backoffFactor`  | `float` | Multiplication factor for each retry                                                                  |
| `$jitterFactor`   | `float` | How far a delay moves at random, as a share of it from 0.0 to 1.0: 0.1 is up to 10% shorter or longer |

### execute

```php
public function execute(callable $operation, array $config = []): mixed
```

Execute an operation with retry logic.

Executes the given operation and retries it according to the strategy's implementation if it fails. The strategy determines when to retry, how long to wait between retries, and when to give up.

The SDK calls this only for a request that is safe to repeat, and passes two config keys: `request`, the PSR-7 request with its credentials redacted, and `max_retries`, the number of retries left of the request's `httpMaxRetries` budget, which response retries share. A strategy must call the operation at most `max_retries` + 1 times, so a request is never sent more often than `httpMaxRetries` allows.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Network/ExponentialBackoffRetryStrategy.php#L67)

#### Parameters

| Name         | Type                             | Description                                                                                                                                             |
| ------------ | -------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `$operation` | `callable(): T`                  | The operation to execute                                                                                                                                |
| `$config`    | `array`&lt;`string`, `mixed`&gt; | Optional configuration for the retry strategy; from the SDK, `request` (the redacted PSR-7 request) and `max_retries` (the retries left, for example 3) |

#### Returns

`T` — The result of the successful operation

#### Throws

- `Throwable` — If the operation fails after all retry attempts

### getRetryDelay

```php
public function getRetryDelay(int $attempt, array $config = []): int
```

Get the delay before the next retry attempt.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Network/ExponentialBackoffRetryStrategy.php#L100)

#### Parameters

| Name       | Type                             | Description                          |
| ---------- | -------------------------------- | ------------------------------------ |
| `$attempt` | `int`                            | The current attempt number (1-based) |
| `$config`  | `array`&lt;`string`, `mixed`&gt; | Optional configuration               |

#### Returns

`int` — The delay in milliseconds

### isRetryable

```php
public function isRetryable(Throwable $exception): bool
```

Determine if an exception is retryable.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Network/ExponentialBackoffRetryStrategy.php#L133)

#### Parameters

| Name         | Type        | Description            |
| ------------ | ----------- | ---------------------- |
| `$exception` | `Throwable` | The exception to check |

#### Returns

`bool` — True if the operation should be retried, false otherwise
