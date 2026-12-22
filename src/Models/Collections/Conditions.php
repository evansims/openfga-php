<?php

declare(strict_types=1);

namespace OpenFGA\Models\Collections;

use InvalidArgumentException;
use OpenFGA\Exceptions\{ClientError, ClientThrowable};
use OpenFGA\Messages;
use OpenFGA\Models\{Condition, ConditionInterface, ModelInterface};
use OpenFGA\Network\ErrorText;
use OpenFGA\Schemas\{CollectionSchema, CollectionSchemaInterface};
use OpenFGA\Translation\Translator;
use Override;
use ReflectionException;

use function is_int;
use function is_string;

/**
 * Collection implementation for OpenFGA condition objects.
 *
 * This class provides a concrete implementation for managing collections of
 * condition objects that enable context-aware authorization decisions in
 * OpenFGA authorization models. Conditions allow for dynamic access control
 * based on runtime attributes and environmental factors.
 *
 * Each condition in the collection defines an expression, parameters, and
 * metadata that determine how authorization decisions should be evaluated
 * when specific contextual criteria are met.
 *
 * You build and read the collection as a list, and it is sent to the API as a map
 * keyed by each condition's name. A model reads its conditions from that map in
 * the order the server sends them. Since a name keys the map, the collection
 * refuses a condition whose name it already holds.
 *
 * @extends IndexedCollection<\OpenFGA\Models\ConditionInterface>
 */
final class Conditions extends IndexedCollection implements ConditionsInterface
{
    /**
     * @phpstan-var class-string<ConditionInterface>
     *
     * @psalm-var class-string<ModelInterface>
     *
     * @var class-string<ModelInterface>
     */
    protected static string $itemType = Condition::class;

    private static ?CollectionSchemaInterface $schema = null;

    /**
     * The conditions keyed by name, or null when the map has to be built from the collection.
     *
     * @var array<array-key, ConditionInterface>|null
     */
    private ?array $byName = null;

    /**
     * @inheritDoc
     */
    #[Override]
    public static function schema(): CollectionSchemaInterface
    {
        return self::$schema ??= new CollectionSchema(
            className: self::class,
            itemType: /** @var class-string */ self::$itemType,
            requireItems: false,
        );
    }

    /**
     * @inheritDoc
     *
     * A condition whose name the collection already holds is refused, since the API keys a model's conditions by
     * name. The constructor and `withItems()` add each condition here, so they refuse it too.
     *
     * @throws ClientThrowable          If the item is not a condition, or the collection holds a condition of its name
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     */
    #[Override]
    public function add($item): static
    {
        $this->assertNameIsFree($item);

        parent::add($item);
        $this->renew(null, $item);

        return $this;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function clear(): void
    {
        parent::clear();
        $this->byName = null;
    }

    /**
     * @inheritDoc
     *
     * @return array<string, array<string, mixed>>
     */
    #[Override]
    public function jsonSerialize(): array
    {
        $conditions = [];

        foreach ($this->toArray() as $condition) {
            $conditions[$condition->getName()] = $condition->jsonSerialize();
        }

        return $conditions;
    }

    /**
     * @inheritDoc
     *
     * A condition whose name another index holds is refused, since the API keys a model's conditions by name.
     * Replacing a condition with one of the same name at its own index, such as `$conditions[0] = $changed`,
     * is allowed.
     *
     * @throws ClientThrowable          If the value is not a condition, or another index holds a condition of its name
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     */
    #[Override]
    public function offsetSet(mixed $offset, mixed $value): void
    {
        $index = is_int($offset) || is_string($offset) ? $offset : null;
        $this->assertNameIsFree($value, $index);
        $replaced = $this->offsetGet($index);

        parent::offsetSet($offset, $value);

        if ($index !== $offset) {
            $this->byName = null;

            return;
        }

        $this->renew($replaced, $value);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function offsetUnset(mixed $offset): void
    {
        $removed = $this->offsetGet($offset);

        parent::offsetUnset($offset);
        $this->renew($removed, null);
    }

    /**
     * Refuse a condition whose name a condition in the collection already has.
     *
     * A value that is not a condition passes, so that the collection refuses it for its type instead. The condition
     * at the index being replaced, if any, may share the name, since the candidate takes its place.
     *
     * @param mixed           $candidate The value to add, such as a condition named `in_region`
     * @param int|string|null $replacing The index the candidate replaces, such as 0, or null when it is added
     *
     * @throws ClientThrowable          If another condition in the collection has the condition's name
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     */
    private function assertNameIsFree(mixed $candidate, int | string | null $replacing = null): void
    {
        if (! $candidate instanceof ConditionInterface) {
            return;
        }

        $name = $candidate->getName();
        $holder = $this->conditionsByName()[$name] ?? null;

        if (null === $holder || (null !== $replacing && $holder === $this->offsetGet($replacing))) {
            return;
        }

        $message = Translator::trans(Messages::MODEL_DUPLICATE_CONDITION, ['condition' => ErrorText::cut($name)]);

        throw ClientError::Validation->exception(context: ['message' => $message]);
    }

    /**
     * Get the conditions keyed by name, building the map when it is not known.
     *
     * @return array<array-key, ConditionInterface>
     */
    private function conditionsByName(): array
    {
        if (null === $this->byName) {
            $this->byName = [];

            foreach ($this->toArray() as $condition) {
                $this->byName[$condition->getName()] = $condition;
            }
        }

        return $this->byName;
    }

    /**
     * Record that one condition took the place of another in the collection, or was added or removed.
     *
     * @param ConditionInterface|null $removed The condition no longer in the collection, or null when none left it
     * @param ConditionInterface|null $added   The condition now in the collection, or null when none joined it
     */
    private function renew(?ConditionInterface $removed, ?ConditionInterface $added): void
    {
        if (null === $this->byName) {
            return;
        }

        if ($removed instanceof ConditionInterface) {
            unset($this->byName[$removed->getName()]);
        }

        if ($added instanceof ConditionInterface) {
            $this->byName[$added->getName()] = $added;
        }
    }
}
