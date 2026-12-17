<?php

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

use Buzz\Client\Curl;
use Nyholm\Psr7\Factory\Psr17Factory;
use OpenFGA\Client;

use function OpenFGA\{allowed, dsl, model, store, tuple, write};

/*
 * OpenFGA Hello World Example
 *
 * The simplest possible introduction to OpenFGA: Can Alice view the budget document?
 * This example demonstrates the core concept in just a few lines.
 */

$url = $_ENV['FGA_API_URL'] ?? getenv('FGA_API_URL') ?: 'http://localhost:8080';

try {
    echo "👋 OpenFGA Hello World\n\n";

    // Initialize client
    $client = new Client(
        url: $url,
        httpClient: new Curl(new Psr17Factory),
        httpResponseFactory: new Psr17Factory,
        httpStreamFactory: new Psr17Factory,
        httpRequestFactory: new Psr17Factory,
    );

    // Create workspace
    echo "Creating workspace...\n";
    $storeId = store(name: 'hello-world', client: $client);

    // Define permission rule: users can view documents
    echo "Defining permission rule...\n";
    $authModel = dsl(client: $client, dsl: '
        model
          schema 1.1
        type user
        type document
          relations
            define viewer: [user]
    ');
    $modelId = model(model: $authModel, client: $client, store: $storeId);

    // Grant permission: Alice can view budget
    echo "Granting permission...\n";
    write(
        tuples: tuple('user:alice', 'viewer', 'document:budget'),
        client: $client,
        store: $storeId,
        model: $modelId,
    );

    // Check permission
    echo "Checking permission...\n";
    $canView = allowed(
        tuple: tuple('user:alice', 'viewer', 'document:budget'),
        client: $client,
        store: $storeId,
        model: $modelId,
    );

    // Show result
    echo "\n🎯 Result:\n";
    echo $canView
        ? '✅ Alice CAN view the budget document!'
        : '❌ Alice CANNOT view the budget document, or the check failed';
    echo "\n\n";

    echo "🧹 Cleaning up...\n";
    $client->deleteStore(store: $storeId);

    echo "✨ That's it! You've just implemented authorization with OpenFGA.\n\n";

    echo "🚀 Next steps:\n";
    echo "   • Try the comprehensive quick-start: examples/quick-start/example.php\n";
    echo "   • Read the documentation: docs/README.md\n";
    echo "   • Learn about authorization models: docs/Essentials/Models.md\n";
} catch (Throwable $e) {
    echo '❌ Error: ' . $e->getMessage() . "\n";
    echo "💡 Make sure OpenFGA is running on {$url}\n";
    echo "   You can start it with: docker run -p 8080:8080 openfga/openfga run\n";

    exit(1);
}
