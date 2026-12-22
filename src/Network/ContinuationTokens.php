<?php

declare(strict_types=1);

namespace OpenFGA\Network;

use InvalidArgumentException;
use OpenFGA\Exceptions\{NetworkError, NetworkException};
use OpenFGA\{Language, Messages};
use OpenFGA\Translation\Translator;
use ReflectionException;

use function array_key_exists;
use function hash;

/**
 * Watch the pages one listing receives, so a server that never ends the listing fails it.
 *
 * A listing follows each token the server returns until a page comes back without one. A server that
 * returns a token it already returned would send the listing round the same pages for ever, so every
 * loop that pages through results records each token here and stops with the exception built by
 * repeatedTokenException() when one comes back. A server may also return a new token on every page and
 * no results, so each loop reports how many results a page held too, and stops with the exception built
 * by withoutResultsException() after too many pages in a row without one. Use one instance per listing.
 *
 * @internal
 */
final class ContinuationTokens
{
    /**
     * The number of pages in a row with a continuation token but no results after which a listing fails.
     */
    private const int MAX_PAGES_WITHOUT_RESULT = 100;

    /**
     * The number of pages in a row, up to the latest, that held no results.
     */
    private int $pagesWithoutResult = 0;

    /**
     * The SHA-256 digests of the tokens this listing has received, as keys, so a token of any size takes 32 bytes.
     *
     * @var array<array-key, true>
     */
    private array $received = [];

    /**
     * Build the exception that fails a listing whose server returned a token it had already returned.
     *
     * The token itself is left out of the message and the context.
     *
     * @param ?Language $language The language for the message (for example Language::German); null uses the default
     *
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return NetworkException A NetworkError::Unexpected exception with the translated message in its context
     */
    public static function repeatedTokenException(?Language $language = null): NetworkException
    {
        return NetworkError::Unexpected->exception(
            context: ['message' => Translator::trans(Messages::NETWORK_CONTINUATION_TOKEN_REPEATED, [], $language)],
        );
    }

    /**
     * Build the exception that fails a listing whose server returned too many pages in a row without results.
     *
     * @param ?Language $language The language for the message (for example Language::German); null uses the default
     *
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return NetworkException A NetworkError::Unexpected exception whose context message names the page limit
     */
    public static function withoutResultsException(?Language $language = null): NetworkException
    {
        return NetworkError::Unexpected->exception(
            context: ['message' => Translator::trans(
                Messages::NETWORK_LISTING_NO_RESULTS,
                ['count' => self::MAX_PAGES_WITHOUT_RESULT],
                $language,
            )],
        );
    }

    /**
     * Record a token the server returned and say whether this listing had received it before.
     *
     * @param  string $token The non-empty continuation token from the latest page (for example 'eyJwayI6...')
     * @return bool   True when the listing had already received this exact token, false the first time
     */
    public function repeated(string $token): bool
    {
        $digest = hash('sha256', $token, true);

        if (array_key_exists($digest, $this->received)) {
            return true;
        }

        $this->received[$digest] = true;

        return false;
    }

    /**
     * Count a page that carried a continuation token and say whether the listing has had too many without results.
     *
     * A page with at least one result starts the count again.
     *
     * @param  int  $results The number of results on the latest page (for example 0)
     * @return bool True when this is at least the 100th page in a row without results, false otherwise
     */
    public function tooManyWithoutResults(int $results): bool
    {
        $this->pagesWithoutResult = 0 === $results ? $this->pagesWithoutResult + 1 : 0;

        return self::MAX_PAGES_WITHOUT_RESULT <= $this->pagesWithoutResult;
    }
}
