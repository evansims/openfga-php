<?php

declare(strict_types=1);

// tests/Unit/AuthorizationModelTest.php
use OpenFGA\Client;
use PHPUnit\Framework\TestCase;

use function OpenFGA\{dsl, model, store};

final class AuthorizationModelTest extends TestCase
{
    private Client $client;

    private string $modelId;

    private string $storeId;

    protected function setUp(): void
    {
        $this->client = new Client(
            url: getenv('FGA_API_URL') ?: 'http://localhost:8080',
        );

        // A new store and model for each test
        $this->storeId = store(
            name: 'test-' . uniqid(),
            client: $this->client,
        );

        $this->modelId = model(
            model: dsl(
                dsl: file_get_contents(__DIR__ . '/../../authorization-models/main.fga'),
                client: $this->client,
            ),
            client: $this->client,
            store: $this->storeId,
        );
    }

    protected function tearDown(): void
    {
        $this->client->deleteStore(store: $this->storeId);
    }

    public function testDocumentPermissions(): void
    {
        $report = $this->client->executeAssertions(
            store: $this->storeId,
            model: $this->modelId,
            assertions: require __DIR__ . '/../../authorization-models/document-system.assertions.php',
        )->unwrap();

        $failures = [];

        foreach ($report['results'] as $result) {
            if (! $result['passed']) {
                $key = $result['assertion']->getTupleKey();
                $failures[] = "{$key->getUser()} {$key->getRelation()} {$key->getObject()}";
            }
        }

        $this->assertSame([], $failures, 'Failed assertions');
    }
}
