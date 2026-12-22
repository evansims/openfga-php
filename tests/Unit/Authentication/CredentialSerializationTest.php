<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Authentication;

use Nyholm\Psr7\Factory\Psr17Factory;
use OpenFGA\Authentication\{AccessToken, ClientCredentialAuthentication, TokenAuthentication};
use OpenFGA\Tests\Support\Authentication\ForeignAccessToken;
use OpenFGA\Tests\Support\Http\RecordingHttpClient;
use Throwable;
use UnexpectedValueException;

use function print_r;
use function serialize;
use function str_replace;
use function str_starts_with;
use function time;
use function unserialize;

/**
 * Turn a payload written with \0 for each NUL byte into the payload itself.
 *
 * PHP's default serialization keys a private property as NUL, the class name, NUL and the
 * property name, which is how 1.6.1 serialized the authentication classes.
 *
 * @param  string $payload The payload with each NUL byte written as the two characters \0
 * @return string The payload with real NUL bytes
 */
function payloadWithNulBytes(string $payload): string
{
    return str_replace('\\0', "\0", $payload);
}

/**
 * Describe the token request a client credentials strategy would send next.
 *
 * @param  ClientCredentialAuthentication $strategy The strategy to ask
 * @return array{string, string}|null     The request's URL and body, or null when it holds a usable token
 */
function tokenRequestOf(ClientCredentialAuthentication $strategy): ?array
{
    $request = $strategy->getAuthenticationRequest(new Psr17Factory);

    return null === $request ? null : [$request->getUrl(), (string) $request->getBody()];
}

test('an access token survives serialize and unserialize', function (int $expires, bool $expired): void {
    $copy = unserialize(serialize(new AccessToken('SECRET-VALUE', $expires, 'read')));

    expect($copy)->toBeInstanceOf(AccessToken::class);
    expect($copy->getToken())->toBe('SECRET-VALUE');
    expect($copy->getExpires())->toBe($expires);
    expect($copy->getScope())->toBe('read');
    expect($copy->isExpired())->toBe($expired);
})->with([
    'unexpired' => [fn () => time() + 60, false],
    'expired' => [fn () => time() - 60, true],
]);

test('a token strategy survives serialize and unserialize', function (TokenAuthentication $strategy): void {
    $copy = unserialize(serialize($strategy));

    expect($copy)->toBeInstanceOf(TokenAuthentication::class);
    expect($copy->getAuthorizationHeader())->toBe('Bearer SECRET-VALUE');
    expect($copy->getAuthorizationHeader())->toBe($strategy->getAuthorizationHeader());
})->with([
    'a string token' => fn () => new TokenAuthentication('SECRET-VALUE'),
    'a token object' => fn () => new TokenAuthentication(new AccessToken('SECRET-VALUE', time() + 60)),
    'a token object of your own' => fn () => new TokenAuthentication(new ForeignAccessToken),
]);

test('a client credentials strategy survives serialize and unserialize', function (bool $fetched): void {
    $strategy = new ClientCredentialAuthentication('client-id', 'SECRET-VALUE', 'aud', 'https://auth.example');

    if ($fetched) {
        $strategy->handleAuthenticationResponse(
            RecordingHttpClient::json(200, '{"access_token":"FETCHED-TOKEN","expires_in":3600}'),
        );
    }

    $copy = unserialize(serialize($strategy));

    expect($copy)->toBeInstanceOf(ClientCredentialAuthentication::class);
    expect($copy->getAuthorizationHeader())->toBe($fetched ? 'Bearer FETCHED-TOKEN' : null);
    expect($copy->getAuthorizationHeader())->toBe($strategy->getAuthorizationHeader());
    expect(tokenRequestOf($copy))->toBe(tokenRequestOf($strategy));

    $copy->clearToken();
    $strategy->clearToken();

    expect(tokenRequestOf($copy))->toBe(tokenRequestOf($strategy));
    expect(tokenRequestOf($copy)[1])->toContain('client_secret=SECRET-VALUE');
})->with([
    'without a fetched token' => false,
    'with a fetched token' => true,
]);

