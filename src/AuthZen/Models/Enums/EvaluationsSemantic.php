<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Models\Enums;

/**
 * How an AuthZEN batch evaluation proceeds after each decision.
 *
 * By default every evaluation in a batch runs. Choose a short-circuit semantic when you only need to know
 * whether any evaluation is denied, or whether any is permitted: the server stops at the first such decision.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 * @see https://openfga.dev/docs/interacting/authzen OpenFGA AuthZEN support
 */
enum EvaluationsSemantic: string
{
    /**
     * Stop at the first evaluation that is denied.
     */
    case DENY_ON_FIRST_DENY = 'deny_on_first_deny';

    /**
     * Run every evaluation in the batch, the server's default.
     */
    case EXECUTE_ALL = 'execute_all';

    /**
     * Stop at the first evaluation that is permitted.
     */
    case PERMIT_ON_FIRST_PERMIT = 'permit_on_first_permit';
}
