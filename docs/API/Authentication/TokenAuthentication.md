# TokenAuthentication

Token-based authentication strategy for OpenFGA client. This authentication strategy uses a pre-shared token (such as a Bearer token or API key) for authentication with the OpenFGA API. A string token and the value of a token object follow one rule: the value is trimmed, a leading Bearer scheme (in any case) is removed, and the rest is sent as `Bearer &lt;credential&gt;`. A blank value, a value that holds only the scheme, or a credential containing a control character produces no header, so the call fails before it is sent. This strategy is suitable for scenarios where you have a long-lived token or when implementing custom token refresh logic externally. The strategy accepts either a string token or an AccessTokenInterface instance for maximum flexibility.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Methods](#methods)

- [`getAuthenticationRequest()`](#getauthenticationrequest)
  - [`getAuthorizationHeader()`](#getauthorizationheader)
  - [`getToken()`](#gettoken)
  - [`handleAuthenticationResponse()`](#handleauthenticationresponse)
  - [`requiresAuthentication()`](#requiresauthentication)

</details>

## Namespace

`OpenFGA\Authentication`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Authentication/TokenAuthentication.php)

## Implements

- [`AuthenticationInterface`](AuthenticationInterface.md)

## Methods

### getAuthenticationRequest

```php
public function getAuthenticationRequest(
    Psr\Http\Message\StreamFactoryInterface $streamFactory,
): ?OpenFGA\Network\RequestContext

```

Get an authentication request context if this strategy requires token acquisition. Returns a RequestContext for making an authentication request (such as OAuth token request) if the strategy needs to obtain tokens dynamically. Returns null for strategies that don&#039;t require authentication requests (like pre-shared tokens). Pass `resendable: true` to the RequestContext when the token request is safe to repeat; without it, a token request that hits a transport error is sent once and never reaches the retry strategy.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Authentication/TokenAuthentication.php#L144)

#### Parameters

| Name             | Type                     | Description                               |
| ---------------- | ------------------------ | ----------------------------------------- |
| `$streamFactory` | `StreamFactoryInterface` | Factory for creating request body streams |

#### Returns

[`RequestContext`](../Network/RequestContext.md) &#124; `null` — The authentication request context, or null if not needed

### getAuthorizationHeader

```php
public function getAuthorizationHeader(): ?string

```

Get the authorization header value for API requests. Returns the authorization header value to be included in HTTP requests to the OpenFGA API. The format and content depend on the specific authentication strategy implementation. For strategies that need to perform authentication requests (like OAuth), this method may trigger an authentication flow using getAuthenticationRequest().

[View source](https://github.com/evansims/openfga-php/blob/main/src/Authentication/TokenAuthentication.php#L159)

#### Returns

`string` &#124; `null` — The authorization header value, or null if no authentication is needed

### getToken

```php
public function getToken(): AccessTokenInterface|string

```

Get the current authentication token. Returns the token that was provided during construction. This can be either a string token or an AccessTokenInterface instance depending on what was originally provided to the constructor.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Authentication/TokenAuthentication.php#L185)

#### Returns

[`AccessTokenInterface`](AccessTokenInterface.md) &#124; `string` — The authentication token used by this strategy

### handleAuthenticationResponse

```php
public function handleAuthenticationResponse(Psr\Http\Message\ResponseInterface $response): void

```

Handle the authentication response and update internal state. This method is called by the Client after successfully sending an authentication request to update stored tokens or other authentication state. Implementations that don&#039;t require response handling can provide an empty implementation.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Authentication/TokenAuthentication.php#L194)

#### Parameters

| Name        | Type                                 | Description                 |
| ----------- | ------------------------------------ | --------------------------- |
| `$response` | `Psr\Http\Message\ResponseInterface` | The authentication response |

#### Returns

`void`

### requiresAuthentication

```php
public function requiresAuthentication(): bool

```

Check if authentication is required for this strategy.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Authentication/TokenAuthentication.php#L202)

#### Returns

`bool` — True if this strategy provides authentication, false for no-auth strategies
