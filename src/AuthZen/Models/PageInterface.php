<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Models;

use OpenFGA\Models\ModelInterface;
use Override;

/**
 * Represents where an AuthZEN search page sits in the full result set.
 *
 * A search returns its results a page at a time. Pass `getNextToken()` to the same search to fetch the next
 * page, until `hasMore()` is false.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 * @see https://openfga.dev/docs/interacting/authzen OpenFGA AuthZEN support
 */
interface PageInterface extends ModelInterface
{
    /**
     * Get the number of results in this page.
     *
     * @return int The number of results in this page
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getCount(): int;

    /**
     * Get the token that fetches the next page.
     *
     * @return string The token, or an empty string when this is the last page
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getNextToken(): string;

    /**
     * Get the total number of results across every page.
     *
     * @return int The total, or 0 when the server does not know it
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getTotal(): int;

    /**
     * Check whether another page follows this one.
     *
     * @return bool True when the next token is not empty, false on the last page
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function hasMore(): bool;

    /**
     * Serialize the page for JSON encoding.
     *
     * @return array{next_token: string, count: int, total: int} The serialized page
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function jsonSerialize(): array;
}
