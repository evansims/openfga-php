<?php

declare(strict_types=1);

use OpenFGA\Client;

$client = new Client(
    url: getenv('FGA_API_URL') ?: 'http://localhost:8080',
);

$storeId = getenv('FGA_STORE_ID') ?: throw new RuntimeException('Set FGA_STORE_ID to your store ID.');
$modelId = getenv('FGA_MODEL_ID') ?: throw new RuntimeException('Set FGA_MODEL_ID to your model ID.');

// example: quickstart
use OpenFGA\Models\{Assertion, AssertionTupleKey};
use OpenFGA\Models\Collections\Assertions;

use function OpenFGA\{tuple, tuples};

// Owners can edit their documents, viewers can't
$client->writeAssertions(
    store: $storeId,
    model: $modelId,
    assertions: new Assertions(
        new Assertion(
            tupleKey: new AssertionTupleKey('user:alice', 'editor', 'document:strategy'),
            expectation: true,
            contextualTuples: tuples(tuple('user:alice', 'owner', 'document:strategy')),
        ),
        new Assertion(
            tupleKey: new AssertionTupleKey('user:charlie', 'editor', 'document:strategy'),
            expectation: false,
            contextualTuples: tuples(tuple('user:charlie', 'viewer', 'document:strategy')),
        ),
        // No relationship, no access
        new Assertion(
            tupleKey: new AssertionTupleKey('user:bob', 'viewer', 'document:strategy'),
            expectation: false,
        ),
    ),
)->unwrap();

echo "✓ Assertions saved\n";
// end-example: quickstart

// example: run
$report = $client->executeAssertions(
    store: $storeId,
    model: $modelId,
)->unwrap();

foreach ($report['results'] as $result) {
    if ($result['passed']) {
        continue;
    }

    $key = $result['assertion']->getTupleKey();
    $expected = $result['expected'] ? 'allowed' : 'denied';

    echo "✗ {$key->getUser()} {$key->getRelation()} {$key->getObject()}: expected {$expected}";
    echo null === $result['error'] ? "\n" : ", error: {$result['error']}\n";
}

echo "{$report['passed']} of {$report['total']} assertions passed\n";
// end-example: run

// example: inheritance
// Access that comes through a team, or through a stronger relation
$inheritance = new Assertions(
    // Team members can edit what their team can edit
    new Assertion(
        tupleKey: new AssertionTupleKey('user:alice', 'editor', 'document:q4-report'),
        expectation: true,
        contextualTuples: tuples(
            tuple('user:alice', 'member', 'team:finance'),
            tuple('team:finance#member', 'editor', 'document:q4-report'),
        ),
    ),
    // Editors can view
    new Assertion(
        tupleKey: new AssertionTupleKey('user:alice', 'viewer', 'document:q4-report'),
        expectation: true,
        contextualTuples: tuples(tuple('user:alice', 'editor', 'document:q4-report')),
    ),
    // People outside the team get nothing
    new Assertion(
        tupleKey: new AssertionTupleKey('user:external', 'viewer', 'document:q4-report'),
        expectation: false,
        contextualTuples: tuples(tuple('team:finance#member', 'editor', 'document:q4-report')),
    ),
);

$report = $client->executeAssertions(
    store: $storeId,
    model: $modelId,
    assertions: $inheritance,
)->unwrap();

echo "Inheritance: {$report['passed']} of {$report['total']} passed\n";
// end-example: inheritance

// example: edge-cases
$edgeCases = new Assertions(
    // Viewing a document doesn't let you edit it
    new Assertion(
        tupleKey: new AssertionTupleKey('user:charlie', 'editor', 'document:roadmap'),
        expectation: false,
        contextualTuples: tuples(tuple('user:charlie', 'viewer', 'document:roadmap')),
    ),
    // Owning a folder doesn't grant its documents: this model doesn't link them
    new Assertion(
        tupleKey: new AssertionTupleKey('user:dana', 'viewer', 'document:roadmap'),
        expectation: false,
        contextualTuples: tuples(tuple('user:dana', 'owner', 'folder:planning')),
    ),
    // Access to one document doesn't leak to another
    new Assertion(
        tupleKey: new AssertionTupleKey('user:alice', 'viewer', 'document:payroll'),
        expectation: false,
        contextualTuples: tuples(tuple('user:alice', 'owner', 'document:q4-report')),
    ),
);

$report = $client->executeAssertions(
    store: $storeId,
    model: $modelId,
    assertions: $edgeCases,
)->unwrap();

echo "Edge cases: {$report['passed']} of {$report['total']} passed\n";
// end-example: edge-cases
