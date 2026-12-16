<?php

declare(strict_types=1);

namespace OpenFGA\Services;

use InvalidArgumentException;
use JsonException;
use OpenFGA\Exceptions\{ClientError, ClientThrowable};
use OpenFGA\Messages;
use OpenFGA\Models\Collections\{TupleKeys, TupleKeysInterface};
use OpenFGA\Models\{RelationshipConditionInterface, TupleKeyInterface};
use OpenFGA\Translation\Translator;
use Override;
use ReflectionException;

use function is_array;

/**
 * Default implementation of TupleFilterServiceInterface.
 *
 * Deduplicates writes on the whole tuple key, condition included, and deletes on user, relation and
 * object, the fields a delete sends. A write is cancelled only by a delete with the same whole key,
 * even when that delete is a duplicate that is not sent. A write whose tuple is deleted only with
 * other conditions, or without one, and a second write of one tuple with another condition, or
 * without one, are refused before anything is sent.
 * Each pass uses hash-based lookups, so filtering is O(n).
 */
final class TupleFilterService implements TupleFilterServiceInterface
{
    /**
     * @inheritDoc
     *
     * @throws ClientThrowable          If a write and a delete, or two writes, of one tuple have different conditions
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     */
    #[Override]
    public function filterDuplicates(?TupleKeysInterface $writes, ?TupleKeysInterface $deletes): array
    {
        $uniqueDeletes = [];
        $deletedTuples = [];
        $deleteKeys = [];

        if ($deletes instanceof TupleKeysInterface) {
            foreach ($deletes as $delete) {
                $deleteKeys[$this->getTupleKey($delete)] = true;
                $tuple = $this->getTupleIdentity($delete);

                if (! isset($deletedTuples[$tuple])) {
                    $deletedTuples[$tuple] = true;
                    $uniqueDeletes[] = $delete;
                }
            }
        }

        $uniqueWrites = [];
        $writtenTuples = [];

        if ($writes instanceof TupleKeysInterface) {
            foreach ($writes as $write) {
                $key = $this->getTupleKey($write);
                $tuple = $this->getTupleIdentity($write);

                if (! isset($deleteKeys[$key]) && isset($deletedTuples[$tuple])) {
                    $this->refuse(Messages::TUPLE_WRITE_DELETE_CONFLICT, $write);
                }

                if (isset($writtenTuples[$tuple])) {
                    if ($writtenTuples[$tuple] !== $key) {
                        $this->refuse(Messages::TUPLE_WRITTEN_TWICE, $write);
                    }

                    continue;
                }

                $writtenTuples[$tuple] = $key;

                if (! isset($deleteKeys[$key])) {
                    $uniqueWrites[] = $write;
                }
            }
        }

        return [
            [] !== $uniqueWrites ? new TupleKeys($uniqueWrites) : null,
            [] !== $uniqueDeletes ? new TupleKeys($uniqueDeletes) : null,
        ];
    }

    /**
     * Encode the fields that identify a tuple as one string.
     *
     * @param  array<string, mixed> $keyData The fields to encode, for example ['u' => 'user:anne']
     * @return string               The JSON encoding, or a PHP serialization when JSON encoding fails,
     *                              such as for invalid UTF-8 or NaN in a context
     */
    private function encode(array $keyData): string
    {
        try {
            return json_encode($keyData, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        } catch (JsonException) {
            return serialize($keyData);
        }
    }

    /**
     * Generate the key a delete is deduplicated on: the tuple's user, relation and object.
     *
     * OpenFGA identifies a stored tuple by these three fields and a delete sends no condition, so
     * two deletes of one tuple given with different conditions, or one with and one without, are
     * the same delete.
     *
     * @param  TupleKeyInterface $tuple The tuple to identify, for example user:anne reader document:budget
     * @return string            A key that is equal for two tuples with the same user, relation and object
     */
    private function getTupleIdentity(TupleKeyInterface $tuple): string
    {
        return $this->encode([
            'u' => $tuple->getUser(),
            'r' => $tuple->getRelation(),
            'o' => $tuple->getObject(),
        ]);
    }

    /**
     * Generate the whole key of a tuple: user, relation, object and condition.
     *
     * Writes are deduplicated on this key, and a write is cancelled by a delete with the same key.
     * The condition contributes its name and, when it is not empty, its context with every level
     * of keys sorted, so two contexts that differ only in key order give the same key.
     *
     * @param  TupleKeyInterface $tuple The tuple to generate a key for
     * @return string            A unique key for the tuple
     */
    private function getTupleKey(TupleKeyInterface $tuple): string
    {
        $keyData = [
            'u' => $tuple->getUser(),
            'r' => $tuple->getRelation(),
            'o' => $tuple->getObject(),
        ];

        $condition = $tuple->getCondition();

        if ($condition instanceof RelationshipConditionInterface) {
            $keyData['cond_name'] = $condition->getName();
            $context = $condition->getContext();

            if (null !== $context && [] !== $context) {
                $keyData['cond_ctx'] = $this->normalizeContext($context);
            }
        }

        return $this->encode($keyData);
    }

    /**
     * Normalize context data by fully serializing and recursively sorting.
     *
     * This method ensures that contexts containing JsonSerializable objects
     * or other complex structures are normalized to a consistent representation
     * regardless of internal object ordering or structure.
     *
     * @param  array<mixed, mixed> $context The context array to normalize
     * @return array<mixed, mixed> The normalized and sorted context
     *
     * @psalm-suppress MixedAssignment
     */
    private function normalizeContext(array $context): array
    {
        // First, fully serialize the context to expand any JsonSerializable objects
        // and ensure all nested structures are converted to primitive arrays
        try {
            $serialized = json_encode($context, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            $fullyExpanded = json_decode($serialized, true, 512, JSON_THROW_ON_ERROR);

            // Ensure json_decode returned an array
            if (! is_array($fullyExpanded)) {
                $fullyExpanded = $context;
            }
        } catch (JsonException) {
            // If JSON encoding/decoding fails, fall back to the original context
            $fullyExpanded = $context;
        }

        // Then apply recursive sorting to the fully expanded structure
        return $this->recursiveSort($fullyExpanded);
    }

    /**
     * Recursively sort arrays by keys to ensure consistent ordering.
     *
     * This method ensures that nested arrays at any depth are sorted
     * by their keys, creating a stable representation for hashing
     * regardless of the original key order.
     *
     * @param  array<mixed, mixed> $array The array to sort recursively
     * @return array<mixed, mixed> The sorted array
     *
     * @psalm-suppress MixedAssignment
     */
    private function recursiveSort(array $array): array
    {
        foreach ($array as $key => $value) {
            if (is_array($value)) {
                $array[$key] = $this->recursiveSort($value);
            }
        }

        ksort($array);

        return $array;
    }

    /**
     * Refuse the request before anything is sent, naming the tuple that makes it ambiguous.
     *
     * @param Messages          $message The reason, such as Messages::TUPLE_WRITTEN_TWICE
     * @param TupleKeyInterface $tuple   The tuple, such as user:anne viewer document:1
     *
     * @throws ClientThrowable          Always, a validation error with the translated message
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     */
    private function refuse(Messages $message, TupleKeyInterface $tuple): never
    {
        $text = Translator::trans($message, [
            'user' => $tuple->getUser(),
            'relation' => $tuple->getRelation(),
            'object' => $tuple->getObject(),
        ]);

        throw ClientError::Validation->exception(context: ['message' => $text]);
    }
}
