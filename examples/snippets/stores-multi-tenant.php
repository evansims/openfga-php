<?php

declare(strict_types=1);

use OpenFGA\Client;

$client = new Client(
    url: getenv('FGA_API_URL') ?: 'http://localhost:8080',
);

// example: usage
use function OpenFGA\store;

final class TenantStoreManager
{
    /**
     * @var array<string, string>
     */
    private array $storeIds = [];

    public function __construct(
        private readonly Client $client,
    ) {
    }

    public function getStoreForTenant(string $tenantId): string
    {
        return $this->storeIds[$tenantId] ??= $this->findOrCreateStore("tenant-{$tenantId}");
    }

    private function findOrCreateStore(string $name): string
    {
        $existing = $this->client->listStores(name: $name)->unwrap()->getStores()->first();

        return $existing?->getId() ?? store(name: $name, client: $this->client);
    }
}

$tenantManager = new TenantStoreManager(client: $client);

$acmeStoreId = $tenantManager->getStoreForTenant(tenantId: 'acme-corp');
echo "Store for ACME Corp: {$acmeStoreId}\n";
// end-example: usage
