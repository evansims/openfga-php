[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Services](README.md) / `AuthenticationService.php`

# `src/Services/AuthenticationService.php`

**100.0%** of lines covered: 82 of 82.

[View on GitHub](https://github.com/evansims/openfga-php/blob/15127cddcf7bde5100df88922aa482040319b7bf/src/Services/AuthenticationService.php) at `15127cd`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-22 | no change | 100.0% | [#192 fix: harden the SDK against hostile servers and credential exposure](https://github.com/evansims/openfga-php/pull/192) |

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Services;
      6
      7         use InvalidArgumentException;
      8         use OpenFGA\Authentication\{
      9             AccessTokenInterface,
     10             AuthenticationInterface,
     11             ClientCredentialAuthentication,
     12             TokenAuthentication,
     13         };
     14         use OpenFGA\Exceptions\{AuthenticationError, AuthenticationException, ClientThrowable};
     15         use OpenFGA\Network\{RequestContext, RequestRedactor};
     16         use Override;
     17         use Psr\Http\Message\{ResponseInterface as HttpResponseInterface, StreamFactoryInterface};
     18         use ReflectionException;
     19         use SensitiveParameter;
     20         use Throwable;
     21
     22         use function get_debug_type;
     23         use function sprintf;
     24
     25         /**
     26          * Service implementation for managing authentication in OpenFGA operations.
     27          *
     28          * This service encapsulates all authentication-related logic, providing a clean
     29          * abstraction over the underlying authentication strategies. It handles token
     30          * management, authentication request flows, and integrates with telemetry for
     31          * monitoring authentication performance and failures.
     32          *
     33          * The service supports multiple authentication strategies through the
     34          * AuthenticationInterface, automatically handling token refresh and error
     35          * recovery patterns. It provides consistent error handling and telemetry
     36          * integration across all authentication operations.
     37          *
     38          * @see AuthenticationServiceInterface Service interface
     39          * @see AuthenticationInterface Authentication strategy interface
     40          */
     41         final readonly class AuthenticationService implements AuthenticationServiceInterface
     42         {
     43             /**
     44              * Create a new authentication service instance.
     45              *
     46              * @param AuthenticationInterface|null   $authentication   The authentication strategy to use
     47              * @param TelemetryServiceInterface|null $telemetryService Optional telemetry service for monitoring
     48              */
     49             public function __construct(
     50                 private ?AuthenticationInterface $authentication = null,
     51                 private ?TelemetryServiceInterface $telemetryService = null,
     52             ) {
+    53   639x      }
     54
     55             /**
     56              * @inheritDoc
     57              */
     58             #[Override]
     59             public function getAuthorizationHeader(
     60                 StreamFactoryInterface $streamFactory,
     61                 ?callable $requestSender = null,
     62             ): ?string {
+    63   563x          if (! $this->authentication instanceof AuthenticationInterface) {
+    64   359x              return null;
     65                 }
     66
+    67   204x          $authentication = $this->authentication;
+    68   204x          $startTime = microtime(true);
     69
     70                 try {
+    71   204x              $header = $authentication->getAuthorizationHeader();
     72
+    73   201x              if (null !== $header || ! $authentication->requiresAuthentication()) {
+    74    71x                  return $header;
     75                     }
     76
+    77   144x              $authRequest = $authentication->getAuthenticationRequest($streamFactory);
     78
+    79   127x              if (! $authRequest instanceof RequestContext) {
+    80    13x                  throw $this->missingCredential($authentication);
     81                     }
     82
+    83   114x              if (null === $requestSender) {
+    84     2x                  $reason = 'no request sender is available';
     85
+    86     2x                  throw AuthenticationError::TokenRequestFailed->exception(context: ['reason' => $reason]);
     87                     }
     88
+    89   112x              $header = $this->requestAuthorizationHeader($authentication, $authRequest, $requestSender);
+    90    89x          } catch (Throwable $throwable) {
+    91    89x              $this->telemetryService?->recordAuthenticationEvent(
+    92    89x                  'auth_failure',
+    93    89x                  false,
+    94    89x                  microtime(true) - $startTime,
+    95    89x                  [
+    96    89x                      'strategy' => get_debug_type($authentication),
+    97    89x                      'error' => $throwable instanceof ClientThrowable
+    98    83x                          ? $throwable->kind()->value
+    99    88x                          : get_debug_type($throwable),
+   100    89x                  ],
+   101    89x              );
    102
+   103    89x              throw $throwable;
    104                 }
    105
+   106    62x          $isClientCredentials = $authentication instanceof ClientCredentialAuthentication;
    107
+   108    62x          $this->telemetryService?->recordAuthenticationEvent(
+   109    62x              $isClientCredentials ? 'token_request' : 'auth_request',
+   110    62x              true,
+   111    62x              microtime(true) - $startTime,
+   112    62x              ['strategy' => $isClientCredentials ? 'client_credentials' : get_debug_type($authentication)],
+   113    62x          );
    114
+   115    62x          return $header;
    116             }
    117
    118             /**
    119              * @inheritDoc
    120              */
    121             #[Override]
    122             public function sendAuthenticationRequest(
    123                 #[SensitiveParameter]
    124                 RequestContext $context,
    125                 callable $requestSender,
    126             ): HttpResponseInterface {
+   127     6x          $startTime = microtime(true);
    128
    129                 try {
+   130     6x              $response = $requestSender($context);
    131
+   132     4x              $this->telemetryService?->recordAuthenticationEvent(
+   133     4x                  'auth_http_request',
+   134     4x                  true,
+   135     4x                  microtime(true) - $startTime,
+   136     4x                  [
+   137     4x                      'method' => $context->getMethod()->value,
+   138     4x                      'url' => RequestRedactor::urlString($context->getUrl()),
+   139     4x                  ],
+   140     4x              );
    141
+   142     4x              return $response;
+   143     2x          } catch (Throwable $throwable) {
+   144     2x              $this->telemetryService?->recordAuthenticationEvent(
+   145     2x                  'auth_http_request',
+   146     2x                  false,
+   147     2x                  microtime(true) - $startTime,
+   148     2x                  [
+   149     2x                      'method' => $context->getMethod()->value,
+   150     2x                      'url' => RequestRedactor::urlString($context->getUrl()),
+   151     2x                      'error' => $throwable::class,
+   152     2x                  ],
+   153     2x              );
    154
+   155     2x              throw $throwable;
    156                 }
    157             }
    158
    159             /**
    160              * Build the exception for a strategy that has neither a header nor a token request.
    161              *
    162              * A TokenAuthentication holding a token object that has expired gets TokenExpired;
    163              * every other strategy, including one holding an unexpired token object whose value
    164              * is blank, has an unusable credential and gets TokenInvalid.
    165              *
    166              * @param AuthenticationInterface $authentication The strategy that produced no credential
    167              *
    168              * @throws InvalidArgumentException If message translation parameters are invalid
    169              * @throws ReflectionException      If exception location capture fails
    170              *
    171              * @return AuthenticationException The exception that fails the call
    172              */
    173             private function missingCredential(AuthenticationInterface $authentication): AuthenticationException
    174             {
+   175    13x          $token = $authentication instanceof TokenAuthentication ? $authentication->getToken() : null;
    176
+   177    13x          if ($token instanceof AccessTokenInterface && $token->isExpired()) {
+   178     3x              return AuthenticationError::TokenExpired->exception();
    179                 }
    180
+   181    10x          return AuthenticationError::TokenInvalid->exception();
    182             }
    183
    184             /**
    185              * Send the token request and turn the issuer's answer into an authorization header.
    186              *
    187              * Transport failures and answers outside 200-299 become TokenRequestFailed; a response
    188              * the strategy cannot use becomes TokenInvalid. The message of what was thrown is kept, as
    189              * RequestRedactor::failureText() shows it for the token request's URL. An AuthenticationException raised by the
    190              * sender or the strategy is passed through unchanged.
    191              *
    192              * @param AuthenticationInterface         $authentication The strategy that built the token request
    193              * @param RequestContext                  $authRequest    The token request to send
    194              * @param callable(RequestContext): mixed $requestSender  Callback that sends the token request
    195              *
    196              * @throws AuthenticationException  When no usable authorization header can be obtained
    197              * @throws InvalidArgumentException If message translation parameters are invalid
    198              * @throws ReflectionException      If exception location capture fails
    199              *
    200              * @return string The authorization header value
    201              */
    202             private function requestAuthorizationHeader(
    203                 AuthenticationInterface $authentication,
    204                 #[SensitiveParameter]
    205                 RequestContext $authRequest,
    206                 callable $requestSender,
    207             ): string {
    208                 try {
+   209   112x              $response = $requestSender($authRequest);
+   210    19x          } catch (AuthenticationException $exception) {
+   211     1x              throw $exception;
+   212    18x          } catch (Throwable $throwable) {
+   213    18x              $reason = RequestRedactor::failureText($throwable->getMessage(), $authRequest->getUrl());
    214
+   215    18x              throw AuthenticationError::TokenRequestFailed->exception(context: ['reason' => $reason]);
    216                 }
    217
+   218    93x          if (! $response instanceof HttpResponseInterface) {
+   219     1x              throw AuthenticationError::TokenRequestFailed->exception(context: ['reason' => 'the request sender returned no response'], );
    220                 }
    221
+   222    92x          $status = $response->getStatusCode();
    223
+   224    92x          if (200 > $status || 299 < $status) {
+   225    15x              throw AuthenticationError::TokenRequestFailed->exception(context: ['reason' => sprintf('the issuer answered with status %d', $status)], );
    226                 }
    227
    228                 try {
+   229    80x              $authentication->handleAuthenticationResponse($response);
+   230    17x          } catch (AuthenticationException $exception) {
+   231     3x              throw $exception;
+   232    14x          } catch (Throwable $throwable) {
+   233    14x              $message = RequestRedactor::failureText($throwable->getMessage(), $authRequest->getUrl());
    234
+   235    14x              throw AuthenticationError::TokenInvalid->exception(context: ['message' => $message]);
    236                 }
    237
+   238    63x          return $authentication->getAuthorizationHeader() ?? throw AuthenticationError::TokenInvalid->exception();
    239             }
    240         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
