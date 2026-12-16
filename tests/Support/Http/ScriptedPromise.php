<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Support\Http;

use ArrayObject;
use Closure;
use Http\Promise\Promise;
use LogicException;
use Psr\Http\Message\ResponseInterface;
use Throwable;

/**
 * HTTPlug promise for tests that stays pending until something waits on it.
 *
 * AsyncHttpClient hands one out for each request it sends. wait() logs 'wait N' and,
 * while the promise is pending, asks the client to settle it, which may settle other
 * requests first. The SDK only waits on promises, so then() is not supported.
 */
final class ScriptedPromise implements Promise
{
    private ?Throwable $reason = null;

    private ?ResponseInterface $response = null;

    /**
     * @param int                      $number The 1-based number of the request the promise is for
     * @param ArrayObject<int, string> $log    The log 'wait N' is appended to
     * @param Closure(int): void       $settle Settles the request with the given number, and any listed before it
     */
    public function __construct(
        private readonly int $number,
        private readonly ArrayObject $log,
        private readonly Closure $settle,
    ) {
    }

    /**
     * Fulfil the promise with a response.
     *
     * @param ResponseInterface $response The response wait() returns
     */
    public function fulfil(ResponseInterface $response): void
    {
        $this->response = $response;
    }

    public function getState(): string
    {
        return match (true) {
            null !== $this->response => self::FULFILLED,
            null !== $this->reason => self::REJECTED,
            default => self::PENDING,
        };
    }

    /**
     * Reject the promise with what the request failed with.
     *
     * @param Throwable $reason What wait() throws (for example a TransportException)
     */
    public function reject(Throwable $reason): void
    {
        $this->reason = $reason;
    }

    public function then(?callable $onFulfilled = null, ?callable $onRejected = null): never
    {
        throw new LogicException('ScriptedPromise only supports wait().');
    }

    /**
     * @param bool $unwrap Whether to return the response or throw the rejection reason
     */
    public function wait($unwrap = true): ?ResponseInterface
    {
        $this->log[] = 'wait ' . $this->number;

        if (self::PENDING === $this->getState()) {
            ($this->settle)($this->number);
        }

        if (! $unwrap) {
            return null;
        }

        if ($this->reason instanceof Throwable) {
            throw $this->reason;
        }

        return $this->response;
    }
}
