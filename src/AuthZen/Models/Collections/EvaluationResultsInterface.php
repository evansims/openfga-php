<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Models\Collections;

use OpenFGA\AuthZen\Models\EvaluationResultInterface;
use OpenFGA\Models\Collections\IndexedCollectionInterface;

/**
 * A list of the results of an AuthZEN batch evaluation.
 *
 * The results are in the order of the evaluations the request sent, so the result at an index answers the
 * item at the same index.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @extends IndexedCollectionInterface<\OpenFGA\AuthZen\Models\EvaluationResultInterface>
 *
 * @see EvaluationResultInterface
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 */
interface EvaluationResultsInterface extends IndexedCollectionInterface
{
}
