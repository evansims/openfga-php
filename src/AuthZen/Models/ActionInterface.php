<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Models;

use OpenFGA\Models\ModelInterface;
use Override;

/**
 * Represents the action of an AuthZEN request: what a subject wants to do with a resource.
 *
 * OpenFGA reads the action's name as a relation in your authorization model, so `can_read` asks whether the
 * subject has the `can_read` relation with the resource. Pass one to an evaluation, or read one back from an
 * action search.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 * @see https://openfga.dev/docs/interacting/authzen OpenFGA AuthZEN support
 */
interface ActionInterface extends ModelInterface
{
    /**
     * Get the name of the action.
     *
     * @return string The name, a relation in your authorization model, for example `'can_read'`
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getName(): string;

    /**
     * Get the attributes sent with the action.
     *
     * Properties carry extra facts about the action, such as `['method' => 'GET']`. They are always
     * sent as a JSON object, `{}` included.
     *
     * @return array<string, mixed>|null The properties, or null when none were given
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getProperties(): ?array;

    /**
     * Serialize the action for JSON encoding.
     *
     * The action is written as its name and, when they are set, its properties, which are always written as
     * a JSON object.
     *
     * @return array<string, mixed> The serialized action, for example `['name' => 'can_read']`
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function jsonSerialize(): array;
}
