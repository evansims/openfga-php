<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Models;

use OpenFGA\Models\ModelInterface;
use Override;

/**
 * Represents the resource of an AuthZEN request: the object a subject wants to act on.
 *
 * A resource is identified by its type and id, such as `document` and `roadmap`, which OpenFGA reads as the
 * object `document:roadmap`. Pass one to an evaluation, or read one back from a resource search.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 * @see https://openfga.dev/docs/interacting/authzen OpenFGA AuthZEN support
 */
interface ResourceInterface extends ModelInterface
{
    /**
     * Get the identifier of the resource within its type.
     *
     * @return string The identifier, for example `'roadmap'`
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getId(): string;

    /**
     * Get the attributes sent with the resource.
     *
     * Properties carry extra facts about the resource, such as `['owner' => 'anne']`. They are always
     * sent as a JSON object, `{}` included.
     *
     * @return array<string, mixed>|null The properties, or null when none were given
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getProperties(): ?array;

    /**
     * Get the type of the resource.
     *
     * The type is one of the types in your authorization model.
     *
     * @return string The type, for example `'document'`
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getType(): string;

    /**
     * Serialize the resource for JSON encoding.
     *
     * The resource is written as its type and id and, when they are set, its properties, which are always
     * written as a JSON object.
     *
     * @return array<string, mixed> The serialized resource, for example `['type' => 'document', 'id' => 'roadmap']`
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function jsonSerialize(): array;
}
