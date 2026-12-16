<?php

declare(strict_types=1);

namespace OpenFGA\Models\Enums;

/**
 * How a delete treats a tuple that does not exist in the store.
 *
 * OpenFGA rejects a delete of a tuple that is not stored, failing the whole request.
 * When you revoke access that may already be gone, such as while offboarding a user or
 * retrying a delete after a timeout, ignoring missing tuples lets the delete succeed.
 *
 * @see https://openfga.dev/docs/api#/Relationship%20Tuples/Write OpenFGA Write API Documentation
 */
enum OnMissingDeletes: string
{
    /**
     * Fail the delete when a tuple does not exist.
     *
     * This is the server's default, so the SDK sends nothing for it. Use it when
     * a missing tuple means your application lost track of what it stored.
     */
    case Error = 'error';

    /**
     * Skip a tuple that does not exist and delete the rest.
     *
     * Use it to make a delete safe to repeat.
     */
    case Ignore = 'ignore';
}
