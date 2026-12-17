<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Models\Collections;

use OpenFGA\AuthZen\Models\ActionInterface;
use OpenFGA\Models\Collections\IndexedCollectionInterface;

/**
 * A list of the actions an AuthZEN action search returns.
 *
 * The searched subject may perform each action on the searched resource.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @extends IndexedCollectionInterface<\OpenFGA\AuthZen\Models\ActionInterface>
 *
 * @see ActionInterface
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 */
interface ActionsInterface extends IndexedCollectionInterface
{
}
