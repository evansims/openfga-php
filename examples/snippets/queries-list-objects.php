<?php

declare(strict_types=1);

use OpenFGA\Client;

$client = new Client(
    url: getenv('FGA_API_URL') ?: 'http://localhost:8080',
);

$storeId = getenv('FGA_STORE_ID') ?: throw new RuntimeException('Set FGA_STORE_ID to your store ID.');
$modelId = getenv('FGA_MODEL_ID') ?: throw new RuntimeException('Set FGA_MODEL_ID to your model ID.');

// example: helper
use function OpenFGA\objects;

// List the documents Anne can view
$documents = objects(
    type: 'document',
    relation: 'viewer',
    user: 'user:anne',
    client: $client,
    store: $storeId,
    model: $modelId,
);

echo "Documents Anne can view:\n";

foreach ($documents as $document) {
    echo "- {$document}\n";
}
// end-example: helper

// example: client
// List objects using the client directly
$result = $client->streamedListObjects(
    store: $storeId,
    model: $modelId,
    user: 'user:bob',
    relation: 'owner',
    type: 'document',
);

if ($result->failed()) {
    echo "Couldn't list Bob's documents: {$result->err()->getMessage()}\n";
} else {
    $owned = [];

    foreach ($result->unwrap() as $streamedResponse) {
        $owned[] = $streamedResponse->getObject();
    }

    echo "Documents Bob owns:\n";

    foreach ($owned as $document) {
        echo "- {$document}\n";
    }
}
// end-example: client
