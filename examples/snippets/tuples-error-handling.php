<?php

declare(strict_types=1);

use OpenFGA\Client;

$client = new Client(
    url: getenv('FGA_API_URL') ?: 'http://localhost:8080',
);

$storeId = getenv('FGA_STORE_ID') ?: throw new RuntimeException('Set FGA_STORE_ID to your store ID.');
$modelId = getenv('FGA_MODEL_ID') ?: throw new RuntimeException('Set FGA_MODEL_ID to your model ID.');

// example: error-handling
use OpenFGA\Exceptions\{NetworkError, NetworkException};

use function OpenFGA\{tuple, tuples};

// Granting the same access twice: the second write is refused
foreach (['first', 'second'] as $attempt) {
    $client->writeTuples(
        store: $storeId,
        model: $modelId,
        writes: tuples(tuple('user:anne', 'editor', 'document:budget-2024')),
    )
        ->success(function () use ($attempt): void {
            echo "✓ Anne can edit budget-2024 ({$attempt} attempt)\n";
        })
        ->failure(function (Throwable $error) use ($attempt): void {
            if (! $error instanceof NetworkException) {
                echo "✗ The write wasn't sent ({$attempt} attempt): {$error->getMessage()}\n";

                return;
            }

            $reason = match ($error->kind()) {
                NetworkError::Invalid => 'the server refused the request',
                NetworkError::Conflict => 'it conflicts with a tuple already stored',
                default => $error->getMessage(),
            };

            echo "✗ Couldn't grant access ({$attempt} attempt): {$reason}\n";
            echo '  ' . ($error->context()['error'] ?? 'No details from the server') . "\n";
        });
}
// end-example: error-handling
