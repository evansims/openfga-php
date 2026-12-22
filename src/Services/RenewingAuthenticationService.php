<?php

declare(strict_types=1);

namespace OpenFGA\Services;

use Fiber;
use LogicException;
use OpenFGA\Authentication\ClientCredentialAuthentication;
use OpenFGA\Network\RequestContext;
use Override;
use Psr\Http\Message\{ResponseInterface as HttpResponseInterface, StreamFactoryInterface};
use SensitiveParameter;
use WeakMap;

/**
 * Authentication service that can replace a client credentials token the API server refused.
 *
 * An issuer can revoke a token long before it expires. Without this, a worker that holds
 * such a token would fail every call until the expiry it was given. The service hands out
 * headers exactly as the service it wraps does, and lets the request manager discard the
 * token behind a 401 so that the next header carries a new one. It allows that once per
 * SDK call, so a server that refuses every token costs one extra request, not a loop.
 *
 * @internal Only Client builds this, around the authentication service it creates for client credentials
 */
final readonly class RenewingAuthenticationService implements AuthenticationServiceInterface
{
    /**
     * Whether the call each Fiber is making has renewed the token, keyed by the Fiber, or by this service outside one.
     *
     * @var WeakMap<object, bool>
     */
    private WeakMap $renewed;

    /**
     * Create a service that renews the token of a client credentials strategy.
     *
     * @param AuthenticationServiceInterface $service        The service that produces the headers from the strategy
     * @param ClientCredentialAuthentication $authentication The strategy whose token is discarded when it is refused
     */
    public function __construct(
        private AuthenticationServiceInterface $service,
        private ClientCredentialAuthentication $authentication,
    ) {
        /** @var WeakMap<object, bool> $renewed */
        $renewed = new WeakMap;
        $this->renewed = $renewed;
    }

    /**
     * Run one SDK call, which may renew the token once.
     *
     * A call made while another runs in the same Fiber, such as one from an event listener,
     * may renew the token once itself and leaves the outer call's allowance as it was.
     *
     * @template T
     *
     * @param  callable(): T $call The work of the call
     * @return T             What the work returns
     */
    public function duringCall(callable $call): mixed
    {
        $caller = $this->caller();
        $outer = $this->renewed[$caller] ?? null;
        $this->renewed[$caller] = false;

        try {
            return $call();
        } finally {
            if (null === $outer) {
                unset($this->renewed[$caller]);
            } else {
                $this->renewed[$caller] = $outer;
            }
        }
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getAuthorizationHeader(
        StreamFactoryInterface $streamFactory,
        ?callable $requestSender = null,
    ): ?string {
        return $this->service->getAuthorizationHeader($streamFactory, $requestSender);
    }

    /**
     * Discard the token behind a refused header, unless this call has already renewed one.
     *
     * When the strategy holds another token by now, because another call renewed it, that
     * token is kept and is what the next header carries.
     *
     * @param string $refused The Authorization header the server answered with 401 (for example 'Bearer abc')
     *
     * @throws LogicException If the held token's value is not a string
     *
     * @return bool True when the request should be sent again with a new header; false when this call has renewed
     *              the token before, or no call is running
     */
    public function renew(#[SensitiveParameter] string $refused): bool
    {
        $caller = $this->caller();

        if ($this->renewed[$caller] ?? true) {
            return false;
        }

        $this->renewed[$caller] = true;

        if ($this->authentication->getAuthorizationHeader() === $refused) {
            $this->authentication->clearToken();
        }

        return true;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function sendAuthenticationRequest(
        #[SensitiveParameter]
        RequestContext $context,
        callable $requestSender,
    ): HttpResponseInterface {
        return $this->service->sendAuthenticationRequest($context, $requestSender);
    }

    /**
     * Name whoever is making the current call.
     *
     * @return object The running Fiber, or this service outside any Fiber
     */
    private function caller(): object
    {
        return Fiber::getCurrent() ?? $this;
    }
}
