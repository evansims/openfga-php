<?php

declare(strict_types=1);

namespace OpenFGA\Models\Collections;

use InvalidArgumentException;
use OpenFGA\Exceptions\{ClientError, ClientThrowable};
use OpenFGA\Messages;
use OpenFGA\Models\{Condition, ConditionInterface, ModelInterface};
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

        return parent::add($item);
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
        $this->assertNameIsFree($value, is_int($offset) || is_string($offset) ? (string) $offset : null);

        parent::offsetSet($offset, $value);
    }

    /**
     * Refuse a condition whose name a condition in the collection already has, reading the collection in place.
     *
     * A value that is not a condition passes, so that the collection refuses it for its type instead. The condition
     * at the index being replaced, if any, is skipped, since the candidate takes its place.
     *
     * @param mixed       $candidate The value to add, such as a condition named `in_region`
     * @param string|null $replacing The index the candidate replaces, such as '0', or null when it is added
     *
     * @throws ClientThrowable          If another condition in the collection has the condition's name
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     */
    private function assertNameIsFree(mixed $candidate, ?string $replacing = null): void
    {
        if (! $candidate instanceof ConditionInterface) {
            return;
        }

        $name = $candidate->getName();

        foreach ($this->toArray() as $index => $other) {
            if ((string) $index !== $replacing && $other->getName() === $name) {
                $message = Translator::trans(Messages::MODEL_DUPLICATE_CONDITION, ['condition' => $name]);

                throw ClientError::Validation->exception(context: ['message' => $message]);
            }
        }
    }
}