test('a client credentials strategy keeps its audience and scope through serialize and unserialize', function (
    ?string $audience,
    ?string $scope,
): void {
    $strategy = new ClientCredentialAuthentication('id', 'SECRET-VALUE', $audience, 'https://auth.example', $scope);

    $copy = unserialize(serialize($strategy));

    expect($copy)->toBeInstanceOf(ClientCredentialAuthentication::class);
    expect($copy->__debugInfo())->toBe($strategy->__debugInfo());
    expect(tokenRequestOf($copy))->toBe(tokenRequestOf($strategy));
})->with([
    'an audience alone' => ['https://api.fga.example', null],
    'a scope alone' => [null, 'openfga.read openfga.write'],
    'both' => ['https://api.fga.example', 'openfga.read'],
    'neither' => [null, null],
]);

test('a client credentials strategy serialized by 1.7 has no scope once restored', function (): void {
    $strategy = unserialize(
        'O:53:"OpenFGA\Authentication\ClientCredentialAuthentication":6:{s:8:"clientId";s:9:"client-id";'
        . 's:12:"clientSecret";s:12:"SECRET-VALUE";s:8:"audience";s:23:"https://api.fga.example";'
        . 's:6:"issuer";s:20:"https://auth.example";s:5:"token";N;s:9:"refreshAt";N;}',
    );

    expect($strategy)->toBeInstanceOf(ClientCredentialAuthentication::class);
    expect($strategy->__debugInfo()['scope'])->toBeNull();
    expect(tokenRequestOf($strategy))->toBe([
        'https://auth.example/oauth/token',
        'grant_type=client_credentials&client_id=client-id&client_secret=SECRET-VALUE'
        . '&audience=https%3A%2F%2Fapi.fga.example',
    ]);
});

test('an access token serialized by 1.6.1 still unserializes', function (): void {
    $token = unserialize(payloadWithNulBytes(
        'O:34:"OpenFGA\Authentication\AccessToken":3:{'
        . 's:41:"\0OpenFGA\Authentication\AccessToken\0token";s:12:"SECRET-VALUE";'
        . 's:43:"\0OpenFGA\Authentication\AccessToken\0expires";i:4102444800;'
        . 's:41:"\0OpenFGA\Authentication\AccessToken\0scope";s:4:"read";}',
    ));

    expect($token)->toBeInstanceOf(AccessToken::class);
    expect($token->getToken())->toBe('SECRET-VALUE');
    expect($token->getExpires())->toBe(4102444800);
    expect($token->getScope())->toBe('read');
    expect($token->isExpired())->toBeFalse();
});

test('a token strategy serialized by 1.6.1 still unserializes', function (string $payload): void {
    $strategy = unserialize(payloadWithNulBytes($payload));

    expect($strategy)->toBeInstanceOf(TokenAuthentication::class);
    expect($strategy->getAuthorizationHeader())->toBe('Bearer SECRET-VALUE');
})->with([
    'a string token' => 'O:42:"OpenFGA\Authentication\TokenAuthentication":1:{'
        . 's:49:"\0OpenFGA\Authentication\TokenAuthentication\0token";s:12:"SECRET-VALUE";}',
    'a token object' => 'O:42:"OpenFGA\Authentication\TokenAuthentication":1:{'
        . 's:49:"\0OpenFGA\Authentication\TokenAuthentication\0token";'
        . 'O:34:"OpenFGA\Authentication\AccessToken":3:{'
        . 's:41:"\0OpenFGA\Authentication\AccessToken\0token";s:12:"SECRET-VALUE";'
        . 's:43:"\0OpenFGA\Authentication\AccessToken\0expires";i:4102444800;'
        . 's:41:"\0OpenFGA\Authentication\AccessToken\0scope";N;}}',
]);

