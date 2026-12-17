<?php

declare(strict_types=1);

use OpenFGA\Client;

use function OpenFGA\{dsl, model};

$client = new Client(
    url: getenv('FGA_API_URL') ?: 'http://localhost:8080',
);

$storeId = getenv('FGA_STORE_ID') ?: throw new RuntimeException('Set FGA_STORE_ID to your store ID.');

// example: conditions
$modelWithConditions = <<<'DSL'
    model
      schema 1.1

    type user

    type document
      relations
        define owner: [user]
        define editor: [user with business_hours] or owner
        define viewer: [user with valid_ip] or editor

    condition business_hours(current_time: timestamp, timezone: string, start_hour: int, end_hour: int) {
      current_time.getHours(timezone) >= start_hour && current_time.getHours(timezone) < end_hour
    }

    condition valid_ip(user_ip: ipaddress, office_network: string) {
      user_ip.in_cidr(office_network)
    }
    DSL;

$authorizationModel = dsl(dsl: $modelWithConditions, client: $client);
$modelId = model(model: $authorizationModel, client: $client, store: $storeId);

echo "Created model with conditional type: {$modelId}\n";
// end-example: conditions

// example: round-trip
$stored = $client->getAuthorizationModel(store: $storeId, model: $modelId)->unwrap()->getModel();

$written = $stored->dsl();
echo $written . "\n";

$reread = dsl(dsl: $written, client: $client);
echo 'Conditions read back: ' . count($reread->getConditions() ?? []) . "\n";
// end-example: round-trip
