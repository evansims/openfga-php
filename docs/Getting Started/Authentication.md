This guide shows you how to configure the SDK for various authentication methods and use cases.

## Configurations

### Client Credentials (OIDC)

This is the recommended authentication method when using the SDK with [Auth0 FGA](https://auth0.com/fine-grained-authorization). With this configuration, the SDK handles OAuth token management automatically.

[Snippet](../../examples/snippets/authentication-client-credentials.php#intro)

**Environment variables:**

```bash
FGA_API_URL=https://api.us1.fga.dev
FGA_CLIENT_ID=your_client_id
FGA_CLIENT_SECRET=your_client_secret
FGA_ISSUER=your-tenant.us.auth0.com
FGA_AUDIENCE=https://api.us1.fga.dev/
```

A bare host gets `https://` and `/oauth/token`, so this issuer becomes `https://your-tenant.us.auth0.com/oauth/token`; a full token URL is used exactly as given.

The SDK fetches a token on the first call, reuses it, and fetches a new one 10 seconds before it expires (halfway through its life, for a token that lives less than 20 seconds). The token lives on the `ClientCredentialAuthentication` object, so create the client and strategy once and reuse them for every call. PHP does not keep objects between web requests: under PHP-FPM, each web request that makes an API call makes one token request. A long-running worker that keeps the `Client` reuses the token until shortly before it expires.

### Pre-Shared Keys (API Tokens)

For simpler setups or self-hosted OpenFGA instances that support API tokens:

[Snippet](../../examples/snippets/authentication-pre-shared-key.php#intro)

Pass the key alone: the SDK sends `Authorization: Bearer your_api_token`. A key that already starts with `Bearer ` is not prefixed twice. Any other value, including one written with another scheme such as `Basic …`, is sent as the bearer credential. An `AccessToken` follows the same rule.

Surrounding whitespace, and whitespace between the scheme and the key, is stripped. A blank key, a key that is only the scheme, or a control character inside the key fails every call before anything is sent. Watch for `new TokenAuthentication($_ENV['FGA_API_TOKEN'] ?? '')`: when the variable is missing, it used to send a request with an empty header, and now every call fails.

**Environment variables:**

```bash
FGA_API_URL=https://your-openfga-server.com
FGA_API_TOKEN=your_api_token
```

## When authentication fails

A call that cannot be authenticated returns a `Failure` holding an `AuthenticationException` and sends nothing to the OpenFGA API, so no HTTP request or response event fires for it. That covers a blank pre-shared key, an expired token, a missing client ID, secret, audience, or issuer, an issuer that is not an `http` or `https` URL, has whitespace or a control character inside it (surrounding whitespace is trimmed), or carries a username or password, and a token request that fails or is rejected by the issuer:

```php
use OpenFGA\Exceptions\AuthenticationException;

$client->listStores()
    ->failure(function (Throwable $error): void {
        if ($error instanceof AuthenticationException) {
            error_log("OpenFGA authentication failed: {$error->kind()->name}");
        }
    });
```

Helpers such as `write()` and `objects()` throw the `AuthenticationException` instead. `allowed()` returns `false`, as it does for any error.

## Troubleshooting

### Authentication failed

- Verify your environment variables are set correctly
- Check that your client ID and secret are valid
- Check the issuer: a bare host such as `your-tenant.us.auth0.com` or an `http`/`https` URL, with no username or password in it. If your provider's token endpoint is not at `/oauth/token`, set the issuer to the full token URL

### Token expired errors

The SDK automatically refreshes tokens for Client Credentials authentication. If you're seeing expired token errors:

- Check your system clock is accurate
- Verify the audience URL is correct

### Local development issues

If authentication isn't working locally:

- Confirm your OpenFGA server allows unauthenticated requests
- Check the server logs for authentication requirements

### Environment variable loading

To load environment variables from a `.env` file, use a package like [vlucas/phpdotenv](https://github.com/vlucas/phpdotenv):

```php
if (file_exists(__DIR__ . '/.env')) {
    $dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
    $dotenv->load();
}
```
