[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Services](README.md) / `AuthenticationService.php`

# `src/Services/AuthenticationService.php`

**100.0%** of lines covered: 80 of 80.

[View on GitHub](https://github.com/evansims/openfga-php/blob/c30c84f82bbd555639931078447b1c9bb1fbf7d9/src/Services/AuthenticationService.php) at `c30c84f`

## Uncovered lines

None.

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
     15         use OpenFGA\Network\RequestContext;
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
+    53   406x      }
     54
     55             /**
     56              * @inheritDoc
     57              */
     58             #[Override]
     59             public function getAuthorizationHeader(
     60                 StreamFactoryInterface $streamFactory,
     61                 ?callable $requestSender = null,
     62             ): ?string {
+    63   372x          if (! $this->authentication instanceof AuthenticationInterface) {
+    64   208x              return null;
     65                 }
     66
+    67   164x          $authentication = $this->authentication;
+    68   164x          $startTime = microtime(true);
     69
     70                 try {
+    71   164x              $header = $authentication->getAuthorizationHeader();
     72
+    73   161x              if (null !== $header || ! $authentication->requiresAuthentication()) {
+    74    56x                  return $header;
     75                     }
     76
+    77   107x              $authRequest = $authentication->getAuthenticationRequest($streamFactory);
     78
+    79    90x              if (! $authRequest instanceof RequestContext) {
+    80    13x                  throw $this->missingCredential($authentication);
     81                     }
     82
+    83    77x              if (null === $requestSender) {
+    84     2x                  $reason = 'no request sender is available';
     85
+    86     2x                  throw AuthenticationError::TokenRequestFailed->exception(context: ['reason' => $reason]);
     87                     }
     88
+    89    75x              $header = $this->requestAuthorizationHeader($authentication, $authRequest, $requestSender);
+    90    79x          } catch (Throwable $throwable) {
+    91    79x              $this->telemetryService?->recordAuthenticationEvent(
+    92    79x                  'auth_failure',
+    93    79x                  false,
+    94    79x                  microtime(true) - $startTime,
+    95    79x                  [
+    96    79x                      'strategy' => get_debug_type($authentication),
+    97    79x                      'error' => $throwable instanceof ClientThrowable
+    98    73x                          ? $throwable->kind()->value
+    99    78x                          : get_debug_type($throwable),
+   100    79x                  ],
+   101    79x              );
    102
+   103    79x              throw $throwable;
    104                 }
    105
+   106    33x          $isClientCredentials = $authentication instanceof ClientCredentialAuthentication;
    107
+   108    33x          $this->telemetryService?->recordAuthenticationEvent(
+   109    33x              $isClientCredentials ? 'token_request' : 'auth_request',
+   110    33x              true,
+   111    33x              microtime(true) - $startTime,
+   112    33x              ['strategy' => $isClientCredentials ? 'client_credentials' : get_debug_type($authentication)],
+   113    33x          );
    114
+   115    33x          return $header;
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
+   127     3x          $startTime = microtime(true);
    128
    129                 try {
+   130     3x              $response = $requestSender($context);
    131
+   132     2x              $this->telemetryService?->recordAuthenticationEvent(
+   133     2x                  'auth_http_request',
+   134     2x                  true,
+   135     2x                  microtime(true) - $startTime,
+   136     2x                  [
+   137     2x                      'method' => $context->getMethod()->value,
+   138     2x                      'url' => $context->getUrl(),
+   139     2x                  ],
+   140     2x              );
    141
+   142     2x              return $response;
+   143     1x          } catch (Throwable $throwable) {
+   144     1x              $this->telemetryService?->recordAuthenticationEvent(
+   145     1x                  'auth_http_request',
+   146     1x                  false,
+   147     1x                  microtime(true) - $startTime,
+   148     1x                  [
+   149     1x                      'method' => $context->getMethod()->value,
+   150     1x                      'url' => $context->getUrl(),
+   151     1x                      'error' => $throwable::class,
+   152     1x                  ],
+   153     1x              );
    154
+   155     1x              throw $throwable;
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
    188              * the strategy cannot use becomes TokenInvalid. An AuthenticationException raised by the
    189              * sender or the strategy is passed through unchanged.
    190              *
    191              * @param AuthenticationInterface         $authentication The strategy that built the token request
    192              * @param RequestContext                  $authRequest    The token request to send
    193              * @param callable(RequestContext): mixed $requestSender  Callback that sends the token request
    194              *
    195              * @throws AuthenticationException  When no usable authorization header can be obtained
    196              * @throws InvalidArgumentException If message translation parameters are invalid
    197              * @throws ReflectionException      If exception location capture fails
    198              *
    199              * @return string The authorization header value
    200              */
    201             private function requestAuthorizationHeader(
    202                 AuthenticationInterface $authentication,
    203                 #[SensitiveParameter]
    204                 RequestContext $authRequest,
    205                 callable $requestSender,
    206             ): string {
    207                 try {
+   208    75x              $response = $requestSender($authRequest);
+   209    15x          } catch (AuthenticationException $exception) {
+   210     1x              throw $exception;
+   211    14x          } catch (Throwable $throwable) {
+   212    14x              throw AuthenticationError::TokenRequestFailed->exception(context: ['reason' => $throwable->getMessage()]);
    213                 }
    214
+   215    60x          if (! $response instanceof HttpResponseInterface) {
+   216     1x              throw AuthenticationError::TokenRequestFailed->exception(context: ['reason' => 'the request sender returned no response'], );
    217                 }
    218
+   219    59x          $status = $response->getStatusCode();
    220
+   221    59x          if (200 > $status || 299 < $status) {
+   222    12x              throw AuthenticationError::TokenRequestFailed->exception(context: ['reason' => sprintf('the issuer answered with status %d', $status)], );
    223                 }
    224
    225                 try {
+   226    48x              $authentication->handleAuthenticationResponse($response);
+   227    14x          } catch (AuthenticationException $exception) {
+   228     3x              throw $exception;
+   229    11x          } catch (Throwable $throwable) {
+   230    11x              throw AuthenticationError::TokenInvalid->exception(context: ['message' => $throwable->getMessage()]);
    231                 }
    232
+   233    34x          return $authentication->getAuthorizationHeader() ?? throw AuthenticationError::TokenInvalid->exception();
    234             }
    235         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
