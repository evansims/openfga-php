<?php

declare(strict_types=1);

namespace OpenFGA\Models;

use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty};
use Override;

use function is_string;

/**
 * The error OpenFGA reports for one check of a batch check.
 *
 * A check inside `batchCheck()` that the server cannot answer comes back with this error in place of
 * an answer. It holds the server's message and an input error or internal error code, each as the
 * server sent it.
 *
 * @see CheckErrorInterface For the complete API specification
 * @see https://openfga.dev/docs/api#/Relationship%20Queries/BatchCheck
 */
final class CheckError implements CheckErrorInterface
{
    public const string OPENAPI_MODEL = 'CheckError';

    private static ?SchemaInterface $schema = null;

    /**
     * Create the error of one check.
     *
     * @param string|null $message       The server's description, such as "relation 'document#approver' not found"
     * @param string|null $inputError    The code for a check that was wrong, such as "validation_error"
     * @param string|null $internalError The code for a check the server failed, such as "internal_error"
     */
    public function __construct(
        private readonly ?string $message = null,
        private readonly ?string $inputError = null,
        private readonly ?string $internalError = null,
    ) {
    }

    /**
     * Create the error from the fields the server sent.
     *
     * Each of `message`, `input_error` and `internal_error` is kept when it is a string and read as
     * null otherwise. Any other field is ignored.
     *
     * @param  array<array-key, mixed> $data The decoded error, for example
     *                                       ['input_error' => 'validation_error', 'message' => '...']
     * @return static                  The created CheckError
     */
    public static function fromArray(array $data): static
    {
        return new self(
            message: self::stringField($data, 'message'),
            inputError: self::stringField($data, 'input_error'),
            internalError: self::stringField($data, 'internal_error'),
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
                new SchemaProperty(name: 'input_error', type: 'string', required: false, parameterName: 'inputError'),
                new SchemaProperty(
                    name: 'internal_error',
                    type: 'string',
                    required: false,
                    parameterName: 'internalError',
                ),
                new SchemaProperty(name: 'message', type: 'string', required: false),
            ],
        );
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getInputError(): ?string
    {
        return $this->inputError;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getInternalError(): ?string
    {
        return $this->internalError;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getMessage(): ?string
    {
        return $this->message;
    }

    /**
     * @inheritDoc
     *
     * @return array{input_error?: string, internal_error?: string, message?: string}
     */
    #[Override]
    public function jsonSerialize(): array
    {
        $data = [];

        if (null !== $this->inputError) {
            $data['input_error'] = $this->inputError;
        }

        if (null !== $this->internalError) {
            $data['internal_error'] = $this->internalError;
        }

        if (null !== $this->message) {
            $data['message'] = $this->message;
        }

        return $data;
    }

    /**
     * Read one field of the server's error when it is a string.
     *
     * @param  array<array-key, mixed> $data  The decoded error, for example ['message' => '...']
     * @param  string                  $field The field to read, such as "input_error"
     * @return string|null             The field's value, or null when it is missing or not a string
     */
    private static function stringField(array $data, string $field): ?string
    {
        return isset($data[$field]) && is_string($data[$field]) ? $data[$field] : null;
    }
}
