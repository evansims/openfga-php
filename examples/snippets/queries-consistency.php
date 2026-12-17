<?php

declare(strict_types=1);

use OpenFGA\Client;

$client = new Client(
    url: getenv('FGA_API_URL') ?: 'http://localhost:8080',
);

$storeId = getenv('FGA_STORE_ID') ?: throw new RuntimeException('Set FGA_STORE_ID to your store ID.');
$modelId = getenv('FGA_MODEL_ID') ?: throw new RuntimeException('Set FGA_MODEL_ID to your model ID.');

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
