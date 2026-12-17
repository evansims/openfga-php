<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Models;

use OpenFGA\Models\ModelInterface;
use Override;

/**
 * Represents the subject of an AuthZEN request: the user, service or other principal asking for access.
 *
 * A subject is identified by its type and id, such as `user` and `anne`, which OpenFGA reads as the user
 * `user:anne`. Pass one to an evaluation to ask whether it may act on a resource, or read one back from a
 * subject search.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 * @see https://openfga.dev/docs/interacting/authzen OpenFGA AuthZEN support
 */
interface SubjectInterface extends ModelInterface
{
    /**
     * Get the identifier of the subject within its type.
     *
     * @return string The identifier, for example `'anne'`
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getId(): string;

    /**
     * Get the attributes sent with the subject.
     *
     * Properties carry extra facts about the subject, such as `['department' => 'sales']`. They are always
     * sent as a JSON object, `{}` included.
     *
     * @return array<string, mixed>|null The properties, or null when none were given
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getProperties(): ?array;

    /**
     * Get the type of the subject.
     *
     * The type is one of the types in your authorization model.
     *
     * @return string The type, for example `'user'`
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getType(): string;

    /**
     * Serialize the subject for JSON encoding.
     *
     * The subject is written as its type and id and, when they are set, its properties, which are always
     * written as a JSON object.
     *
     * @return array<string, mixed> The serialized subject, for example `['type' => 'user', 'id' => 'anne']`
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function jsonSerialize(): array;
}
