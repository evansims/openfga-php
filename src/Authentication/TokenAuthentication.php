<?php

declare(strict_types=1);

namespace OpenFGA\Authentication;

use LogicException;
use OpenFGA\Network\RequestContext;
use Override;
use Psr\Http\Message\{ResponseInterface, StreamFactoryInterface};
use SensitiveParameter;
use SensitiveParameterValue;
use UnexpectedValueException;

use function get_debug_type;
use function is_string;
use function preg_match;
use function sprintf;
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
     * The message for a serialized field that is missing or has the wrong type, given the field's name.
     */
    private const string UNSERIALIZE_ERROR = 'Cannot unserialize TokenAuthentication: '
        . '%s is missing or has the wrong type.';

    /**
     * The characters stripped from both ends of a token and accepted after the scheme.
     */
    private const string WHITESPACE = " \t\n\r\0\x0B\x0C";

    /**
     * The string token or token object, held so that only getToken() reveals it.
     *
     * @var SensitiveParameterValue<mixed>
     */
    private SensitiveParameterValue $token;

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
        AccessTokenInterface | string $token,
    ) {
        $this->token = new SensitiveParameterValue($token);
    }

    /**
     * Describe the strategy for var_dump() and print_r() without revealing its token.
     *
     * A string token is replaced with a placeholder. The SDK's own AccessToken is
     * returned as the object, since it hides its value itself. Any other token object
     * is named by its class only and never returned: dump() from symfony/var-dumper
     * reads the properties of every object __debugInfo() returns, so your own
     * AccessTokenInterface implementation could otherwise show its value there. An
     * anonymous class is named as its parent class or first interface and then
     * "@anonymous", without the NUL byte and file path its ::class name carries.
     * dump(), var_export() and array casts read this strategy's properties directly and
     * see only a SensitiveParameterValue in place of either kind of token. serialize()
     * and getToken() still expose the token.
     *
     * @throws LogicException If the held token is neither a string nor an access token
     *
     * @return array{token: AccessToken|string} The SDK's token object, or the placeholder or class name in its place
     */
    public function __debugInfo(): array
    {
        $token = $this->token();

        return [
            'token' => match (true) {
                is_string($token) => '[redacted]',
                $token instanceof AccessToken => $token,
                default => get_debug_type($token),
            },
        ];
    }

    /**
     * Serialize the strategy, its token included.
     *
     * A string token is written out in full, and a token object is serialized as it
     * serializes itself. Store the result as you would store the token.
     *
     * @throws LogicException If the held token is neither a string nor an access token
     *
     * @return array{token: AccessTokenInterface|string} The string token or token object
     */
    public function __serialize(): array
    {
        return ['token' => $this->token()];
    }

    /**
     * Restore a strategy from what __serialize() wrote, or from what 1.6.1 serialized.
     *
     * @param array<mixed> $data The serialized fields, keyed by property name
     *
     * @throws UnexpectedValueException If the token is missing or is neither a string nor an access token
     */
    public function __unserialize(#[SensitiveParameter] array $data): void
    {
        $token = PropertyNameUnmangler::unmangle($data)['token'] ?? null;

        if (! is_string($token) && ! $token instanceof AccessTokenInterface) {
            throw new UnexpectedValueException(sprintf(self::UNSERIALIZE_ERROR, 'token'));
        }

        $this->token = new SensitiveParameterValue($token);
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
     *
     * @throws LogicException If the held token is neither a string nor an access token
     */
    #[Override]
    public function getAuthorizationHeader(): ?string
    {
        $token = $this->token();

        if (is_string($token)) {
            return self::bearerHeader($token);
        }

        if ($token->isExpired()) {
            return null;
        }

        return self::bearerHeader($token->getToken());
    }

    /**
     * Get the current authentication token.
     *
     * Returns the token that was provided during construction. This can be
     * either a string token or an AccessTokenInterface instance depending
     * on what was originally provided to the constructor.
     *
     * @throws LogicException If the held token is neither a string nor an access token
     *
     * @return AccessTokenInterface|string The authentication token used by this strategy
     */
    public function getToken(): AccessTokenInterface | string
    {
        return $this->token();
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

    /**
     * Read the token out of its SensitiveParameterValue.
     *
     * @throws LogicException If the held value is neither a string nor an access token
     *
     * @return AccessTokenInterface|string The string token or token object given to the constructor
     */
    private function token(): AccessTokenInterface | string
    {
        if (is_string($this->token->getValue()) || $this->token->getValue() instanceof AccessTokenInterface) {
            return $this->token->getValue();
        }

        throw new LogicException('The token must be a string or an access token.');
    }
}
