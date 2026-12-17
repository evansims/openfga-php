<?php

declare(strict_types=1);

// authorization-models/document-system.assertions.php
use OpenFGA\Models\{Assertion, AssertionTupleKey};
use OpenFGA\Models\Collections\Assertions;

use function OpenFGA\{tuple, tuples};

$aliceOwnsDocument = tuples(tuple('user:alice', 'owner', 'document:1'));

$engineeringCanViewRoadmap = tuples(
    tuple('user:carol', 'member', 'team:engineering'),
    tuple('team:engineering#member', 'viewer', 'document:roadmap'),
);

return new Assertions(
    // Owners inherit every other relation
    new Assertion(
        tupleKey: new AssertionTupleKey(
            user: 'user:alice',
            relation: 'editor',
            object: 'document:1',
        ),
        expectation: true,
        contextualTuples: $aliceOwnsDocument,
    ),
    new Assertion(
        tupleKey: new AssertionTupleKey(
            user: 'user:alice',
            relation: 'viewer',
            object: 'document:1',
        ),
        expectation: true,
        contextualTuples: $aliceOwnsDocument,
    ),
    new Assertion(
        tupleKey: new AssertionTupleKey(
            user: 'user:bob',
            relation: 'owner',
            object: 'document:1',
        ),
        expectation: false,
        contextualTuples: $aliceOwnsDocument,
    ),

    // Team permissions reach members, and only members
    new Assertion(
        tupleKey: new AssertionTupleKey(
            user: 'user:carol',
            relation: 'viewer',
            object: 'document:roadmap',
        ),
        expectation: true,
        contextualTuples: $engineeringCanViewRoadmap,
    ),
    new Assertion(
        tupleKey: new AssertionTupleKey(
            user: 'user:dave',
            relation: 'viewer',
            object: 'document:roadmap',
        ),
        expectation: false,
        contextualTuples: $engineeringCanViewRoadmap,
    ),
);
