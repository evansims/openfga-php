<?php

declare(strict_types=1);

use OpenFGA\Client;

use function OpenFGA\{allowed, tuple};

$client = new Client(
    url: getenv('FGA_API_URL') ?: 'http://localhost:8080',
);
$storeId = getenv('FGA_STORE_ID') ?: throw new RuntimeException('Set FGA_STORE_ID to your store ID.');
$modelId = getenv('FGA_MODEL_ID') ?: throw new RuntimeException('Set FGA_MODEL_ID to your model ID.');

// example: allowed
$canEdit = allowed(
    user: 'user:anne',
    relation: 'editor',
    object: 'document:planning-doc',
    client: $client,
    store: $storeId,
    model: $modelId,
);

if ($canEdit) {
    echo "Anne can edit the planning document\n";
} else {
    echo "Anne can't edit the planning document, or the check failed\n";
}
// end-example: allowed

// example: client
$result = $client->check(
    store: $storeId,
    model: $modelId,
    tuple: tuple('user:bob', 'viewer', 'document:strategy-2024'),
);

if ($result->failed()) {
    echo "Couldn't check Bob's access: {$result->err()->getMessage()}\n";
} elseif ($result->unwrap()->getAllowed()) {
    echo "Bob can view the strategy document\n";
} else {
    echo "Bob can't view the strategy document\n";
}
// end-example: client
