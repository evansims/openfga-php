<?php

declare(strict_types=1);

// tests/authorization/run-assertions.php
require __DIR__ . '/../../vendor/autoload.php';

use OpenFGA\Client;

use function OpenFGA\{dsl, model, store};

$client = new Client(
    url: getenv('FGA_API_URL') ?: 'http://localhost:8080',
);

$modelFile = getenv('FGA_MODEL_FILE') ?: 'authorization-models/main.fga';
$assertionsFile = getenv('FGA_ASSERTIONS_FILE') ?: 'authorization-models/document-system.assertions.php';

// A new store for each run, so no stored tuple can change the results
$storeId = store(
    name: 'authorization-tests',
    client: $client,
);

try {
    $modelId = model(
        model: dsl(
            dsl: file_get_contents($modelFile),
            client: $client,
        ),
        client: $client,
        store: $storeId,
    );

    $report = $client->executeAssertions(
        store: $storeId,
        model: $modelId,
        assertions: require $assertionsFile,
    )->unwrap();
} finally {
    $client->deleteStore(store: $storeId);
}

foreach ($report['results'] as $result) {
    if ($result['passed']) {
        continue;
    }

    $key = $result['assertion']->getTupleKey();
    $expected = $result['expected'] ? 'allowed' : 'denied';

    echo "✗ {$key->getUser()} {$key->getRelation()} {$key->getObject()}: expected {$expected}";
    echo null === $result['error'] ? "\n" : ", error: {$result['error']}\n";
}

echo "{$report['passed']} of {$report['total']} assertions passed\n";

exit(0 === $report['failed'] ? 0 : 1);
