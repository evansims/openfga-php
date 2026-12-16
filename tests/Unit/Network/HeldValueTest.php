<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Network;

use LogicException;
use Nyholm\Psr7\Factory\Psr17Factory;
use OpenFGA\Network\{HeldValue, PsrHttpClient};
use OpenFGA\Tests\Support\Http\RecordingHttpClient;
use SensitiveParameterValue;

test('each reader returns the held value of its type', function (): void {
    $psrClient = new RecordingHttpClient(fn () => RecordingHttpClient::json(200, '{}'));
    $wrapper = new PsrHttpClient($psrClient);
    $request = (new Psr17Factory)->createRequest('GET', 'https://fga.example.test/stores');

    expect(HeldValue::string(new SensitiveParameterValue('Bearer abc')))->toBe('Bearer abc');
    expect(HeldValue::psrClient(new SensitiveParameterValue($psrClient)))->toBe($psrClient);
    expect(HeldValue::httpClient(new SensitiveParameterValue($wrapper)))->toBe($wrapper);
    expect(HeldValue::request(new SensitiveParameterValue($request)))->toBe($request);
});

test('each reader throws for a held value of another type', function (string $reader, mixed $held): void {
    expect(fn () => HeldValue::{$reader}(new SensitiveParameterValue($held)))->toThrow(LogicException::class);
})->with([
    'string() given an int' => ['string', 5],
    'psrClient() given a string' => ['psrClient', 'not a client'],
    'httpClient() given a PSR-18 client' => [
        'httpClient',
        new RecordingHttpClient(fn () => RecordingHttpClient::json(200, '{}')),
    ],
    'request() given null' => ['request', null],
]);
