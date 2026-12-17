<?php

declare(strict_types=1);

namespace OpenFGA\Observability;

use Generator;
use OpenFGA\Models\{AuthorizationModelInterface, StoreInterface};
use OpenFGA\Results\{FailureInterface, Success, SuccessInterface};
use OpenFGA\Services\{TelemetryContext, TelemetryServiceInterface};
use Throwable;

/**
 * Run one client call as a recorded telemetry operation.
 *
 * The recorder starts the operation before the call and ends it exactly once with the
 * call's outcome: a Success, a Failure, or a throw. A streamed result ends its operation
 * when the stream is read to its end, fails while being read, or is dropped unfinished.
 * The operation's span is the active span only while the call runs, so your code that
 * reads a stream, and the calls it makes, are not inside it. Telemetry never changes the
 * call's result: anything the telemetry service, its provider or an operation event
 * listener throws while the operation starts or ends is dropped.
 *
 * @internal Only the client calls this, to record each of its calls
 */
final class OperationRecorder
{
    private bool $ended = false;

    /**
     * @param TelemetryServiceInterface $telemetry The telemetry service that started the operation
     * @param TelemetryContext          $context   The started operation's context
     */
    private function __construct(
        private readonly TelemetryServiceInterface $telemetry,
        private readonly TelemetryContext $context,
    ) {
    }

    /**
     * End the operation as a success when it has not ended yet.
     *
     * A stream that is dropped before it is read to its end, or before it is read at all,
     * ends its operation here.
     */
    public function __destruct()
    {
        $this->end(null);
    }

    /**
     * Run a call as a recorded operation and return its result unchanged.
     *
     * When the call returns or throws, the operation's span stops being the active span,
     * even when a stream it returned keeps the operation open.
     *
     * @param callable(): TelemetryServiceInterface           $telemetry Gives the client's telemetry service
     * @param TelemetryInterface|null                         $provider  The client's telemetry provider, if any
     * @param string                                          $operation The operation name (for example 'check')
     * @param StoreInterface|string                           $store     The store the call targets, or '' for none
     * @param AuthorizationModelInterface|string|null         $model     The model the call targets, if any
     * @param callable(): (FailureInterface|SuccessInterface) $call      The call to run
     *
     * @throws Throwable What the call throws, after the operation is recorded as failed
     *
     * @return FailureInterface|SuccessInterface The call's result, with a stream wrapped to end the operation
     */
    public static function record(
        callable $telemetry,
        ?TelemetryInterface $provider,
        string $operation,
        StoreInterface | string $store,
        AuthorizationModelInterface | string | null $model,
        callable $call,
    ): FailureInterface | SuccessInterface {
        try {
            $service = $telemetry();
            $context = $service->startOperation($operation, $store, $model);
        } catch (Throwable) {
            return $call();
        }

        $recorder = new self($service, $context);

        try {
            $result = $call();
        } catch (Throwable $throwable) {
            $recorder->end($throwable);

            throw $throwable;
        } finally {
            self::deactivate($provider, $context);
        }

        if ($result instanceof FailureInterface) {
            $recorder->end($result->err());

            return $result;
        }

        /** @var mixed $value */
        $value = $result->val();

        if ($value instanceof Generator) {
            return new Success($recorder->stream($value));
        }

        $recorder->end(null, $value);

        return $result;
    }

    /**
     * Stop the operation's span being the active span, leaving it open, and drop anything that throws.
     *
     * Only an OpenTelemetryProvider makes the operation span active, so any other provider
     * is left alone.
     *
     * @param TelemetryInterface|null $provider The client's telemetry provider, if any
     * @param TelemetryContext        $context  The started operation's context
     */
    private static function deactivate(?TelemetryInterface $provider, TelemetryContext $context): void
    {
        if (! $provider instanceof OpenTelemetryProvider) {
            return;
        }

        try {
            $provider->detachOperation($context->span);
        } catch (Throwable) {
        }
    }

    /**
     * Record the operation's outcome once, dropping anything telemetry throws.
     *
     * @param Throwable|null $error The error the operation failed with, or null when it succeeded
     * @param mixed          $value The successful result to record
     */
    private function end(?Throwable $error, mixed $value = null): void
    {
        if ($this->ended) {
            return;
        }

        $this->ended = true;

        try {
            if ($error instanceof Throwable) {
                $this->telemetry->recordFailure($this->context, $error);
            } else {
                $this->telemetry->recordSuccess($this->context, $value);
            }
        } catch (Throwable) {
        }
    }

    /**
     * Pass a stream through, ending the operation when the stream ends or fails.
     *
     * @param Generator<mixed, mixed, mixed, mixed> $inner The stream the call returned
     *
     * @throws Throwable What reading the stream throws, after the operation is recorded as failed
     *
     * @return Generator<mixed, mixed, mixed, mixed> The same items and keys, and what the stream returns
     */
    private function stream(Generator $inner): Generator
    {
        try {
            /** @var mixed $returned */
            $returned = yield from $inner;
        } catch (Throwable $throwable) {
            $this->end($throwable);

            throw $throwable;
        }

        $this->end(null);

        return $returned;
    }
}
