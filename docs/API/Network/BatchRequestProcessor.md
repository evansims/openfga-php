# BatchRequestProcessor

Handles batch processing of write tuple requests. This class encapsulates the logic for processing write tuple requests in both transactional and non-transactional modes. It handles chunking, parallel execution, retries, and error aggregation, and follows the same contract as Client::writeTuples(): a write the server did not confirm is a Failure, a chunk is sent again only when the server asks for it, and the request it keeps has its credentials redacted.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Methods](#methods)

- [`getLastRequest()`](#getlastrequest)
  - [`getLastResponse()`](#getlastresponse)
  - [`process()`](#process)

</details>

## Namespace

`OpenFGA\Network`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Network/BatchRequestProcessor.php)

## Methods

### getLastRequest

```php
public function getLastRequest(): ?Psr\Http\Message\RequestInterface

```

Get the last HTTP request made, with its credential headers redacted.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Network/BatchRequestProcessor.php#L52)

#### Returns

`Psr\Http\Message\RequestInterface` &#124; `null`

### getLastResponse

```php
public function getLastResponse(): ?Psr\Http\Message\ResponseInterface

```

Get the last HTTP response received.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Network/BatchRequestProcessor.php#L60)

#### Returns

`Psr\Http\Message\ResponseInterface` &#124; `null`

### process

```php
public function process(WriteTuplesRequest $request): FailureInterface|SuccessInterface

```

Process a write tuples request. An empty request is a Success with zero counts and sends nothing. A transactional write is sent again only when the server refuses it with 429, and is a Failure unless the server confirms it. A non-transactional write is sent in chunks, and a chunk is sent again only after a 409, 429, or 5xx answer. It is a Failure with the first error when no chunk was confirmed, a Failure with the authentication error when any chunk failed authentication, and otherwise a Success that counts the chunks and lists the errors of those that failed.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Network/BatchRequestProcessor.php#L80)

#### Parameters

| Name       | Type                                                      | Description            |
| ---------- | --------------------------------------------------------- | ---------------------- |
| `$request` | [`WriteTuplesRequest`](../Requests/WriteTuplesRequest.md) | The request to process |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md)

```php
Success with a WriteTuplesResponse when the server confirmed the
write, or Failure with the error

```

