<?php

declare(strict_types=1);

use OpenFGA\Client;

$client = new Client(
    url: $_ENV['FGA_API_URL'] ?? 'http://localhost:8080',
);

$storeId = $_ENV['FGA_STORE_ID'];
$modelId = $_ENV['FGA_MODEL_ID'];

// example: consistency
use OpenFGA\Models\Enums\Consistency;

use function OpenFGA\{allowed, tuple, write};

write(
    tuples: tuple('user:anne', 'owner', 'document:report'),
    client: $client,
    store: $storeId,
    model: $modelId,
);

// Right after a change, ask for the freshest answer
$ownsReport = allowed(
    client: $client,
    store: $storeId,
    model: $modelId,
    tuple: tuple('user:anne', 'owner', 'document:report'),
    consistency: Consistency::HIGHER_CONSISTENCY,
);

echo $ownsReport
    ? "Anne owns the report\n"
    : "Anne doesn't own the report, or the check failed\n";

// Everyday checks can take a faster, possibly cached answer (the server's default)
$canView = allowed(
    client: $client,
    store: $storeId,
    model: $modelId,
    tuple: tuple('user:anne', 'viewer', 'document:report'),
    consistency: Consistency::MINIMIZE_LATENCY,
);

echo $canView
    ? "Anne can view the report\n"
    : "Anne can't view the report, or the check failed\n";
// end-example: consistency
