<?php

declare(strict_types=1);

namespace OpenFGA\Network;

use InvalidArgumentException;
use OpenFGA\Exceptions\{NetworkError, NetworkException};
use OpenFGA\{Language, Messages};
use OpenFGA\Translation\Translator;
use ReflectionException;

use function array_key_exists;

/**
 * Remember the continuation tokens one listing has received, so a server that hands one back fails the listing.
 *
 * A listing follows each token the server returns until a page comes back without one. A server that
 * returns a token it already returned would send the listing round the same pages for ever, so every
 * loop that pages through results records each token here and stops with the exception built by
 * repeatedTokenException() when one comes back. Use one instance per listing.
 *
 * @internal
 */
final class ContinuationTokens
{
    /**
     * The tokens this listing has received, as keys.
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
     * Record a token the server returned and say whether this listing had received it before.
     *
     * @param  string $token The non-empty continuation token from the latest page (for example 'eyJwayI6...')
     * @return bool   True when the listing had already received this exact token, false the first time
     */
    public function repeated(string $token): bool
    {
        if (array_key_exists($token, $this->received)) {
            return true;
        }

        $this->received[$token] = true;

        return false;
    }
}
