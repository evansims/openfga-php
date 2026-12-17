<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Requests;

use InvalidArgumentException;
use OpenFGA\Exceptions\{ClientError, ClientThrowable};
use OpenFGA\Messages;
use OpenFGA\Translation\Translator;
use ReflectionException;

/**
 * Checks and writes the `page` of an AuthZEN search request.
 *
 * The subject, resource and action searches share one paging rule: a limit, when given, is from 1 to 1000, and the
 * page is sent only when a token or a limit is given.
 *
 * @internal
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 */
final class PageRequest
{
    private const int MAX_LIMIT = 1000;

    private const int MIN_LIMIT = 1;

    /**
     * Reject a page limit outside 1 to 1000.
     *
     * @param int|null $limit The most results a page may hold (for example 50), or null for the server's default
     *
     * @throws ClientThrowable          If the limit is below 1 or above 1000
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public static function assertLimit(?int $limit): void
    {
        if (null === $limit || (self::MIN_LIMIT <= $limit && self::MAX_LIMIT >= $limit)) {
            return;
        }

        throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_AUTHZEN_PAGE_LIMIT_INVALID, ['limit' => $limit]), ]);
    }

    /**
     * Build the `page` object of a search request body.
     *
     * @param  string|null                             $token The next token of the previous page, or null for the first page
     * @param  int|null                                $limit The most results the page may hold, or null for the server's default
     * @return array{token?: string, limit?: int}|null The page (for example `['token' => 'abc', 'limit' => 50]`), or
     *                                                 null when neither is given
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public static function body(?string $token, ?int $limit): ?array
    {
        $page = [];

        if (null !== $token) {
            $page['token'] = $token;
        }

        if (null !== $limit) {
            $page['limit'] = $limit;
        }

        return [] === $page ? null : $page;
    }
}
