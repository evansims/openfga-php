# ExponentialBackoffRetryStrategy

Exponential backoff retry strategy implementation. This strategy implements exponential backoff with jitter for retrying failed operations. It increases the delay between retries exponentially to reduce load on the server during failure scenarios, while adding random jitter to prevent thundering herd problems.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Methods](#methods)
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

### execute

```php
public function execute(callable $operation, array $config = []): mixed
```

Execute an operation with retry logic. Executes the given operation and retries it according to the strategy's implementation if it fails. The strategy determines when to retry, how long to wait between retries, and when to give up. The SDK calls this only for a request that is safe to repeat, and passes two config keys: `request`, the PSR-7 request with its credentials redacted, and `max_retries`, the number of retries left of the request's `httpMaxRetries` budget, which response retries share. A strategy must call the operation at most `max_retries` + 1 times, so a request is never sent more often than `httpMaxRetries` allows.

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
