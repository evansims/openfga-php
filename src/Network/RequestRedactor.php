<?php

declare(strict_types=1);

namespace OpenFGA\Network;

use InvalidArgumentException;
use Psr\Http\Message\{RequestInterface, StreamFactoryInterface, UriInterface};
use SensitiveParameter;

use function array_combine;
use function array_intersect_key;
use function array_keys;
use function in_array;
use function is_string;
use function strrpos;
use function strtolower;
use function substr;

/**
 * Make copies of HTTP requests that are safe to hand back to an application.
 *
 * The SDK sends the real request, credentials included, only to the PSR-18 client.
 * Everything it returns, throws, dispatches or passes to a retry strategy or
 * telemetry provider holds a copy made here instead, so the Authorization,
 * Proxy-Authorization and Cookie values never leave the transport layer.
 *
 * The authentication classes that hold a credential also read their serialized
 * payloads back through here, so the property names of a 1.6.1 payload are decoded
 * in one place.
 *
 * @internal
 */
final class RequestRedactor
{
    /**
     * The value shown in place of a withheld credential.
     */
    public const string PLACEHOLDER = '[redacted]';

    /**
     * Lowercase names of the headers whose values are withheld.
     */
    private const array CREDENTIAL_HEADERS = ['authorization', 'proxy-authorization', 'cookie'];

    /**
     * Replace the values of credential headers with the placeholder.
     *
     * Header names are matched case-insensitively and keep their original spelling and
     * order. A header with several values is reduced to a single placeholder value.
     *
     * @param  array<array<string>> $headers The request headers, keyed by name
     *                                       (for example `['Authorization' => ['Bearer abc']]`)
     * @return array<array<string>> The headers with every credential value replaced by '[redacted]'
     */
    public static function headers(#[SensitiveParameter] array $headers): array
    {
        $redacted = [];

        foreach ($headers as $name => $values) {
            $sensitive = in_array(strtolower((string) $name), self::CREDENTIAL_HEADERS, true);
            $redacted[$name] = $sensitive ? [self::PLACEHOLDER] : $values;
        }

        return $redacted;
    }

    /**
     * Copy a request with its credential header values replaced by the placeholder.
     *
     * Use this before a request is stored, returned, thrown or dispatched. The original
     * request is left untouched, and a request with no credential header (or one that
     * is already redacted) is returned as the same instance.
     *
     * @param RequestInterface $request The request as it is sent on the wire
     *
     * @throws InvalidArgumentException If the PSR-7 implementation rejects a header it returned itself
     *
     * @return RequestInterface The request with 'Authorization', 'Proxy-Authorization' and 'Cookie'
     *                          shown as '[redacted]'
     */
    public static function request(#[SensitiveParameter] RequestInterface $request): RequestInterface
    {
        $headers = $request->getHeaders();
        $redacted = self::headers($headers);

        if ($redacted === $headers) {
            return $request;
        }

        foreach (array_keys($headers) as $name) {
            $request = $request->withoutHeader((string) $name);
        }

        foreach ($redacted as $name => $values) {
            $request = $request->withHeader((string) $name, $values);
        }

        return $request;
    }

    /**
     * Key a serialized payload by bare property names.
     *
     * PHP's default serialization keys a private property as NUL, the class name, NUL and
     * the property name, and a protected one as NUL, an asterisk, NUL and the name. That is
     * how 1.6.1 serialized AccessToken, TokenAuthentication and ClientCredentialAuthentication,
     * which now define __serialize() with bare names. Removing the prefix lets __unserialize()
     * read both. An integer key is dropped, since no property has one.
     *
     * @internal Only the SDK's authentication classes call this, from __unserialize()
     *
     * @param  array<mixed>         $data The payload unserialize() passed to __unserialize()
     *                                    (for example `["\0OpenFGA\Authentication\AccessToken\0token" => '…']`)
     * @return array<string, mixed> The same values keyed by property name (for example `['token' => '…']`)
     */
    public static function unmangledProperties(#[SensitiveParameter] array $data): array
    {
        $names = [];

        foreach (array_keys($data) as $key) {
            if (is_string($key)) {
                $prefixEnd = strrpos($key, "\0");
                $names[$key] = false === $prefixEnd ? $key : substr($key, $prefixEnd + 1);
            }
        }

        return array_combine($names, array_intersect_key($data, $names));
    }

    /**
     * Show a URI without its user info, query string or fragment.
     *
     * Use this for a URL recorded in telemetry or an event payload, where a password or a
     * continuation token in the query string must not appear. The URI itself is left untouched.
     *
     * @param UriInterface $uri The request URI (for example 'https://fga.example/stores?continuation_token=abc')
     *
     * @throws InvalidArgumentException If the PSR-7 implementation rejects an emptied part
     *
     * @return string The URI without those parts (for example 'https://fga.example/stores')
     */
    public static function url(#[SensitiveParameter] UriInterface $uri): string
    {
        return (string) $uri->withUserInfo('')->withQuery('')->withFragment('');
    }

    /**
     * Copy a request with its credential headers redacted and its body emptied.
     *
     * Use this for a token request, whose body carries the client secret.
     *
     * @param RequestInterface       $request The request as it is sent on the wire
     *                                        (for example a client credentials token request)
     * @param StreamFactoryInterface $streams The factory that creates the empty body
     *
     * @throws InvalidArgumentException If the PSR-7 implementation rejects a header or the empty body
     *
     * @return RequestInterface The redacted request with an empty body
     */
    public static function withoutBody(
        #[SensitiveParameter]
        RequestInterface $request,
        StreamFactoryInterface $streams,
    ): RequestInterface {
        return self::request($request)->withBody($streams->createStream(''));
    }
}
