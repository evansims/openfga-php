# AuthenticationServiceInterface

Service interface for managing authentication in OpenFGA operations.

This service abstracts authentication concerns from the Client class, handling the complexities of token management, authentication flows, and authorization header generation. It provides a clean interface for different authentication strategies while encapsulating the details of token refresh and error handling.

## Core Functionality

The service manages the complete authentication lifecycle:

- Authorization header generation with automatic token refresh
- Authentication request handling with proper error management
- Support for multiple authentication strategies (OAuth2, pre-shared keys)
- Integration with telemetry for authentication monitoring

## Usage Example

```php
$authService = new AuthenticationService($authentication, $telemetryService);

// $sendTokenRequest turns a RequestContext into an HTTP request, sends it and returns the response
$sender = static fn (RequestContext $context): ResponseInterface => $authService
    ->sendAuthenticationRequest($context, $sendTokenRequest);

// Get the authorization header, fetching a token through $sender when there is none to reuse
$authHeader = $authService->getAuthorizationHeader($streamFactory, $sender);
```

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [`getAuthorizationHeader()`](#getauthorizationheader)
  - [`sendAuthenticationRequest()`](#sendauthenticationrequest)

</details>

## Namespace

`OpenFGA\Services`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Services/AuthenticationServiceInterface.php)

## Related Classes

- [AuthenticationService](../Services/AuthenticationService.md) (implementation)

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
