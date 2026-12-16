<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Support\Http;

use ArrayObject;
use Closure;
use Http\Client\HttpAsyncClient;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\{RequestInterface, ResponseInterface};
use Throwable;

use function count;
use function in_array;

/**
 * PSR-18 and HTTPlug async client for tests that scripts each request's outcome and logs every send and wait.
 *
 * sendAsyncRequest() records the request, logs 'send N' and returns a ScriptedPromise that
 * stays pending until something waits on it, so a test can tell whether every request went
 * out before the first wait. The handler decides each outcome from the request and its
 * 1-based number: a response fulfils the promise, and a throw rejects it with what was
 * thrown, such as a PSR-18 TransportException or an HTTPlug NetworkException. Settling a
 * request logs 'settle N'.
 *
 * Request numbers in $settleFirst are settled, in that order, before whichever promise is
 * waited on, so responses can arrive out of order. Request numbers in $throwOnSend run the
 * handler inside sendAsyncRequest() itself, so what it throws escapes the send. sendRequest()
 * answers at once and logs 'sync N'. Pass an ArrayObject shared with another double, such
 * as SpanRecordingTelemetry, to interleave their entries in one log.
 */
final class AsyncHttpClient implements ClientInterface, HttpAsyncClient
{
    /**
     * @var ArrayObject<int, string>
     */
    public readonly ArrayObject $log;

    /**
     * @var list<RequestInterface>
     */
    public array $requests = [];

    /**
     * @var array<int, ScriptedPromise>
     */
    private array $promises = [];

    /**
     * @param Closure(RequestInterface, int): ResponseInterface $handler     Decides each outcome; its second argument is the 1-based request number
     * @param list<int>                                         $settleFirst Request numbers settled, in this order, before the promise waited on
     * @param list<int>                                         $throwOnSend Request numbers whose handler runs during sendAsyncRequest()
     * @param ArrayObject<int, string>|null                     $log         The log to append to, or null for a new one
     */
    public function __construct(
        private readonly Closure $handler,
        private readonly array $settleFirst = [],
        private readonly array $throwOnSend = [],
        ?ArrayObject $log = null,
    ) {
        $this->log = $log ?? new ArrayObject;
    }

    /**
     * Record the request and return a promise for it that settles when waited on.
     *
     * @param RequestInterface $request The outgoing request
     */
    public function sendAsyncRequest(RequestInterface $request): ScriptedPromise
    {
        $this->requests[] = $request;
        $number = count($this->requests);
        $this->log[] = 'send ' . $number;

        $promise = new ScriptedPromise($number, $this->log, $this->settleThrough(...));
        $this->promises[$number] = $promise;

        if (in_array($number, $this->throwOnSend, true)) {
            $promise->fulfil(($this->handler)($request, $number));
        }

        return $promise;
    }

    /**
     * Record the request and answer with the handler's response at once.
     *
     * @param RequestInterface $request The outgoing request
     */
    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $this->requests[] = $request;
        $number = count($this->requests);
        $this->log[] = 'sync ' . $number;

        return ($this->handler)($request, $number);
    }

    /**
     * Settle one pending request with the handler's outcome.
     *
     * @param int $number The 1-based request number
     */
    private function settle(int $number): void
    {
        $promise = $this->promises[$number] ?? null;

        if (null === $promise || ScriptedPromise::PENDING !== $promise->getState()) {
            return;
        }

        $this->log[] = 'settle ' . $number;

        try {
            $promise->fulfil(($this->handler)($this->requests[$number - 1], $number));
        } catch (Throwable $reason) {
            $promise->reject($reason);
        }
    }

    /**
     * Settle the requests listed in $settleFirst until the given one is settled, then that one.
     *
     * @param int $number The 1-based number of the request waited on
     */
    private function settleThrough(int $number): void
    {
        foreach ([...$this->settleFirst, $number] as $next) {
            if (ScriptedPromise::PENDING !== $this->promises[$number]->getState()) {
                return;
            }

            $this->settle($next);
        }
    }
}
