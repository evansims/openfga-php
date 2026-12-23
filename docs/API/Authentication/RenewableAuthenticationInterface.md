# RenewableAuthenticationInterface

Authentication strategy whose token can be replaced when the API refuses it.

An issuer can revoke a token long before it expires. Implement this interface instead of AuthenticationInterface when your strategy keeps a token and can obtain another, and the SDK recovers from a `401` for you: it discards the token, asks the strategy for a new one, and sends the refused request once more. A strategy that implements only AuthenticationInterface, such as TokenAuthentication with its fixed key, has nothing to renew, so its `401` reaches you at once.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Methods](#methods)
  - [`clearToken()`](#cleartoken)
  - [`getAuthenticationRequest()`](#getauthenticationrequest)
  - [`getAuthorizationHeader()`](#getauthorizationheader)
  - [`handleAuthenticationResponse()`](#handleauthenticationresponse)
  - [`requiresAuthentication()`](#requiresauthentication)

</details>

## Namespace

`OpenFGA\Authentication`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Authentication/RenewableAuthenticationInterface.php)

## Implements

- [`AuthenticationInterface`](AuthenticationInterface.md)

## Methods

### clearToken

```php
public function clearToken(): void
```

Discard the token the strategy holds, so that the next API request gets a new one.

The SDK calls this after the API answered a request with `401`, and only while getAuthorizationHeader() still returns the header that was refused. It then calls getAuthorizationHeader() again. From here on that method must not offer the discarded token: return a header with a new token, or null to have the SDK send the request getAuthenticationRequest() returns and pass the answer to handleAuthenticationResponse().

Only forget the token here, and leave fetching the new one to those methods. Clearing a strategy that holds no token does nothing.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Authentication/RenewableAuthenticationInterface.php#L37)

#### Returns

`void`

### getAuthenticationRequest

```php
public function getAuthenticationRequest(StreamFactoryInterface $streamFactory): RequestContext|null
```

Get an authentication request context if this strategy requires token acquisition.

Returns a RequestContext for making an authentication request (such as OAuth token request) if the strategy needs to obtain tokens dynamically. Returns null for strategies that don't require authentication requests (like pre-shared tokens). Pass `resendable: true` to the RequestContext when the token request is safe to repeat; without it, a token request that hits a transport error is sent once and never reaches the retry strategy.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Authentication/AuthenticationInterface.php#L34)

#### Parameters

| Name             | Type                                      | Description                               |
| ---------------- | ----------------------------------------- | ----------------------------------------- |
| `$streamFactory` | `Psr\Http\Message\StreamFactoryInterface` | Factory for creating request body streams |

#### Returns

[`RequestContext`](../Network/RequestContext.md) &#124; `null` — The authentication request context, or null if not needed

### getAuthorizationHeader

```php
public function getAuthorizationHeader(): string|null
```

Get the authorization header value for API requests.

Returns the authorization header value to be included in HTTP requests to the OpenFGA API. The format and content depend on the specific authentication strategy implementation.

For strategies that need to perform authentication requests (like OAuth), this method may trigger an authentication flow using getAuthenticationRequest().

[View source](https://github.com/evansims/openfga-php/blob/main/src/Authentication/AuthenticationInterface.php#L48)

#### Returns

`string` &#124; `null` — The authorization header value, or null if no authentication is needed

### handleAuthenticationResponse

```php
public function handleAuthenticationResponse(ResponseInterface $response): void
```

Handle the authentication response and update internal state.

This method is called by the Client after successfully sending an authentication request to update stored tokens or other authentication state. Implementations that don't require response handling can provide an empty implementation.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Authentication/AuthenticationInterface.php#L59)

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

[View source](https://github.com/evansims/openfga-php/blob/main/src/Authentication/AuthenticationInterface.php#L66)

#### Returns

`bool` — True if this strategy provides authentication, false for no-auth strategies
