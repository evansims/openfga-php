Your OpenFGA server decides who may read and change your authorization data, so in production every request needs credentials. This guide shows you how to give the SDK a pre-shared key or client credentials, what happens when they fail, and how the SDK keeps them out of your logs.

## Configurations

**Use `https` for the API URL and the issuer**, for anything but a local development server. The SDK accepts `http` for both, but then your pre-shared key, client secret, and access tokens cross the network unencrypted, and anyone who can read the traffic can use them. Examples with `http://localhost` or `127.0.0.1` are for local development, where the traffic never leaves your machine.

### Client credentials (OIDC)

This is the recommended authentication method when using the SDK with [Auth0 FGA](https://auth0.com/fine-grained-authorization), and it also works with a self-hosted OpenFGA server started with `--authn-method=oidc`. With this configuration, the SDK handles OAuth token management automatically.

[Snippet](../../examples/snippets/authentication-client-credentials.php#intro)

**Environment variables:**

```bash
FGA_API_URL=https://api.us1.fga.dev
FGA_CLIENT_ID=your_client_id
FGA_CLIENT_SECRET=your_client_secret
FGA_ISSUER=auth.fga.dev
FGA_AUDIENCE=https://api.us1.fga.dev/
```

Which of `audience` and `scope` you need depends on your issuer. An audience names the API the token is for, and a scope lists the permissions to ask for, separated by spaces. `null` leaves either one out of the token request, so for an issuer that takes a scope instead of an audience, pass `audience: null`:

```php
use OpenFGA\Authentication\ClientCredentialAuthentication;
use OpenFGA\Client;

$client = new Client(
    url: getenv('FGA_API_URL') ?: throw new RuntimeException('Set FGA_API_URL to your server URL.'),
    authentication: new ClientCredentialAuthentication(
        clientId: getenv('FGA_CLIENT_ID') ?: '',
        clientSecret: getenv('FGA_CLIENT_SECRET') ?: '',
        audience: null,
        issuer: 'https://login.example.com/oauth2/token',
        scope: 'openfga.read openfga.write',
    ),
);
```

Pass both when your issuer wants both, and `null` for the audience with no `scope` when it needs neither. Your OpenFGA server still checks the audience inside the token, so an issuer that gets none must add the right one itself. An empty string isn't `null`: the call fails before anything is sent, so `getenv('FGA_AUDIENCE') ?: ''` catches a variable you forgot to set.

A bare host gets `https://` and `/oauth/token`, so this issuer becomes `https://auth.fga.dev/oauth/token`. A URL without a path also gets `/oauth/token`, and a URL with a path, such as `https://login.example.com/oauth2/token`, is used exactly as given.

The SDK fetches a token on the first call, reuses it, and fetches a new one 10 seconds before it expires (halfway through its life, for a token that lives less than 20 seconds). The token lives on the `ClientCredentialAuthentication` object, so create the client and strategy once and reuse them for every call. It's reused for at most 24 hours, even when the issuer gives it a longer life. PHP does not keep objects between web requests: under PHP-FPM, each web request that makes an API call makes one token request. A long-running worker that keeps the `Client` reuses the token until shortly before it expires.

An issuer can also revoke a token early. When the server answers a request with `401`, the SDK discards the token, fetches a new one, and sends the request once more, so a worker recovers without a restart. [Refused tokens](#refused-tokens) has the details.

The SDK sends every token with the `Bearer` scheme. When the issuer names another `token_type`, such as `DPoP`, the call fails with an `AuthenticationException` (`TokenInvalid`). A response without a `token_type` is accepted.

### Pre-shared keys (API tokens)

For a self-hosted OpenFGA server started with `--authn-method=preshared` and one or more keys in `--authn-preshared-keys`:

[Snippet](../../examples/snippets/authentication-pre-shared-key.php#intro)

Pass the key alone: the SDK sends `Authorization: Bearer your_api_token`. A key that already starts with `Bearer ` is not prefixed twice. Any other value, including one written with another scheme such as `Basic …`, is sent as the bearer credential. An `AccessToken` follows the same rule.

Surrounding whitespace, and whitespace between the scheme and the key, is stripped. A blank key, a key that is only the scheme, or a control character inside the key fails every call with an `AuthenticationException` (`TokenInvalid`) before anything is sent. Watch for `new TokenAuthentication(getenv('FGA_API_TOKEN') ?: '')`: when the variable is missing, every call fails.

**Environment variables:**

```bash
FGA_API_URL=https://your-openfga-server.com
FGA_API_TOKEN=your_api_token
```

### An authentication strategy of your own

Your platform may hand your application its token in a file and replace that file before the token expires, as Kubernetes does with a projected service account token. The SDK's own strategies take a fixed key or ask an issuer, so to read the file, write a strategy of your own. Implement `RenewableAuthenticationInterface`, which is `AuthenticationInterface` plus `clearToken()`. That method lets the SDK recover when the server refuses a token with `401`:

```php
use OpenFGA\Authentication\RenewableAuthenticationInterface;
use OpenFGA\Client;
use OpenFGA\Exceptions\AuthenticationError;
use OpenFGA\Network\RequestContext;
use Psr\Http\Message\{ResponseInterface, StreamFactoryInterface};

final class TokenFileAuthentication implements RenewableAuthenticationInterface
{
    private ?SensitiveParameterValue $token = null;

    public function __construct(private readonly string $path)
    {
    }

    public function getAuthorizationHeader(): string
    {
        $this->token ??= new SensitiveParameterValue($this->readToken());

        return 'Bearer ' . $this->token->getValue();
    }

    public function clearToken(): void
    {
        $this->token = null;
    }

    public function requiresAuthentication(): bool
    {
        return true;
    }

    public function getAuthenticationRequest(StreamFactoryInterface $streamFactory): ?RequestContext
    {
        return null;
    }

    public function handleAuthenticationResponse(ResponseInterface $response): void
    {
    }

    private function readToken(): string
    {
        $token = is_readable($this->path) ? trim((string) file_get_contents($this->path)) : '';

        return '' !== $token ? $token : throw AuthenticationError::TokenRequestFailed->exception(
            context: ['reason' => "the token file {$this->path} is missing, unreadable, or empty"],
        );
    }
}

$client = new Client(
    url: getenv('FGA_API_URL') ?: throw new RuntimeException('Set FGA_API_URL to your server URL.'),
    authentication: new TokenFileAuthentication('/var/run/secrets/tokens/openfga'),
);
```

The SDK calls the methods in this order:

1. Before each request, `getAuthorizationHeader()`. The first call reads the file, and later calls reuse the token in memory.
2. After a `401`, `clearToken()`, unless another request has replaced the refused token already. The SDK then calls `getAuthorizationHeader()` again, which reads the file again, and sends the refused request once more.

So `clearToken()` only has to forget the token. If the file still holds the refused token, the second try gets a `401` too, and that one reaches you. If the file is missing or empty, the call returns a `Failure` with an `AuthenticationException` that names the file. Throw that exception instead of returning `null`: when a strategy has neither a header nor a token request, the SDK can only say that the token is invalid. The `SensitiveParameterValue` keeps the token out of dumps.

A strategy that fetches its token over HTTP has another shape: `getAuthorizationHeader()` returns `null` while it holds no token, and `getAuthenticationRequest()` returns a `RequestContext`. The SDK sends that request, hands the answer to `handleAuthenticationResponse()`, and asks for the header again. [`ClientCredentialAuthentication`](https://github.com/evansims/openfga-php/blob/main/src/Authentication/ClientCredentialAuthentication.php) is the model to read.

If your strategy has nothing to renew, such as a fixed key, implement `AuthenticationInterface` alone, and a `401` reaches you at once.

If you replace the SDK's whole authentication service with the client's `authenticationService` option, implement `RenewingAuthenticationServiceInterface` to get the same recovery. Its `renew()` method is given the refused header and says whether to send the request again.

## When authentication fails

A call that cannot be authenticated returns a `Failure` holding an `AuthenticationException` and sends nothing to the OpenFGA API, so no HTTP request or response event fires for it. That covers a blank pre-shared key, an expired token, an empty client ID, secret, audience, scope, or issuer, an issuer that is not an `http` or `https` URL, has whitespace or a control character inside it (surrounding whitespace is trimmed), or carries a username or password, and a token request that fails or is rejected by the issuer:

```php
use OpenFGA\Authentication\TokenAuthentication;
use OpenFGA\Client;
use OpenFGA\Exceptions\AuthenticationException;

$client = new Client(
    url: getenv('FGA_API_URL') ?: throw new RuntimeException('Set FGA_API_URL to your server URL.'),
    authentication: new TokenAuthentication(getenv('FGA_API_TOKEN') ?: ''),
);

$client->listStores()
    ->failure(function (Throwable $error): void {
        if ($error instanceof AuthenticationException) {
            error_log("OpenFGA authentication failed: {$error->kind()->name}");
        }
    });
```

Credentials the SDK can send but the server refuses, such as a wrong pre-shared key or a token issued for another audience, fail differently: the server answers `401`, and the `Failure` holds a `NetworkException` (`Unauthenticated`). With client credentials, or a strategy of your own that can renew its token, that's the answer to the second try, made with a new token.

Helpers such as `write()` and `objects()` throw the exception instead. `allowed()` returns `false`, as it does for any error, so a misconfigured key looks exactly like a denied permission. When you need to tell them apart, call `$client->check()`, which returns the `Failure` instead.

## Keeping credentials out of logs

When something goes wrong you'll log the request, dump the client, or report the exception, so the SDK keeps your key, client secret, and tokens out of all three:

- `$client->getLastRequest()`, the request an exception's `request()` returns, and the requests in the `HttpRequestSentEvent` and `HttpResponseReceivedEvent` events show `[redacted]` in place of the `Authorization`, `Proxy-Authorization`, and `Cookie` headers. The real request goes only to your PSR-18 client.
- `print_r()` or `var_dump()` of a `Client` shows its URL, language, `httpMaxRetries`, `httpMaxRetryAfterWait`, `httpMaxResponseBytes`, and the class names of the authentication, HTTP client, retry strategy, and telemetry provider you gave it. `var_export()`, an `(array)` cast, and Symfony's `dump()` see more of the client, but not the credentials or the HTTP client.
- A dumped `TokenAuthentication` shows `[redacted]` for its key. A dumped `ClientCredentialAuthentication` shows its client ID, audience, issuer, and scope, with `[redacted]` for the secret and the token. The issuer is shown without its query string.
- Exceptions, their messages, and their stack traces don't carry the credentials either. When your HTTP client's error quotes the URL it called, the message shows that URL without its user info, query string, or fragment.

The authentication objects' `getToken()` still returns the real token, for code of your own that needs it.

### Queues, caches, and sessions

A serialized client would write your credentials wherever you store it, so `serialize()` and `unserialize()` of a `Client` always throw a `LogicException`, whatever the client holds. If a queued job needs the client, don't put it in the job's properties. Build it where it's used, inside the job's handler, from your configuration.

You can serialize a `TokenAuthentication` or `ClientCredentialAuthentication` on its own, for example to share a fetched token between processes. The result holds the key or client secret in plain text, so store it as carefully as the secret itself.

## Troubleshooting

### Authentication failed

- Verify your environment variables are set correctly
- Check that your client ID and secret are valid
- Check the issuer: a bare host such as `auth.fga.dev` or an `http`/`https` URL, with no username or password in it. If your provider's token endpoint is not at `/oauth/token`, set the issuer to the full token URL
- Check what your issuer expects: some want an `audience`, some a `scope`, some both. When the error says one of them is empty, set it, or pass `null` if your issuer doesn't take it

### Refused tokens

The SDK fetches and refreshes Client Credentials tokens itself. When the server answers `401`, it discards the token, fetches a new one, and sends the request again, once for each request:

- It happens for reads and writes alike, since the server refused the request before acting on it, and with `httpMaxRetries: 0` too.
- It also happens with [a strategy of your own](#an-authentication-strategy-of-your-own) that implements `RenewableAuthenticationInterface`, and with an `authenticationService` you pass to the client that implements `RenewingAuthenticationServiceInterface`, as the SDK's `AuthenticationService` does.
- A call that sends several requests, such as a non-transactional write in many chunks, can renew the token once for each of them. When several requests are refused with the same token, they use the new token as soon as one of them has fetched it.
- If the issuer refuses the new token request, the call fails with an `AuthenticationException`, as it does for a first token.
- Chunks sent at the same time, through an HTTPlug async client with `maxParallelRequests` above 1, aren't sent again and keep the token. The next call sent on its own renews it.
- A pre-shared key isn't renewed, and neither is a strategy or an `authenticationService` of your own that implements neither interface. Their `401` reaches you at once.

If the server still answers `401` (a `NetworkException` with the `Unauthenticated` kind):

- Verify the token's audience matches the one your OpenFGA server expects. With `audience: null`, the issuer decides which audience the token gets, so check its settings for your client or scope
- Verify the issuer is the one your OpenFGA server trusts

### Local development issues

If authentication isn't working locally:

- Without `authentication`, the SDK sends no credentials, so your local server must run without an `--authn-method`, which is OpenFGA's default
- Check the server logs for authentication requirements

### Environment variable loading

To load environment variables from a `.env` file, use a package like [vlucas/phpdotenv](https://github.com/vlucas/phpdotenv):

```php
if (file_exists(__DIR__ . '/.env')) {
    $dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
    $dotenv->load();
}
```
