<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Requests;

use OpenFGA\AuthZen\Models\{ActionInterface, ResourceFilterInterface, SubjectInterface};
use OpenFGA\Requests\RequestInterface;

/**
 * Finds the resources a subject may perform an action on, the AuthZEN way.
 *
 * This is AuthZEN's Resource Search API: give a subject, an action and the type of resource to find, such as
 * every `document` `user` `anne` is a `viewer` of. Results come a page at a time.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 * @see https://openfga.dev/docs/interacting/authzen OpenFGA AuthZEN support
 */
interface ResourceSearchRequestInterface extends RequestInterface
{
    /**
     * Get the action the subject may perform.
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
     * Get the most results the page may hold.
     *
     * @return int|null The page limit, or null for the server's default
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getPageLimit(): ?int;

    /**
     * Get the token of the page to fetch.
     *
     * Pass the next token of the previous page to fetch the page after it.
     *
     * @return string|null The page token, or null for the first page
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getPageToken(): ?string;

    /**
     * Get the type of resource to find.
     *
     * @return ResourceFilterInterface The resource filter, for example the type `document`
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getResource(): ResourceFilterInterface;

    /**
     * Get the store to query.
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
