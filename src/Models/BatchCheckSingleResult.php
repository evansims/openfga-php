<?php

declare(strict_types=1);

namespace OpenFGA\Models;

use InvalidArgumentException;
use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty};
use Override;
use ReflectionException;
use stdClass;

use function get_object_vars;
use function is_array;
use function is_bool;
use function is_object;

/**
 * Represents the result of a single check within a batch check response.
 *
 * Each result contains whether the check was allowed and, when the check could not
 * be answered, the server's error as a CheckError with a message and an input error
 * or internal error code.
 *
 * @see BatchCheckSingleResultInterface For the complete API specification
 * @see https://openfga.dev/docs/api#/Relationship%20Queries/BatchCheck
 */
final class BatchCheckSingleResult implements BatchCheckSingleResultInterface
{
    public const string OPENAPI_MODEL = 'BatchCheckSingleResult';

    private static ?SchemaInterface $schema = null;

    /**
     * Create a new batch check single result.
     *
     * @param ?bool                $allowed Whether this check was allowed
     * @param ?CheckErrorInterface $error   The server's error if the check failed, for example
     *                                      new CheckError(message: '...', inputError: 'validation_error')
     */
    public function __construct(
        private readonly ?bool $allowed = null,
        private readonly ?CheckErrorInterface $error = null,
    ) {
    }

    /**
     * @inheritDoc
     *
     * @param array<string, mixed> $data
     *
     * @throws InvalidArgumentException If the provided data structure is invalid
     * @throws ReflectionException      If schema reflection fails
     */
    public static function fromArray(array $data): static
    {
        $allowed = null;

        if (isset($data['allowed']) && is_bool($data['allowed'])) {
            $allowed = $data['allowed'];
        }

        $error = null;

        if (isset($data['error']) && is_array($data['error'])) {
            $error = CheckError::fromArray($data['error']);
        } elseif (isset($data['error']) && $data['error'] instanceof CheckErrorInterface) {
            $error = $data['error'];
        } elseif (isset($data['error']) && is_object($data['error'])) {
            $error = CheckError::fromArray(get_object_vars($data['error']));
        }

        return new self(
            allowed: $allowed,
            error: $error,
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
                new SchemaProperty(name: 'allowed', type: 'boolean', required: false),
                new SchemaProperty(name: 'error', type: 'object', className: CheckError::class, required: false),
            ],
        );
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getAllowed(): ?bool
    {
        return $this->allowed;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getError(): ?CheckErrorInterface
    {
        return $this->error;
    }

    /**
     * @inheritDoc
     *
     * @return array<string, mixed>
     */
    #[Override]
    public function jsonSerialize(): array
    {
        $data = [];

        if (null !== $this->allowed) {
            $data['allowed'] = $this->allowed;
        }

        if ($this->error instanceof CheckErrorInterface) {
            $error = $this->error->jsonSerialize();
            $data['error'] = [] === $error ? new stdClass : $error;
        }

        return $data;
    }

    /**
     * @inheritDoc
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $data = [];

        if (null !== $this->allowed) {
            $data['allowed'] = $this->allowed;
        }

        if (null !== $this->error) {
            $data['error'] = $this->error;
        }

        return $data;
    }
}
