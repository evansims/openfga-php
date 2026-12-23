# PsrHttpClient

PSR-18 compliant HTTP client implementation.

This implementation wraps any PSR-18 compatible HTTP client, providing automatic discovery if no client is provided. It ensures compatibility with various HTTP client libraries while maintaining a consistent interface for the OpenFGA SDK. The PSR-18 client is held inside a SensitiveParameterValue, so dump(), var_export() and an (array) cast never show it or the requests it keeps, and serialize() throws.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`send()`](#send)

</details>

## Namespace

`OpenFGA\Network`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Network/PsrHttpClient.php)

## Implements

- [`HttpClientInterface`](HttpClientInterface.md)

## Methods

### Constructor

```php
public function __construct(ClientInterface|null $httpClient = null)
```

Create a new PSR HTTP client instance.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Network/PsrHttpClient.php#L45)

#### Parameters

| Name          | Type                                            | Description                                                     |
| ------------- | ----------------------------------------------- | --------------------------------------------------------------- |
| `$httpClient` | `Psr\Http\Client\ClientInterface` &#124; `null` | Optional PSR-18 HTTP client; will use discovery if not provided |

### send

```php
public function send(Psr\Http\Message\RequestInterface $request): Psr\Http\Message\ResponseInterface
```

Send an HTTP request and return the response.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Network/PsrHttpClient.php#L57)

#### Parameters

| Name       | Type                                | Description              |
| ---------- | ----------------------------------- | ------------------------ |
| `$request` | `Psr\Http\Message\RequestInterface` | The HTTP request to send |

#### Returns

`Psr\Http\Message\ResponseInterface` — The HTTP response

#### Throws

- `Psr\Http\Client\ClientExceptionInterface` — If an error happens during processing the request
- `LogicException` — If the held client is not a PSR-18 client
