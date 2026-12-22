<?php

declare(strict_types=1);

namespace OpenFGA\Authentication;

use const JSON_THROW_ON_ERROR;

use InvalidArgumentException;
use LogicException;
use OpenFGA\Exceptions\{SerializationError, SerializationException};
use OpenFGA\Messages;
use OpenFGA\Network\{ErrorText, HeldValue};
use OpenFGA\Translation\Translator;
use Override;
use Psr\Http\Message\ResponseInterface;
use ReflectionException;
use SensitiveParameter;
use SensitiveParameterValue;
use UnexpectedValueException;

use function array_key_exists;
use function get_debug_type;
use function is_array;
use function is_int;
use function is_string;
use function json_decode;
use function min;
use function sprintf;
use function strcasecmp;
use function strlen;
use function time;
use function trim;

/**
 * Immutable access token implementation for OpenFGA API authentication.
 *
 * This class represents an OAuth 2.0 access token with expiration tracking
 * and scope management. Access tokens are typically obtained through OAuth
 * flows and provide time-limited access to OpenFGA resources.
 *
 * @see AccessTokenInterface For the complete access token contract
 */
final readonly class AccessToken implements AccessTokenInterface
{
    /**
     * The longest a token from a response is used, in seconds: 24 hours.
     */
    private const int MAX_LIFETIME_SECONDS = 86_400;

    /**
     * The largest token response body to read, in bytes.
     */
    private const int MAX_RESPONSE_BYTES = 1_048_576;

    /**
     * The message for a serialized field that is missing or has the wrong type, given the field's name.
     */
    private const string UNSERIALIZE_ERROR = 'Cannot unserialize AccessToken: %s is missing or has the wrong type.';

    /**
     * The access token value, held so that only getToken() and __toString() reveal it.
     *
     * @var SensitiveParameterValue<mixed>
     */
    private SensitiveParameterValue $token;

    /**
     * Create a new access token instance.
     *
     * Creates an immutable access token with the provided credentials and metadata.
     * The expiration timestamp should be calculated as the current time plus the
     * token's lifetime in seconds (expires_in from OAuth response).
     *
     * @param string      $token   The access token value obtained from the authentication server
     * @param int         $expires Unix timestamp when the token expires and should no longer be used
     * @param string|null $scope   The optional token scope defining granted permissions, or null if no scope restrictions apply
     */
    public function __construct(
        #[SensitiveParameter]
        string $token,
        private int $expires,
        private ?string $scope = null,
    ) {
        $this->token = new SensitiveParameterValue($token);
    }

    /**
     * Describe the token for var_dump() and print_r() without revealing its value.
     *
     * var_dump() and print_r() of a token, or of an object that holds one, show a
     * placeholder instead of the token value. dump(), var_export() and array casts
     * read the properties directly and see only a SensitiveParameterValue in its place.
     * serialize(), getToken() and __toString() still expose the value, so keep those
     * away from logs.
     *
     * @return array{token: string, expires: int, scope: string|null} The expiry and scope, with the token value redacted
     */
    public function __debugInfo(): array
    {
        return [
            'token' => '[redacted]',
            'expires' => $this->expires,
            'scope' => $this->scope,
        ];
    }

    /**
     * Serialize the token, its value included.
     *
     * A token is serialized deliberately, to cache it between requests, so the value is
     * written out in full. Store the result as you would store the token itself.
     *
     * @throws LogicException If the held token is not a string
     *
     * @return array{token: string, expires: int, scope: string|null} The token value, expiry and scope
     */
    public function __serialize(): array
    {
        return [
            'token' => HeldValue::string($this->token),
            'expires' => $this->expires,
            'scope' => $this->scope,
        ];
    }

    /**
     * @inheritDoc
     *
     * @throws LogicException If the held token is not a string
     */
    #[Override]
    public function __toString(): string
    {
        return HeldValue::string($this->token);
    }

    /**
     * Restore a token from what __serialize() wrote, or from what 1.6.1 serialized.
     *
     * A missing scope is read as null.
     *
     * @param array<mixed> $data The serialized fields, keyed by property name
     *
     * @throws UnexpectedValueException If the token or the expiry is missing, or a field has the wrong type
     */
    public function __unserialize(#[SensitiveParameter] array $data): void
    {
        $fields = PropertyNameUnmangler::unmangle($data);
        $token = $fields['token'] ?? null;
        $expires = $fields['expires'] ?? null;
        $scope = $fields['scope'] ?? null;

        if (! is_string($token)) {
            throw new UnexpectedValueException(sprintf(self::UNSERIALIZE_ERROR, 'token'));
        }

        if (! is_int($expires)) {
            throw new UnexpectedValueException(sprintf(self::UNSERIALIZE_ERROR, 'expires'));
        }

        if (null !== $scope && ! is_string($scope)) {
            throw new UnexpectedValueException(sprintf(self::UNSERIALIZE_ERROR, 'scope'));
        }

        $this->token = new SensitiveParameterValue($token);
        $this->expires = $expires;
        $this->scope = $scope;
    }

    /**
     * @inheritDoc
     *
     * The token is treated as opaque: its contents are never decoded or checked here,
     * because the API server verifies it. The expected issuer and audience are unused.
     * An access_token that is empty or holds only whitespace is rejected as missing.
     * A token_type other than "Bearer", in any case, is rejected, because the SDK sends every
     * token with the Bearer scheme; a response without one is accepted. An expires_in over
     * 24 hours counts as 24 hours.
     * A response body larger than 1 MiB is rejected without reading more of it.
     *
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If location capture fails during exception creation
     */
    #[Override]
    public static function fromResponse(ResponseInterface $response, ?string $expectedIssuer = null, ?string $expectedAudience = null): self
    {
        $stream = $response->getBody();
        $body = '';

        while (! $stream->eof() && self::MAX_RESPONSE_BYTES >= strlen($body)) {
            $chunk = $stream->read(self::MAX_RESPONSE_BYTES + 1 - strlen($body));

            if ('' === $chunk) {
                break;
            }

            $body .= $chunk;
        }

        if (self::MAX_RESPONSE_BYTES < strlen($body)) {
            $message = Translator::trans(Messages::NETWORK_RESPONSE_TOO_LARGE, ['limit' => self::MAX_RESPONSE_BYTES]);

            throw SerializationError::Response->exception(response: $response, context: ['message' => $message]);
        }

        $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($data)) {
            throw SerializationError::Response->exception(response: $response, context: ['message' => Translator::trans(Messages::AUTH_INVALID_RESPONSE_FORMAT)]);
        }

        if (! isset($data['access_token'], $data['expires_in'])) {
            throw SerializationError::Response->exception(response: $response, context: ['message' => Translator::trans(Messages::AUTH_MISSING_REQUIRED_FIELDS)]);
        }

        if (! is_string($data['access_token'])) {
            throw SerializationError::InvalidItemType->exception(response: $response, context: ['message' => Translator::trans(Messages::AUTH_ACCESS_TOKEN_MUST_BE_STRING)]);
        }

        if ('' === trim($data['access_token'], " \t\n\r\0\x0B\x0C")) {
            throw SerializationError::Response->exception(response: $response, context: ['message' => Translator::trans(Messages::AUTH_MISSING_REQUIRED_FIELDS)]);
        }

        if (! is_int($data['expires_in'])) {
            throw SerializationError::InvalidItemType->exception(response: $response, context: ['message' => Translator::trans(Messages::AUTH_EXPIRES_IN_MUST_BE_INTEGER)]);
        }

        if (array_key_exists('token_type', $data)) {
            self::assertBearer($data['token_type'], $response);
        }

        return new self(
            token: $data['access_token'],
            expires: time() + min($data['expires_in'], self::MAX_LIFETIME_SECONDS),
            scope: isset($data['scope']) && is_string($data['scope']) ? $data['scope'] : null,
        );
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getExpires(): int
    {
        return $this->expires;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getScope(): ?string
    {
        return $this->scope;
    }

    /**
     * @inheritDoc
     *
     * @throws LogicException If the held token is not a string
     */
    #[Override]
    public function getToken(): string
    {
        return HeldValue::string($this->token);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function isExpired(): bool
    {
        return $this->expires <= time();
    }

    /**
     * Refuse a token type the SDK cannot send, since it sends every token with the Bearer scheme.
     *
     * @param mixed             $type     The response's token_type (for example 'Bearer' or 'DPoP')
     * @param ResponseInterface $response The token response, attached to the exception
     *
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If location capture fails during exception creation
     * @throws SerializationException   If the type is not a string, or is not "bearer" in any case
     */
    private static function assertBearer(mixed $type, ResponseInterface $response): void
    {
        if (is_string($type) && 0 === strcasecmp('bearer', $type)) {
            return;
        }

        $message = Translator::trans(
            Messages::AUTH_UNSUPPORTED_TOKEN_TYPE,
            ['type' => is_string($type) ? ErrorText::cut($type) : get_debug_type($type)],
        );

        throw SerializationError::InvalidItemType->exception(response: $response, context: ['message' => $message]);
    }
}
