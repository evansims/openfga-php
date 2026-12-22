<?php

declare(strict_types=1);

namespace OpenFGA\Authentication;

use const PHP_QUERY_RFC1738;

use InvalidArgumentException;
use JsonException;
use LogicException;
use OpenFGA\Exceptions\{AuthenticationError, AuthenticationException, ClientThrowable};
use OpenFGA\Network\{HeldValue, HttpUrl, RequestContext, RequestMethod};
use Override;
use Psr\Http\Message\{ResponseInterface, StreamFactoryInterface};
use ReflectionException;
use RuntimeException;
use SensitiveParameter;
use SensitiveParameterValue;
use UnexpectedValueException;

use function array_key_exists;
use function http_build_query;
use function intdiv;
use function is_int;
use function is_string;
use function min;
use function rtrim;
use function sprintf;
use function strcspn;
use function strlen;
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
 * Issuers differ in how a client says which API it wants a token for. Pass an audience,
 * such as 'https://api.us1.fga.dev/', to an issuer that identifies the API that way. Pass a
 * scope, such as 'openfga.read openfga.write', to one that grants named permissions, with a
 * null audience if it takes no audience. Pass both to an issuer that wants both, and neither
 * to one that decides from the client ID alone.
 *
 * @see https://openfga.dev/docs/getting-started/setup-sdk-client#configuring-authentication Authentication configuration guide
 * @see https://datatracker.ietf.org/doc/html/rfc6749#section-4.4 OAuth 2.0 Client Credentials Grant
 * @see https://datatracker.ietf.org/doc/html/rfc6749#section-3.3 OAuth 2.0 access token scope
 */
final class ClientCredentialAuthentication implements RenewableAuthenticationInterface
{
    /**
     * Seconds before expiry at which a token stops being reused.
     */
    private const int EXPIRY_BUFFER_SECONDS = 10;

    /**
     * The message for a serialized field that is missing or has the wrong type, given the field's name.
     */
    private const string UNSERIALIZE_ERROR = 'Cannot unserialize ClientCredentialAuthentication: '
        . '%s is missing or has the wrong type.';

    /**
     * The characters trimmed from both ends of a configured value.
     */
    private const string WHITESPACE = " \t\n\r\0\x0B\x0C";

    /**
     * The OAuth client secret, held so that only the token request reveals it.
     *
     * @var SensitiveParameterValue<mixed>
     */
    private readonly SensitiveParameterValue $clientSecret;

    /**
     * The issuer as configured, held so that user info written into it stays hidden.
     *
     * @var SensitiveParameterValue<mixed>
     */
    private readonly SensitiveParameterValue $issuer;

    /**
     * Unix timestamp from which the current token is no longer reused, if any.
     */
    private ?int $refreshAt = null;

    /**
     * The current access token, if any.
     */
    private ?AccessToken $token = null;

    /**
     * Create a new client credentials authentication strategy.
     *
     * Initializes an OAuth 2.0 Client Credentials flow authentication strategy
     * with the required parameters for token acquisition. The strategy
     * automatically handles token requests and refreshes as needed.
     *
     * Null for the audience or the scope leaves that field out of the token request. A blank
     * string, such as an unset environment variable gives, is a mistake instead: the first
     * call fails before anything is sent.
     *
     * @param string      $clientId     The OAuth client ID obtained from your authorization server
     * @param string      $clientSecret The OAuth client secret obtained from your authorization server
     * @param string|null $audience     The API the token is for, typically the OpenFGA API address (for example
     *                                  'https://api.us1.fga.dev/'), or null for an issuer that takes no audience
     * @param string      $issuer       The issuer host, base URL or token endpoint URL (for example 'auth.example.com')
     * @param string|null $scope        The scopes to ask for, separated by spaces (for example
     *                                  'openfga.read openfga.write'), or null for an issuer that needs none
     */
    public function __construct(
        private readonly string $clientId,
        #[SensitiveParameter]
        string $clientSecret,
        private readonly ?string $audience,
        #[SensitiveParameter]
        string $issuer,
        private readonly ?string $scope = null,
    ) {
        $this->clientSecret = new SensitiveParameterValue($clientSecret);
        $this->issuer = new SensitiveParameterValue($issuer);
    }

