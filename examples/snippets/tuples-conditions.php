<?php

declare(strict_types=1);

use OpenFGA\Client;

$client = new Client(
    url: getenv('FGA_API_URL') ?: 'http://localhost:8080',
);

$storeId = getenv('FGA_STORE_ID') ?: throw new RuntimeException('Set FGA_STORE_ID to your store ID.');

// example: model
use function OpenFGA\{dsl, model};

$model = dsl(
    dsl: <<<'DSL'
        model
          schema 1.1

        type user

        type document
          relations
            define viewer: [user, user with business_hours]

        condition business_hours(current_time: timestamp, timezone: string, start_hour: int, end_hour: int) {
          current_time.getHours(timezone) >= start_hour && current_time.getHours(timezone) < end_hour
        }
        DSL,
    client: $client,
);

$modelId = model(
    model: $model,
    client: $client,
    store: $storeId,
);
// end-example: model

// example: write
use OpenFGA\Models\RelationshipCondition;

use function OpenFGA\{tuple, tuples};

$client->writeTuples(
    store: $storeId,
    model: $modelId,
    writes: tuples(
        tuple(
            'user:contractor',
            'viewer',
            'document:confidential-report',
            new RelationshipCondition(
                name: 'business_hours',
                context: [
                    'timezone' => 'America/New_York',
                    'start_hour' => 9,
                    'end_hour' => 17,
                ],
            ),
        ),
    ),
)->unwrap();

echo "✓ Contractor can view the confidential report during business hours\n";
// end-example: write

// example: check
$afternoon = new DateTimeImmutable('2026-12-15 14:30', new DateTimeZone('America/New_York'));

foreach (['2:30 PM' => $afternoon, '8:00 PM' => $afternoon->setTime(20, 0)] as $label => $time) {
    $allowed = $client->check(
        store: $storeId,
        model: $modelId,
        tuple: tuple('user:contractor', 'viewer', 'document:confidential-report'),
        context: (object) ['current_time' => $time->format(DATE_RFC3339)],
    )->unwrap()->getAllowed();

    echo $allowed
        ? "✓ Access granted at {$label} New York time\n"
        : "✗ Access denied at {$label} New York time\n";
}
// end-example: check
