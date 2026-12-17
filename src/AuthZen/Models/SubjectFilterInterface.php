<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Models;

use OpenFGA\Models\ModelInterface;
use Override;

/**
 * Represents the subject side of an AuthZEN subject search: the type of subject you want back.
 *
 * A subject search asks which subjects of a type may perform an action on a resource, so the filter needs
 * only that type. An id may be sent, but the search ignores it.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 * @see https://openfga.dev/docs/interacting/authzen OpenFGA AuthZEN support
 */
interface SubjectFilterInterface extends ModelInterface
{
    /**
     * Get the subject identifier sent with the filter.
     *
     * The AuthZEN search ignores it; the filter matches every subject of its type.
     *
     * @return string|null The identifier, for example `'anne'`, or null when none was given
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getId(): ?string;

    /**
     * Get the attributes sent with the filter.
     *
     * Properties carry extra facts about the filter, such as `['department' => 'sales']`. They are always
     * sent as a JSON object, `{}` included.
     *
     * @return array<string, mixed>|null The properties, or null when none were given
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getProperties(): ?array;

    /**
     * Get the type of subject the search returns.
     *
     * @return string The type, for example `'user'`
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getType(): string;

    /**
     * Serialize the filter for JSON encoding.
     *
     * The filter is written as its type and, when they are set, its id and properties; properties are
     * always written as a JSON object.
     *
     * @return array<string, mixed> The serialized filter, for example `['type' => 'user']`
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function jsonSerialize(): array;
}
