<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Responses;

use OpenFGA\AuthZen\Models\Collections\SubjectsInterface;
use OpenFGA\AuthZen\Models\PageInterface;
use OpenFGA\Responses\ResponseInterface;
use OpenFGA\Schemas\SchemaInterface;

/**
 * The subjects an AuthZEN subject search found, a page at a time.
 *
 * Read `getResults()` for the subjects in this page and `getPage()` for the token of the next one. An empty next
 * token means this is the last page. The SDK does not fetch further pages for you.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 * @see https://openfga.dev/docs/interacting/authzen OpenFGA AuthZEN support
 */
interface SubjectSearchResponseInterface extends ResponseInterface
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
     * Get the subjects in this page.
     *
     * Each subject may perform the searched action on the searched resource.
     *
     * @return SubjectsInterface The subjects, empty when nothing matched
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getResults(): SubjectsInterface;
}
