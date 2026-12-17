<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Context;

use OpenFGA\{ClientInterface, Messages};
use OpenFGA\Context\{ClientResolver, Context};
use OpenFGA\Exceptions\{ClientError, ClientException};

use function OpenFGA\trans;

test('resolve returns the client it is given', function (): void {
    $client = $this->createStub(ClientInterface::class);
    $contextClient = $this->createStub(ClientInterface::class);

    expect(ClientResolver::resolve($client))->toBe($client);
    expect(
        Context::with(static fn (): ClientInterface => ClientResolver::resolve($client), client: $contextClient),
    )->toBe($client);
});

test('resolve returns the context client when given none', function (): void {
    $client = $this->createStub(ClientInterface::class);

    expect(Context::with(static fn (): ClientInterface => ClientResolver::resolve(null), client: $client))->toBe(
        $client,
    );
});

test('resolve without a client or a context throws a configuration error that says what to do', function (): void {
    expect(
        static fn (): ClientInterface => ClientResolver::resolve(null),
    )->toThrow(function (ClientException $exception): void {
        expect($exception->kind())->toBe(ClientError::Configuration);
        expect($exception->getMessage())->toBe(trans(Messages::HELPER_CLIENT_MISSING));
    });
});
