<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Requests;

use OpenFGA\AuthZen\Models\{ActionInterface, ResourceInterface, SubjectInterface};
use OpenFGA\AuthZen\Models\Collections\EvaluationItemsInterface;
use OpenFGA\AuthZen\Models\Enums\EvaluationsSemantic;
use OpenFGA\Requests\RequestInterface;

/**
 * Asks several AuthZEN access questions in one request.
 *
 * This is AuthZEN's Access Evaluations API. Set the subject, action, resource and context the evaluations share
 * once on the request, and give each evaluation only what differs, such as another action. The results come back
 * in the order of the evaluations. Choose a semantic to let the server stop at the first denial or the first
 * permit.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 * @see https://openfga.dev/docs/interacting/authzen OpenFGA AuthZEN support
 */
interface EvaluationsRequestInterface extends RequestInterface
{
    /**
     * Get the action every evaluation uses unless it sets its own.
     *
     * @return ActionInterface|null The default action, or null when there is none
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getAction(): ?ActionInterface;

    /**
     * Get the values for conditions in your model.
     *
     * @return object|null The context, for example `(object) ['ip' => '10.0.0.1']`, or null when none is sent
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getContext(): ?object;

    /**
     * Get the evaluations to run.
     *
     * Each evaluation sets only what differs from the request, and the results come back in the same order.
     *
     * @return EvaluationItemsInterface The evaluations
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getEvaluations(): EvaluationItemsInterface;

    /**
     * Get the authorization model the request is pinned to.
     *
     * The model ID is sent as the `Openfga-Authorization-Model-Id` header.
     *
     * @return string|null The authorization model ID, or null for the store's latest model
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getModel(): ?string;

    /**
     * Get the resource every evaluation uses unless it sets its own.
     *
     * @return ResourceInterface|null The default resource, or null when there is none
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getResource(): ?ResourceInterface;

    /**
     * Get how the server proceeds after each decision.
     *
     * @return EvaluationsSemantic|null The semantic, or null for the server's default of running every evaluation
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getSemantic(): ?EvaluationsSemantic;

    /**
     * Get the store to query.
     *
     * @return string The store ID
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getStore(): string;

    /**
     * Get the subject every evaluation uses unless it sets its own.
     *
     * @return SubjectInterface|null The default subject, or null when there is none
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getSubject(): ?SubjectInterface;
}
