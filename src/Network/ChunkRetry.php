<?php

declare(strict_types=1);

namespace OpenFGA\Network;

use OpenFGA\Exceptions\NetworkException;
use Psr\Http\Message\ResponseInterface;
use Throwable;

use function is_nan;
use function max;
use function min;

/**
 * Decide when a chunk of a non-transactional write is sent again, and how long to wait.
 *
 * A chunk is a write, so it is sent again only when the server answered and asked for
 * another attempt: 409, 429, or a 5xx status. A transport error leaves the outcome unknown,
 * because the server may have applied the chunk, so it is never retried. Retries and waits
 * are bounded so a caller cannot make one chunk hold a worker for hours.
 *
 * @internal
 */
final class ChunkRetry
{
    /**
     * The longest wait before one retry of a chunk, in seconds.
     */
    public const float MAX_DELAY_SECONDS = RetryAfter::MAX_DELAY_MS / 1000;

    /**
     * The most times one chunk is sent again after its first attempt.
     */
    public const int MAX_RETRIES = 10;

    /**
     * Static helpers only; there is nothing to construct.
     */
    private function __construct()
    {
    }

    /**
     * The wait before the retry that follows an attempt, capped at 30 seconds.
     *
     * When the failed attempt's response carries a readable `Retry-After` header, the
     * wait is what the server asked for. Otherwise it doubles with each attempt.
     *
     * @param  float                  $baseSeconds The wait before the first retry in seconds (for example 1.0);
     *                                             below 0, or NAN, counts as 0
     * @param  int                    $attempt     The 0-based number of the attempt that just failed
     *                                             (for example 0 for the first)
     * @param  ResponseInterface|null $response    The response the attempt failed with, if the server answered
     * @return int                    The wait in microseconds, from 0 to 30,000,000
     */
    public static function delayMicroseconds(float $baseSeconds, int $attempt, ?ResponseInterface $response = null): int
    {
        $retryAfter = $response instanceof ResponseInterface ? RetryAfter::milliseconds($response) : null;

        if (null !== $retryAfter) {
            return $retryAfter * 1000;
        }

        $base = is_nan($baseSeconds) ? 0.0 : max(0.0, $baseSeconds);
        $seconds = min(self::MAX_DELAY_SECONDS, $base * 2.0 ** $attempt);

        return (int) ($seconds * 1_000_000.0);
    }

    /**
     * The number of retries to allow for a chunk, limited to 0 through 10.
     *
     * @param  int $requested The retries the caller asked for (for example 3)
     * @return int The requested retries, raised to 0 or lowered to 10 when outside that range
     */
    public static function retries(int $requested): int
    {
        return max(0, min(self::MAX_RETRIES, $requested));
    }

    /**
     * Whether a chunk that failed with this error may be sent again.
     *
     * @param  Throwable $error What the chunk failed with
     * @return bool      True only for a NetworkException carrying a 409, 429, or 5xx response
     */
    public static function shouldRetry(Throwable $error): bool
    {
        if (! $error instanceof NetworkException) {
            return false;
        }

        $response = $error->response();

        if (! $response instanceof ResponseInterface) {
            return false;
        }

        $status = $response->getStatusCode();

        return 409 === $status || 429 === $status || (500 <= $status && 599 >= $status);
    }
}
