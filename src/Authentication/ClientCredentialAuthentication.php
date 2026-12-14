<?php

declare(strict_types=1);

namespace OpenFGA\Authentication;

use const PHP_QUERY_RFC1738;

use InvalidArgumentException;
use JsonException;
use OpenFGA\Exceptions\{AuthenticationError, AuthenticationException, ClientThrowable};
use OpenFGA\Network\{RequestContext, RequestMethod};
use Override;
use Psr\Http\Message\{ResponseInterface, StreamFactoryInterface};
use ReflectionException;
use RuntimeException;
use SensitiveParameter;

use function http_build_query;
use function in_array;
use function intdiv;
use function is_array;
use function min;
use function parse_url;
use function preg_match;
use function rtrim;
use function strcspn;
use function strlen;
use function strrpos;
use function strtolower;
use function substr;
use function time;
use function trim;

/**
 * OAuth 2.0 Client Credentials authentication strategy for OpenFGA client.
 *
 * This authentication strategy implements the OAuth 2.0 Client Credentials flow
 * for authenticating with the OpenFGA API. It requests a token from the issuer
 * with a form-encoded request, sends it with the Bearer scheme, and reuses it
 * until shortly before it expires.
 *
 * The token is treated as opaque: the SDK never decodes it, because the OpenFGA
 * API server verifies it. The issuer may be a bare host (https:// is assumed),
 * a base URL (the token path /oauth/token is added), or the full token endpoint
 * URL, which is used exactly as given.
 *
 * @see https://openfga.dev/docs/getting-started/setup-sdk-client#configuring-authentication Authentication configuration guide
 * @see https://datatracker.ietf.org/doc/html/rfc6749#section-4.4 OAuth 2.0 Client Credentials Grant
 */
final class ClientCredentialAuthentication implements AuthenticationInterface
{
    /**
     * Seconds before expiry at which a token stops being reused.
     */
    private const int EXPIRY_BUFFER_SECONDS = 10;

    /**
     * The characters trimmed from both ends of a configured value.
     */
    private const string WHITESPACE = " \t\n\r\0\x0B\x0C";

    /**
     * Unix timestamp from which the current token is no longer reused, if any.
     */
    private ?int $refreshAt = null;

    /**
     * The current access token, if any.
     */
    private ?AccessTokenInterface $token = null;

    /**
     * Create a new client credentials authentication strategy.
     *
     * Initializes an OAuth 2.0 Client Credentials flow authentication strategy
     * with the required parameters for token acquisition. The strategy
     * automatically handles token requests and refreshes as needed.
     *
     * @param string $clientId     The OAuth client ID obtained from your authorization server
     * @param string $clientSecret The OAuth client secret obtained from your authorization server
     * @param string $audience     The OAuth audience parameter (typically the OpenFGA API address)
     * @param string $issuer       The issuer host, base URL or token endpoint URL (for example 'auth.example.com')
     */
    public function __construct(
        private readonly string $clientId,
        #[SensitiveParameter]
        private readonly string $clientSecret,
        private readonly string $audience,
        private readonly string $issuer,
    ) {
    }

    /**
     * Describe the strategy for var_dump() and print_r() without revealing its secret.
     *
     * The client secret is replaced with a placeholder, and anything in the issuer
     * before its last @ is shown as [redacted]. The current access token, if any, is
     * shown as an object that redacts its own value when dumped.
     *
     * @return array{clientId: string, clientSecret: string, audience: string, issuer: string, token: AccessTokenInterface|null} The configuration and current token, with the client secret redacted
     */
    public function __debugInfo(): array
    {
        return [
            'clientId' => $this->clientId,
            'clientSecret' => '[redacted]',
            'audience' => $this->audience,
            'issuer' => self::redactedIssuer($this->issuer),
            'token' => $this->token,
        ];
    }

    /**
     * Clear the current access token and force re-authentication.
     *
     * Removes the stored access token, forcing the authentication strategy
     * to request a new token on the next API call. This is useful for
     * handling authentication errors or forcing token refresh.
     */
    public function clearToken(): void
    {
        $this->token = null;
        $this->refreshAt = null;
    }

