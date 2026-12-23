<?php

declare(strict_types=1);

namespace OpenFGA\Models;

use InvalidArgumentException;
use OpenFGA\Exceptions\{ClientError, ClientThrowable, ErrorText};
use OpenFGA\Messages;
use OpenFGA\Models\Collections\{TupleKeys, TupleKeysInterface};
use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty};
use OpenFGA\Translation\Translator;
use Override;
use ReflectionException;

use function is_array;
use function is_object;
use function is_string;
use function preg_match;

/**
 * Represents a single item in a batch check request.
 *
 * Each batch check item contains a tuple key to check, an optional context,
 * optional contextual tuples, and a correlation ID to map the result back
 * to this specific check.
 *
 * @see BatchCheckItemInterface For the complete API specification
 * @see https://openfga.dev/docs/api#/Relationship%20Queries/BatchCheck
 */
final class BatchCheckItem implements BatchCheckItemInterface
{
    public const string OPENAPI_MODEL = 'BatchCheckItem';

    private static ?SchemaInterface $schema = null;

    /**
     * Create a new batch check item.
     *
     * @param TupleKeyInterface   $tupleKey         The tuple key to check
     * @param string              $correlationId    Unique identifier for this check (1 to 36 letters, digits, underscores or hyphens)
     * @param ?TupleKeysInterface $contextualTuples Optional contextual tuples for this check
     * @param ?object             $context          Optional context object for this check
     *
     * @throws ClientThrowable          If the correlation ID is invalid
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     */
    public function __construct(
        private readonly TupleKeyInterface $tupleKey,
        private readonly string $correlationId,
        private readonly ?TupleKeysInterface $contextualTuples = null,
        private readonly ?object $context = null,
    ) {
        // Validate correlation ID format
        if (1 !== preg_match('/^[\w\d-]{1,36}$/D', $this->correlationId)) {
            throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::INVALID_CORRELATION_ID, ['correlationId' => ErrorText::cut($this->correlationId), 'pattern' => '^[\w\d-]{1,36}$', ], ), ]);
        }
    }

    /**
     * Read an item from an array, such as one `toArray()` or `jsonSerialize()` writes.
     *
     * It reads both shapes an item is written in. `toArray()` is the in-process round trip: it keeps the checked
     * tuple's condition, and `fromArray($item->toArray())` gives back the same item. `jsonSerialize()` is the wire
     * shape the API takes: the checked tuple's condition is not in it, so it is read back without one. A context is
     * read as an object, or as an array such as `json_decode($json, true)` gives, which becomes an object holding the
     * same keys. Only that top level becomes an object: nested values are kept as given, so a nested `{}` that
     * `json_decode($json, true)` read as `[]` stays an empty array and is sent as `[]`.
     *
     * The checked tuple's condition is never sent, so a condition on it that cannot be read, such as one without a
     * name, is ignored and the tuple is read without it; a readable one is kept. A contextual tuple whose user,
     * relation, object or condition cannot be read is skipped.
     *
     * @param array<string, mixed> $data The item, such as `$item->toArray()` or a decoded batch check item
     *
     * @throws ClientThrowable          If the batch check item creation fails
     * @throws InvalidArgumentException If the provided data structure is invalid
     * @throws ReflectionException      If schema reflection fails
     *
     * @return static The batch check item the data describes
     */
    public static function fromArray(array $data): static
    {
        // Create TupleKey manually since it doesn't have fromArray
        if (! isset($data['tuple_key']) || ! is_array($data['tuple_key'])) {
            throw new InvalidArgumentException('Missing or invalid tuple_key data');
        }

        $tupleKeyData = $data['tuple_key'];

        $condition = RelationshipConditionReader::from($tupleKeyData['condition'] ?? null);

        if (! is_string($tupleKeyData['user'] ?? null)
            || ! is_string($tupleKeyData['relation'] ?? null)
            || ! is_string($tupleKeyData['object'] ?? null)) {
            throw new InvalidArgumentException('Invalid tuple key data structure');
        }

        $user = $tupleKeyData['user'] ?? throw new InvalidArgumentException('Missing user in tuple key data');

        $relation = $tupleKeyData['relation'] ?? throw new InvalidArgumentException('Missing relation in tuple key data');

        $object = $tupleKeyData['object'] ?? throw new InvalidArgumentException('Missing object in tuple key data');

        $tupleKey = new TupleKey(
            user: $user,
            relation: $relation,
            object: $object,
            condition: false === $condition ? null : $condition,
        );

        if (! isset($data['correlation_id']) || ! is_string($data['correlation_id'])) {
            throw new InvalidArgumentException('Missing or invalid correlation_id');
        }

        $correlationId = $data['correlation_id'];

        $contextualTuples = null;

        if (isset($data['contextual_tuples']) && is_array($data['contextual_tuples'])) {
            $tuples = new TupleKeys;

            // Handle both serialized format (with 'tuple_keys' wrapper) and direct array format
            $tuplesArray = $data['contextual_tuples'];

            if (isset($tuplesArray['tuple_keys']) && is_array($tuplesArray['tuple_keys'])) {
                $tuplesArray = $tuplesArray['tuple_keys'];
            }

            /** @var mixed $tupleArray */
            foreach ($tuplesArray as $tupleArray) {
                if (! is_array($tupleArray)) {
                    continue;
                }

                $tupleCondition = RelationshipConditionReader::from($tupleArray['condition'] ?? null);

                if (isset($tupleArray['user'], $tupleArray['relation'], $tupleArray['object'])
                    && is_string($tupleArray['user'])
                    && is_string($tupleArray['relation'])
                    && is_string($tupleArray['object'])
                    && false !== $tupleCondition) {
                    $tuples->add(new TupleKey(
                        user: $tupleArray['user'],
                        relation: $tupleArray['relation'],
                        object: $tupleArray['object'],
                        condition: $tupleCondition,
                    ));
                }
            }
            $contextualTuples = $tuples;
        }

        $context = null;

        if (isset($data['context']) && is_object($data['context'])) {
            $context = $data['context'];
        } elseif (isset($data['context']) && is_array($data['context'])) {
            $context = (object) $data['context'];
        }

        return new self(
            tupleKey: $tupleKey,
            correlationId: $correlationId,
            contextualTuples: $contextualTuples,
            context: $context,
        );
    }

    /**
     * @inheritDoc
     *
     * @throws ReflectionException If schema reflection fails
     */
    #[Override]
    public static function schema(): SchemaInterface
    {
        return self::$schema ??= new Schema(
            className: self::class,
            properties: [
                new SchemaProperty(name: 'tuple_key', type: 'object', required: true),
                new SchemaProperty(name: 'correlation_id', type: 'string', required: true),
                new SchemaProperty(name: 'contextual_tuples', type: 'array', required: false),
                new SchemaProperty(name: 'context', type: 'object', required: false),
            ],
        );
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getContext(): ?object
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
    public function getCorrelationId(): string
    {
        return $this->correlationId;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getTupleKey(): TupleKeyInterface
    {
        return $this->tupleKey;
    }

    /**
     * @inheritDoc
     *
     * This is the wire shape the API takes for a batch check item: the checked tuple is sent by its user, relation
     * and object alone, without its condition. To keep the condition when you store an item and read it back in
     * your own code, use `toArray()` and `fromArray()`.
     *
     * @return array<string, mixed>
     */
    #[Override]
    public function jsonSerialize(): array
    {
        return array_filter([
            'tuple_key' => [
                'user' => $this->tupleKey->getUser(),
                'relation' => $this->tupleKey->getRelation(),
                'object' => $this->tupleKey->getObject(),
            ],
            'correlation_id' => $this->correlationId,
            'contextual_tuples' => $this->contextualTuples?->jsonSerialize(),
            'context' => $this->context,
        ], static fn ($value): bool => null !== $value);
    }

    /**
     * Write the item as an array that `fromArray()` reads back as the same item.
     *
     * This is the in-process round trip, such as for caching an item or queueing a check: `tuple_key` holds the
     * checked tuple with its condition, `contextual_tuples` a list of tuple arrays with their conditions, and
     * `context` the context object as it is. It is not what the API takes; `jsonSerialize()` writes that shape.
     *
     * @return array<string, mixed> The item, such as `['tuple_key' => [...], 'correlation_id' => 'check-1']`
     */
    public function toArray(): array
    {
        $data = [
            'tuple_key' => $this->tupleKey->jsonSerialize(),
            'correlation_id' => $this->correlationId,
        ];

        if ($this->contextualTuples instanceof TupleKeysInterface) {
            $data['contextual_tuples'] = array_map(
                static fn (TupleKeyInterface $tuple): array => $tuple->jsonSerialize(),
                $this->contextualTuples->toArray(),
            );
        }

        if (null !== $this->context) {
            $data['context'] = $this->context;
        }

        return $data;
    }
}
