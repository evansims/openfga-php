<?php

declare(strict_types=1);

use OpenFGA\Client;

$client = new Client(
    url: getenv('FGA_API_URL') ?: 'http://localhost:8080',
);

$storeId = getenv('FGA_STORE_ID') ?: throw new RuntimeException('Set FGA_STORE_ID to your store ID.');
$modelId = getenv('FGA_MODEL_ID') ?: throw new RuntimeException('Set FGA_MODEL_ID to your model ID.');

// example: error-handling
use OpenFGA\Exceptions\{AuthenticationException, NetworkError, NetworkException};

use function OpenFGA\{objects, tuple};

// Fail closed: deny when the answer is unknown, but never hide a broken credential
final class PermissionService
{
    public function __construct(
        private Client $client,
        private string $storeId,
        private string $modelId,
    ) {
    }

    public function canAccess(string $user, string $relation, string $object): bool
    {
        $result = $this->client->check(
            store: $this->storeId,
            model: $this->modelId,
            tuple: tuple($user, $relation, $object),
        );

        if ($result->succeeded()) {
            return $result->unwrap()->getAllowed() ?? false;
        }

        $error = $result->err();
        $kind = $error instanceof NetworkException ? $error->kind() : null;

        if ($error instanceof AuthenticationException
            || NetworkError::Unauthenticated === $kind
            || NetworkError::Forbidden === $kind) {
            throw $error;
        }

        $reason = match ($kind) {
            NetworkError::Invalid => 'invalid check',
            NetworkError::Request, NetworkError::Server => 'OpenFGA unavailable',
            default => 'check failed',
        };

        error_log("{$reason} for {$user} {$relation} {$object}: {$error->getMessage()}");

        return false;
    }
}
// end-example: error-handling

// example: permission-gates
// Map each HTTP method to a relation, then deny unless it's allowed
function authorizeRequest(PermissionService $permissions, string $userId, string $method, string $documentId): void
{
    $relation = match ($method) {
        'GET' => 'viewer',
        'PUT', 'PATCH' => 'editor',
        'DELETE' => 'owner',
        default => throw new InvalidArgumentException("Unsupported method: {$method}"),
    };

    if (! $permissions->canAccess("user:{$userId}", $relation, "document:{$documentId}")) {
        throw new RuntimeException("user:{$userId} may not {$method} document:{$documentId}");
    }
}

$permissions = new PermissionService($client, $storeId, $modelId);

foreach ([['alice', 'GET', 'sensitive'], ['bob', 'DELETE', 'public']] as [$userId, $method, $documentId]) {
    try {
        authorizeRequest($permissions, $userId, $method, $documentId);

        echo "✓ user:{$userId} may {$method} document:{$documentId}\n";
    } catch (RuntimeException $denied) {
        echo "✗ Denied: {$denied->getMessage()}\n";
    }
}
// end-example: permission-gates

// example: data-filtering
// Ask OpenFGA which documents to load, then query only those
function editableDocumentIds(Client $client, string $storeId, string $modelId, string $userId): array
{
    $documents = objects(
        type: 'document',
        relation: 'editor',
        user: "user:{$userId}",
        client: $client,
        store: $storeId,
        model: $modelId,
    );

    return array_map(
        static fn (string $document): string => substr($document, strlen('document:')),
        $documents,
    );
}

$editable = editableDocumentIds($client, $storeId, $modelId, 'alice');

echo 'Alice can edit: ' . implode(', ', $editable) . "\n";
// end-example: data-filtering

// example: debugging
use OpenFGA\Models\NodeUnionInterface;

// Follow expand() through relations that grant other relations, down to the user
function accessPath(Client $client, string $storeId, string $modelId, string $user, string $userset): ?array
{
    [$object, $relation] = explode('#', $userset, 2);

    $tree = $client->expand(
        store: $storeId,
        model: $modelId,
        tuple: tuple(user: '', relation: $relation, object: $object),
    )->unwrap()->getTree();

    if (null === $tree) {
        return null;
    }

    $root = $tree->getRoot();
    $union = $root->getUnion();
    $nodes = $union instanceof NodeUnionInterface ? $union->getNodes() : [$root];

    foreach ($nodes as $node) {
        $leaf = $node->getLeaf();

        foreach ($leaf?->getUsers() ?? [] as $direct) {
            if ($direct->getUser() === $user) {
                return [$userset, $user];
            }
        }

        $computed = $leaf?->getComputed()?->getUserset();

        if (null !== $computed) {
            $path = accessPath($client, $storeId, $modelId, $user, $computed);

            if (null !== $path) {
                return [$userset, ...$path];
            }
        }
    }

    return null;
}

$path = accessPath($client, $storeId, $modelId, 'user:alice', 'document:sensitive#viewer');

echo null === $path
    ? "No path found for user:alice\n"
    : 'Access path: ' . implode(' → ', $path) . "\n";
// end-example: debugging