test('a client credentials strategy serialized by 1.6.1 still unserializes', function (
    string $state,
    ?string $header,
): void {
    $prefix = '\0OpenFGA\Authentication\ClientCredentialAuthentication\0';
    $fetchedToken = 'O:34:"OpenFGA\Authentication\AccessToken":3:{'
        . 's:41:"\0OpenFGA\Authentication\AccessToken\0token";s:13:"FETCHED-TOKEN";'
        . 's:43:"\0OpenFGA\Authentication\AccessToken\0expires";i:4102444800;'
        . 's:41:"\0OpenFGA\Authentication\AccessToken\0scope";N;}';
    $fields = [
        'not fetched' => 's:64:"' . $prefix . 'refreshAt";N;s:60:"' . $prefix . 'token";N;',
        'fetched' => 's:64:"' . $prefix . 'refreshAt";i:4102444790;s:60:"' . $prefix . 'token";' . $fetchedToken,
        'fetched without refreshAt' => 's:60:"' . $prefix . 'token";' . $fetchedToken,
    ][$state];
    $count = 'fetched without refreshAt' === $state ? 5 : 6;

    $strategy = unserialize(payloadWithNulBytes(
        'O:53:"OpenFGA\Authentication\ClientCredentialAuthentication":' . $count . ':{' . $fields
        . 's:63:"' . $prefix . 'clientId";s:9:"client-id";'
        . 's:67:"' . $prefix . 'clientSecret";s:12:"SECRET-VALUE";'
        . 's:63:"' . $prefix . 'audience";s:23:"https://api.fga.example";'
        . 's:61:"' . $prefix . 'issuer";s:20:"https://auth.example";}',
    ));

    expect($strategy)->toBeInstanceOf(ClientCredentialAuthentication::class);
    expect($strategy->getAuthorizationHeader())->toBe($header);

    if (null === $header) {
        expect(tokenRequestOf($strategy))->toBe([
            'https://auth.example/oauth/token',
            'grant_type=client_credentials&client_id=client-id&client_secret=SECRET-VALUE'
            . '&audience=https%3A%2F%2Fapi.fga.example',
        ]);
    } else {
        expect(tokenRequestOf($strategy))->toBeNull();
    }
})->with([
    'before a token was fetched' => ['not fetched', null],
    'after a token was fetched' => ['fetched', 'Bearer FETCHED-TOKEN'],
    'a fetched token and no refreshAt' => ['fetched without refreshAt', null],
]);

test('unserialize rejects a payload with a missing or mistyped field', function (string $payload, string $field): void {
    try {
        unserialize(payloadWithNulBytes($payload));
    } catch (Throwable $error) {
    }

    expect($error ?? null)->toBeInstanceOf(UnexpectedValueException::class);
    expect($error->getMessage())->toContain(' ' . $field . ' ');
})->with([
    'access token: token missing' => [
        'O:34:"OpenFGA\Authentication\AccessToken":2:{s:7:"expires";i:4102444800;s:5:"scope";N;}',
        'token',
    ],
    'access token: token an int' => [
        'O:34:"OpenFGA\Authentication\AccessToken":3:{s:5:"token";i:42;s:7:"expires";i:4102444800;s:5:"scope";N;}',
        'token',
    ],
    'access token: expires a string' => [
        'O:34:"OpenFGA\Authentication\AccessToken":3:{'
        . 's:41:"\0OpenFGA\Authentication\AccessToken\0token";s:12:"SECRET-VALUE";'
        . 's:43:"\0OpenFGA\Authentication\AccessToken\0expires";s:10:"4102444800";'
        . 's:41:"\0OpenFGA\Authentication\AccessToken\0scope";N;}',
        'expires',
    ],
    'access token: scope an int' => [
        'O:34:"OpenFGA\Authentication\AccessToken":3:{s:5:"token";s:1:"t";s:7:"expires";i:1;s:5:"scope";i:1;}',
        'scope',
    ],
    'token strategy: token missing' => [
        'O:42:"OpenFGA\Authentication\TokenAuthentication":0:{}',
        'token',
    ],
    'token strategy: token an int' => [
        'O:42:"OpenFGA\Authentication\TokenAuthentication":1:{s:5:"token";i:42;}',
        'token',
    ],
    'client credentials: clientSecret missing' => [
        'O:53:"OpenFGA\Authentication\ClientCredentialAuthentication":3:{'
        . 's:8:"clientId";s:2:"id";s:8:"audience";s:3:"aud";s:6:"issuer";s:3:"iss";}',
        'clientSecret',
    ],
    'client credentials: audience missing' => [
        'O:53:"OpenFGA\Authentication\ClientCredentialAuthentication":3:{s:8:"clientId";s:2:"id";'
        . 's:12:"clientSecret";s:6:"secret";s:6:"issuer";s:3:"iss";}',
        'audience',
    ],
    'client credentials: audience an int' => [
        'O:53:"OpenFGA\Authentication\ClientCredentialAuthentication":4:{s:8:"clientId";s:2:"id";'
        . 's:12:"clientSecret";s:6:"secret";s:8:"audience";i:42;s:6:"issuer";s:3:"iss";}',
        'audience',
    ],
    'client credentials: scope an int' => [
        'O:53:"OpenFGA\Authentication\ClientCredentialAuthentication":5:{s:8:"clientId";s:2:"id";'
        . 's:12:"clientSecret";s:6:"secret";s:8:"audience";s:3:"aud";s:6:"issuer";s:3:"iss";s:5:"scope";i:42;}',
        'scope',
    ],
    'client credentials: token an int' => [
        'O:53:"OpenFGA\Authentication\ClientCredentialAuthentication":5:{s:8:"clientId";s:2:"id";'
        . 's:12:"clientSecret";s:6:"secret";s:8:"audience";s:3:"aud";s:6:"issuer";s:3:"iss";s:5:"token";i:42;}',
        'token',
    ],
    'client credentials: a token object that is not the SDK\'s' => [
        'O:53:"OpenFGA\Authentication\ClientCredentialAuthentication":5:{s:8:"clientId";s:2:"id";'
        . 's:12:"clientSecret";s:6:"secret";s:8:"audience";s:3:"aud";s:6:"issuer";s:3:"iss";'
        . 's:5:"token";O:55:"OpenFGA\Tests\Support\Authentication\ForeignAccessToken":0:{}}',
        'token',
    ],
    'client credentials: refreshAt a string' => [
        'O:53:"OpenFGA\Authentication\ClientCredentialAuthentication":5:{s:8:"clientId";s:2:"id";'
        . 's:12:"clientSecret";s:6:"secret";s:8:"audience";s:3:"aud";s:6:"issuer";s:3:"iss";'
        . 's:9:"refreshAt";s:1:"1";}',
        'refreshAt',
    ],
]);

