<?php

declare(strict_types=1);

namespace OpenFGA\Services;

use InvalidArgumentException;
use OpenFGA\Authentication\{
    AccessTokenInterface,
    AuthenticationInterface,
    ClientCredentialAuthentication,
    RenewableAuthenticationInterface,
    TokenAuthentication,
};
use OpenFGA\Exceptions\{AuthenticationError, AuthenticationException, ClientThrowable};
use OpenFGA\Network\{RequestContext, RequestRedactor};
use Override;
use Psr\Http\Message\{ResponseInterface as HttpResponseInterface, StreamFactoryInterface};
use ReflectionException;
use SensitiveParameter;
use Throwable;

use function get_debug_type;
use function sprintf;
use function trim;

/**
 * Service implementation for managing authentication in OpenFGA operations.
 *
 * This service encapsulates all authentication-related logic, providing a clean
 * abstraction over the underlying authentication strategies. It handles token
 * management, authentication request flows, and integrates with telemetry for
 * monitoring authentication performance and failures.
 *
 * The service supports multiple authentication strategies through the
 * AuthenticationInterface, automatically handling token refresh and error
 * recovery patterns. It provides consistent error handling and telemetry
 * integration across all authentication operations.
 *
 * When the API refuses a token, renew() discards it for a strategy that implements
 * RenewableAuthenticationInterface, so the next header carries a new one.
 *
 * @see RenewingAuthenticationServiceInterface Service interface
 * @see AuthenticationInterface Authentication strategy interface
 */
