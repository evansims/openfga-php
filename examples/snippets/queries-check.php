<?php

declare(strict_types=1);

use OpenFGA\Client;

$client = new Client(
    url: getenv('FGA_API_URL') ?: 'http://localhost:8080',
);

$storeId = getenv('FGA_STORE_ID') ?: throw new RuntimeException('Set FGA_STORE_ID to your store ID.');
$modelId = getenv('FGA_MODEL_ID') ?: throw new RuntimeException('Set FGA_MODEL_ID to your model ID.');

// example: helper
use function OpenFGA\{allowed, tuple};

// Using the allowed() helper for simple checks
$canView = allowed(
    client: $client,
    store: $storeId,
    model: $modelId,
    user: 'user:anne',
    relation: 'viewer',
    object: 'document:budget',
);

if ($canView) {
    echo "Anne can view the budget document\n";
} else {
    echo "Anne can't view the budget document, or the check failed\n";
}
// end-example: helper

// example: client
// The check() method tells a denial apart from a failed check
$result = $client->check(
    store: $storeId,
    model: $modelId,
    tuple: tuple('user:anne', 'viewer', 'document:roadmap'),
);

if ($result->failed()) {
    echo "Couldn't check Anne's access: {$result->err()->getMessage()}\n";
} elseif ($result->unwrap()->getAllowed()) {
    echo "Anne can view the roadmap\n";
} else {
    echo "Anne can't view the roadmap\n";
}
// end-example: client

// example: model
use function OpenFGA\context;

// Inside context(), helpers use its client, store and model
$canEdit = context(
    fn (): bool => allowed(user: 'user:anne', relation: 'editor', object: 'document:budget'),
    client: $client,
    store: $storeId,
    model: $modelId,
);

echo $canEdit
    ? "Pinned model: Anne can edit the budget\n"
    : "Pinned model: Anne can't edit the budget, or the check failed\n";

// model: null asks the server to use the store's latest model
$latest = $client->check(
    store: $storeId,
    model: null,
    tuple: tuple('user:anne', 'viewer', 'document:budget'),
)->unwrap();

echo $latest->getAllowed()
    ? "Latest model: Anne can view the budget\n"
    : "Latest model: Anne can't view the budget\n";
// end-example: model
