<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Services;

use Fiber;
use Nyholm\Psr7\Factory\Psr17Factory;
use OpenFGA\Authentication\ClientCredentialAuthentication;
use OpenFGA\Network\{RequestContext, RequestMethod};
use OpenFGA\Services\{AuthenticationService, RenewingAuthenticationService};
use OpenFGA\Tests\Support\Http\RecordingHttpClient;
use RuntimeException;

beforeEach(function (): void {
    $this->strategy = new ClientCredentialAuthentication('client-id', 'secret', 'audience', 'issuer.example.test');
    $this->strategy->handleAuthenticationResponse(
        RecordingHttpClient::json(200, '{"access_token":"token-1","expires_in":3600}'),
    );
    $this->service = new RenewingAuthenticationService(new AuthenticationService($this->strategy), $this->strategy);
});

test('it hands out the header and sends token requests as the service it wraps', function (): void {
    $response = RecordingHttpClient::json(200, '{}');
    $context = new RequestContext(RequestMethod::POST, 'https://issuer.example.test/oauth/token', useApiUrl: false);

    expect($this->service->getAuthorizationHeader(new Psr17Factory))->toBe('Bearer token-1');
    expect($this->service->sendAuthenticationRequest($context, static fn () => $response))->toBe($response);
});

test('a token is not renewed outside a call', function (): void {
    expect($this->service->renew('Bearer token-1'))->toBeFalse();
    expect($this->strategy->getToken())->not->toBeNull();
});

test('a token is renewed once per call, also after a call that threw', function (): void {
    $renewTwice = fn (): array => [
        $this->service->renew('Bearer token-1'),
        $this->service->renew('Bearer token-1'),
    ];

    expect($this->service->duringCall($renewTwice))->toBe([true, false]);
    expect($this->strategy->getToken())->toBeNull();
    expect(fn () => $this->service->duringCall(static fn () => throw new RuntimeException('stop')))
        ->toThrow(RuntimeException::class, 'stop');
    expect($this->service->renew('Bearer token-1'))->toBeFalse();
    expect($this->service->duringCall($renewTwice))->toBe([true, false]);
});

test('calls in different Fibers each have their own renewal', function (): void {
    $call = fn (): bool => $this->service->duringCall(function (): bool {
        Fiber::suspend();

        return $this->service->renew('Bearer token-1');
    });
    $first = new Fiber($call);
    $second = new Fiber($call);
    $first->start();
    $second->start();
    $first->resume();
    $second->resume();

    expect([$first->getReturn(), $second->getReturn()])->toBe([true, true]);
});
