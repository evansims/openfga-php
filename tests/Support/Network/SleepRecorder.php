<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Support\Network;

use Nyholm\Psr7\Factory\Psr17Factory;
use OpenFGA\Network\{ExponentialBackoffRetryStrategy, RequestManager};
use OpenFGA\Tests\Support\Http\RecordingHttpClient;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;

use function array_sum;
use function usleep;

/**
 * Stands in for the request manager's sleep, so tests can add up long waits without waiting.
 *
 * usleep.php, which tests/Pest.php loads, defines OpenFGA\Network\usleep(), which the request
 * manager calls in place of PHP's own. Between start() and stop() each wait is recorded and
 * returns at once. Outside them it sleeps as usual, so other tests are unaffected.
 */
final class SleepRecorder
{
    /**
     * Whether a request manager's wait has reached the recorder in this process.
     */
    private static bool $inEffect = false;

    /**
     * The waits recorded since start(), in milliseconds, or null while not recording.
     *
     * @var list<int>|null
     */
    private static ?array $waits = null;

    /**
     * Record a wait, or make it when not recording.
     *
     * @param int $microseconds The wait the request manager asked for (for example 30000000)
     */
    public static function sleep(int $microseconds): void
    {
        if (null === self::$waits) {
            usleep($microseconds);

            return;
        }

        self::$waits[] = intdiv($microseconds, 1000);
    }

    /**
     * Start recording with no waits.
     *
     * Until a wait has reached the recorder in this process, this first makes a request manager
     * wait for 1 ms, so a test whose long waits would be real fails here instead of sleeping.
     *
     * @throws RuntimeException If the request manager's wait did not reach the recorder
     */
    public static function start(): void
    {
        self::$waits = [];

        if (self::$inEffect) {
            return;
        }

        self::waitOnce();
        self::$inEffect = [1] === self::$waits;

        if (! self::$inEffect) {
            self::$waits = null;

            throw new RuntimeException('The usleep() override is not in effect: RequestManager really slept instead of reaching SleepRecorder. Either src/Network/RequestManager.php imports usleep ("use function usleep;"), or tests/Support/Network/usleep.php was loaded after RequestManager first waited in this process; tests/Pest.php must load it directly after the autoloader.');
        }

        self::$waits = [];
    }

    /**
     * Stop recording and sleep as usual again.
     */
    public static function stop(): void
    {
        self::$waits = null;
    }

    /**
     * Add up the waits recorded since start().
     *
     * @return int The total in milliseconds (for example 90000)
     */
    public static function total(): int
    {
        return (int) array_sum(self::$waits ?? []);
    }

    /**
     * Make a request manager wait for 1 ms between two refused responses.
     */
    private static function waitOnce(): void
    {
        $factory = new Psr17Factory;

        (new RequestManager(
            url: 'https://fga.example.test',
            maxRetries: 1,
            httpClient: new RecordingHttpClient(
                static fn (): ResponseInterface => RecordingHttpClient::json(429, '{}'),
            ),
            retryStrategy: new ExponentialBackoffRetryStrategy(initialDelayMs: 1, jitterFactor: 0.0),
        ))->send($factory->createRequest('GET', 'https://fga.example.test/stores'));
    }
}
