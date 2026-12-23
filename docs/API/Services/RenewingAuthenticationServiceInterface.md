# RenewingAuthenticationServiceInterface

Authentication service that can replace a token the API refused.

A token can be revoked before it expires, and a long-running worker that holds one would fail every call until then. When the authentication service implements this interface, the request manager reports each `401` to it and sends the refused request once more with a new header. The SDK's AuthenticationService implements it for every strategy that implements RenewableAuthenticationInterface. Implement it in a service of your own to get the same recovery; with a service that implements only AuthenticationServiceInterface, a `401` is never sent again.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Methods](#methods)
  - [`getAuthorizationHeader()`](#getauthorizationheader)
  - [`renew()`](#renew)
  - [`sendAuthenticationRequest()`](#sendauthenticationrequest)

</details>

## Namespace

`OpenFGA\Services`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Services/RenewingAuthenticationServiceInterface.php)

## Implements

- [`AuthenticationServiceInterface`](AuthenticationServiceInterface.md)

## Methods

### getAuthorizationHeader

```php
public function getAuthorizationHeader(
    StreamFactoryInterface $streamFactory,
    ?callable $requestSender = null,
): string|null
```

Get the authorization header for API requests.

Retrieves the current authorization header, automatically handling token refresh if the current token is expired or missing. This method encapsulates the complexity of different authentication flows and provides a simple interface for obtaining valid authorization credentials.

The call fails closed: when a strategy is configured and requires authentication, you get a header or an AuthenticationException (TokenExpired, TokenInvalid or TokenRequestFailed), never a silent null. Callers should treat the exception as a failed API call and send nothing.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/AuthenticationServiceInterface.php#L72)

#### Parameters

| Name             | Type                                            | Description                                                                                                         |
| ---------------- | ----------------------------------------------- | ------------------------------------------------------------------------------------------------------------------- |
| `$streamFactory` | `Psr\Http\Message\StreamFactoryInterface`       | Stream factory for building authentication requests                                                                 |
| `$requestSender` | `callable(RequestContext): mixed` &#124; `null` | Callback that sends a token request; without it, a strategy that has to fetch a token fails with TokenRequestFailed |

#### Returns

`string` &#124; `null` — The authorization header value, or null when no authentication is configured or required

#### Throws

- [`AuthenticationException`](../Exceptions/AuthenticationException.md) — When a strategy requires authentication but no usable header can be produced
- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If authentication configuration is invalid
- `ReflectionException` — If exception creation fails
- `Throwable` — If the strategy fails unexpectedly while building the token request

### renew

```php
public function renew(string $refused): bool
```

Discard the token behind an Authorization header the API refused.

The request manager calls this when the API answers `401` to a request that carries this service's header, at most once for each request it sends. On true it calls getAuthorizationHeader() and sends the request again with the header that returns, without waiting and whatever the retry limit is. On false the `401` is the request's answer.

Several requests can be refused with the same token. Discard the token only while it's still the one in the refused header: when another request has replaced it already, keep the new token and return true.

Repeat the SensitiveParameter attribute on your own implementation, because PHP doesn't inherit it, so that stack traces don't show the token.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/RenewingAuthenticationServiceInterface.php#L45)

#### Parameters

| Name       | Type     | Description                                                                         |
| ---------- | -------- | ----------------------------------------------------------------------------------- |
| `$refused` | `string` | The Authorization header the API refused, as it was sent (for example 'Bearer abc') |

#### Returns

`bool` — True when the request should be sent again with the header the service gives next, false when the service can't renew its credentials

### sendAuthenticationRequest

```php
public function sendAuthenticationRequest(
    RequestContext $context,
    callable $requestSender,
): Psr\Http\Message\ResponseInterface
```

Send an authentication request using a pre-built RequestContext.

Handles the complete lifecycle of authentication requests, including request building, sending, response handling, and telemetry tracking. This method provides a centralized point for all authentication-related HTTP operations.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/AuthenticationServiceInterface.php#L94)

#### Parameters

| Name             | Type                                              | Description                                                          |
| ---------------- | ------------------------------------------------- | -------------------------------------------------------------------- |
| `$context`       | [`RequestContext`](../Network/RequestContext.md)  | The authentication request context                                   |
| `$requestSender` | `callable(RequestContext): HttpResponseInterface` | Callback that takes RequestContext and returns HttpResponseInterface |

#### Returns

`Psr\Http\Message\ResponseInterface` — The authentication response

#### Throws

- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If request building or sending fails
- [`NetworkException`](../Exceptions/NetworkException.md) — If the authentication request fails
- `ReflectionException` — If exception creation fails
- `Throwable` — If an unexpected error occurs