final readonly class AuthenticationService implements RenewingAuthenticationServiceInterface
{
    /**
     * Create a new authentication service instance.
     *
     * @param AuthenticationInterface|null   $authentication   The authentication strategy to use
     * @param TelemetryServiceInterface|null $telemetryService Optional telemetry service for monitoring
     */
    public function __construct(
        private ?AuthenticationInterface $authentication = null,
        private ?TelemetryServiceInterface $telemetryService = null,
    ) {
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getAuthorizationHeader(
        StreamFactoryInterface $streamFactory,
        ?callable $requestSender = null,
    ): ?string {
        if (! $this->authentication instanceof AuthenticationInterface) {
            return null;
        }

        $authentication = $this->authentication;
        $startTime = microtime(true);

        try {
            $header = $authentication->getAuthorizationHeader();

            if (null !== $header || ! $authentication->requiresAuthentication()) {
                return $header;
            }

            $authRequest = $authentication->getAuthenticationRequest($streamFactory);

            if (! $authRequest instanceof RequestContext) {
                throw $this->missingCredential($authentication);
            }

            if (null === $requestSender) {
                $reason = 'no request sender is available';

                throw AuthenticationError::TokenRequestFailed->exception(context: ['reason' => $reason]);
            }

            $header = $this->requestAuthorizationHeader($authentication, $authRequest, $requestSender);
        } catch (Throwable $throwable) {
            $this->telemetryService?->recordAuthenticationEvent(
                'auth_failure',
                false,
                microtime(true) - $startTime,
                [
                    'strategy' => get_debug_type($authentication),
                    'error' => $throwable instanceof ClientThrowable
                        ? $throwable->kind()->value
                        : get_debug_type($throwable),
                ],
            );

            throw $throwable;
        }

        $isClientCredentials = $authentication instanceof ClientCredentialAuthentication;

        $this->telemetryService?->recordAuthenticationEvent(
            $isClientCredentials ? 'token_request' : 'auth_request',
            true,
            microtime(true) - $startTime,
            ['strategy' => $isClientCredentials ? 'client_credentials' : get_debug_type($authentication)],
        );

        return $header;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function renew(#[SensitiveParameter] string $refused): bool
    {
        if (! $this->authentication instanceof RenewableAuthenticationInterface) {
            return false;
        }

        $header = $this->authentication->getAuthorizationHeader();

        if (null !== $header && trim($header, " \t") === $refused) {
            $this->authentication->clearToken();
        }

        return true;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function sendAuthenticationRequest(
        #[SensitiveParameter]
        RequestContext $context,
        callable $requestSender,
    ): HttpResponseInterface {
        $startTime = microtime(true);

        try {
            $response = $requestSender($context);

            $this->telemetryService?->recordAuthenticationEvent(
                'auth_http_request',
                true,
                microtime(true) - $startTime,
                [
                    'method' => $context->getMethod()->value,
                    'url' => RequestRedactor::urlString($context->getUrl()),
                ],
            );

            return $response;
        } catch (Throwable $throwable) {
            $this->telemetryService?->recordAuthenticationEvent(
                'auth_http_request',
                false,
                microtime(true) - $startTime,
                [
                    'method' => $context->getMethod()->value,
                    'url' => RequestRedactor::urlString($context->getUrl()),
                    'error' => $throwable::class,
                ],
            );

            throw $throwable;
        }
    }

    /**
     * Build the exception for a strategy that has neither a header nor a token request.
     *
     * A TokenAuthentication holding a token object that has expired gets TokenExpired;
     * every other strategy, including one holding an unexpired token object whose value
     * is blank, has an unusable credential and gets TokenInvalid.
     *
     * @param AuthenticationInterface $authentication The strategy that produced no credential
     *
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return AuthenticationException The exception that fails the call
     */
    private function missingCredential(AuthenticationInterface $authentication): AuthenticationException
    {
        $token = $authentication instanceof TokenAuthentication ? $authentication->getToken() : null;

        if ($token instanceof AccessTokenInterface && $token->isExpired()) {
            return AuthenticationError::TokenExpired->exception();
        }

        return AuthenticationError::TokenInvalid->exception();
    }

    /**
     * Send the token request and turn the issuer's answer into an authorization header.
     *
     * Transport failures and answers outside 200-299 become TokenRequestFailed; a response
     * the strategy cannot use becomes TokenInvalid. The message of what was thrown is kept, as
     * RequestRedactor::failureText() shows it for the token request's URL. An AuthenticationException raised by the
     * sender or the strategy is passed through unchanged.
     *
     * @param AuthenticationInterface         $authentication The strategy that built the token request
     * @param RequestContext                  $authRequest    The token request to send
     * @param callable(RequestContext): mixed $requestSender  Callback that sends the token request
     *
     * @throws AuthenticationException  When no usable authorization header can be obtained
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return string The authorization header value
     */
    private function requestAuthorizationHeader(
        AuthenticationInterface $authentication,
        #[SensitiveParameter]
        RequestContext $authRequest,
        callable $requestSender,
    ): string {
        try {
            $response = $requestSender($authRequest);
        } catch (AuthenticationException $exception) {
            throw $exception;
        } catch (Throwable $throwable) {
            $reason = RequestRedactor::failureText($throwable->getMessage(), $authRequest->getUrl());

            throw AuthenticationError::TokenRequestFailed->exception(context: ['reason' => $reason]);
        }

        if (! $response instanceof HttpResponseInterface) {
            throw AuthenticationError::TokenRequestFailed->exception(context: ['reason' => 'the request sender returned no response'], );
        }

        $status = $response->getStatusCode();

        if (200 > $status || 299 < $status) {
            throw AuthenticationError::TokenRequestFailed->exception(context: ['reason' => sprintf('the issuer answered with status %d', $status)], );
        }

        try {
            $authentication->handleAuthenticationResponse($response);
        } catch (AuthenticationException $exception) {
            throw $exception;
        } catch (Throwable $throwable) {
            $message = RequestRedactor::failureText($throwable->getMessage(), $authRequest->getUrl());

            throw AuthenticationError::TokenInvalid->exception(context: ['message' => $message]);
        }

        return $authentication->getAuthorizationHeader() ?? throw AuthenticationError::TokenInvalid->exception();
    }
}
