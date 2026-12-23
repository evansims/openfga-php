# AuthenticationServiceInterface

Service interface for managing authentication in OpenFGA operations. This service abstracts authentication concerns from the Client class, handling the complexities of token management, authentication flows, and authorization header generation. It provides a clean interface for different authentication strategies while encapsulating the details of token refresh and error handling. ## Core Functionality The service manages the complete authentication lifecycle: - Authorization header generation with automatic token refresh - Authentication request handling with proper error management - Support for multiple authentication strategies (OAuth2, pre-shared keys) - Integration with telemetry for authentication monitoring ## Usage Example ```php $authService = new AuthenticationService($authentication, $telemetryService); $sendTokenRequest turns a RequestContext into an HTTP request, sends it and returns the response $sender = static fn (RequestContext $context): ResponseInterface =&gt; $authService -&gt;sendAuthenticationRequest($context, $sendTokenRequest); Get the authorization header, fetching a token through $sender when there is none to reuse $authHeader = $authService-&gt;getAuthorizationHeader($streamFactory, $sender); ```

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
    ?callable $requestSender = NULL,
): string|null

```

Get the authorization header for API requests. Retrieves the current authorization header, automatically handling token refresh if the current token is expired or missing. This method encapsulates the complexity of different authentication flows and provides a simple interface for obtaining valid authorization credentials. The call fails closed: when a strategy is configured and requires authentication, you get a header or an AuthenticationException (TokenExpired, TokenInvalid or TokenRequestFailed), never a silent null. Callers should treat the exception as a failed API call and send nothing.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/AuthenticationServiceInterface.php#L72)

#### Parameters

| Name             | Type                     | Description                                         |
| ---------------- | ------------------------ | --------------------------------------------------- |
| `$streamFactory` | `StreamFactoryInterface` | Stream factory for building authentication requests |
| `$requestSender` | `callable` &#124; `null` |                                                     |

#### Returns

`string` &#124; `null` — The authorization header value, or null when no authentication is configured or required

### sendAuthenticationRequest

```php
public function sendAuthenticationRequest(RequestContext $context, callable $requestSender): HttpResponseInterface

```

Send an authentication request using a pre-built RequestContext. Handles the complete lifecycle of authentication requests, including request building, sending, response handling, and telemetry tracking. This method provides a centralized point for all authentication-related HTTP operations.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/AuthenticationServiceInterface.php#L94)

#### Parameters

| Name             | Type             | Description                        |
| ---------------- | ---------------- | ---------------------------------- |
| `$context`       | `RequestContext` | The authentication request context |
| `$requestSender` | `callable`       |                                    |

#### Returns

`HttpResponseInterface` — The authentication response