    /**
     * Describe the strategy for var_dump() and print_r() without revealing its secret.
     *
     * The client secret is replaced with a placeholder. The issuer is shown without its query
     * string or fragment, and anything in it before its last @ is shown as [redacted].
     * The current access token, if any, is shown as an object that redacts its own value
     * when dumped. dump(), var_export() and array casts read the properties directly and
     * see a SensitiveParameterValue in place of the client secret and the issuer, and the
     * token hides its own value from them too. serialize() still writes out the secret, the issuer and the token.
     *
     * @throws LogicException If the held issuer is not a string
     *
     * @return array{
     *     clientId: string,
     *     clientSecret: string,
     *     audience: string|null,
     *     issuer: string,
     *     scope: string|null,
     *     token: AccessToken|null,
     * } The configuration and current token, with the client secret redacted
     */
    public function __debugInfo(): array
    {
        $issuer = trim(HeldValue::string($this->issuer), self::WHITESPACE);

        return [
            'clientId' => $this->clientId,
            'clientSecret' => '[redacted]',
            'audience' => $this->audience,
            'issuer' => '' === $issuer ? '' : HttpUrl::shown($issuer),
            'scope' => $this->scope,
            'token' => $this->token,
        ];
    }

    /**
     * Serialize the strategy, its client secret and current token included.
     *
     * The client ID, the audience, the scope, the secret and the issuer as configured are written out
     * in full, with the SDK's own AccessToken this strategy last fetched (or null) and the
     * Unix timestamp from which that token is no longer reused (or null). A strategy
     * restored with unserialize() can reuse the token and fetch the next one. Store the
     * result as you would store the client secret itself.
     *
     * @throws LogicException If the held client secret or issuer is not a string
     *
     * @return array{
     *     clientId: string,
     *     clientSecret: string,
     *     audience: string|null,
     *     issuer: string,
     *     scope: string|null,
     *     token: AccessToken|null,
     *     refreshAt: int|null,
     * } The configuration, the current token and its refresh point
     */
    public function __serialize(): array
    {
        return [
            'clientId' => $this->clientId,
            'clientSecret' => HeldValue::string($this->clientSecret),
            'audience' => $this->audience,
            'issuer' => HeldValue::string($this->issuer),
            'scope' => $this->scope,
            'token' => $this->token,
            'refreshAt' => $this->refreshAt,
        ];
    }

