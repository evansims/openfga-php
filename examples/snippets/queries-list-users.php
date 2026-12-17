<?php

declare(strict_types=1);

use OpenFGA\Client;

$client = new Client(
    url: getenv('FGA_API_URL') ?: 'http://localhost:8080',
);

$storeId = getenv('FGA_STORE_ID') ?: throw new RuntimeException('Set FGA_STORE_ID to your store ID.');
$modelId = getenv('FGA_MODEL_ID') ?: throw new RuntimeException('Set FGA_MODEL_ID to your model ID.');

// example: helper
use function OpenFGA\{filter, users};

// Find users with permission using the helper
$viewers = users(
    object: 'document:budget',
    relation: 'viewer',
    filters: filter('user'),
    client: $client,
    store: $storeId,
    model: $modelId,
);

echo "Users who can view document:budget:\n";

foreach ($viewers as $user) {
    echo "- {$user}\n";
}
// end-example: helper

// example: client
use OpenFGA\Models\Collections\UserTypeFilters;
use OpenFGA\Models\UserTypeFilter;

// Find the teams whose members can edit, using the client directly
$result = $client->listUsers(
    store: $storeId,
    model: $modelId,
    object: 'document:budget',
    relation: 'editor',
    userFilters: new UserTypeFilters([
        new UserTypeFilter('team', 'member'),
    ]),
);

if ($result->failed()) {
    echo "Couldn't list the budget's editors: {$result->err()->getMessage()}\n";
} else {
    echo "Teams whose members can edit document:budget:\n";

    foreach ($result->unwrap()->getUsers() as $user) {
        $userset = $user->getUserset();

        if (null !== $userset) {
            echo "- {$userset->getType()}:{$userset->getId()}#{$userset->getRelation()}\n";
        }
    }
}
// end-example: client
