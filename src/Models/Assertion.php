<?php

declare(strict_types=1);

namespace OpenFGA\Models;

use InvalidArgumentException;
use OpenFGA\Exceptions\{ClientError, ClientThrowable};
use OpenFGA\Messages;
use OpenFGA\Models\Collections\{TupleKeys, TupleKeysInterface};
use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty};
use OpenFGA\Translation\Translator;
use Override;
use ReflectionException;
use stdClass;

use function is_array;
use function is_string;

/**
 * Tests whether your authorization model behaves correctly for specific scenarios.
 *
 * Assertions are test cases that verify your authorization rules work as expected.
 * Each assertion checks if a specific authorization question (like "can user:anne read document:budget")
 * returns the expected result (true for granted, false for denied).
 *
 * Use assertions to validate your authorization model during development and
 * catch permission logic errors before they reach production. They're especially
 * valuable when making changes to complex authorization rules.
 */
final class Assertion implements AssertionInterface
{
    public const string OPENAPI_MODEL = 'Assertion';

    private static ?SchemaInterface $schema = null;

    /**
     * Create a new assertion to test authorization model correctness.
     *
     * @param AssertionTupleKeyInterface $tupleKey         The tuple key defining what authorization question to test (user, relation, object)
     * @param bool                       $expectation      Whether the authorization check should return true (granted) or false (denied)
     * @param TupleKeysInterface|null    $contextualTuples Optional temporary tuples that exist only for this assertion evaluation
     * @param array<string, mixed>|null  $context          Optional context data for evaluating ABAC conditions,
     *                                                     for example `['region' => 'us']`. It is always sent as
     *                                                     a JSON object; an empty object nested inside a context
     *                                                     value still reads back as `[]`
     */
    public function __construct(
        private readonly AssertionTupleKeyInterface $tupleKey,
        private readonly bool $expectation,
        private readonly ?TupleKeysInterface $contextualTuples = null,
        private readonly ?array $context = null,
    ) {
    }