    /**
     * Restore a strategy from what __serialize() wrote, or from what 1.6.1 serialized.
     *
     * A missing scope is read as null, because versions before 1.8.0 had none. A missing
     * token or refresh point is read as null too, so the strategy asks for a new token
     * before its next call. A token must be the SDK's own AccessToken, the only kind this
     * strategy ever fetches, so __debugInfo() never hands out another object.
     *
     * @param array<mixed> $data The serialized fields, keyed by property name
     *
     * @throws UnexpectedValueException If a credential field is missing, or a field has the wrong type
     */
    public function __unserialize(#[SensitiveParameter] array $data): void
    {
        $fields = PropertyNameUnmangler::unmangle($data);
        $scope = $fields['scope'] ?? null;
        $token = $fields['token'] ?? null;
        $refreshAt = $fields['refreshAt'] ?? null;

        if (null !== $scope && ! is_string($scope)) {
            throw new UnexpectedValueException(sprintf(self::UNSERIALIZE_ERROR, 'scope'));
        }

        if (null !== $token && ! $token instanceof AccessToken) {
            throw new UnexpectedValueException(sprintf(self::UNSERIALIZE_ERROR, 'token'));
        }

        if (null !== $refreshAt && ! is_int($refreshAt)) {
            throw new UnexpectedValueException(sprintf(self::UNSERIALIZE_ERROR, 'refreshAt'));
        }

        $this->clientId = self::serializedString($fields, 'clientId');
        $this->clientSecret = new SensitiveParameterValue(self::serializedString($fields, 'clientSecret'));
        $this->audience = array_key_exists('audience', $fields) && null === $fields['audience']
            ? null
            : self::serializedString($fields, 'audience');
        $this->issuer = new SensitiveParameterValue(self::serializedString($fields, 'issuer'));
        $this->scope = $scope;
        $this->token = $token;
        $this->refreshAt = $refreshAt;
    }

    /**
     * @inheritDoc
     */
    #[Override]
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
     * @throws LogicException           If the held client secret or issuer is not a string
     * @throws ReflectionException      If exception location capture fails
     */
    #[Override]
    public function getAuthenticationRequest(StreamFactoryInterface $streamFactory): ?RequestContext
    {
        if ($this->hasUsableToken()) {
            return null;
        }

        $clientId = $this->requireField($this->clientId, 'the client ID is empty');
        $clientSecret = $this->requireField(HeldValue::string($this->clientSecret), 'the client secret is empty');
        $audience = $this->optionalField($this->audience, 'the audience is empty (pass null to send none)');
        $issuer = $this->requireField(HeldValue::string($this->issuer), 'the issuer is empty');
        $scope = $this->optionalField($this->scope, 'the scope is empty (pass null to send none)');

        return new RequestContext(
            method: RequestMethod::POST,
            url: $this->tokenUrl($issuer),
            body: $streamFactory->createStream(http_build_query([
                'grant_type' => 'client_credentials',
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
                'audience' => $audience,
                'scope' => $scope,
            ], '', '&', PHP_QUERY_RFC1738)),
            headers: [
                'Accept' => 'application/json',
                'Content-Type' => 'application/x-www-form-urlencoded',
            ],
            useApiUrl: false,
            resendable: true,
        );
    }

    /**
     * @inheritDoc
     *
     * @throws LogicException If the held token's value is not a string
     */
    #[Override]
    public function getAuthorizationHeader(): ?string
    {
        $token = $this->token;

        if ($token instanceof AccessToken && $this->hasUsableToken()) {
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
     * Read a required string field from a serialized strategy.
     *
     * @param array<string, mixed> $fields The serialized fields, keyed by property name
     * @param string               $name   The field to read (for example 'clientSecret')
     *
     * @throws UnexpectedValueException If the field is missing or is not a string
     *
     * @return string The field's value
     */
    private static function serializedString(#[SensitiveParameter] array $fields, string $name): string
    {
        if (isset($fields[$name]) && is_string($fields[$name])) {
            return $fields[$name];
        }

        throw new UnexpectedValueException(sprintf(self::UNSERIALIZE_ERROR, $name));
    }

    /**
     * Check whether a token is held and has not reached its refresh point.
     *
     * @return bool True while the stored token may still be sent
     */
    private function hasUsableToken(): bool
    {
        return $this->token instanceof AccessToken
            && null !== $this->refreshAt
            && time() < $this->refreshAt;
    }

    /**
     * Trim a field the issuer may not need, and reject it when it is set but blank.
     *
     * @param string|null $value  The configured value, or null for none
     * @param string      $reason The failure reason to report when the value is blank
     *                            (for example 'the scope is empty (pass null to send none)')
     *
     * @throws AuthenticationException  If the value is blank
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return string|null The trimmed value, or null, which http_build_query() leaves out of the token request
     */
    private function optionalField(?string $value, string $reason): ?string
    {
        return null === $value ? null : $this->requireField($value, $reason);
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
        $url = '' !== HttpUrl::schemePrefix($issuer) ? $issuer : 'https://' . $issuer;
        $parts = HttpUrl::parse($url);

        if (null === $parts) {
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
