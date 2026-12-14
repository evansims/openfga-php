<?php

declare(strict_types=1);

namespace OpenFGA\Authentication;

use OpenFGA\Network\RequestContext;
use Override;
use Psr\Http\Message\{ResponseInterface, StreamFactoryInterface};
use SensitiveParameter;

use function is_string;
use function preg_match;
use function strcasecmp;
use function trim;

/**
 * Token-based authentication strategy for OpenFGA client.
 *
 * This authentication strategy uses a pre-shared token (such as a Bearer token
 * or API key) for authentication with the OpenFGA API. The token is provided
 * during construction, trimmed, and sent with the Bearer scheme on every request;
 * a string that already starts with the Bearer scheme is sent as given. A blank
 * string, or one that holds only the scheme, produces no header.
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
     * A string token is replaced with a placeholder. An access token object is shown
     * as is, because it redacts its own value when dumped.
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
     */
    #[Override]
    public function getAuthorizationHeader(): ?string
    {
        if (is_string($this->token)) {
            $token = trim($this->token);

            if ('' === $token || 0 === strcasecmp($token, 'Bearer')) {
                return null;
            }

            if (1 === preg_match('/^bearer\s/i', $token)) {
                return $token;
            }

            return 'Bearer ' . $token;
        }

        if ($this->token->isExpired()) {
            return null;
        }

        return 'Bearer ' . $this->token->getToken();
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
}
