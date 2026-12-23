<?php

declare(strict_types=1);

namespace OpenFGA\Network;

use InvalidArgumentException;
use OpenFGA\Exceptions\ErrorText;
use Psr\Http\Message\{RequestFactoryInterface, RequestInterface, StreamFactoryInterface, StreamInterface, UriInterface};
use RuntimeException;
use SensitiveParameter;
use WeakMap;

use function array_keys;
use function in_array;
use function preg_quote;
use function preg_replace;
use function str_replace;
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
     * The most of a third-party message searched for the request's URL, in bytes.
     */
    private const int MAX_SEARCHED_BYTES = 4 * ErrorText::MAX_BYTES;

    /**
     * The copies copy() made, each kept only as long as the request it was made from.
     *
     * @var WeakMap<RequestInterface, RequestInterface>|null
     */
    private static ?WeakMap $copies = null;

    /**
     * Build a separate request that shows what a request sends, with its credentials redacted.
     *
     * Use this on a request that is still to be sent. The copy is a new request from the factory, so
     * the two share nothing, even when the PSR-7 implementation changes a request in place or its clones
     * share their headers. The body is copied into a new stream and the original's read position is
     * kept. A body that cannot be rewound can be read only once, so the copy holds that same stream.
     *
     * @param RequestInterface        $request  The request as it is sent on the wire
     * @param RequestFactoryInterface $requests The factory that creates the copy
     * @param StreamFactoryInterface  $streams  The factory that creates the copy's body
     *
     * @throws InvalidArgumentException If the PSR-7 implementation rejects a part another one accepted
     * @throws RuntimeException         If the body cannot be read
     *
     * @return RequestInterface The copy, with 'Authorization', 'Proxy-Authorization' and 'Cookie' shown as '[redacted]'
     */
    public static function copy(
        #[SensitiveParameter]
        RequestInterface $request,
        RequestFactoryInterface $requests,
        StreamFactoryInterface $streams,
    ): RequestInterface {
        self::$copies ??= new WeakMap;

        return self::$copies[$request] ??= self::rebuild($request, $requests)
            ->withBody(self::copyBody($request->getBody(), $streams));
    }

    /**
     * Show the message of a failed request without the secrets the request's own URL may hold.
     *
     * HTTP clients quote the URL they could not reach, query string and user info included. Where
     * the message quotes this request's URL it is shown as url() shows it. The same goes for any
     * other URL on its host, because a client may re-encode the URL or follow a redirect, and for
     * the URL's query string or fragment behind a bare path. The result has its control
     * characters escaped and is at most 8 KiB.
     *
     * @param  string $message What was thrown said (for example 'Could not resolve "https://auth.example/token?key=abc"')
     * @param  string $url     The URL the request was sent to (for example 'https://auth.example/token?key=abc')
     * @return string The message to show (for example 'Could not resolve "https://auth.example/token"')
     */
    public static function failureText(
        #[SensitiveParameter]
        string $message,
        #[SensitiveParameter]
        string $url,
    ): string {
        $text = str_replace($url, self::urlString($url), substr($message, 0, self::MAX_SEARCHED_BYTES));
        $parts = HttpUrl::parse($url);

        if (null === $parts) {
            return ErrorText::cut($text);
        }

        $query = '' === ($parts['query'] ?? '') ? '' : '?' . $parts['query'];
        $fragment = '' === ($parts['fragment'] ?? '') ? '' : '#' . $parts['fragment'];
        $sameHost = '~(' . preg_quote($parts['scheme'] . '://', '~') . ')(?:[^\s/?#"]*@)?('
            . preg_quote($parts['host'], '~') . '[^\s?#"]*)(?:[?#][^\s"]*)?~i';

        return ErrorText::cut(preg_replace($sameHost, '$1$2', str_replace([$query, $fragment], '', $text)) ?? '');
    }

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
     * Use this before a request is stored, returned, thrown or dispatched, and copy() for one that
     * is still to be sent. A request with no credential header (or one that is already redacted) is
     * returned as the same instance. Otherwise the original is cloned first, so it keeps its headers
     * even when the PSR-7 implementation changes a request in place. Only an implementation whose
     * clones share their headers still changes the original.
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

        return self::withHeaders(clone $request, $redacted);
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
        return (string) (clone $uri)->withUserInfo('')->withQuery('')->withFragment('');
    }

    /**
     * Show a URL held as a string as url() shows a URI.
     *
     * A string that is not a valid http or https URL is shown as HttpUrl::shown() shows it, because
     * where its user info ends cannot be known.
     *
     * @param  string $url The URL (for example 'https://auth.example/token?key=abc')
     * @return string The URL without user info, query or fragment (for example 'https://auth.example/token')
     */
    public static function urlString(#[SensitiveParameter] string $url): string
    {
        $parts = HttpUrl::parse($url);

        if (null === $parts) {
            return HttpUrl::shown($url);
        }

        $port = isset($parts['port']) ? ':' . $parts['port'] : '';

        return $parts['scheme'] . '://' . $parts['host'] . $port . ($parts['path'] ?? '');
    }

    /**
     * Build a separate request with its credential headers redacted and an empty body.
     *
     * Use this for a token request, whose body carries the client secret. The copy shares nothing
     * with the request, as copy() describes.
     *
     * @param RequestInterface        $request  The request as it is sent on the wire
     *                                          (for example a client credentials token request)
     * @param RequestFactoryInterface $requests The factory that creates the copy
     * @param StreamFactoryInterface  $streams  The factory that creates the empty body
     *
     * @throws InvalidArgumentException If the PSR-7 implementation rejects a header or the empty body
     *
     * @return RequestInterface The redacted request with an empty body
     */
    public static function withoutBody(
        #[SensitiveParameter]
        RequestInterface $request,
        RequestFactoryInterface $requests,
        StreamFactoryInterface $streams,
    ): RequestInterface {
        return self::rebuild($request, $requests)->withBody($streams->createStream(''));
    }

    /**
     * Copy a body into a new stream, leaving the original where it was read to.
     *
     * @param StreamInterface        $body    The body of the request as it is sent on the wire
     * @param StreamFactoryInterface $streams The factory that creates the new stream
     *
     * @throws RuntimeException If the body cannot be read
     *
     * @return StreamInterface The new stream, or the same one when it cannot be rewound
     */
    private static function copyBody(StreamInterface $body, StreamFactoryInterface $streams): StreamInterface
    {
        if (! $body->isSeekable() || ! $body->isReadable()) {
            return $body;
        }

        $position = $body->tell();
        $body->rewind();
        $content = $body->getContents();
        $body->seek($position);

        return $streams->createStream($content);
    }

    /**
     * Build a new request with the method, URI, protocol version and redacted headers of another.
     *
     * @param RequestInterface        $request  The request as it is sent on the wire
     * @param RequestFactoryInterface $requests The factory that creates the new request
     *
     * @throws InvalidArgumentException If the PSR-7 implementation rejects a part another one accepted
     *
     * @return RequestInterface The new request, without a body
     */
    private static function rebuild(
        #[SensitiveParameter]
        RequestInterface $request,
        RequestFactoryInterface $requests,
    ): RequestInterface {
        $built = $requests->createRequest($request->getMethod(), (string) $request->getUri());

        if ($built->getProtocolVersion() !== $request->getProtocolVersion()) {
            $built = $built->withProtocolVersion($request->getProtocolVersion());
        }

        return self::withHeaders($built, self::headers($request->getHeaders()));
    }

    /**
     * Give a request exactly these headers, in this order.
     *
     * @param RequestInterface     $request The request whose own headers are dropped; it may change in place
     * @param array<array<string>> $headers The headers, keyed by name (for example `['Cookie' => ['[redacted]']]`)
     *
     * @throws InvalidArgumentException If the PSR-7 implementation rejects a header another one accepted
     *
     * @return RequestInterface The request with those headers
     */
    private static function withHeaders(RequestInterface $request, array $headers): RequestInterface
    {
        foreach (array_keys($request->getHeaders()) as $name) {
            $request = $request->withoutHeader((string) $name);
        }

        foreach ($headers as $name => $values) {
            $request = $request->withHeader((string) $name, $values);
        }

        return $request;
    }
}
