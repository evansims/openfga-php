<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Responses;

use OpenFGA\AuthZen\Models\Collections\EvaluationResultsInterface;
use OpenFGA\Responses\ResponseInterface;
use OpenFGA\Schemas\SchemaInterface;

/**
 * The answers to a batch of AuthZEN access evaluations.
 *
 * The results are in the order of the evaluations you sent. When you chose a semantic that stops at the first
 * denial or the first permit, there may be fewer results than evaluations.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 * @see https://openfga.dev/docs/interacting/authzen OpenFGA AuthZEN support
 */
interface EvaluationsResponseInterface extends ResponseInterface
{
    /**
     * Get the schema definition for this response.
     *
     * @return SchemaInterface The schema that validates the response body
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public static function schema(): SchemaInterface;

    /**
     * Get the answer to each evaluation.
     *
     * @return EvaluationResultsInterface The results, in the order the server returned them, which is the order of
     *                                    the evaluations
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getEvaluations(): EvaluationResultsInterface;
}
