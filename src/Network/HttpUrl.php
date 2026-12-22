<?php

declare(strict_types=1);

namespace OpenFGA\Network;

use OpenFGA\Exceptions\ErrorText;
use SensitiveParameter;

use function in_array;
use function is_array;
use function parse_url;
use function preg_match;
use function str_contains;
use function strcspn;
use function strrpos;
use function strtolower;
use function strtr;
use function substr;

/**
 * Check and redact the http and https URLs an application configures.
 *
 * The client's base URL and the client credentials issuer are both checked here, so they
 * accept the same URLs, and both are shown here without the user info or query they may carry.
 *
 * @internal
 */
final class HttpUrl
{
    /**
     * Parse a URL when it is an http or https URL with a host.
     *
     * The URL is rejected when it holds whitespace or a control character anywhere, cannot
     * be parsed, has a scheme other than http or https (compared case-insensitively), or has
     * no host. User info, a query string and a fragment are left for the caller to judge.
     *
     * @param string $url The configured URL (for example 'https://api.fga.example/fga')
     * @return array{
     *     scheme: string,
     *     host: string,
     *     port?: int,
     *     user?: string,
     *     pass?: string,
     *     path?: string,
     *     query?: string,
     *     fragment?: string,
     * }|null The URL's parts, or null when it is rejected
     */
    public static function parse(#[SensitiveParameter] string $url): ?array
    {
        if (1 === preg_match('/[\x00-\x20\x7F]/', $url)) {
            return null;
        }

        $parts = parse_url($url);

        if (
            ! is_array($parts)
            || ! isset($parts['scheme'], $parts['host'])
            || ! in_array(strtolower($parts['scheme']), ['http', 'https'], true)
            || '' === $parts['host']
        ) {
            return null;
        }

        return $parts;
    }

    /**
     * Return the scheme:// prefix a URL starts with, if any.
     *
     * @param  string $url The URL to read (for example 'https://user:pass@auth.example.com/x')
     * @return string The prefix (for example 'https://'), or an empty string when the URL has none
     */
    public static function schemePrefix(#[SensitiveParameter] string $url): string
    {
        return 1 === preg_match('#^[a-z][a-z0-9+.\-]*://#i', $url, $match) ? $match[0] : '';
    }

    /**
     * Show a configured URL without anything secret or unprintable in it.
     *
     * When an @ follows the first ? or #, user info holding a raw ? or # cannot be told apart
     * from a query holding an @, so only the scheme:// prefix and [redacted] are shown.
     * Otherwise the URL is cut at its first ? or #, every space or control character is
     * percent-encoded, and any user info is replaced with [redacted]. A URL that leaves
     * nothing to show is shown as [redacted].
     *
     * @param  string $url The URL as configured (for example 'https://user:pass@api.fga.example?api_key=abc')
     * @return string The URL to show (for example 'https://[redacted]@api.fga.example')
     */
    public static function shown(#[SensitiveParameter] string $url): string
    {
        $length = strcspn($url, '?#');

        if (str_contains(substr($url, $length), '@')) {
            return self::schemePrefix($url) . RequestRedactor::PLACEHOLDER;
        }

        $shown = self::withoutUserInfo(strtr(ErrorText::escape(substr($url, 0, $length)), [' ' => '%20']));

        return '' === $shown ? RequestRedactor::PLACEHOLDER : $shown;
    }

    /**
     * Show a URL with any user info it may carry replaced by the placeholder.
     *
     * When the URL contains an @, everything before the last @ is replaced with [redacted],
     * keeping only a leading scheme:// prefix, so a username or password is never shown
     * however it is written.
     *
     * @param  string $url The URL to show (for example 'https://user:pass@auth.example.com/x')
     * @return string The URL without user info (for example 'https://[redacted]@auth.example.com/x')
     */
    public static function withoutUserInfo(#[SensitiveParameter] string $url): string
    {
        $at = strrpos($url, '@');

        if (false === $at) {
            return $url;
        }

        return self::schemePrefix($url) . RequestRedactor::PLACEHOLDER . '@' . substr($url, $at + 1);
    }
}
