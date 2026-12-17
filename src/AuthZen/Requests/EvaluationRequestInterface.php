<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Requests;

use OpenFGA\AuthZen\Models\{ActionInterface, ResourceInterface, SubjectInterface};
use OpenFGA\Requests\RequestInterface;

/**
 * Asks whether one subject may perform one action on one resource, the AuthZEN way.
 *
 * This is AuthZEN's Access Evaluation API: OpenFGA reads the subject as the user, the action as the relation
 * and the resource as the object of a check, so `user` `anne`, `viewer` and `document` `roadmap` asks whether
 * `user:anne` is a `viewer` of `document:roadmap`. Use it when your application, gateway or policy enforcement
 * point already speaks AuthZEN.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 * @see https://openfga.dev/docs/interacting/authzen OpenFGA AuthZEN support
 */
interface EvaluationRequestInterface extends RequestInterface
{
    /**
     * Get the action the subject wants to perform.
     *
     * @return ActionInterface The action, whose name is a relation in your model, for example `viewer`
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getAction(): ActionInterface;

    /**
     * Get the values for conditions in your model.
     *
     * @return object|null The context, for example `(object) ['ip' => '10.0.0.1']`, or null when none is sent
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getContext(): ?object;

    /**
     * Get the authorization model the evaluation is pinned to.
     *
     * The model ID is sent as the `Openfga-Authorization-Model-Id` header.
     *
     * @return string|null The authorization model ID, or null for the store's latest model
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getModel(): ?string;

    /**
     * Get the resource the subject wants to act on.
     *
     * @return ResourceInterface The resource, for example `document` `roadmap`
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getResource(): ResourceInterface;

    /**
     * Get the store to evaluate in.
     *
     * @return string The store ID
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getStore(): string;

    /**
     * Get the subject asking for access.
     *
     * @return SubjectInterface The subject, for example `user` `anne`
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getSubject(): SubjectInterface;
}
