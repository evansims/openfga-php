<?php

declare(strict_types=1);

namespace OpenFGA\Authentication;

use OpenFGA\Services\RenewingAuthenticationServiceInterface;

/**
 * Authentication strategy whose token can be replaced when the API refuses it.
 *
 * An issuer can revoke a token long before it expires. Implement this interface instead of
 * AuthenticationInterface when your strategy keeps a token and can obtain another, and the SDK
 * recovers from a `401` for you: it discards the token, asks the strategy for a new one, and
 * sends the refused request once more. A strategy that implements only AuthenticationInterface,
 * such as TokenAuthentication with its fixed key, has nothing to renew, so its `401` reaches
 * you at once.
 *
 * @see AuthenticationInterface The methods every strategy has
 * @see ClientCredentialAuthentication The SDK's own renewable strategy
 * @see RenewingAuthenticationServiceInterface The service that decides when to discard a token
 */
interface RenewableAuthenticationInterface extends AuthenticationInterface
{
    /**
     * Discard the token the strategy holds, so that the next API request gets a new one.
     *
     * The SDK calls this after the API answered a request with `401`, and only while
     * getAuthorizationHeader() still returns the header that was refused. It then calls
     * getAuthorizationHeader() again. From here on that method must not offer the discarded
     * token: return a header with a new token, or null to have the SDK send the request
     * getAuthenticationRequest() returns and pass the answer to handleAuthenticationResponse().
     *
     * Only forget the token here, and leave fetching the new one to those methods. Clearing a
     * strategy that holds no token does nothing.
     */
    public function clearToken(): void;
}
