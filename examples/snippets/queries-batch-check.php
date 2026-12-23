<?php

declare(strict_types=1);

use OpenFGA\Client;

$client = new Client(
    url: getenv('FGA_API_URL') ?: 'http://localhost:8080',
);

$storeId = getenv('FGA_STORE_ID') ?: throw new RuntimeException('Set FGA_STORE_ID to your store ID.');
$modelId = getenv('FGA_MODEL_ID') ?: throw new RuntimeException('Set FGA_MODEL_ID to your model ID.');

// example: helper
use OpenFGA\Models\Collections\BatchCheckItems;

use function OpenFGA\{check, checks};

// Check multiple permissions using the checks() helper
$permissions = checks(
    $client,
    $storeId,
    $modelId,
    check(
        correlation: 'alice_budget_viewer',
        user: 'user:alice',
        relation: 'viewer',
        object: 'document:budget',
    ),
    check(
        correlation: 'alice_budget_editor',
        user: 'user:alice',
        relation: 'editor',
        object: 'document:budget',
    ),
    check(
        correlation: 'bob_report_editor',
        user: 'user:bob',
        relation: 'editor',
        object: 'document:report',
    ),
);

// Process results
foreach ($permissions as $key => $allowed) {
    echo "{$key}: allowed = " . ($allowed ? 'true' : 'false') . "\n";
}
// end-example: helper

// example: client
// Batch check using client directly
$result = $client->batchCheck(
    store: $storeId,
    model: $modelId,
    checks: new BatchCheckItems([
        check(
            correlation: 'bob-strategy-viewer',
            user: 'user:bob',
            relation: 'viewer',
            object: 'document:strategy',
        ),
        check(
            correlation: 'bob-strategy-editor',
            user: 'user:bob',
            relation: 'editor',
            object: 'document:strategy',
        ),
        check(
            correlation: 'bob-strategy-owner',
            user: 'user:bob',
            relation: 'owner',
            object: 'document:strategy',
        ),
        check(
            correlation: 'bob-roadmap-viewer',
            user: 'user:bob',
            relation: 'viewer',
            object: 'document:roadmap',
        ),
    ]),
);

if ($result->succeeded()) {
    $response = $result->unwrap();
    $results = $response->getResult();

    foreach ($results as $correlationId => $checkResult) {
        $id = json_encode(substr((string) $correlationId, 0, 1_000), JSON_INVALID_UTF8_SUBSTITUTE);
        $error = $checkResult->getError();

        if (null !== $error) {
            $message = json_encode(substr($error->getMessage() ?? '', 0, 1_000), JSON_INVALID_UTF8_SUBSTITUTE);
            echo "Check {$id} failed: {$message}\n";
        } else {
            $allowed = $checkResult->getAllowed();
            echo "Check {$id}: " . ($allowed ? 'allowed' : 'denied') . "\n";
        }
    }
}
// end-example: client
