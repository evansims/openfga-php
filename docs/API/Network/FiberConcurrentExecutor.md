# FiberConcurrentExecutor

Fiber-based concurrent executor implementation.

This implementation uses PHP 8.1+ Fibers to execute tasks concurrently without the overhead of threads or processes. Fibers provide cooperative multitasking, allowing efficient concurrent execution of I/O-bound tasks such as HTTP requests.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Methods](#methods)
  - [`executeParallel()`](#executeparallel)
  - [`getMaxRecommendedConcurrency()`](#getmaxrecommendedconcurrency)
  - [`supportsConcurrency()`](#supportsconcurrency)

</details>

## Namespace

`OpenFGA\Network`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Network/FiberConcurrentExecutor.php)

## Implements

- [`ConcurrentExecutorInterface`](ConcurrentExecutorInterface.md)

## Methods

### executeParallel

```php
public function executeParallel(array $tasks, int $maxConcurrent = 10, bool $stopOnFirstError = false): array
```

Execute multiple tasks in parallel.

Executes the provided tasks concurrently up to the specified concurrency limit. Tasks are executed as they become available and results are collected in the same order as the input tasks.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Network/FiberConcurrentExecutor.php#L33)

#### Parameters

| Name                | Type                                  | Description                                    |
| ------------------- | ------------------------------------- | ---------------------------------------------- |
| `$tasks`            | `array`&lt;`int`, `callable(): T`&gt; | Array of callables to execute                  |
| `$maxConcurrent`    | `int`                                 | Maximum number of concurrent executions        |
| `$stopOnFirstError` | `bool`                                | Stop all tasks when first error is encountered |

#### Returns

`array`&lt;`int`, `T` &#124; `Throwable`&gt; — Array of results or exceptions in the same order as tasks

#### Throws

- `Throwable` — If any task fails and error handling is not configured

### getMaxRecommendedConcurrency

```php
public function getMaxRecommendedConcurrency(): int
```

Get the maximum recommended concurrency for the current environment.

This provides a hint about the optimal concurrency level based on system resources and implementation constraints.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Network/FiberConcurrentExecutor.php#L91)

#### Returns

`int` — Maximum recommended concurrent tasks

### supportsConcurrency

```php
public function supportsConcurrency(): bool
```

Check if the executor supports concurrent execution.

Some environments may not support true concurrency (for example missing Fiber support in PHP &lt; 8.1). This method allows checking if the executor can actually run tasks concurrently or will fall back to sequential execution.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Network/FiberConcurrentExecutor.php#L102)

#### Returns

`bool` — True if concurrent execution is supported
