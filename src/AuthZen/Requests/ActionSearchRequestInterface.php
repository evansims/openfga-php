<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Requests;

use OpenFGA\AuthZen\Models\{ResourceInterface, SubjectInterface};
use OpenFGA\Requests\RequestInterface;

/**
 * Finds the actions a subject may perform on a resource, the AuthZEN way.
 *
 * This is AuthZEN's Action Search API: give a subject and a resource, such as `user` `bob` and `document`
 * `roadmap`, to learn every relation that subject has with it, such as `editor`. Results come a page at a time.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 * @see https://openfga.dev/docs/interacting/authzen OpenFGA AuthZEN support
 */
interface ActionSearchRequestInterface extends RequestInterface
{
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
     * Get the resource to act on.
     *
     * @return ResourceInterface The resource, for example `document` `roadmap`
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getResource(): ResourceInterface;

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
     * @return SubjectInterface The subject, for example `user` `bob`
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getSubject(): SubjectInterface;
}