test('the rejection shows no payload value in its message or in the SDK\'s frames', function (string $payload): void {
    try {
        unserialize($payload);
    } catch (Throwable $error) {
    }

    expect($error ?? null)->toBeInstanceOf(UnexpectedValueException::class);
    expect($error->getMessage())->not->toContain('SECRET-VALUE');

    $sdkFrames = 0;

    foreach ($error->getTrace() as $frame) {
        if (str_starts_with($frame['class'] ?? '', 'OpenFGA\\')) {
            ++$sdkFrames;
            expect($frame)->toHaveKey('args');
            expect(print_r($frame['args'], true))->not->toContain('SECRET-VALUE');
        }
    }

    expect($sdkFrames)->toBeGreaterThan(0);
})->with([
    'a token strategy with a token of the wrong type' => 'O:42:"OpenFGA\Authentication\TokenAuthentication":1:{'
        . 's:5:"token";a:1:{i:0;s:12:"SECRET-VALUE";}}',
    'a token of the wrong type' => 'O:34:"OpenFGA\Authentication\AccessToken":2:{'
        . 's:5:"token";a:1:{i:0;s:12:"SECRET-VALUE";}s:7:"expires";i:1;}',
    'a string where a token object belongs' => 'O:53:"OpenFGA\Authentication\ClientCredentialAuthentication":5:{'
        . 's:8:"clientId";s:2:"id";s:12:"clientSecret";s:12:"SECRET-VALUE";s:8:"audience";s:3:"aud";'
        . 's:6:"issuer";s:3:"iss";s:5:"token";s:12:"SECRET-VALUE";}',
    'a secret and a missing issuer' => 'O:53:"OpenFGA\Authentication\ClientCredentialAuthentication":3:{'
        . 's:8:"clientId";s:2:"id";s:12:"clientSecret";s:12:"SECRET-VALUE";s:8:"audience";s:3:"aud";}',
]);

test('an unserialized object hides its secret from every dumper', function (object $subject): void {
    $copy = unserialize(serialize($subject));

    expect($copy)->toBeInstanceOf($subject::class);
    expect(serialize($copy))->toBe(serialize($subject));
    expect(leakingDumpers(dumpsOf($copy)))->toBe([]);
})->with([
    'an access token' => fn () => new AccessToken('SECRET-VALUE', time() + 60),
    'a token strategy with a string token' => fn () => new TokenAuthentication('SECRET-VALUE'),
    'a token strategy with a token object' => fn () => new TokenAuthentication(
        new AccessToken('SECRET-VALUE', time() + 60),
    ),
    'a client credentials strategy' => fn () => new ClientCredentialAuthentication(
        'id',
        'SECRET-VALUE',
        'aud',
        'https://user:SECRET-VALUE@auth.example',
    ),
    'a client credentials strategy with a fetched token' => function (): ClientCredentialAuthentication {
        $strategy = new ClientCredentialAuthentication('id', 'client-secret', 'aud', 'https://auth.example');
        $strategy->handleAuthenticationResponse(
            RecordingHttpClient::json(200, '{"access_token":"SECRET-VALUE","expires_in":3600}'),
        );

        return $strategy;
    },
]);
