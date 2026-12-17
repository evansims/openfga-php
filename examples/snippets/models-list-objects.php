<?php

declare(strict_types=1);

use OpenFGA\Client;

use function OpenFGA\objects;

$client = new Client(
    url: getenv('FGA_API_URL') ?: 'http://localhost:8080',
);

$storeId = getenv('FGA_STORE_ID') ?: throw new RuntimeException('Set FGA_STORE_ID to your store ID.');
$modelId = getenv('FGA_MODEL_ID') ?: throw new RuntimeException('Set FGA_MODEL_ID to your model ID.');

// example: helper
$documents = objects(
    type: 'document',
    relation: 'viewer',
    user: 'user:anne',
    client: $client,
    store: $storeId,
    model: $modelId,
);

echo "Anne can view the following documents:\n";

foreach ($documents as $document) {
    echo "- {$document}\n";
}
// end-example: helper

// example: client
$result = $client->streamedListObjects(
    store: $storeId,
    model: $modelId,
    type: 'document',
    relation: 'editor',
    user: 'user:bob',
);

if ($result->failed()) {
    echo "Couldn't list Bob's documents: {$result->err()->getMessage()}\n";
} else {
    echo "Bob can edit the following documents:\n";

    foreach ($result->unwrap() as $streamedResponse) {
        echo "- {$streamedResponse->getObject()}\n";
    }
}
// end-example: client
