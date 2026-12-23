<?php

declare(strict_types=1);

namespace OpenFGA\Models;

use Override;

/**
 * Represents the type of user a list users request returns.
 *
 * OpenFGA lists the users of one type at a time, so a listUsers() call needs a filter that says which.
 * Without a relation, the filter returns the users of that type, including those who have access
 * through a group. With a relation, it returns the usersets of that type and relation that have access,
 * such as 'group:engineering#member', instead of the people in them.
 *
 * Examples:
 * - Type "user" returns users such as "user:anne"
 * - Type "group" with relation "member" returns usersets such as "group:engineering#member"
 *
 * OpenFGA v1.23.1 accepts exactly one filter per request, so make one call for each type of user.
 *
 * @see https://openfga.dev/docs/api#/Relationship%20Queries/ListUsers List Users API
 */
interface UserTypeFilterInterface extends ModelInterface
{
    /**
     * Get the relation of the usersets to return.
     *
     * When set, the request returns usersets such as 'group:engineering#member', for the type
     * 'group' and the relation 'member', instead of single users.
     *
     * @return ?string The relation (for example 'member'), or null to return users of the type
     */
    public function getRelation(): ?string;

    /**
     * Get the type of user to return.
     *
     * This is the type of the users in the answer, not of the object whose users are listed.
     *
     * @return string The user type (for example 'user' or 'group')
     */
    public function getType(): string;

    /**
     * @return array<'relation'|'type', string>
     */
    #[Override]
    public function jsonSerialize(): array;
}
