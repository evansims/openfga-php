<?php

declare(strict_types=1);

namespace OpenFGA\Network;

use const CASE_LOWER;

use DateTimeImmutable;
use DateTimeZone;
use OpenFGA\Exceptions\{NetworkError, NetworkException};
use Override;
use Psr\Http\Client\NetworkExceptionInterface;
use Psr\Http\Message\{RequestInterface, ResponseInterface};
use Throwable;

use function array_change_key_case;
use function in_array;
use function max;
use function min;
use function mt_rand;
use function preg_match;
use function time;

/**
 * Abstract retry handler with exponential backoff, jitter, and circuit breaker integration.
 *
 * This abstract class implements a sophisticated retry strategy for HTTP requests, providing:
 * - Exponential backoff with configurable jitter to prevent thundering herd
 * - Respect for server-provided retry timing via Retry-After and rate limit headers
 * - Circuit breaker integration to prevent cascade failures
 * - Context-aware retry limits based on operation type
 * - Comprehensive logging and monitoring support
 *
 * The retry handler categorizes errors and applies appropriate retry strategies:
 * - Network errors: Fast initial retry with exponential backoff
 * - Rate limits (429): Honor server timing headers, up to 30 seconds
 * - Server errors (5xx): Standard exponential backoff
 * - Maintenance (503): Extended delays for service recovery
 *
 * @see https://aws.amazon.com/builders-library/timeouts-retries-and-backoff-with-jitter/ AWS Retry Guidelines
 */
