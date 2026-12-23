This guide walks you through installing the OpenFGA PHP SDK, choosing an HTTP client for it, and configuring the client for your environment.

## Requirements

Before installing the SDK, make sure your environment has:

- **PHP 8.3** or higher
- **Composer** (PHP dependency manager)
- The **ctype** and **JSON** extensions, which most PHP builds enable by default

## Installing the SDK

The SDK doesn't ship its own HTTP client. It sends requests through the [PSR](https://www.php-fig.org/psr/) client your application already uses, so you install it together with one if your application doesn't have one yet. With [Guzzle](https://github.com/guzzle/guzzle):

```bash
composer require evansims/openfga-php guzzlehttp/guzzle
```

## PSR dependencies

The SDK is built on [PHP Standards Recommendations (PSRs)](https://www.php-fig.org/psr/) for maximum compatibility with your existing application stack. It needs implementations of:

- [PSR-7](https://www.php-fig.org/psr/psr-7), the HTTP message interfaces (requests and responses)
- [PSR-17](https://www.php-fig.org/psr/psr-17), the HTTP factory interfaces (creating PSR-7 objects)
- [PSR-18](https://www.php-fig.org/psr/psr-18), the HTTP client interface (sending HTTP requests)

If your application already uses a framework like Laravel, Symfony, or Slim, you likely have these implementations installed. If not, Composer refuses to install the SDK until you add them. The SDK finds the installed implementations on its own; to choose them yourself, pass them to the `Client` as `httpClient`, `httpRequestFactory`, `httpResponseFactory`, and `httpStreamFactory`.

### Installing PSR implementations

[Guzzle](https://github.com/guzzle/guzzle) is a popular choice, and provides all three PSR implementations you'll need:

```bash
composer require guzzlehttp/guzzle
```

### Alternative PSR implementations

You can choose different implementations based on your needs:

#### Nyholm

For a more lightweight solution:

```bash
composer require nyholm/psr7 php-http/curl-client
```

#### Symfony components

If you're using Symfony or prefer Symfony components:

```bash
composer require symfony/http-client nyholm/psr7
```

#### Laravel projects

Laravel projects typically have Guzzle pre-installed. If not:

```bash
composer require guzzlehttp/guzzle
```

## Configuring the client

Most applications only need `url` and, in production, `authentication`. These are the other options you're likely to set:

| Option | Default | What it does |
| --- | --- | --- |
| `url` | Required | Your OpenFGA server, as an `http` or `https` URL with a host. An empty URL, or one with user info, a query, a fragment, whitespace, or a control character, throws a `ConfigurationException` (`InvalidUrl`). |
| `authentication` | `null` | How to authenticate: a pre-shared key or client credentials. See [Authentication](Authentication.md). |
| `httpClient` | Discovered | The PSR-18 client that sends requests. Set connect and read timeouts on it, and turn redirects off. |
| `httpRequestFactory`, `httpResponseFactory`, `httpStreamFactory` | Discovered | The PSR-17 factories. |
| `httpMaxRetries` | `3` | How many times one request may be sent again. Values are clamped to 0–15, `null` means 3, and `0` turns retries off. See [Retries and limits](../Features/Retries.md#limiting-the-number-of-retries). |
| `httpMaxRetryAfterWait` | `90.0` | The most seconds one API request, with its token requests, may wait in all before resending refused responses, such as `2.0` in a web request. `0` turns those retries off, and `null` removes the limit. See [Failing fast in a web request](../Features/Retries.md#failing-fast-in-a-web-request). |
| `retryStrategy` | `ExponentialBackoffRetryStrategy` | Decides how long to wait between retries when the server doesn't say. |
| `httpMaxResponseBytes` | `16_777_216` (16 MiB) | The largest response body the SDK reads. Operations with small answers, such as a check, read at most 1 MiB. A value below 1 counts as 1. See [Response limits](../Features/Retries.md#response-limits). |
| `language` | `Language::English` | The language of the SDK's error messages. |
| `telemetry` | `null` | An OpenTelemetry provider. See [Observability](../Features/Observability.md). |
| `eventDispatcher` | A new `EventDispatcher` | Receives the SDK's events. See [Observability](../Features/Observability.md#event-driven-telemetry). |

The remaining constructor arguments replace the SDK's internal services and repositories, which is mostly useful in tests.

### Use HTTPS

Use an `https` URL for anything but a local development server. The SDK accepts `http` too, but then your pre-shared key or access token crosses the network unencrypted with every request, and anyone who can read the traffic can use it. The same goes for your client secret when the token issuer's URL is `http`. The `http://localhost:8080` in these guides is for local development only.

### Response size and timeouts

The SDK fails a call whose response is larger than `httpMaxResponseBytes`, or than 1 MiB for an operation with small answers such as a check, and a few other limits are fixed. It sets no connect or read timeouts of its own, so set those on the PSR-18 client you pass as `httpClient`. [Response limits](../Features/Retries.md#response-limits) lists every limit and shows timeouts set on Guzzle. A client you pass shouldn't follow redirects, because they can carry your client secret or tuples to another host; [Redirects](../Features/Retries.md#redirects) shows how to turn them off.

### Retries

A dropped connection or a busy server shouldn't fail a permission check, so the SDK sends a request again, up to `httpMaxRetries` times. A request that's safe to repeat, such as a check or a listing, is sent again after a transport failure or a `408`, `422`, `502`, `503`, or `504` answer, and any request after a `429`. A request refused with `401` is sent once more with a new token when you use client credentials, or a strategy of your own that can renew its token. Each wait follows the server's `Retry-After` header, up to 30 seconds, and your `retryStrategy` sets the wait when there's no header. With the default three retries, a throttled request can wait up to 90 seconds before it fails. In a web request, lower `httpMaxRetryAfterWait` to shorten the waiting. [Retries and limits](../Features/Retries.md) explains what's retried, how long the SDK waits, and how chunked writes retry.

## Common installation issues

### Missing PSR implementation

**Error:** `evansims/openfga-php[…] require psr/http-client-implementation ^1 -> could not be found in any version`

**Solution:** Install a PSR-18 compatible HTTP client along with the SDK:

```bash
composer require evansims/openfga-php guzzlehttp/guzzle
```

If the SDK can't find the client you installed, every call fails with a `ConfigurationException` (`ConfigurationError::HttpClientMissing`) whose message is `HTTP client is not configured`. With client credentials authentication, the token request fails first, with an `AuthenticationException` whose message ends in the same words. Pass your client to the `Client` as `httpClient`.

### PHP version too old

**Error:** `evansims/openfga-php … requires php ^8.3 which does not match your installed version`

**Solution:** Upgrade to PHP 8.3 or higher.

### Memory limit exceeded

**Error:** `Allowed memory size exhausted`

**Solution:** Increase Composer's memory limit:

```bash
COMPOSER_MEMORY_LIMIT=-1 composer require evansims/openfga-php
```

## Development installation

For contributing to the SDK or running tests:

```bash
git clone https://github.com/evansims/openfga-php.git
cd openfga-php
composer install
composer test
```

`composer test` includes the integration tests, which need Docker. The [contributing guidelines](https://github.com/evansims/openfga-php/blob/main/.github/CONTRIBUTING.md) cover the rest.

## Docker installation

If you prefer using Docker, create a `Dockerfile` for your application:

```dockerfile
FROM php:8.3-cli

RUN apt-get update && apt-get install -y \
    git \
    unzip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json composer.lock* ./

RUN composer install --no-dev --no-scripts --no-autoloader

COPY . .

RUN composer dump-autoload --optimize --no-dev

CMD ["php", "your-script.php"]
```

Build and run:

```bash
docker build -t openfga-php-app .
docker run --rm openfga-php-app
```

Inside the container, `localhost` is the container itself, so it can't reach an OpenFGA server you published on `127.0.0.1`. If OpenFGA runs in Docker too, put both containers on one Docker network and set the client's `url` to the server's container name, such as `http://openfga:8080`.

## Production considerations

When installing for production, use Composer's `--no-dev` flag to leave out development dependencies, and optimize the autoloader:

```bash
composer install --no-dev --optimize-autoloader
```

## Next steps

Now that you have the SDK installed:

1. [Follow the introduction](Introduction.md) to create a store, a model, and your first permission check
2. [Set up authentication](Authentication.md) for secure API access
3. [Learn about stores](../Essentials/Stores.md) to organize your authorization data

## Troubleshooting

If you encounter issues during installation:

1. **Clear Composer's cache:**

```bash
composer clear-cache
```

2. **Update Composer itself:**

```bash
composer self-update
```

3. **Check for conflicts:**

```bash
composer diagnose
```

4. **Enable verbose output:**

```bash
composer require evansims/openfga-php -vvv
```
