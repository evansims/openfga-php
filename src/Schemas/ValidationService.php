<?php

declare(strict_types=1);

namespace OpenFGA\Schemas;

use InvalidArgumentException;
use OpenFGA\Exceptions\SerializationError;
use OpenFGA\Network\ErrorText;
use Override;
use ReflectionException;

use function array_key_exists;
use function in_array;
use function is_array;
use function is_bool;
use function is_float;
use function is_int;
use function is_object;
use function is_string;
use function sprintf;

/**
 * Service for validating data against schemas.
 *
 * This service encapsulates validation logic, separating it from object construction
 * concerns in SchemaValidator. It provides validation for both complete data structures
 * and individual properties, with detailed error reporting.
 */
final class ValidationService implements ValidationServiceInterface
{
    /**
     * @var array<string, SchemaInterface>
     */
    private array $schemas = [];

    /**
     * @inheritDoc
     */
    #[Override]
    public function hasSchema(string $className): bool
    {
        return isset($this->schemas[$className]);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function registerSchema(SchemaInterface $schema): self
    {
        $this->schemas[$schema->getClassName()] = $schema;

        return $this;
    }

    /**
     * @inheritDoc
     *
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return array<string, mixed>
     */
    #[Override]
    public function validate(mixed $data, string $className): array
    {
        if (! is_array($data)) {
            throw SerializationError::InvalidItemType->exception(context: self::mismatch($className, 'array', $data));
        }

        if (! isset($this->schemas[$className])) {
            throw SerializationError::UndefinedItemType->exception(context: ['className' => $className]);
        }

        $schema = $this->schemas[$className];

        /** @var array<string, mixed> $validatedData Schema validation produces mixed types by design */
        $validatedData = [];

        // Validate each property against the schema
        foreach ($schema->getProperties() as $schemaProperty) {
            $name = $schemaProperty->getName();
            $required = $schemaProperty->isRequired();

            // Check if required property exists
            if (! array_key_exists($name, $data)) {
                if ($required) {
                    $context = self::mismatch(sprintf('%s.%s', $className, $name), $schemaProperty->getType(), null);

                    throw SerializationError::InvalidItemType->exception(context: $context);
                }

                // Use default value for optional properties
                /** @var mixed $default */
                $default = $schemaProperty->getDefault();
                // Schema validation produces mixed types by design
                $validatedData = array_merge($validatedData, [$name => $default]);

                continue;
            }

            /** @var mixed $validatedValue */
            $validatedValue = $this->validateProperty(
                $data[$name],
                $schemaProperty,
                sprintf('%s.%s', $className, $name),
            );
            $validatedData = array_merge($validatedData, [$name => $validatedValue]);
        }

        return $validatedData;
    }

    /**
     * @inheritDoc
     *
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     */
    #[Override]
    public function validateProperty(mixed $value, SchemaPropertyInterface $property, string $path): mixed
    {
        $type = $property->getType();
        $format = $property->getFormat();
        $enum = $property->getEnum();

        // Type validation
        if (! $this->validateType($value, $type, $format, $enum)) {
            throw SerializationError::InvalidItemType->exception(context: self::mismatch($path, $type, $value));
        }

        // Handle nested objects
        if ('object' === $type && null !== $property->getClassName()) {
            if (! is_array($value)) {
                $context = self::mismatch($path, 'array (for object)', $value);

                throw SerializationError::InvalidItemType->exception(context: $context);
            }

            return $this->validate($value, $property->getClassName());
        }

        // Handle arrays
        if ('array' === $type && null !== $property->getItems()) {
            if (! is_array($value)) {
                throw SerializationError::InvalidItemType->exception(context: self::mismatch($path, 'array', $value));
            }

            /** @var array<int, mixed> $validatedArray Array validation produces mixed types by design */
            $validatedArray = [];
            $items = $property->getItems();
            $itemType = $items['type'];
            $itemClassName = $items['className'] ?? null;

            /** @var array<array-key, mixed> $value */
            /** @var mixed $item */
            foreach ($value as $index => $item) {
                $itemPath = sprintf('%s[%s]', $path, $index);

                if ('object' === $itemType && null !== $itemClassName) {
                    if (! is_array($item)) {
                        $context = self::mismatch($itemPath, 'array (for object)', $item);

                        throw SerializationError::InvalidItemType->exception(context: $context);
                    }
                    $validatedItem = $this->validate($item, $itemClassName);
                    $validatedArray[] = $validatedItem;
                } else {
                    if (! $this->validateType($item, $itemType)) {
                        $context = self::mismatch($itemPath, $itemType, $item);

                        throw SerializationError::InvalidItemType->exception(context: $context);
                    }

                    // Array validation produces mixed types by design
                    /** @var list<mixed> $validatedArray */
                    $validatedArray = [...$validatedArray, $item];
                }
            }

            return $validatedArray;
        }

        return $value;
    }

    /**
     * Build the context of an InvalidItemType exception for a value at a path, with every key its message uses.
     *
     * A path has the form `ClassName.property`, as validate() builds it, such as `Condition.parameters` or
     * `TypeDefinition.relations[2]`: the message names the property after the first "." and the class before
     * it. A path without a "." names both. The path can hold a key the server chose, so its control characters
     * are escaped and it is cut to 8 KiB.
     *
     * @param  string                $path     The path of the value, such as 'Condition.parameters'
     * @param  string                $expected The type the value should have, such as 'string'
     * @param  mixed                 $value    The value read, whose type the message names
     * @return array<string, string> The context for SerializationError::InvalidItemType
     */
    private static function mismatch(string $path, string $expected, mixed $value): array
    {
        $path = ErrorText::cut($path);
        $separator = strpos($path, '.');

        return [
            'property' => false === $separator ? $path : substr($path, $separator + 1),
            'className' => false === $separator ? $path : substr($path, 0, $separator),
            'path' => $path,
            'expected' => $expected,
            'actual_type' => get_debug_type($value),
        ];
    }

    /**
     * Validate a value against a type specification.
     *
     * @param  mixed              $value  The value to validate
     * @param  string             $type   The expected type
     * @param  string|null        $format Optional format: 'map' for an object whose keys may all be integers
     *                                    (such as `{"1": "a"}`), the same rule as SchemaValidator
     * @param  array<string>|null $enum   Optional enumeration values
     * @return bool               True if the value matches the type specification
     */
    private function validateType(mixed $value, string $type, ?string $format = null, ?array $enum = null): bool
    {
        switch ($type) {
            case 'string':
                if (! is_string($value)) {
                    return false;
                }

                if (null !== $enum) {
                    return in_array($value, $enum, true);
                }

                return true;

            case 'integer':
                return is_int($value);

            case 'number':
                return is_float($value) || is_int($value);

            case 'boolean':
                return is_bool($value);

            case 'array':
                return is_array($value);

            case 'object':
                // Accept objects or associative arrays
                if (is_object($value)) {
                    return true;
                }

                if (is_array($value)) {
                    if ('map' === $format) {
                        return true;
                    }

                    // Empty array is valid for empty object
                    if ([] === $value) {
                        return true;
                    }

                    // Check if it's an associative array
                    foreach (array_keys($value) as $k) {
                        if (! is_int($k)) {
                            return true;
                        }
                    }

                    return false;
                }

                return false;

            case 'null':
                return null === $value;

            case 'mixed':
                return true;

            default:
                return false;
        }
    }
}
