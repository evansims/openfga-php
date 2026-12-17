<?php

declare(strict_types=1);

use OpenFGA\Client;

$client = new Client(
    url: getenv('FGA_API_URL') ?: 'http://localhost:8080',
);

$storeId = getenv('FGA_STORE_ID') ?: throw new RuntimeException('Set FGA_STORE_ID to your store ID.');
$modelId = getenv('FGA_MODEL_ID') ?: throw new RuntimeException('Set FGA_MODEL_ID to your model ID.');

// example: class
use OpenFGA\Models\{Assertion, AssertionTupleKey, TupleKeyInterface};
use OpenFGA\Models\Collections\Assertions;

use function OpenFGA\{tuple, tuples};

final class DocumentPermissionAssertions
{
    private const string DOCUMENT = 'document:strategy-2025';

    public static function all(): Assertions
    {
        return new Assertions(...self::owners(), ...self::editors(), ...self::viewers());
    }

    private static function editors(): array
    {
        $editor = tuple('user:erin', 'editor', self::DOCUMENT);

        return [
            self::expect('user:erin', 'viewer', true, $editor),
            self::expect('user:erin', 'owner', false, $editor),
        ];
    }

    private static function expect(string $user, string $relation, bool $allowed, TupleKeyInterface $given): Assertion
    {
        return new Assertion(
            tupleKey: new AssertionTupleKey($user, $relation, self::DOCUMENT),
            expectation: $allowed,
            contextualTuples: tuples($given),
        );
    }

    private static function owners(): array
    {
        $owner = tuple('user:dana', 'owner', self::DOCUMENT);

        return [
            self::expect('user:dana', 'editor', true, $owner),
            self::expect('user:dana', 'viewer', true, $owner),
        ];
    }

    private static function viewers(): array
    {
        $viewer = tuple('user:finn', 'viewer', self::DOCUMENT);

        return [
            self::expect('user:finn', 'viewer', true, $viewer),
            self::expect('user:finn', 'editor', false, $viewer),
        ];
    }
}
// end-example: class

// example: reading-assertions
$client->writeAssertions(
    store: $storeId,
    model: $modelId,
    assertions: DocumentPermissionAssertions::all(),
)->unwrap();

// Read back what's stored for the model
$stored = $client->readAssertions(
    store: $storeId,
    model: $modelId,
)->unwrap()->getAssertions();

echo count($stored) . " assertions stored:\n";

foreach ($stored as $assertion) {
    $key = $assertion->getTupleKey();
    $expected = $assertion->getExpectation() ? 'allowed' : 'denied';

    echo "- {$key->getUser()} {$key->getRelation()} {$key->getObject()}: {$expected}\n";
}
// end-example: reading-assertions
