<?php

declare(strict_types=1);

use OpenFGA\Client;

$client = new Client(
    url: getenv('FGA_API_URL') ?: 'http://localhost:8080',
);

$storeId = getenv('FGA_STORE_ID') ?: throw new RuntimeException('Set FGA_STORE_ID to your store ID.');

// example: auditing
use function OpenFGA\changes;

// Every change to documents in the last 24 hours, oldest first
$recentChanges = changes(
    client: $client,
    store: $storeId,
    type: 'document',
    startTime: new DateTimeImmutable('-24 hours'),
);

echo "Permission changes in the last 24 hours:\n";

foreach ($recentChanges as $change) {
    $tuple = $change->getTupleKey();
    $timestamp = $change->getTimestamp()->format('Y-m-d H:i:s');
    $operation = $change->getOperation()->value;

    echo "[{$timestamp}] {$operation}: {$tuple->getUser()} {$tuple->getRelation()} {$tuple->getObject()}\n";
}

if ([] === $recentChanges) {
    echo "No changes found.\n";
}
// end-example: auditing
