<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\AuthZen\Requests;

use Nyholm\Psr7\Factory\Psr17Factory;
use OpenFGA\AuthZen\Requests\{ConfigurationRequest, ConfigurationRequestInterface};
use OpenFGA\Exceptions\ClientException;
use OpenFGA\Messages;
use OpenFGA\Network\RequestMethod;
use OpenFGA\Translation\Translator;

describe('ConfigurationRequest', function (): void {
    test('implements ConfigurationRequestInterface', function (): void {
        expect(new ConfigurationRequest('store-1'))->toBeInstanceOf(ConfigurationRequestInterface::class);
    });

    test('returns the store it was given', function (): void {
        expect((new ConfigurationRequest('store-1'))->getStore())->toBe('store-1');
    });

    test('gets the store configuration without a body or headers', function (): void {
        $context = (new ConfigurationRequest('store-1'))->getRequest(new Psr17Factory);

        expect($context->getMethod())->toBe(RequestMethod::GET);
        expect($context->getUrl())->toBe('/.well-known/authzen-configuration/store-1');
        expect($context->getBody())->toBeNull();
        expect($context->getHeaders())->toBe([]);
        expect($context->useApiUrl())->toBeTrue();
        expect($context->isResendable())->toBeTrue();
    });

    test('encodes the store ID as one path segment', function (): void {
        $context = (new ConfigurationRequest('a/b'))->getRequest(new Psr17Factory);

        expect($context->getUrl())->toBe('/.well-known/authzen-configuration/a%2Fb');
    });

    test('rejects an empty store ID', function (): void {
        new ConfigurationRequest('');
    })->throws(ClientException::class, Translator::trans(Messages::REQUEST_STORE_ID_EMPTY));

    test('rejects a dot segment as the store ID', function (): void {
        new ConfigurationRequest('.');
    })->throws(ClientException::class, Translator::trans(Messages::REQUEST_STORE_ID_INVALID));
});
