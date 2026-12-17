<?php

declare(strict_types=1);

use OpenFGA\Client;

$client = new Client(
    url: getenv('FGA_API_URL') ?: 'http://localhost:8080',
);

// example: separation
use function OpenFGA\store;

function storeForEnvironment(Client $client, string $environment): string
{
    $name = "document-system-{$environment}";
    $existing = $client->listStores(name: $name)->unwrap()->getStores()->first();

    return $existing?->getId() ?? store(name: $name, client: $client);
}

foreach (['development', 'staging', 'production'] as $environment) {
    $storeId = storeForEnvironment(client: $client, environment: $environment);
    echo "FGA_STORE_ID for {$environment}: {$storeId}\n";
}
// end-example: separation

// example: management
$stores = $client->listStores()->unwrap()->getStores();

echo "Available stores:\n";

foreach ($stores as $store) {
    echo "- {$store->getName()} (ID: {$store->getId()})\n";
    echo "  Created: {$store->getCreatedAt()->format('Y-m-d H:i:s')}\n";
}
// end-example: management

// example: find
$matches = $client->listStores(name: 'document-system-production')->unwrap()->getStores();

foreach ($matches as $store) {
    echo "Found {$store->getName()}: {$store->getId()}\n";
}
// end-example: find

// example: delete
$retired = [];
$continuationToken = null;

do {
    $response = $client->listStores(
        name: 'document-system-preview',
        continuationToken: $continuationToken,
    )->unwrap();

    foreach ($response->getStores() as $store) {
        $retired[] = $store;
    }

    $continuationToken = $response->getContinuationToken();
} while (null !== $continuationToken);

foreach ($retired as $store) {
    $client->deleteStore(store: $store)->unwrap();
    echo "Deleted {$store->getName()} (ID: {$store->getId()})\n";
}
// end-example: delete

// example: pagination
$stores = [];
$continuationToken = null;

do {
    $response = $client->listStores(
        pageSize: 10,
        continuationToken: $continuationToken,
    )->unwrap();

    foreach ($response->getStores() as $store) {
        $stores[] = $store;
    }

    $continuationToken = $response->getContinuationToken();
} while (null !== $continuationToken);

echo 'Total stores: ' . count($stores) . "\n";
// end-example: pagination
