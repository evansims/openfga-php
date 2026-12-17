<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Models;

use OpenFGA\Models\ModelInterface;
use Override;

/**
 * Represents the resource side of an AuthZEN resource search: the type of resource you want back.
 *
 * A resource search asks which resources of a type a subject may perform an action on, so the filter needs
 * only that type. An id may be sent, but the search ignores it.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 * @see https://openfga.dev/docs/interacting/authzen OpenFGA AuthZEN support
 */
interface ResourceFilterInterface extends ModelInterface
{
    /**
     * Get the resource identifier sent with the filter.
     *
     * The AuthZEN search ignores it; the filter matches every resource of its type.
     *
     * @return string|null The identifier, for example `'roadmap'`, or null when none was given
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getId(): ?string;

    /**
     * Get the attributes sent with the filter.
     *
     * Properties carry extra facts about the filter, such as `['owner' => 'anne']`. They are always
     * sent as a JSON object, `{}` included.
     *
     * @return array<string, mixed>|null The properties, or null when none were given
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getProperties(): ?array;

    /**
     * Get the type of resource the search returns.
     *
     * @return string The type, for example `'document'`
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
     * @return array<string, mixed> The serialized filter, for example `['type' => 'document']`
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function jsonSerialize(): array;
}
