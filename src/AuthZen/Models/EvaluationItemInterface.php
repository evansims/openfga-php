<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Models;

use OpenFGA\Models\ModelInterface;
use Override;
use stdClass;

/**
 * Represents one evaluation in an AuthZEN batch request.
 *
 * A batch request can set a subject, action, resource and context once for every evaluation, and each item
 * sets only what differs, such as the action. Whatever an item leaves unset is taken from the request.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 * @see https://openfga.dev/docs/interacting/authzen OpenFGA AuthZEN support
 */
interface EvaluationItemInterface extends ModelInterface
{
    /**
     * Get the action this evaluation asks about.
     *
     * @return ActionInterface|null The action, or null to use the one the request sets
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getAction(): ?ActionInterface;

    /**
     * Get the context this evaluation is made with.
     *
     * The context supplies values that conditions in your authorization model read, such as the caller's
     * IP address.
     *
     * @return object|null The context, or null to use the one the request sets
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getContext(): ?object;

    /**
     * Get the resource this evaluation asks about.
     *
     * @return ResourceInterface|null The resource, or null to use the one the request sets
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getResource(): ?ResourceInterface;

    /**
     * Get the subject this evaluation asks about.
     *
     * @return SubjectInterface|null The subject, or null to use the one the request sets
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getSubject(): ?SubjectInterface;

    /**
     * Serialize the evaluation for JSON encoding.
     *
     * Only the fields the item sets are written, and an item that sets nothing is written as `{}`. The
     * context is passed to `json_encode()` as it is, as `check()` sends its context.
     *
     * @return array<string, mixed>|stdClass The serialized evaluation, for example
     *                                       `['action' => ['name' => 'can_write']]`
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function jsonSerialize(): array | stdClass;
}
