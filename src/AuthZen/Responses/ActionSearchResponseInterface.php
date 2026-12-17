<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Responses;

use OpenFGA\AuthZen\Models\Collections\ActionsInterface;
use OpenFGA\AuthZen\Models\PageInterface;
use OpenFGA\Responses\ResponseInterface;
use OpenFGA\Schemas\SchemaInterface;

/**
 * The actions an AuthZEN action search found, a page at a time.
 *
 * Read `getResults()` for the actions in this page and `getPage()` for the token of the next one. An empty next
 * token means this is the last page. The SDK does not fetch further pages for you.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 * @see https://openfga.dev/docs/interacting/authzen OpenFGA AuthZEN support
 */
interface ActionSearchResponseInterface extends ResponseInterface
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
     * Get the paging details of this page.
     *
     * @return PageInterface|null The page, whose next token is empty on the last page, or null when the server does
     *                            not page its results
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getPage(): ?PageInterface;

    /**
     * Get the actions in this page.
     *
     * The searched subject may perform each action on the searched resource.
     *
     * @return ActionsInterface The actions, empty when nothing matched
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getResults(): ActionsInterface;
}