    /**
     * @inheritDoc
     *
     * @throws AuthenticationException  If a credential is blank or the issuer is not a valid http or https URL
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     */
    #[Override]
    public function getAuthenticationRequest(StreamFactoryInterface $streamFactory): ?RequestContext
    {
        if ($this->hasUsableToken()) {
            return null;
        }

        $clientId = $this->requireField($this->clientId, 'the client ID is empty');
        $clientSecret = $this->requireField($this->clientSecret, 'the client secret is empty');
        $audience = $this->requireField($this->audience, 'the audience is empty');
        $issuer = $this->requireField($this->issuer, 'the issuer is empty');

        return new RequestContext(
            method: RequestMethod::POST,
            url: $this->tokenUrl($issuer),
            body: $streamFactory->createStream(http_build_query([
                'grant_type' => 'client_credentials',
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
                'audience' => $audience,
            ], '', '&', PHP_QUERY_RFC1738)),
            headers: [
                'Accept' => 'application/json',
                'Content-Type' => 'application/x-www-form-urlencoded',
            ],
            useApiUrl: false,
        );
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getAuthorizationHeader(): ?string
    {
        $token = $this->token;

        if ($token instanceof AccessTokenInterface && $this->hasUsableToken()) {
            return 'Bearer ' . $token->getToken();
        }

        return null;
    }

    /**
     * Get the current access token if available.
     *
     * Returns the stored access token, which may be null if no authentication
     * has been performed yet or if the token has been explicitly cleared.
     * The returned token may be expired; use the token's isExpired() method
     * to check validity.
     *
     * @return AccessTokenInterface|null The current access token, or null if not authenticated
     */
    public function getToken(): ?AccessTokenInterface
    {
        return $this->token;
    }

    /**
     * Handle the authentication response and update the stored token.
     *
     * Processes the OAuth token response and stores the access token it carries,
     * together with the point from which it is no longer reused. The token itself
     * is treated as opaque. Any previous token is discarded first, so a response
     * that cannot be used leaves no token behind.
     *
     * @param ResponseInterface $response The authentication response from the OAuth server
     *
     * @throws AuthenticationException  If the token has already expired when it arrives
     * @throws ClientThrowable          If the response format is invalid, contains unexpected data types, or is missing required fields
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws JsonException            If JSON parsing of the response fails
     * @throws ReflectionException      If location capture fails during exception creation
     * @throws RuntimeException         If reading the response body fails
     */
    #[Override]
    public function handleAuthenticationResponse(ResponseInterface $response): void
    {
        $this->clearToken();

        $token = AccessToken::fromResponse($response);

        if ($token->isExpired()) {
            throw AuthenticationError::TokenInvalid->exception();
        }

        $expires = $token->getExpires();
        $lifetime = $expires - time();

        $this->token = $token;
        $this->refreshAt = $expires - min(self::EXPIRY_BUFFER_SECONDS, intdiv($lifetime, 2));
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
     * Describe the issuer without any credentials it may carry.
     *
     * The issuer is trimmed. When it contains an @, everything before the last @ is
     * replaced with [redacted], keeping only a leading scheme:// prefix, so a username
     * or password is never shown however it is written.
     *
     * @param  string $issuer The configured issuer (for example 'https://user:pass@auth.example.com/x')
     * @return string The issuer to show (for example 'https://[redacted]@auth.example.com/x')
     */
    private static function redactedIssuer(#[SensitiveParameter] string $issuer): string
    {
        $issuer = trim($issuer, self::WHITESPACE);
        $at = strrpos($issuer, '@');

        if (false === $at) {
            return $issuer;
        }

        $scheme = 1 === preg_match('#^[a-z][a-z0-9+.\-]*://#i', $issuer, $match) ? $match[0] : '';

        return $scheme . '[redacted]@' . substr($issuer, $at + 1);
    }

    /**
     * Check whether a token is held and has not reached its refresh point.
     *
     * @return bool True while the stored token may still be sent
     */
    private function hasUsableToken(): bool
    {
        return $this->token instanceof AccessTokenInterface
            && null !== $this->refreshAt
            && time() < $this->refreshAt;
    }

    /**
     * Trim a credential field and reject it when it is blank.
     *
     * @param string $value  The configured value
     * @param string $reason The failure reason to report when the value is blank (for example 'the issuer is empty')
     *
     * @throws AuthenticationException  If the value is blank
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return string The trimmed value
     */
    private function requireField(string $value, string $reason): string
    {
        $trimmed = trim($value, self::WHITESPACE);

        if ('' === $trimmed) {
            throw AuthenticationError::TokenRequestFailed->exception(context: ['reason' => $reason]);
        }

        return $trimmed;
    }

    /**
     * Build the token endpoint URL from the configured issuer.
     *
     * An issuer without a scheme gets https://. The issuer is rejected when it holds
     * whitespace or a control character, cannot be parsed, has a scheme other than
     * http or https, has no host, or carries credentials. Nothing else is checked: the
     * PSR-7 factory and the HTTP client reject what they cannot send. An issuer whose
     * path is empty or "/" gets the path /oauth/token; any other issuer is used exactly
     * as given, query string included.
     *
     * @param string $issuer The trimmed issuer (for example 'auth.example.com' or 'https://auth.example.com/oauth/token')
     *
     * @throws AuthenticationException  If the issuer is not a valid http or https URL or contains credentials
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return string The URL the token request is sent to
     */
    private function tokenUrl(#[SensitiveParameter] string $issuer): string
    {
        $url = 1 === preg_match('#^[a-z][a-z0-9+.\-]*://#i', $issuer) ? $issuer : 'https://' . $issuer;
        $parts = 1 === preg_match('/[\x00-\x20\x7F]/', $url) ? false : parse_url($url);

        if (
            ! is_array($parts)
            || ! isset($parts['scheme'], $parts['host'])
            || ! in_array(strtolower($parts['scheme']), ['http', 'https'], true)
            || '' === $parts['host']
        ) {
            throw AuthenticationError::TokenRequestFailed->exception(context: ['reason' => 'the issuer is not a valid http or https URL']);
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw AuthenticationError::TokenRequestFailed->exception(context: ['reason' => 'the issuer must not contain credentials']);
        }

        $path = $parts['path'] ?? '';

        if ('' !== $path && '/' !== $path) {
            return $url;
        }

        $authorityStart = strlen($parts['scheme']) + 3;
        $baseLength = $authorityStart + strcspn($url, '?#', $authorityStart);

        return rtrim(substr($url, 0, $baseLength), '/') . '/oauth/token' . substr($url, $baseLength);
    }
}
