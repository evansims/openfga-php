<?php

declare(strict_types=1);

namespace OpenFGA\Authentication;

use OpenFGA\Network\RequestContext;
use Override;
use Psr\Http\Message\{ResponseInterface, StreamFactoryInterface};
use SensitiveParameter;

use function is_string;
use function preg_match;
use function strlen;
use function strncasecmp;
use function strspn;
use function substr;
use function trim;

/**
 * Token-based authentication strategy for OpenFGA client.
 *
 * This authentication strategy uses a pre-shared token (such as a Bearer token
 * or API key) for authentication with the OpenFGA API. A string token and the
 * value of a token object follow one rule: the value is trimmed, a leading Bearer
 * scheme (in any case) is removed, and the rest is sent as `Bearer <credential>`.
 * A blank value, a value that holds only the scheme, or a credential containing
 * a control character produces no header, so the call fails before it is sent.
 *
 * This strategy is suitable for scenarios where you have a long-lived token
 * or when implementing custom token refresh logic externally. The strategy
 * accepts either a string token or an AccessTokenInterface instance for
 * maximum flexibility.
 *
 * @see https://openfga.dev/docs/getting-started/setup-sdk-client#configuring-authentication Authentication configuration guide
 */
final readonly class TokenAuthentication implements AuthenticationInterface
{
    /**
     * The characters stripped from both ends of a token and accepted after the scheme.
     */
    private const string WHITESPACE = " \t\n\r\0\x0B\x0C";

    /**
     * Create a new token authentication strategy.
     *
     * Accepts either a string token (for simple bearer tokens or API keys)
     * or an AccessTokenInterface instance (for tokens with expiration tracking).
     * String tokens are treated as never-expiring credentials.
     *
     * @param AccessTokenInterface|string $token The authentication token to use for API requests
     */
    public function __construct(
        #[SensitiveParameter]
        private AccessTokenInterface | string $token,
    ) {
    }

    /**
     * Describe the strategy for var_dump() and print_r() without revealing its token.
     *
     * A string token is replaced with a placeholder. A token object is shown as it
     * presents itself: the SDK's AccessToken hides its value from var_dump() and
     * print_r(), but your own AccessTokenInterface implementation is shown as is.
     * var_export(), array casts and serialisation still expose a string token.
     *
     * @return array{token: AccessTokenInterface|string} The token object, or the placeholder for a string token
     */
    public function __debugInfo(): array
    {
        return [
            'token' => is_string($this->token) ? '[redacted]' : $this->token,
        ];
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getAuthenticationRequest(StreamFactoryInterface $streamFactory): ?RequestContext
    {
        return null;
    }

    /**
     * @inheritDoc
     *
     * A token object that has expired produces no header. Otherwise the string token,
     * or the token object's value, is turned into a Bearer header by one rule, so a
     * value that already carries the scheme is never prefixed twice.
     */
    #[Override]
    public function getAuthorizationHeader(): ?string
    {
        if (is_string($this->token)) {
            return self::bearerHeader($this->token);
        }

        if ($this->token->isExpired()) {
            return null;
        }

        return self::bearerHeader($this->token->getToken());
    }

    /**
     * Get the current authentication token.
     *
     * Returns the token that was provided during construction. This can be
     * either a string token or an AccessTokenInterface instance depending
     * on what was originally provided to the constructor.
     *
     * @return AccessTokenInterface|string The authentication token used by this strategy
     */
    public function getToken(): AccessTokenInterface | string
    {
        return $this->token;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function handleAuthenticationResponse(ResponseInterface $response): void
    {
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function requiresAuthentication(): bool
    {
        return true;
    }

    /**
     * Turn a token value into a Bearer authorization header.
     *
     * The value is stripped of whitespace, NUL and form feed at both ends. When it
     * starts with the scheme "bearer" (in any case) followed by whitespace or the end
     * of the value, the credential is what follows, stripped again; otherwise the
     * credential is the whole value. A blank credential, or one that contains a control
     * character, produces no header.
     *
     * @param  string      $value The token value (for example 'key1' or 'Bearer key1')
     * @return string|null The header value `Bearer <credential>`, or null when the value holds no usable credential
     */
    private static function bearerHeader(#[SensitiveParameter] string $value): ?string
    {
        $credential = trim($value, self::WHITESPACE);

        if (
            0 === strncasecmp($credential, 'bearer', 6)
            && (6 === strlen($credential) || 0 < strspn($credential, self::WHITESPACE, 6))
        ) {
            $credential = trim(substr($credential, 6), self::WHITESPACE);
        }

        if ('' === $credential || 1 === preg_match('/[\x00-\x1F\x7F]/', $credential)) {
            return null;
        }

        return 'Bearer ' . $credential;
    }
}
