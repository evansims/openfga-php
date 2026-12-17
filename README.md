<div align="center">
  <p><a href="https://openfga.dev"><img src=".github/openfga.png" width="100" /></a></p>

  <h1>OpenFGA PHP SDK</h1>

  <p>
    <a href="https://github.com/evansims/openfga-php/blob/coverlint/README.md" target="_blank"><img src="https://raw.githubusercontent.com/evansims/openfga-php/coverlint/coverage.svg" alt="Coverage" /></a>
    <a href="https://www.bestpractices.dev/projects/10666"><img src="https://www.bestpractices.dev/projects/10666/badge"></a>
  </p>

  <p>Stop writing authorization logic. Start asking questions.</p>

  <p><code>composer require evansims/openfga-php guzzlehttp/guzzle</code></p>
</div>

<p><br /></p>

**Every app needs permissions.** Most developers end up with authorization logic scattered across controllers, middleware, and business logic. Changes break things. New features require touching dozens of files.

**[OpenFGA](https://openfga.dev/) solves this.** Define your authorization rules once, query them anywhere. This SDK provides a modern PHP interface to [OpenFGA](https://openfga.dev/) and [Auth0 FGA](https://auth0.com/fine-grained-authorization).

<p><br /></p>

## Installation

```bash
composer require evansims/openfga-php guzzlehttp/guzzle
```

The SDK sends requests through a PSR-18 HTTP client such as Guzzle. If your application already has one, require only `evansims/openfga-php`.

<p><br /></p>

## Quickstart

Instead of checks like `$user->isAdmin() || $user->owns($document)` scattered through your controllers, ask OpenFGA:

```php
use OpenFGA\Client;

use function OpenFGA\{allowed, tuple};

$client = new Client(url: getenv('FGA_API_URL') ?: 'http://localhost:8080');
$storeId = getenv('FGA_STORE_ID') ?: throw new RuntimeException('Set FGA_STORE_ID to your store ID.');

$canEdit = allowed(
    client: $client,
    store: $storeId,
    tuple: tuple('user:alice', 'editor', 'document:readme'),
);
```

Set `FGA_STORE_ID` to a store that already holds a model and tuples; the introduction below creates one. Without a model, OpenFGA uses the store's latest one. `allowed()` also returns `false` when the check itself fails, so use `$client->check()` when you need to tell a denial from an error.

[The introduction](https://github.com/evansims/openfga-php/wiki/Introduction) walks you through creating a store, a model, and your first permission check, and [the documentation](https://github.com/evansims/openfga-php/wiki) covers the rest.

<p><br /></p>

## Contributing

Contributions are welcome—have a look at our [contributing guidelines](.github/CONTRIBUTING.md).
