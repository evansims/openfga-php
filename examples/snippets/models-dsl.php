<?php

declare(strict_types=1);

use OpenFGA\Client;

use function OpenFGA\{dsl, model};

$client = new Client(
    url: getenv('FGA_API_URL') ?: 'http://localhost:8080',
);

$storeId = getenv('FGA_STORE_ID') ?: throw new RuntimeException('Set FGA_STORE_ID to your store ID.');

// example: dsl
$dslContent = <<<'DSL'
    model
      schema 1.1

    type user

    type document
      relations
        define owner: [user]
        define editor: [user] or owner
        define viewer: [user] or editor
        define can_delete: owner
        define can_edit: editor
        define can_view: viewer
    DSL;

$authorizationModel = dsl(dsl: $dslContent, client: $client);

$modelId = model(model: $authorizationModel, client: $client, store: $storeId);

echo "Created authorization model: {$modelId}\n";
// end-example: dsl
