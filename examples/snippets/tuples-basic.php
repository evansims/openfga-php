<?php

declare(strict_types=1);

use OpenFGA\Client;

$client = new Client(
    url: getenv('FGA_API_URL') ?: 'http://localhost:8080',
);

$storeId = getenv('FGA_STORE_ID') ?: throw new RuntimeException('Set FGA_STORE_ID to your store ID.');
$modelId = getenv('FGA_MODEL_ID') ?: throw new RuntimeException('Set FGA_MODEL_ID to your model ID.');

// example: write
use function OpenFGA\{delete, tuple, tuples, write};

// Granting permissions using the write() helper
write(
    tuples: tuple('user:anne', 'viewer', 'document:planning-doc'),
    client: $client,
    store: $storeId,
    model: $modelId,
);

echo "✓ Anne can now view the planning document\n";

// Grant multiple permissions at once
write(
    tuples: tuples(
        tuple('user:bob', 'editor', 'document:planning-doc'),
        tuple('user:charlie', 'viewer', 'document:planning-doc'),
    ),
    client: $client,
    store: $storeId,
    model: $modelId,
);
// end-example: write

// example: delete
// Removing permissions using the delete() helper
delete(
    tuples: tuple('user:anne', 'viewer', 'document:planning-doc'),
    client: $client,
    store: $storeId,
    model: $modelId,
);

echo "✓ Anne's view access has been revoked\n";

// Remove multiple permissions
delete(
    tuples: tuples(
        tuple('user:bob', 'editor', 'document:planning-doc'),
        tuple('user:charlie', 'viewer', 'document:planning-doc'),
    ),
    client: $client,
    store: $storeId,
    model: $modelId,
);
// end-example: delete

// example: ignore
use OpenFGA\Models\Enums\{OnDuplicateWrites, OnMissingDeletes};

// A nightly sync can grant and revoke the same access again without failing
foreach (['first', 'second'] as $run) {
    write(
        tuples: tuple('user:anne', 'viewer', 'document:planning-doc'),
        client: $client,
        store: $storeId,
        model: $modelId,
        onDuplicateWrites: OnDuplicateWrites::IGNORE,
    );

    echo "✓ Anne can view the planning document ({$run} sync)\n";
}

foreach (['first', 'second'] as $run) {
    delete(
        tuples: tuple('user:anne', 'viewer', 'document:planning-doc'),
        client: $client,
        store: $storeId,
        model: $modelId,
        onMissingDeletes: OnMissingDeletes::IGNORE,
    );

    echo "✓ Anne's view access is revoked ({$run} sync)\n";
}
// end-example: ignore
