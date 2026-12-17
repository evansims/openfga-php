<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Models\Collections;

use OpenFGA\AuthZen\Models\EvaluationItemInterface;
use OpenFGA\Models\Collections\IndexedCollectionInterface;

/**
 * A list of the evaluations in an AuthZEN batch request.
 *
 * Each item sets what differs from the request, such as the action, and the results come back in the order
 * of the items.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @extends IndexedCollectionInterface<\OpenFGA\AuthZen\Models\EvaluationItemInterface>
 *
 * @see EvaluationItemInterface
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 */
interface EvaluationItemsInterface extends IndexedCollectionInterface
{
}
