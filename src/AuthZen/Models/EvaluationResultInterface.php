<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Models;

use OpenFGA\Models\ModelInterface;
use Override;

/**
 * Represents the answer to one AuthZEN evaluation: whether the subject may perform the action on the resource.
 *
 * An evaluation returns one result, and a batch returns one for each item, in the order of the items.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 * @see https://openfga.dev/docs/interacting/authzen OpenFGA AuthZEN support
 */
interface EvaluationResultInterface extends ModelInterface
{
    /**
     * Get the context the server returned with the decision.
     *
     * The server may return details here, such as why an evaluation in a batch failed.
     *
     * @return array<string, mixed>|null The context, or null when the server returned none
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getContext(): ?array;

    /**
     * Get the decision.
     *
     * @return bool True when the subject may perform the action on the resource, false otherwise
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getDecision(): bool;

    /**
     * Serialize the result for JSON encoding.
     *
     * The result is written as its decision and, when one is set, its context, which is always written as a
     * JSON object.
     *
     * @return array<string, mixed> The serialized result, for example `['decision' => true]`
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function jsonSerialize(): array;
}
