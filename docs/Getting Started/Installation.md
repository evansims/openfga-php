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

## PSR Dependencies

The SDK is built on [PHP Standards Recommendations (PSRs)](https://www.php-fig.org/psr/) for maximum compatibility with your existing application stack. It needs implementations of:

- [PSR-7](https://www.php-fig.org/psr/psr-7): HTTP message interfaces (requests and responses)
- [PSR-17](https://www.php-fig.org/psr/psr-17): HTTP factory interfaces (creating PSR-7 objects)
- [PSR-18](https://www.php-fig.org/psr/psr-18): HTTP client interface (sending HTTP requests)

If your application already uses a framework like Laravel, Symfony, or Slim, you likely have these implementations installed. If not, Composer refuses to install the SDK until you add them. The SDK finds the installed implementations on its own; to choose them yourself, pass them to the `Client` as `httpClient`, `httpRequestFactory`, `httpResponseFactory`, and `httpStreamFactory`.

### Installing PSR Implementations

[Guzzle](https://github.com/guzzle/guzzle) is a popular choice, and provides all three PSR implementations you'll need:

```bash
composer require guzzlehttp/guzzle
```

### Alternative PSR Implementations

You can choose different implementations based on your needs:

#### Lightweight option: Nyholm

For a more lightweight solution:

```bash
composer require nyholm/psr7 php-http/curl-client
```

#### Symfony Components

If you're using Symfony or prefer Symfony components:

```bash
composer require symfony/http-client nyholm/psr7
```

#### Laravel Projects

Laravel projects typically have Guzzle pre-installed. If not:

```bash
composer require guzzlehttp/guzzle
```

## Configuring the client

Most applications only need `url` and, in production, `authentication`. These are the other options you're likely to set:

| Option | Default | What it does |
| --- | --- | --- |
| `url` | Required | Your OpenFGA server, as an `http` or `https` URL with a host. A URL with user info, a query, a fragment, whitespace, or a control character throws a `ConfigurationException` (`InvalidUrl`), and an empty one an `InvalidArgumentException`. |
| `authentication` | `null` | How to authenticate: a pre-shared key or client credentials. See [Authentication](Authentication.md). |
| `httpClient` | Discovered | The PSR-18 client that sends requests. Set connect and read timeouts on it. |
| `httpRequestFactory`, `httpResponseFactory`, `httpStreamFactory` | Discovered | The PSR-17 factories. |
| `httpMaxRetries` | `3` | How many times one request may be sent again. Values are clamped to 0–15, `null` means 3, and `0` turns retries off. |
| `retryStrategy` | `ExponentialBackoffRetryStrategy` | Decides how long to wait between retries. |
| `httpMaxResponseBytes` | `16_777_216` (16 MiB) | The largest response body the SDK reads. A value below 1 counts as 1. |
| `language` | `Language::English` | The language of the SDK's error messages. |
| `telemetry` | `null` | An OpenTelemetry provider. See [Observability](../Features/Observability.md). |
| `eventDispatcher` | A new `EventDispatcher` | Receives the SDK's events. See [Observability](../Features/Observability.md#event-driven-telemetry). |

The remaining constructor arguments replace the SDK's internal services and repositories, which is mostly useful in tests.

### Response size and timeouts

A runaway response should not exhaust your memory, so the SDK fails a call with a `NetworkException` (`Unexpected`) once the response body, or its `Content-Length`, passes `httpMaxResponseBytes`. Keep the limit well below PHP's `memory_limit`. A few other limits are fixed:

- A streamed list of objects is read line by line instead, so `httpMaxResponseBytes` doesn't apply to it. A line over 1 MiB fails with a `SerializationException`.
- A client credentials token response over 1 MiB fails with an `AuthenticationException` (`TokenInvalid`).
- Error text from the server is cut to 8 KiB before it goes into an exception's `context()`.

The SDK sets no connect or read timeouts of its own. Set those on the PSR-18 client you pass as `httpClient`, for example with Guzzle:

```php
$httpClient = new GuzzleHttp\Client(['connect_timeout' => 5, 'timeout' => 30]);

$client = new OpenFGA\Client(url: $_ENV['FGA_API_URL'], httpClient: $httpClient, httpMaxResponseBytes: 4_194_304);
```

### Retries

A dropped connection or a busy server shouldn't fail a permission check, so the SDK sends a request again, up to `httpMaxRetries` times. A request that is safe to repeat, such as a check or a listing, is sent again after a transport failure or a `408`, `422`, `502`, `503`, or `504` answer, and any request is sent again after a `429`. Before resending a refused request, the SDK waits as long as the server's `Retry-After` header asks, up to 30 seconds. Without that header, your `retryStrategy` decides: by default, a backoff that starts at 100 milliseconds and stays under about 5.5 seconds (5 seconds, plus up to 10% jitter). So a throttled call can take up to `httpMaxRetries` × 30 seconds (90 seconds by default) before it fails.

`createStore()`, `createAuthorizationModel()`, and a transactional `writeTuples()` are sent again only after a `429`, because the server may already have applied a first attempt whose answer was lost. A non-transactional `writeTuples()` retries its chunks itself, as [Concurrency](../Features/Concurrency.md#retry-strategies) explains.

To fail at once instead, set `httpMaxRetries` to `0`. That turns off every retry, after transport failures too. To keep transport retries but bound the waiting, for example in a web request that must answer quickly, set `httpMaxRetryAfterWait` in seconds. When the next wait would take a request past it, the SDK stops and returns the refused response's failure. The limit applies to each HTTP request on its own, a token request included, not to a whole SDK call, and `0` turns response retries off:

```php
$client = new OpenFGA\Client(url: $_ENV['FGA_API_URL'], httpMaxRetryAfterWait: 2.0);
```

## Common Installation Issues

### Missing PSR Implementation

**Error:** `evansims/openfga-php[…] require psr/http-client-implementation ^1 -> could not be found in any version`

**Solution:** Install a PSR-18 compatible HTTP client along with the SDK:

```bash
composer require evansims/openfga-php guzzlehttp/guzzle
```

If the SDK can't find the client you installed, every call fails with a `NetworkException` whose message ends in `HTTP client is not configured`. Pass your client to the `Client` as `httpClient`.

### PHP Version Too Old

**Error:** `evansims/openfga-php … requires php ^8.3 which does not match your installed version`

**Solution:** Upgrade to PHP 8.3 or higher.

### Memory limit exceeded

**Error:** `Allowed memory size exhausted`

**Solution:** Increase Composer's memory limit:

```bash
COMPOSER_MEMORY_LIMIT=-1 composer require evansims/openfga-php
```

## Development Installation

For contributing to the SDK or running tests:

```bash
git clone https://github.com/evansims/openfga-php.git
cd openfga-php
composer install
composer test
```

`composer test` includes the integration tests, which need Docker. The [contributing guidelines](https://github.com/evansims/openfga-php/blob/main/.github/CONTRIBUTING.md) cover the rest.

## Docker Installation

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

## Production Considerations

When installing for production, use Composer's `--no-dev` flag to leave out development dependencies, and optimize the autoloader:

```bash
composer install --no-dev --optimize-autoloader
```

## Next Steps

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
