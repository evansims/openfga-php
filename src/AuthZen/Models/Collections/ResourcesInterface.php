<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Models\Collections;

use OpenFGA\AuthZen\Models\ResourceInterface;
use OpenFGA\Models\Collections\IndexedCollectionInterface;

/**
 * A list of the resources an AuthZEN resource search returns.
 *
 * The searched subject may perform the searched action on each resource.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @extends IndexedCollectionInterface<\OpenFGA\AuthZen\Models\ResourceInterface>
 *
 * @see ResourceInterface
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 */
interface ResourcesInterface extends IndexedCollectionInterface
{
}
