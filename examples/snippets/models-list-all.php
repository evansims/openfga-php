<?php

declare(strict_types=1);

use OpenFGA\Client;

$client = new Client(
    url: $_ENV['FGA_API_URL'] ?? 'http://localhost:8080',
);

$storeId = $_ENV['FGA_STORE_ID'];
$modelId = $_ENV['FGA_MODEL_ID'];

// example: helper
use function OpenFGA\models;

$authModels = models(client: $client, store: $storeId);

foreach ($authModels as $model) {
    echo "Model ID: {$model->getId()}\n";
    echo "Schema Version: {$model->getSchemaVersion()->value}\n\n";
}
// end-example: helper

// example: client
$pageSize = 10;
$continuationToken = null;

do {
    $result = $client->listAuthorizationModels(
        store: $storeId,
        pageSize: $pageSize,
        continuationToken: $continuationToken,
    );

    if ($result->succeeded()) {
        $response = $result->unwrap();
        $models = $response->getModels();

        foreach ($models as $model) {
            echo "Model ID: {$model->getId()}\n";
            echo "Schema Version: {$model->getSchemaVersion()->value}\n\n";
        }

        $continuationToken = $response->getContinuationToken();
    } else {
        echo "Error listing models: {$result->err()->getMessage()}\n";

        break;
    }
} while (null !== $continuationToken && '' !== $continuationToken);
// end-example: client

// example: specific
$model = $client->getAuthorizationModel(
    store: $storeId,
    model: $modelId,
)->unwrap()->getModel();

echo "Retrieved model: {$model->getId()}\n";
echo "Types in model:\n";

foreach ($model->getTypeDefinitions() as $typeDef) {
    echo "  - {$typeDef->getType()}\n";
}
// end-example: specific