    /**
     * Create an Assertion from array data.
     *
     * The context may be an array, the `stdClass` that `jsonSerialize()` writes for an empty or list context,
     * or a JSON string that decodes to an array. A string that does not is kept under a `raw` key, and any
     * other value under a `value` key.
     *
     * A contextual tuple is a tuple key object or an array with string `user`, `relation` and `object` keys
     * and an optional `condition`: a condition object, or the array `jsonSerialize()` writes for one, such as
     * `['name' => 'in_region', 'context' => ['allowed' => ['us']]]`. A contextual tuple whose user, relation,
     * object or condition cannot be read, such as a condition without a name, is skipped.
     *
     * @param array{
     *     tuple_key: array{user?: string, relation?: string, object?: string}|AssertionTupleKeyInterface,
     *     expectation: bool,
     *     contextual_tuples?: array<array<string, mixed>|TupleKeyInterface>|null,
     *     context?: mixed
     * } $data
     *
     * @throws ClientThrowable          If the tuple_key is not a valid AssertionTupleKeyInterface
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return self The assertion the data describes
     */
    public static function fromArray(array $data): self
    {
        $contextualTuples = null;

        if (isset($data['contextual_tuples'])) {
            $tupleKeys = new TupleKeys;

            // Handle wrapped format (with tuple_keys key) or direct array
            $tuplesArray = $data['contextual_tuples'];

            if (isset($tuplesArray['tuple_keys']) && is_array($tuplesArray['tuple_keys'])) {
                $tuplesArray = $tuplesArray['tuple_keys'];
            }

            /** @var mixed $tupleArray */
            foreach ($tuplesArray as $tupleArray) {
                // Handle both cases: already-transformed TupleKey objects or raw arrays
                if ($tupleArray instanceof TupleKeyInterface) {
                    $tupleKeys[] = $tupleArray;
                } elseif (is_array($tupleArray) && isset($tupleArray['user'], $tupleArray['relation'], $tupleArray['object'])) {
                    $condition = self::conditionFrom($tupleArray['condition'] ?? null);

                    /** @var mixed $user */
                    $user = $tupleArray['user'];

                    /** @var mixed $relation */
                    $relation = $tupleArray['relation'];

                    /** @var mixed $object */
                    $object = $tupleArray['object'];

                    if (false !== $condition && is_string($user) && is_string($relation) && is_string($object)) {
                        $tupleKeys[] = new TupleKey(
                            user: $user,
                            relation: $relation,
                            object: $object,
                            condition: $condition,
                        );
                    }
                }
            }
            $contextualTuples = $tupleKeys;
        }

        // Handle tuple_key - it might be an array that needs to be converted
        $tupleKey = $data['tuple_key'];

        if (is_array($tupleKey) && isset($tupleKey['user'], $tupleKey['relation'], $tupleKey['object'])) {
            $tupleKey = new AssertionTupleKey(
                user: $tupleKey['user'],
                relation: $tupleKey['relation'],
                object: $tupleKey['object'],
            );
        }

        if (! $tupleKey instanceof AssertionTupleKeyInterface) {
            throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::MODEL_INVALID_TUPLE_KEY)]);
        }

        // Handle context - ensure it's an array or null
        /** @var mixed $contextData */
        $contextData = $data['context'] ?? null;
        $context = null;

        if (null !== $contextData) {
            if (is_string($contextData)) {
                // If context is a string, try to decode it as JSON
                /** @var mixed $decodedContext */
                $decodedContext = json_decode($contextData, true);
                $context = is_array($decodedContext) ? self::normalizeArrayKeys($decodedContext) : ['raw' => $contextData];
            } elseif (is_array($contextData)) {
                // Ensure array keys are strings
                $context = self::normalizeArrayKeys($contextData);
            } elseif ($contextData instanceof stdClass) {
                $context = self::normalizeArrayKeys((array) $contextData);
            } else {
                // If context is neither string, array, nor null, convert to array
                $context = ['value' => $contextData];
            }
        }

        return new self(
            tupleKey: $tupleKey,
            expectation: $data['expectation'],
            contextualTuples: $contextualTuples,
            context: $context,
        );
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public static function schema(): SchemaInterface
    {
        return self::$schema ??= new Schema(
            className: self::class,
            properties: [
                new SchemaProperty(name: 'tuple_key', type: 'object', className: AssertionTupleKey::class, required: true),
                new SchemaProperty(name: 'expectation', type: 'boolean', required: true),
                new SchemaProperty(name: 'contextual_tuples', type: 'array', items: ['type' => 'object', 'className' => TupleKey::class], required: false),
                new SchemaProperty(name: 'context', type: 'object', format: 'map', required: false),
            ],
        );
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getContext(): ?array
    {
        return $this->context;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getContextualTuples(): ?TupleKeysInterface
    {
        return $this->contextualTuples;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getExpectation(): bool
    {
        return $this->expectation;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getTupleKey(): AssertionTupleKeyInterface
    {
        return $this->tupleKey;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function jsonSerialize(): array
    {
        $data = [
            'tuple_key' => $this->tupleKey->jsonSerialize(),
            'expectation' => $this->expectation,
        ];

        if ($this->contextualTuples instanceof TupleKeysInterface) {
            $serialized = $this->contextualTuples->jsonSerialize();

            if (isset($serialized['tuple_keys']) && is_array($serialized['tuple_keys'])) {
                $data['contextual_tuples'] = $serialized['tuple_keys'];
            }
        }

        if (null !== $this->context) {
            $data['context'] = JsonObject::from($this->context);
        }

        return $data;
    }

    /**
     * Safely assign a mixed value to an array to satisfy Psalm.
     *
     * @param array<string, mixed> $array The target array
     * @param string               $key   The array key
     * @param mixed                $value The value to assign
     *
     * @psalm-suppress MixedAssignment
     */
    private static function assignMixed(array &$array, string $key, mixed $value): void
    {
        $array[$key] = $value;
    }

    /**
     * Read a tuple's condition from what `fromArray()` was given.
     *
     * A condition object is kept as it is. An array with a string `name`, the shape `jsonSerialize()` writes, becomes a
     * `RelationshipCondition`, its `context` read from an array or from the `stdClass` written for an empty or list
     * context.
     *
     * @param  mixed                                     $value The tuple's condition, such as `['name' => 'in_region']`
     * @return false|RelationshipConditionInterface|null The condition, null if there is none, or false if the value
     *                                                   cannot be read as a condition
     */
    private static function conditionFrom(mixed $value): RelationshipConditionInterface | false | null
    {
        if (null === $value || $value instanceof RelationshipConditionInterface) {
            return $value;
        }

        if (! is_array($value) || ! is_string($value['name'] ?? null)) {
            return false;
        }

        /** @var mixed $context */
        $context = $value['context'] ?? null;

        if ($context instanceof stdClass) {
            $context = (array) $context;
        }

        if (null !== $context && ! is_array($context)) {
            return false;
        }

        return new RelationshipCondition($value['name'], $context);
    }

    /**
     * Normalize array keys to strings while preserving values.
     *
     * @param  array<array-key, mixed> $input
     * @return array<string, mixed>
     */
    private static function normalizeArrayKeys(array $input): array
    {
        /** @var array<string, mixed> $result */
        $result = [];

        /** @var mixed $value */
        foreach ($input as $key => $value) {
            // Convert array key to string and preserve mixed value from JSON API data
            self::assignMixed($result, (string) $key, $value);
        }

        return $result;
    }
}
