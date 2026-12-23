# ClientCredentialAuthentication

OAuth 2.0 Client Credentials authentication strategy for OpenFGA client.

This authentication strategy implements the OAuth 2.0 Client Credentials flow for authenticating with the OpenFGA API. It requests a token from the issuer with a form-encoded request, sends it with the Bearer scheme, and reuses it until shortly before it expires.

The token is treated as opaque: the SDK never decodes it, because the OpenFGA API server verifies it. The issuer may be a bare host (https:// is assumed), a base URL (the token path /oauth/token is added), or the full token endpoint URL, which is used exactly as given.

Issuers differ in how a client says which API it wants a token for. Pass an audience, such as 'https://api.us1.fga.dev/', to an issuer that identifies the API that way. Pass a scope, such as 'openfga.read openfga.write', to one that grants named permissions, with a null audience if it takes no audience. Pass both to an issuer that wants both, and neither to one that decides from the client ID alone.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`clearToken()`](#cleartoken)
  - [`getAuthenticationRequest()`](#getauthenticationrequest)
  - [`getAuthorizationHeader()`](#getauthorizationheader)
  - [`getToken()`](#gettoken)
  - [`handleAuthenticationResponse()`](#handleauthenticationresponse)
  - [`requiresAuthentication()`](#requiresauthentication)

</details>

## Namespace

`OpenFGA\Authentication`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Authentication/ClientCredentialAuthentication.php)

## Implements

- [`RenewableAuthenticationInterface`](RenewableAuthenticationInterface.md)
- [`AuthenticationInterface`](AuthenticationInterface.md)

## Methods

### Constructor

```php
public function __construct(
    string $clientId,
    string $clientSecret,
    string|null $audience,
    string $issuer,
    string|null $scope = null,
)
```

Create a new client credentials authentication strategy.

Initializes an OAuth 2.0 Client Credentials flow authentication strategy with the required parameters for token acquisition. The strategy automatically handles token requests and refreshes as needed.

Null for the audience or the scope leaves that field out of the token request. A blank string, such as an unset environment variable gives, is a mistake instead: the first call fails before anything is sent.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Authentication/ClientCredentialAuthentication.php#L120)

#### Parameters

| Name            | Type                   | Description                                                                                                                                        |
| --------------- | ---------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------- |
| `$clientId`     | `string`               | The OAuth client ID obtained from your authorization server                                                                                        |
| `$clientSecret` | `string`               | The OAuth client secret obtained from your authorization server                                                                                    |
| `$audience`     | `string` &#124; `null` | The API the token is for, typically the OpenFGA API address (for example 'https://api.us1.fga.dev/'), or null for an issuer that takes no audience |
| `$issuer`       | `string`               | The issuer host, base URL or token endpoint URL (for example 'auth.example.com')                                                                   |
| `$scope`        | `string` &#124; `null` | The scopes to ask for, separated by spaces (for example 'openfga.read openfga.write'), or null for an issuer that needs none                       |

### clearToken

```php
public function clearToken(): void
```

Discard the token the strategy holds, so that the next API request gets a new one.

The SDK calls this after the API answered a request with `401`, and only while getAuthorizationHeader() still returns the header that was refused. It then calls getAuthorizationHeader() again. From here on that method must not offer the discarded token: return a header with a new token, or null to have the SDK send the request getAuthenticationRequest() returns and pass the answer to handleAuthenticationResponse().

Only forget the token here, and leave fetching the new one to those methods. Clearing a strategy that holds no token does nothing.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Authentication/ClientCredentialAuthentication.php#L248)

#### Returns

`void`

### getAuthenticationRequest

```php
public function getAuthenticationRequest(
    Psr\Http\Message\StreamFactoryInterface $streamFactory,
): ?OpenFGA\Network\RequestContext
```

Get an authentication request context if this strategy requires token acquisition.

Returns a RequestContext for making an authentication request (such as OAuth token request) if the strategy needs to obtain tokens dynamically. Returns null for strategies that don't require authentication requests (like pre-shared tokens). Pass `resendable: true` to the RequestContext when the token request is safe to repeat; without it, a token request that hits a transport error is sent once and never reaches the retry strategy.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Authentication/ClientCredentialAuthentication.php#L263)

#### Parameters

| Name             | Type                                      | Description                               |
| ---------------- | ----------------------------------------- | ----------------------------------------- |
| `$streamFactory` | `Psr\Http\Message\StreamFactoryInterface` | Factory for creating request body streams |

#### Returns

[`RequestContext`](../Network/RequestContext.md) &#124; `null` — The authentication request context, or null if not needed

#### Throws

- [`AuthenticationException`](../Exceptions/AuthenticationException.md) — If a credential is blank or the issuer is not a valid http or https URL
- `InvalidArgumentException` — If message translation parameters are invalid
- `LogicException` — If the held client secret or issuer is not a string
- `ReflectionException` — If exception location capture fails

### getAuthorizationHeader

```php
public function getAuthorizationHeader(): ?string
```

Get the authorization header value for API requests.

Returns the authorization header value to be included in HTTP requests to the OpenFGA API. The format and content depend on the specific authentication strategy implementation.

For strategies that need to perform authentication requests (like OAuth), this method may trigger an authentication flow using getAuthenticationRequest().

[View source](https://github.com/evansims/openfga-php/blob/main/src/Authentication/ClientCredentialAuthentication.php#L300)

#### Returns

`string` &#124; `null` — The authorization header value, or null if no authentication is needed

#### Throws

- `LogicException` — If the held token's value is not a string

### getToken

```php
public function getToken(): AccessTokenInterface|null
```

Get the current access token if available.

Returns the stored access token, which may be null if no authentication has been performed yet or if the token has been explicitly cleared. The returned token may be expired; use the token's isExpired() method to check validity.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Authentication/ClientCredentialAuthentication.php#L321)

#### Returns

[`AccessTokenInterface`](AccessTokenInterface.md) &#124; `null` — The current access token, or null if not authenticated

### handleAuthenticationResponse

```php
public function handleAuthenticationResponse(ResponseInterface $response): void
```

Handle the authentication response and update the stored token.

Processes the OAuth token response and stores the access token it carries, together with the point from which it is no longer reused. The token itself is treated as opaque. Any previous token is discarded first, so a response that cannot be used leaves no token behind.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Authentication/ClientCredentialAuthentication.php#L344)

#### Parameters

| Name        | Type                                 | Description                                       |
| ----------- | ------------------------------------ | ------------------------------------------------- |
| `$response` | `Psr\Http\Message\ResponseInterface` | The authentication response from the OAuth server |

#### Returns

`void`

#### Throws

- [`AuthenticationException`](../Exceptions/AuthenticationException.md) — If the token has already expired when it arrives
- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If the response format is invalid, contains unexpected data types, or is missing required fields
- `InvalidArgumentException` — If message translation parameters are invalid
- `JsonException` — If JSON parsing of the response fails
- `ReflectionException` — If location capture fails during exception creation
- `RuntimeException` — If reading the response body fails

### requiresAuthentication

```php
public function requiresAuthentication(): bool
```

Check if authentication is required for this strategy.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Authentication/ClientCredentialAuthentication.php#L365)

#### Returns

`bool` — True if this strategy provides authentication, false for no-auth strategies
