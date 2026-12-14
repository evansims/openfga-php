<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Authentication;

use Nyholm\Psr7\Factory\Psr17Factory;
use OpenFGA\Authentication\{AccessToken, ClientCredentialAuthentication, TokenAuthentication};
use OpenFGA\Events\HttpRequestSentEvent;
use OpenFGA\Exceptions\AuthenticationException;
use OpenFGA\Network\{RequestManager, RequestManagerFactory};
use OpenFGA\Tests\Support\Http\RecordingHttpClient;
use ReflectionParameter;
use SensitiveParameter;

test('the request-sent payload redacts credential headers', function (string $name): void {
    $request = (new Psr17Factory)->createRequest('POST', 'https://fga.example.test/stores/s/check')->withHeader($name, 'SECRET-VALUE')->withHeader('Content-Type', 'application/json');
    $event = new HttpRequestSentEvent($request, 'check');

    expect(json_encode($event->getPayload()))->not->toContain('SECRET-VALUE');
    expect($event->getPayload()['headers']['Content-Type'])->toBe(['application/json']);
    expect($event->getRequest()->getHeaderLine($name))->toBe('SECRET-VALUE');
})->with(['Authorization', 'authorization', 'Proxy-Authorization', 'Cookie']);

test('dumping an authentication object does not print its secret', function (object $subject): void {
    expect(print_r($subject, true))->not->toContain('SECRET-VALUE');
    ob_start();
    var_dump($subject);
    expect(ob_get_clean())->not->toContain('SECRET-VALUE');
})->with([
    fn () => new TokenAuthentication('SECRET-VALUE'),
    fn () => new TokenAuthentication(new AccessToken('SECRET-VALUE', time() + 60)),
    fn () => new AccessToken('SECRET-VALUE', time() + 60),
    fn () => new ClientCredentialAuthentication('id', 'SECRET-VALUE', 'aud', 'iss'),
    function (): ClientCredentialAuthentication {
        $authentication = new ClientCredentialAuthentication('id', 'client-secret', 'aud', 'iss');
        $authentication->handleAuthenticationResponse(RecordingHttpClient::json(200, '{"access_token":"SECRET-VALUE","expires_in":3600}'));

        return $authentication;
    },
    fn () => (new RecordingHttpClient(fn () => RecordingHttpClient::json(200, '{}')))->client(new TokenAuthentication('SECRET-VALUE')),
]);

test('secret parameters are marked sensitive', function (string $class, string $method, string $parameter): void {
    expect((new ReflectionParameter([$class, $method], $parameter))->getAttributes(SensitiveParameter::class))->not->toBeEmpty();
})->with([
    [ClientCredentialAuthentication::class, '__construct', 'clientSecret'],
    [ClientCredentialAuthentication::class, 'tokenUrl', 'issuer'],
    [TokenAuthentication::class, '__construct', 'token'],
    [AccessToken::class, '__construct', 'token'],
    [RequestManager::class, '__construct', 'authorizationHeader'],
    [RequestManagerFactory::class, '__construct', 'authorizationHeader'],
]);

test('dumping a client credentials strategy does not print the issuer credentials', function (string $issuer, string $shown): void {
    $dump = print_r(new ClientCredentialAuthentication('id', 'client-secret', 'aud', $issuer), true);

    expect($dump)->not->toContain('pw')->not->toContain('p/w')->toContain('[issuer] => ' . $shown . "\n");
})->with([
    'whitespace before the scheme' => [' https://user:pw@issuer.example.test/x', 'https://[redacted]@issuer.example.test/x'],
    'slash in the password' => ['https://user:p/w@host', 'https://[redacted]@host'],
    'no scheme before the authority' => ['//user:pw@host', '[redacted]@host'],
    'no credentials' => [" https://issuer.example.test/x\f", 'https://issuer.example.test/x'],
]);

test('an issuer rejected for its credentials keeps them out of the stack trace', function (): void {
    $http = new RecordingHttpClient(fn () => RecordingHttpClient::json(200, '{}'));
    $error = $http->client(new ClientCredentialAuthentication('id', 'client-secret', 'aud', 'https://user:pw@issuer.example.test'))->listStores()->err();

    expect($error)->toBeInstanceOf(AuthenticationException::class);
    expect($error->getTraceAsString())->not->toContain('user:pw');
    expect(json_encode($error->getTrace(), JSON_PARTIAL_OUTPUT_ON_ERROR))->not->toContain('pw@');
    expect($http->requests)->toBe([]);
});
