[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Services](README.md) / `AuthenticationService.php`

# `src/Services/AuthenticationService.php`

**100.0%** of lines covered: 88 of 88.

[View on GitHub](https://github.com/evansims/openfga-php/blob/fab9cf94edd8760e45355f90fc00991942305e7b/src/Services/AuthenticationService.php) at `fab9cf9`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-22 | no change | 100.0% | [#196 feat: opt-in token renewal interfaces and a client credentials scope](https://github.com/evansims/openfga-php/pull/196) |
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
     12             RenewableAuthenticationInterface,
     13             TokenAuthentication,
     14         };
     15         use OpenFGA\Exceptions\{AuthenticationError, AuthenticationException, ClientThrowable};
     16         use OpenFGA\Network\{RequestContext, RequestRedactor};
     17         use Override;
     18         use Psr\Http\Message\{ResponseInterface as HttpResponseInterface, StreamFactoryInterface};
     19         use ReflectionException;
     20         use SensitiveParameter;
     21         use Throwable;
     22
     23         use function get_debug_type;
     24         use function sprintf;
     25         use function trim;
     26
     27         /**
     28          * Service implementation for managing authentication in OpenFGA operations.
     29          *
     30          * This service encapsulates all authentication-related logic, providing a clean
     31          * abstraction over the underlying authentication strategies. It handles token
     32          * management, authentication request flows, and integrates with telemetry for
     33          * monitoring authentication performance and failures.
     34          *
     35          * The service supports multiple authentication strategies through the
     36          * AuthenticationInterface, automatically handling token refresh and error
     37          * recovery patterns. It provides consistent error handling and telemetry
     38          * integration across all authentication operations.
     39          *
     40          * When the API refuses a token, renew() discards it for a strategy that implements
     41          * RenewableAuthenticationInterface, so the next header carries a new one.
     42          *
     43          * @see RenewingAuthenticationServiceInterface Service interface
     44          * @see AuthenticationInterface Authentication strategy interface
     45          */
     46         final readonly class AuthenticationService implements RenewingAuthenticationServiceInterface
     47         {
     48             /**
     49              * Create a new authentication service instance.
     50              *
     51              * @param AuthenticationInterface|null   $authentication   The authentication strategy to use
     52              * @param TelemetryServiceInterface|null $telemetryService Optional telemetry service for monitoring
     53              */
     54             public function __construct(
     55                 private ?AuthenticationInterface $authentication = null,
     56                 private ?TelemetryServiceInterface $telemetryService = null,
     57             ) {
+    58   653x      }
     59
     60             /**
     61              * @inheritDoc
     62              */
     63             #[Override]
     64             public function getAuthorizationHeader(
     65                 StreamFactoryInterface $streamFactory,
     66                 ?callable $requestSender = null,
     67             ): ?string {
+    68   601x          if (! $this->authentication instanceof AuthenticationInterface) {
+    69   385x              return null;
     70                 }
     71
+    72   216x          $authentication = $this->authentication;
+    73   216x          $startTime = microtime(true);
     74
     75                 try {
+    76   216x              $header = $authentication->getAuthorizationHeader();
     77
+    78   213x              if (null !== $header || ! $authentication->requiresAuthentication()) {
+    79    73x                  return $header;
     80                     }
     81
+    82   157x              $authRequest = $authentication->getAuthenticationRequest($streamFactory);
     83
+    84   137x              if (! $authRequest instanceof RequestContext) {
+    85    13x                  throw $this->missingCredential($authentication);
     86                     }
     87
+    88   124x              if (null === $requestSender) {
+    89     2x                  $reason = 'no request sender is available';
     90
+    91     2x                  throw AuthenticationError::TokenRequestFailed->exception(context: ['reason' => $reason]);
     92                     }
     93
+    94   122x              $header = $this->requestAuthorizationHeader($authentication, $authRequest, $requestSender);
+    95    92x          } catch (Throwable $throwable) {
+    96    92x              $this->telemetryService?->recordAuthenticationEvent(
+    97    92x                  'auth_failure',
+    98    92x                  false,
+    99    92x                  microtime(true) - $startTime,
+   100    92x                  [
+   101    92x                      'strategy' => get_debug_type($authentication),
+   102    92x                      'error' => $throwable instanceof ClientThrowable
+   103    86x                          ? $throwable->kind()->value
+   104    91x                          : get_debug_type($throwable),
+   105    92x                  ],
+   106    92x              );
    107
+   108    92x              throw $throwable;
    109                 }
    110
+   111    72x          $isClientCredentials = $authentication instanceof ClientCredentialAuthentication;
    112
+   113    72x          $this->telemetryService?->recordAuthenticationEvent(
+   114    72x              $isClientCredentials ? 'token_request' : 'auth_request',
+   115    72x              true,
+   116    72x              microtime(true) - $startTime,
+   117    72x              ['strategy' => $isClientCredentials ? 'client_credentials' : get_debug_type($authentication)],
+   118    72x          );
    119
+   120    72x          return $header;
    121             }
    122
    123             /**
    124              * @inheritDoc
    125              */
    126             #[Override]
    127             public function renew(#[SensitiveParameter] string $refused): bool
    128             {
+   129    34x          if (! $this->authentication instanceof RenewableAuthenticationInterface) {
+   130     4x              return false;
    131                 }
    132
+   133    30x          $header = $this->authentication->getAuthorizationHeader();
    134
+   135    30x          if (null !== $header && trim($header, " \t") === $refused) {
+   136    27x              $this->authentication->clearToken();
    137                 }
    138
+   139    30x          return true;
    140             }
    141
    142             /**
    143              * @inheritDoc
    144              */
    145             #[Override]
    146             public function sendAuthenticationRequest(
    147                 #[SensitiveParameter]
    148                 RequestContext $context,
    149                 callable $requestSender,
    150             ): HttpResponseInterface {
+   151     5x          $startTime = microtime(true);
    152
    153                 try {
+   154     5x              $response = $requestSender($context);
    155
+   156     3x              $this->telemetryService?->recordAuthenticationEvent(
+   157     3x                  'auth_http_request',
+   158     3x                  true,
+   159     3x                  microtime(true) - $startTime,
+   160     3x                  [
+   161     3x                      'method' => $context->getMethod()->value,
+   162     3x                      'url' => RequestRedactor::urlString($context->getUrl()),
+   163     3x                  ],
+   164     3x              );
    165
+   166     3x              return $response;
+   167     2x          } catch (Throwable $throwable) {
+   168     2x              $this->telemetryService?->recordAuthenticationEvent(
+   169     2x                  'auth_http_request',
+   170     2x                  false,
+   171     2x                  microtime(true) - $startTime,
+   172     2x                  [
+   173     2x                      'method' => $context->getMethod()->value,
+   174     2x                      'url' => RequestRedactor::urlString($context->getUrl()),
+   175     2x                      'error' => $throwable::class,
+   176     2x                  ],
+   177     2x              );
    178
+   179     2x              throw $throwable;
    180                 }
    181             }
    182
    183             /**
    184              * Build the exception for a strategy that has neither a header nor a token request.
    185              *
    186              * A TokenAuthentication holding a token object that has expired gets TokenExpired;
    187              * every other strategy, including one holding an unexpired token object whose value
    188              * is blank, has an unusable credential and gets TokenInvalid.
    189              *
    190              * @param AuthenticationInterface $authentication The strategy that produced no credential
    191              *
    192              * @throws InvalidArgumentException If message translation parameters are invalid
    193              * @throws ReflectionException      If exception location capture fails
    194              *
    195              * @return AuthenticationException The exception that fails the call
    196              */
    197             private function missingCredential(AuthenticationInterface $authentication): AuthenticationException
    198             {
+   199    13x          $token = $authentication instanceof TokenAuthentication ? $authentication->getToken() : null;
    200
+   201    13x          if ($token instanceof AccessTokenInterface && $token->isExpired()) {
+   202     3x              return AuthenticationError::TokenExpired->exception();
    203                 }
    204
+   205    10x          return AuthenticationError::TokenInvalid->exception();
    206             }
    207
    208             /**
    209              * Send the token request and turn the issuer's answer into an authorization header.
    210              *
    211              * Transport failures and answers outside 200-299 become TokenRequestFailed; a response
    212              * the strategy cannot use becomes TokenInvalid. The message of what was thrown is kept, as
    213              * RequestRedactor::failureText() shows it for the token request's URL. An AuthenticationException raised by the
    214              * sender or the strategy is passed through unchanged.
    215              *
    216              * @param AuthenticationInterface         $authentication The strategy that built the token request
    217              * @param RequestContext                  $authRequest    The token request to send
    218              * @param callable(RequestContext): mixed $requestSender  Callback that sends the token request
    219              *
    220              * @throws AuthenticationException  When no usable authorization header can be obtained
    221              * @throws InvalidArgumentException If message translation parameters are invalid
    222              * @throws ReflectionException      If exception location capture fails
    223              *
    224              * @return string The authorization header value
    225              */
    226             private function requestAuthorizationHeader(
    227                 AuthenticationInterface $authentication,
    228                 #[SensitiveParameter]
    229                 RequestContext $authRequest,
    230                 callable $requestSender,
    231             ): string {
    232                 try {
+   233   122x              $response = $requestSender($authRequest);
+   234    19x          } catch (AuthenticationException $exception) {
+   235     1x              throw $exception;
+   236    18x          } catch (Throwable $throwable) {
+   237    18x              $reason = RequestRedactor::failureText($throwable->getMessage(), $authRequest->getUrl());
    238
+   239    18x              throw AuthenticationError::TokenRequestFailed->exception(context: ['reason' => $reason]);
    240                 }
    241
+   242   103x          if (! $response instanceof HttpResponseInterface) {
+   243     1x              throw AuthenticationError::TokenRequestFailed->exception(context: ['reason' => 'the request sender returned no response'], );
    244                 }
    245
+   246   102x          $status = $response->getStatusCode();
    247
+   248   102x          if (200 > $status || 299 < $status) {
+   249    15x              throw AuthenticationError::TokenRequestFailed->exception(context: ['reason' => sprintf('the issuer answered with status %d', $status)], );
    250                 }
    251
    252                 try {
+   253    90x              $authentication->handleAuthenticationResponse($response);
+   254    17x          } catch (AuthenticationException $exception) {
+   255     3x              throw $exception;
+   256    14x          } catch (Throwable $throwable) {
+   257    14x              $message = RequestRedactor::failureText($throwable->getMessage(), $authRequest->getUrl());
    258
+   259    14x              throw AuthenticationError::TokenInvalid->exception(context: ['message' => $message]);
    260                 }
    261
+   262    73x          return $authentication->getAuthorizationHeader() ?? throw AuthenticationError::TokenInvalid->exception();
    263             }
    264         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
