<?php

declare(strict_types=1);

namespace OpenFGA\Models\Collections;

use InvalidArgumentException;
use OpenFGA\Exceptions\{ClientError, ClientThrowable};
use OpenFGA\Messages;
use OpenFGA\Models\{ConditionParameter, ConditionParameterInterface, ModelInterface};
use OpenFGA\Translation\Translator;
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
     * A list, or any key PHP stores as an integer (such as `'1'`), is refused: the API needs every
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
            if (! is_string($name)) {
                $message = Translator::trans(Messages::MODEL_CONDITION_PARAMETER_NAME_REQUIRED);

                throw ClientError::Validation->exception(context: ['message' => $message]);
            }
        }

        parent::__construct($items);
    }
}
