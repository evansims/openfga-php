<?php

declare(strict_types=1);

namespace OpenFGA\Models\Collections;

use InvalidArgumentException;
use OpenFGA\Exceptions\{ClientError, ClientThrowable};
use OpenFGA\Messages;
use OpenFGA\Models\{ConditionParameter, ConditionParameterInterface, ModelInterface};
use OpenFGA\Translation\Translator;
use Override;
use ReflectionException;

use function is_string;

/**
 * The typed parameters of a condition, keyed by parameter name.
 *
 * A condition's CEL expression refers to its parameters by name, so the API takes them as a map from
 * each name to its type. Key the array you pass by parameter name, the way you write them in the DSL:
 * `condition in_region(region: string)` becomes `['region' => new ConditionParameter(TypeName::STRING)]`.
 *
 * @extends KeyedCollection<\OpenFGA\Models\ConditionParameterInterface>
 *
 * @see https://openfga.dev/docs/modeling/conditions OpenFGA Conditions
 */
final class ConditionParameters extends KeyedCollection implements ConditionParametersInterface
{
    /**
     * @phpstan-var class-string<ConditionParameterInterface>
     *
     * @psalm-var class-string<ModelInterface>
     *
     * @var class-string<ModelInterface>
     */
    protected static string $itemType = ConditionParameter::class;

    /**
     * Create the parameters of a condition from an array keyed by parameter name.
     *
     * A list, an empty name, or any key PHP stores as an integer (such as `'1'`), is refused: the API needs every
     * parameter's name, and a parameter without one would be dropped when the condition is sent.
     *
     * @param array<array-key, ConditionParameterInterface> $items The parameters, keyed by name, for example
     *                                                             `['region' => new ConditionParameter(...)]`
     *
     * @throws ClientThrowable          If a key is not a parameter name, or an item is not a condition parameter
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     */
    public function __construct(array $items)
    {
        foreach (array_keys($items) as $name) {
            self::assertName($name);
        }

        parent::__construct($items);
    }

    /**
     * @inheritDoc
     *
     * An empty name, or one PHP would store as an integer key, such as `'1'`, is refused like a missing name.
     *
     * @throws ClientThrowable          If the name is not a parameter name, or the item is not a condition parameter
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     */
    #[Override]
    public function add(string $key, ModelInterface $item): static
    {
        self::assertName($key);

        return parent::add($key, $item);
    }

    /**
     * @inheritDoc
     *
     * An offset that is not a parameter name, such as `'1'`, `''` or none at all, is refused like a missing name.
     *
     * @throws ClientThrowable          If the offset is not a parameter name, or the value is not a condition parameter
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     */
    #[Override]
    public function offsetSet(mixed $offset, mixed $value): void
    {
        self::assertName($offset);

        parent::offsetSet($offset, $value);
    }

    /**
     * Refuse anything but a non-empty name PHP keeps as a string key, because the API needs every parameter's name.
     *
     * @param mixed $name The key given for a parameter (for example `'region'`)
     *
     * @throws ClientThrowable          If the key is not a string, is empty, or PHP would store it as an integer
     *                                  (such as `'1'`)
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     */
    private static function assertName(mixed $name): void
    {
        if (is_string($name) && '' !== $name && (string) (int) $name !== $name) {
            return;
        }

        $message = Translator::trans(Messages::MODEL_CONDITION_PARAMETER_NAME_REQUIRED);

        throw ClientError::Validation->exception(context: ['message' => $message]);
    }
}
