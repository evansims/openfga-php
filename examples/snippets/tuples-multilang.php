<?php

declare(strict_types=1);

use OpenFGA\{Client, Language};
use OpenFGA\Exceptions\{NetworkError, NetworkException};

use function OpenFGA\{tuple, tuples};

$storeId = getenv('FGA_STORE_ID') ?: throw new RuntimeException('Set FGA_STORE_ID to your store ID.');
$modelId = getenv('FGA_MODEL_ID') ?: throw new RuntimeException('Set FGA_MODEL_ID to your model ID.');

// A client whose messages are in Spanish
$client = new Client(
    url: getenv('FGA_API_URL') ?: 'http://localhost:8080',
    language: Language::Spanish,
);

$grant = tuples(tuple('user:anne', 'viewer', 'document:report'));

$client->writeTuples(store: $storeId, model: $modelId, writes: $grant)->unwrap();

// Writing the same tuple again is refused
$client->writeTuples(store: $storeId, model: $modelId, writes: $grant)
    ->failure(function (Throwable $error): void {
        echo "Error (Spanish): {$error->getMessage()}\n";

        // The error kind is the same in every language
        if ($error instanceof NetworkException && NetworkError::Invalid === $error->kind()) {
            echo "✓ Duplicate write detected\n";
        }
    });

// The same refusal from a client that speaks French
$frenchClient = new Client(
    url: getenv('FGA_API_URL') ?: 'http://localhost:8080',
    language: Language::French,
);

$frenchClient->writeTuples(store: $storeId, model: $modelId, writes: $grant)
    ->failure(function (Throwable $error): void {
        echo "Error (French): {$error->getMessage()}\n";
    });
