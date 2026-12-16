<?php

declare(strict_types=1);

namespace OpenFGA\Network;

use const CASE_LOWER;

use DateTimeImmutable;
use DateTimeZone;
use Psr\Http\Message\ResponseInterface;

use function array_change_key_case;
use function is_string;
use function max;
use function min;
use function preg_match;

/**
 * Read how long a server asks a client to wait before it tries again.
 *
 * The `Retry-After` header of a 429 or 503 response says when the server will accept
 * another request: a number of seconds, or an HTTP date. Every retry of a refused
 * response and every chunk retry reads it here, so they all honor it the same way and
 * none of those waits is longer than 30 seconds, whatever the header says. Waits a
 * retry strategy makes after a transport error are its own and are not limited here.
 *
 * @internal
 *
 * @see https://www.rfc-editor.org/rfc/rfc9110#field.retry-after RFC 9110, Retry-After
 */
final class RetryAfter
{
    /**
     * The longest wait before a retry, in milliseconds.
     */
    public const int MAX_DELAY_MS = 30_000;

    /**
     * The format of an IMF-fixdate, for example `Sun, 06 Nov 1994 08:49:37 GMT`.
     */
    private const string IMF_FIXDATE = 'D, d M Y H:i:s \G\M\T';

    /**
     * The shape of an IMF-fixdate, checked before the date is parsed.
     */
    private const string IMF_FIXDATE_PATTERN = '/\A[A-Za-z]{3}, [0-9]{2} [A-Za-z]{3} [0-9]{4} '
        . '[0-9]{2}:[0-9]{2}:[0-9]{2} GMT\z/';

    /**
     * Static helpers only; there is nothing to construct.
     */
    private function __construct()
    {
    }

    /**
     * Limit a wait to 0 through 30 seconds.
     *
     * It is safe to sleep on the result, whatever the wait was read from.
     *
     * @param  int $milliseconds The wait to limit (for example 45000)
     * @return int The wait raised to 0 or lowered to 30,000 when outside that range
     *
     * @psalm-return int<0, 30000>
     *
     * @psalm-taint-escape sleep
     */
    public static function cap(int $milliseconds): int
    {
        return max(0, min(self::MAX_DELAY_MS, $milliseconds));
    }

    /**
     * The wait a response asks for in its `Retry-After` header, limited to 30 seconds.
     *
     * Only the first value of the header counts, and its name is matched in any case.
     * The value is read strictly: delay-seconds as 1 to 9 ASCII digits, or an HTTP date
     * in the IMF-fixdate format of RFC 9110. A date in the past asks for no wait.
     *
     * @param  ResponseInterface      $response The response to read (for example a 429)
     * @param  DateTimeImmutable|null $now      The time to measure a date from; the current time when null
     * @return int|null               The wait in milliseconds from 0 to 30,000, or null when the header
     *                                is absent or unreadable
     *
     * @psalm-return int<0, 30000>|null
     */
    public static function milliseconds(ResponseInterface $response, ?DateTimeImmutable $now = null): ?int
    {
        $headers = array_change_key_case($response->getHeaders(), CASE_LOWER);
        $value = $headers['retry-after'][0] ?? null;

        if (! is_string($value)) {
            return null;
        }

        if (1 === preg_match('/\A[0-9]{1,9}\z/', $value)) {
            return self::cap((int) $value * 1000);
        }

        if (1 !== preg_match(self::IMF_FIXDATE_PATTERN, $value)) {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!' . self::IMF_FIXDATE, $value, new DateTimeZone('UTC'));

        if (false === $date || $date->format(self::IMF_FIXDATE) !== $value) {
            return null;
        }

        $now ??= new DateTimeImmutable;

        return self::cap(($date->getTimestamp() - $now->getTimestamp()) * 1000);
    }
}
