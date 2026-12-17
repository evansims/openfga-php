<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Models\Collections;

use OpenFGA\AuthZen\Models\SubjectInterface;
use OpenFGA\Models\Collections\IndexedCollectionInterface;

/**
 * A list of the subjects an AuthZEN subject search returns.
 *
 * Each subject may perform the searched action on the searched resource.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @extends IndexedCollectionInterface<\OpenFGA\AuthZen\Models\SubjectInterface>
 *
 * @see SubjectInterface
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 */
interface SubjectsInterface extends IndexedCollectionInterface
{
}
