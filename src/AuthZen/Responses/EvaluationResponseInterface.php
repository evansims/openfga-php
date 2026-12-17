<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Responses;

use OpenFGA\Responses\ResponseInterface;
use OpenFGA\Schemas\SchemaInterface;

/**
 * The answer to an AuthZEN access evaluation.
 *
 * Read `getDecision()` to learn whether the subject may perform the action on the resource, and `getContext()`
 * for any details the server returned with it.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 * @see https://openfga.dev/docs/interacting/authzen OpenFGA AuthZEN support
 */
interface EvaluationResponseInterface extends ResponseInterface
{
    /**
     * Get the schema definition for this response.
     *
     * @return SchemaInterface The schema that validates the response body
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public static function schema(): SchemaInterface;

    /**
     * Get the details the server returned with the decision.
     *
     * @return array<string, mixed>|null The context, for example `['id' => 'evaluation-1']`, or null when none was
     *                                   returned
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getContext(): ?array;

    /**
     * Get whether the subject may perform the action on the resource.
     *
     * A response without a decision reads as a denial.
     *
     * @return bool True when access is permitted, false when it is denied
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getDecision(): bool;
}
