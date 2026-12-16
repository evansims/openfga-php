<?php

declare(strict_types=1);

namespace OpenFGA\Models\Enums;

/**
 * How a write treats a tuple that already exists in the store.
 *
 * OpenFGA rejects a write of a tuple that is already stored, failing the whole request.
 * When you replay writes that may have reached the server already, such as after a timeout
 * or while syncing permissions from another system, ignoring duplicates lets the write
 * succeed and leaves the existing tuple in place.
 *
 * @see https://openfga.dev/docs/api#/Relationship%20Tuples/Write OpenFGA Write API Documentation
 */
enum OnDuplicateWrites: string
{
    /**
     * Fail the write when a tuple already exists.
     *
     * This is the server's default, so the SDK sends nothing for it. Use it when
     * a duplicate means your application lost track of what it stored.
     */
    case Error = 'error';

    /**
     * Skip a tuple that already exists and write the rest.
     *
     * The existing tuple is left as it is, condition and all. Use it to make
     * a write safe to repeat.
     */
    case Ignore = 'ignore';
}
