<?php

declare(strict_types=1);

use OpenFGA\Client;

$client = new Client(
    url: $_ENV['FGA_API_URL'] ?? 'http://localhost:8080',
);

$storeId = $_ENV['FGA_STORE_ID'];
$modelId = $_ENV['FGA_MODEL_ID'];

// example: client
use OpenFGA\Models\{NodeInterface, NodeUnionInterface};

use function OpenFGA\tuple;

function printTree(NodeInterface $node, string $indent = '  '): void
{
    $leaf = $node->getLeaf();

    foreach ($leaf?->getUsers() ?? [] as $user) {
        echo "{$indent}- {$user->getUser()}\n";
    }

    $computed = $leaf?->getComputed();

    if (null !== $computed) {
        echo "{$indent}- everyone with {$computed->getUserset()}\n";
    }

    $union = $node->getUnion();

    if ($union instanceof NodeUnionInterface) {
        foreach ($union->getNodes() as $child) {
            printTree($child, $indent);
        }
    }
}

// expand() sends only the relation and the object, so the user is left empty
$result = $client->expand(
    store: $storeId,
    model: $modelId,
    tuple: tuple(user: '', relation: 'viewer', object: 'document:budget'),
);

if ($result->failed()) {
    echo "Couldn't expand: {$result->err()->getMessage()}\n";
} else {
    $tree = $result->unwrap()->getTree();

    echo "Who can view document:budget:\n";

    if (null !== $tree) {
        printTree($tree->getRoot());
    }
}
// end-example: client
