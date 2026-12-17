<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Models;

use OpenFGA\Models\JsonObject;
use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty};
use Override;

/**
 * The answer to one AuthZEN evaluation, as the server returns it.
 *
 * Read `getDecision()` to learn whether the subject may perform the action on the resource. A result the
 * server sends without a decision reads as a denial.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @see EvaluationResultInterface
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 */
final class EvaluationResult implements EvaluationResultInterface
{
    public const string OPENAPI_MODEL = 'EvaluationResponse';

    private static ?SchemaInterface $schema = null;

    /**
     * @param bool                      $decision Whether the subject may perform the action on the resource
     * @param array<string, mixed>|null $context  Optional details the server returned, for example
     *                                            `['reason' => 'not an owner']`
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function __construct(
        private readonly bool $decision,
        private readonly ?array $context = null,
    ) {
    }

    /**
     * @inheritDoc
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public static function schema(): SchemaInterface
    {
        return self::$schema ??= new Schema(
            className: self::class,
            properties: [
                new SchemaProperty(name: 'decision', type: 'boolean', required: false, default: false),
                new SchemaProperty(name: 'context', type: 'object', format: 'map', required: false),
            ],
        );
    }

    /**
     * @inheritDoc
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function getContext(): ?array
    {
        return $this->context;
    }

    /**
     * @inheritDoc
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function getDecision(): bool
    {
        return $this->decision;
    }

    /**
     * @inheritDoc
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function jsonSerialize(): array
    {
        return array_filter([
            'decision' => $this->decision,
            'context' => null === $this->context ? null : JsonObject::from($this->context),
        ], static fn ($value): bool => null !== $value);
    }
}