abstract readonly class AbstractRetryHandler implements RetryHandlerInterface
{
    /**
     * Base delay for exponential backoff in milliseconds.
     */
    private const int BASE_DELAY_MS = 100;

    /**
     * Default maximum number of retry attempts.
     */
    private const int DEFAULT_MAX_RETRIES = 3;

    /**
     * Fast retry delay for network connection issues in milliseconds.
     */
    private const int FAST_RETRY_DELAY_MS = 50;

    /**
     * HTTP methods that are considered idempotent and safe to retry.
     *
     * @var array<string>
     */
    private const array IDEMPOTENT_METHODS = ['GET', 'HEAD', 'PUT', 'DELETE', 'OPTIONS', 'TRACE'];

    /**
     * Jitter factor for randomizing delays (±25%).
     */
    private const float JITTER_FACTOR = 0.25;

    /**
     * Extended delay for maintenance/service unavailable responses in milliseconds.
     */
    private const int MAINTENANCE_DELAY_MS = 5000;

    /**
     * Maximum delay between retry attempts in milliseconds.
     */
    private const int MAX_DELAY_MS = 2000;

    /**
     * Maximum delay taken from a response header in milliseconds.
     */
    private const int MAX_HEADER_DELAY_MS = 30_000;

    /**
     * HTTP status codes that should trigger retry attempts.
     *
     * @var array<int>
     */
    private const array RETRYABLE_STATUS_CODES = [429, 502, 503, 504];

    /**
     * Create a new retry handler with circuit breaker integration.
     *
     * @param CircuitBreakerInterface $circuitBreaker The circuit breaker for tracking endpoint health
     * @param int                     $maxRetries     Maximum number of retry attempts (defaults to 3)
     */
    public function __construct(
        private CircuitBreakerInterface $circuitBreaker,
        private int $maxRetries = self::DEFAULT_MAX_RETRIES,
    ) {
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function executeWithRetry(callable $requestExecutor, RequestInterface $request, string $endpoint): ResponseInterface
    {
        // Check circuit breaker before attempting request
        if (! $this->circuitBreaker->shouldRetry($endpoint)) {
            throw new NetworkException(kind: NetworkError::Unexpected, request: $request, context: ['message' => 'Circuit breaker is open for endpoint']);
        }

        $attempt = 0;

        while ($attempt <= $this->maxRetries) {
            try {
                $response = $requestExecutor();

                // Evaluate response for retry eligibility
                if ($this->shouldRetryResponse($response, $request, $attempt)) {
                    $delay = $this->calculateResponseDelay($response, $attempt);

                    if ($attempt < $this->maxRetries) {
                        $this->sleep($delay);
                    }
                } else {
                    // Success or non-retryable response
                    $statusCode = $response->getStatusCode();

                    if (200 <= $statusCode && 300 > $statusCode) {
                        $this->circuitBreaker->recordSuccess($endpoint);

                        return $response;
                    }

                    // Non-retryable error response
                    $statusCode = $response->getStatusCode();
                    $errorKind = match ($statusCode) {
                        400 => NetworkError::Invalid,
                        401 => NetworkError::Unauthenticated,
                        403 => NetworkError::Forbidden,
                        404 => NetworkError::UndefinedEndpoint,
                        409 => NetworkError::Conflict,
                        422 => NetworkError::Timeout,
                        500 => NetworkError::Server,
                        default => NetworkError::Unexpected,
                    };

                    throw new NetworkException(kind: $errorKind, request: $request, response: $response);
                }
            } catch (NetworkExceptionInterface $networkException) {
                // Handle network-level exceptions (connection errors, timeouts)
                if (! $this->shouldRetryNetworkError($request, $attempt)) {
                    $this->circuitBreaker->recordFailure($endpoint);

                    throw $networkException;
                }

                // Use fast retry for network issues
                $delay = $this->calculateNetworkErrorDelay($attempt);

                if ($attempt < $this->maxRetries) {
                    $this->sleep($delay);
                }
            } catch (Throwable $exception) {
                // Non-network exceptions are generally not retryable
                $this->circuitBreaker->recordFailure($endpoint);

                throw $exception;
            }

            ++$attempt;
        }

        // All retries exhausted
        $this->circuitBreaker->recordFailure($endpoint);

        throw new NetworkException(kind: NetworkError::Unexpected, request: $request, context: ['message' => 'Maximum retry attempts exceeded']);
    }

    /**
     * Suspends execution for the calculated delay period.
     *
     * This abstract method allows subclasses to implement their own sleep mechanism,
     * which is particularly useful for testing with reduced delays.
     *
     * @param int $delayMs Delay duration in milliseconds
     */
    abstract protected function sleep(int $delayMs): void;

    /**
     * Get the base delay for exponential backoff in milliseconds.
     *
     * @return int Base delay in milliseconds
     */
    protected function getBaseDelayMs(): int
    {
        return self::BASE_DELAY_MS;
    }

    /**
     * Get the fast retry delay for network errors in milliseconds.
     *
     * @return int Fast retry delay in milliseconds
     */
    protected function getFastRetryDelayMs(): int
    {
        return self::FAST_RETRY_DELAY_MS;
    }

    /**
     * Get the jitter factor for delay randomization.
     *
     * @return float Jitter factor (0.0 to 1.0)
     */
    protected function getJitterFactor(): float
    {
        return self::JITTER_FACTOR;
    }

    /**
     * Get the maintenance delay for 503 status codes in milliseconds.
     *
     * @return int Maintenance delay in milliseconds
     */
    protected function getMaintenanceDelayMs(): int
    {
        return self::MAINTENANCE_DELAY_MS;
    }

    /**
     * Get the maximum delay between retries in milliseconds.
     *
     * @return int Maximum delay in milliseconds
     */
    protected function getMaxDelayMs(): int
    {
        return self::MAX_DELAY_MS;
    }

    /**
     * Bound a delay read from a response header.
     *
     * The result is never shorter than the backoff for the attempt and never longer
     * than 30 seconds, whatever the header said. It is safe to sleep on because that
     * limit is applied here.
     *
     * @param  int $delayMs The delay the header asked for, in milliseconds
     * @param  int $attempt Current attempt number (0-indexed)
     * @return int Delay in milliseconds
     *
     * @psalm-taint-escape sleep
     */
    private function boundedDelay(int $delayMs, int $attempt): int
    {
        return max($this->calculateExponentialBackoff($attempt), min($delayMs, self::MAX_HEADER_DELAY_MS));
    }

    /**
     * Calculate exponential backoff delay with jitter.
     *
     * Implements exponential backoff with randomized jitter to prevent
     * thundering herd scenarios in distributed systems.
     *
     * @param  int $attempt Current attempt number (0-indexed)
     * @return int Delay in milliseconds
     *
     * @psalm-return int<min, max>
     */
    private function calculateExponentialBackoff(int $attempt): int
    {
        $baseDelay = min($this->getBaseDelayMs() * (int) (2 ** $attempt), $this->getMaxDelayMs());
        $jitter = (int) ((float) $baseDelay * $this->getJitterFactor());

        return $baseDelay + mt_rand(-$jitter, $jitter);
    }

    /**
     * Calculate delay for network error retries.
     *
     * Network errors typically benefit from faster initial retries
     * before falling back to exponential backoff for subsequent attempts.
     *
     * @param  int $attempt Current attempt number (0-indexed)
     * @return int Delay in milliseconds before next retry attempt
     */
    private function calculateNetworkErrorDelay(int $attempt): int
    {
        // Fast retry for first network error attempt
        if (0 === $attempt) {
            return $this->getFastRetryDelayMs();
        }

        // Standard exponential backoff for subsequent attempts
        return $this->calculateExponentialBackoff($attempt);
    }

    /**
     * Calculate retry delay based on HTTP response headers and attempt number.
     *
     * Implements priority-based delay calculation:
     * 1. Retry-After header (highest priority)
     * 2. X-Rate-Limit-Reset header
     * 3. Maintenance delay for 503 responses
     * 4. Exponential backoff with jitter (fallback)
     *
     * A header value that cannot be read is ignored. A delay read from a header is
     * bounded to between the attempt's backoff and 30 seconds.
     *
     * @param  ResponseInterface $response The HTTP response containing delay headers
     * @param  int               $attempt  Current attempt number (0-indexed)
     * @return int               Delay in milliseconds before next retry attempt
     */
    private function calculateResponseDelay(ResponseInterface $response, int $attempt): int
    {
        $headers = array_change_key_case($response->getHeaders(), CASE_LOWER);

        // Priority 1: Retry-After header (RFC 7231)
        $delay = isset($headers['retry-after'][0]) ? $this->parseRetryAfter($headers['retry-after'][0]) : null;

        if (null !== $delay) {
            return $this->boundedDelay($delay, $attempt);
        }

        // Priority 2: X-Rate-Limit-Reset header (common rate limit pattern)
        $delay = isset($headers['x-rate-limit-reset'][0])
            ? $this->parseRateLimitReset($headers['x-rate-limit-reset'][0])
            : null;

        if (null !== $delay && 0 < $delay) {
            return $this->boundedDelay($delay, $attempt);
        }

        // Priority 3: Special handling for maintenance status
        $statusCode = $response->getStatusCode();

        if (503 === $statusCode) {
            // Service unavailable - use longer delay
            return $this->getMaintenanceDelayMs();
        }

        // Default: Exponential backoff with jitter
        return $this->calculateExponentialBackoff($attempt);
    }

    /**
     * Parse an X-Rate-Limit-Reset header value.
     *
     * Accepts 1 to 10 ASCII digits, read as a Unix timestamp in seconds.
     *
     * @param  string   $resetTime The X-Rate-Limit-Reset header value
     * @return int|null Milliseconds until the reset time (negative once it has passed), or null if unreadable
     */
    private function parseRateLimitReset(string $resetTime): ?int
    {
        if (1 !== preg_match('/\A[0-9]{1,10}\z/', $resetTime)) {
            return null;
        }

        return ((int) $resetTime - time()) * 1000;
    }

    /**
     * Parse a Retry-After header value.
     *
     * Accepts delay-seconds as 1 to 9 ASCII digits, or an HTTP date in the IMF-fixdate
     * format of RFC 9110 (for example `Sun, 06 Nov 1994 08:49:37 GMT`).
     *
     * @param  string   $retryAfter The Retry-After header value
     * @return int|null Delay in milliseconds (negative for a date in the past), or null if unreadable
     */
    private function parseRetryAfter(string $retryAfter): ?int
    {
        if (1 === preg_match('/\A[0-9]{1,9}\z/', $retryAfter)) {
            return (int) $retryAfter * 1000;
        }

        $imfFixdate = '/\A[A-Za-z]{3}, [0-9]{2} [A-Za-z]{3} [0-9]{4} [0-9]{2}:[0-9]{2}:[0-9]{2} GMT\z/';

        if (1 !== preg_match($imfFixdate, $retryAfter)) {
            return null;
        }

        $format = 'D, d M Y H:i:s \G\M\T';
        $date = DateTimeImmutable::createFromFormat('!' . $format, $retryAfter, new DateTimeZone('UTC'));

        if (false === $date || $date->format($format) !== $retryAfter) {
            return null;
        }

        return ($date->getTimestamp() - time()) * 1000;
    }

    /**
     * Determine if a network error should trigger a retry attempt.
     *
     * Evaluates network-level exceptions to determine retry eligibility.
     * Network errors are generally retryable unless they indicate
     * permanent connectivity issues.
     *
     * @param  RequestInterface $request The original request for context
     * @param  int              $attempt Current attempt number (0-indexed)
     * @return bool             True if the request should be retried, false otherwise
     */
    private function shouldRetryNetworkError(RequestInterface $request, int $attempt): bool
    {
        // Don't retry if we've reached max attempts
        if ($attempt >= $this->maxRetries) {
            return false;
        }

        // For non-idempotent methods, be more conservative with network retries
        if (! in_array($request->getMethod(), self::IDEMPOTENT_METHODS, true)) {
            // Only retry the first attempt for non-idempotent methods
            return 0 === $attempt;
        }

        return true;
    }

    /**
     * Determine if an HTTP response should trigger a retry attempt.
     *
     * Evaluates the HTTP response status code and request method to determine
     * if the request should be retried. Considers idempotency requirements
     * and server response codes.
     *
     * @param  ResponseInterface $response The HTTP response to evaluate
     * @param  RequestInterface  $request  The original request for context
     * @param  int               $attempt  Current attempt number (0-indexed)
     * @return bool              True if the request should be retried, false otherwise
     */
    private function shouldRetryResponse(ResponseInterface $response, RequestInterface $request, int $attempt): bool
    {
        $statusCode = $response->getStatusCode();

        // Don't retry if we've reached max attempts
        if ($attempt >= $this->maxRetries) {
            return false;
        }

        // Only retry specific status codes
        if (! in_array($statusCode, self::RETRYABLE_STATUS_CODES, true)) {
            return false;
        }

        // For non-idempotent methods, only retry on specific conditions
        if (! in_array($request->getMethod(), self::IDEMPOTENT_METHODS, true)) {
            // Only retry 429 (rate limit) for non-idempotent methods
            return 429 === $statusCode;
        }

        return true;
    }
}
