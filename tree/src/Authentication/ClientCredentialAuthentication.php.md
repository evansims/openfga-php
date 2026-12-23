[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Authentication](README.md) / `ClientCredentialAuthentication.php`

# `src/Authentication/ClientCredentialAuthentication.php`

**100.0%** of lines covered: 102 of 102.

[View on GitHub](https://github.com/evansims/openfga-php/blob/8352251b8c127e6a5a3ce16f39105a971ec8e7e1/src/Authentication/ClientCredentialAuthentication.php) at `8352251`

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
      5         namespace OpenFGA\Authentication;
      6
      7         use const PHP_QUERY_RFC1738;
      8
      9         use InvalidArgumentException;
     10         use JsonException;
     11         use LogicException;
     12         use OpenFGA\Exceptions\{AuthenticationError, AuthenticationException, ClientThrowable};
     13         use OpenFGA\Network\{HeldValue, HttpUrl, RequestContext, RequestMethod};
     14         use Override;
     15         use Psr\Http\Message\{ResponseInterface, StreamFactoryInterface};
     16         use ReflectionException;
     17         use RuntimeException;
     18         use SensitiveParameter;
     19         use SensitiveParameterValue;
     20         use UnexpectedValueException;
     21
     22         use function array_key_exists;
     23         use function http_build_query;
     24         use function intdiv;
     25         use function is_int;
     26         use function is_string;
     27         use function min;
     28         use function rtrim;
     29         use function sprintf;
     30         use function strcspn;
     31         use function strlen;
     32         use function substr;
     33         use function time;
     34         use function trim;
     35
     36         /**
     37          * OAuth 2.0 Client Credentials authentication strategy for OpenFGA client.
     38          *
     39          * This authentication strategy implements the OAuth 2.0 Client Credentials flow
     40          * for authenticating with the OpenFGA API. It requests a token from the issuer
     41          * with a form-encoded request, sends it with the Bearer scheme, and reuses it
     42          * until shortly before it expires.
     43          *
     44          * The token is treated as opaque: the SDK never decodes it, because the OpenFGA
     45          * API server verifies it. The issuer may be a bare host (https:// is assumed),
     46          * a base URL (the token path /oauth/token is added), or the full token endpoint
     47          * URL, which is used exactly as given.
     48          *
     49          * Issuers differ in how a client says which API it wants a token for. Pass an audience,
     50          * such as 'https://api.us1.fga.dev/', to an issuer that identifies the API that way. Pass a
     51          * scope, such as 'openfga.read openfga.write', to one that grants named permissions, with a
     52          * null audience if it takes no audience. Pass both to an issuer that wants both, and neither
     53          * to one that decides from the client ID alone.
     54          *
     55          * @see https://openfga.dev/docs/getting-started/setup-sdk-client#configuring-authentication Authentication configuration guide
     56          * @see https://datatracker.ietf.org/doc/html/rfc6749#section-4.4 OAuth 2.0 Client Credentials Grant
     57          * @see https://datatracker.ietf.org/doc/html/rfc6749#section-3.3 OAuth 2.0 access token scope
     58          */
     59         final class ClientCredentialAuthentication implements RenewableAuthenticationInterface
     60         {
     61             /**
     62              * Seconds before expiry at which a token stops being reused.
     63              */
     64             private const int EXPIRY_BUFFER_SECONDS = 10;
     65
     66             /**
     67              * The message for a serialized field that is missing or has the wrong type, given the field's name.
     68              */
     69             private const string UNSERIALIZE_ERROR = 'Cannot unserialize ClientCredentialAuthentication: '
     70                 . '%s is missing or has the wrong type.';
     71
     72             /**
     73              * The characters trimmed from both ends of a configured value.
     74              */
     75             private const string WHITESPACE = " \t\n\r\0\x0B\x0C";
     76
     77             /**
     78              * The OAuth client secret, held so that only the token request reveals it.
     79              *
     80              * @var SensitiveParameterValue<mixed>
     81              */
     82             private readonly SensitiveParameterValue $clientSecret;
     83
     84             /**
     85              * The issuer as configured, held so that user info written into it stays hidden.
     86              *
     87              * @var SensitiveParameterValue<mixed>
     88              */
     89             private readonly SensitiveParameterValue $issuer;
     90
     91             /**
     92              * Unix timestamp from which the current token is no longer reused, if any.
     93              */
     94             private ?int $refreshAt = null;
     95
     96             /**
     97              * The current access token, if any.
     98              */
     99             private ?AccessToken $token = null;
    100
    101             /**
    102              * Create a new client credentials authentication strategy.
    103              *
    104              * Initializes an OAuth 2.0 Client Credentials flow authentication strategy
    105              * with the required parameters for token acquisition. The strategy
    106              * automatically handles token requests and refreshes as needed.
    107              *
    108              * Null for the audience or the scope leaves that field out of the token request. A blank
    109              * string, such as an unset environment variable gives, is a mistake instead: the first
    110              * call fails before anything is sent.
    111              *
    112              * @param string      $clientId     The OAuth client ID obtained from your authorization server
    113              * @param string      $clientSecret The OAuth client secret obtained from your authorization server
    114              * @param string|null $audience     The API the token is for, typically the OpenFGA API address (for example
    115              *                                  'https://api.us1.fga.dev/'), or null for an issuer that takes no audience
    116              * @param string      $issuer       The issuer host, base URL or token endpoint URL (for example 'auth.example.com')
    117              * @param string|null $scope        The scopes to ask for, separated by spaces (for example
    118              *                                  'openfga.read openfga.write'), or null for an issuer that needs none
    119              */
    120             public function __construct(
    121                 private readonly string $clientId,
    122                 #[SensitiveParameter]
    123                 string $clientSecret,
    124                 private readonly ?string $audience,
    125                 #[SensitiveParameter]
    126                 string $issuer,
    127                 private readonly ?string $scope = null,
    128             ) {
+   129   185x          $this->clientSecret = new SensitiveParameterValue($clientSecret);
+   130   185x          $this->issuer = new SensitiveParameterValue($issuer);
    131             }
    132
    133             /**
    134              * Describe the strategy for var_dump() and print_r() without revealing its secret.
    135              *
    136              * The client secret is replaced with a placeholder. The issuer is shown without its query
    137              * string or fragment, and anything in it before its last @ is shown as [redacted].
    138              * The current access token, if any, is shown as an object that redacts its own value
    139              * when dumped. dump(), var_export() and array casts read the properties directly and
    140              * see a SensitiveParameterValue in place of the client secret and the issuer, and the
    141              * token hides its own value from them too. serialize() still writes out the secret, the issuer and the token.
    142              *
    143              * @throws LogicException If the held issuer is not a string
    144              *
    145              * @return array{
    146              *     clientId: string,
    147              *     clientSecret: string,
    148              *     audience: string|null,
    149              *     issuer: string,
    150              *     scope: string|null,
    151              *     token: AccessToken|null,
    152              * } The configuration and current token, with the client secret redacted
    153              */
    154             public function __debugInfo(): array
    155             {
+   156    36x          $issuer = trim(HeldValue::string($this->issuer), self::WHITESPACE);
    157
+   158    36x          return [
+   159    36x              'clientId' => $this->clientId,
+   160    36x              'clientSecret' => '[redacted]',
+   161    36x              'audience' => $this->audience,
+   162    36x              'issuer' => '' === $issuer ? '' : HttpUrl::shown($issuer),
+   163    36x              'scope' => $this->scope,
+   164    36x              'token' => $this->token,
+   165    36x          ];
    166             }
    167
    168             /**
    169              * Serialize the strategy, its client secret and current token included.
    170              *
    171              * The client ID, the audience, the scope, the secret and the issuer as configured are written out
    172              * in full, with the SDK's own AccessToken this strategy last fetched (or null) and the
    173              * Unix timestamp from which that token is no longer reused (or null). A strategy
    174              * restored with unserialize() can reuse the token and fetch the next one. Store the
    175              * result as you would store the client secret itself.
    176              *
    177              * @throws LogicException If the held client secret or issuer is not a string
    178              *
    179              * @return array{
    180              *     clientId: string,
    181              *     clientSecret: string,
    182              *     audience: string|null,
    183              *     issuer: string,
    184              *     scope: string|null,
    185              *     token: AccessToken|null,
    186              *     refreshAt: int|null,
    187              * } The configuration, the current token and its refresh point
    188              */
    189             public function __serialize(): array
    190             {
+   191     8x          return [
+   192     8x              'clientId' => $this->clientId,
+   193     8x              'clientSecret' => HeldValue::string($this->clientSecret),
+   194     8x              'audience' => $this->audience,
+   195     8x              'issuer' => HeldValue::string($this->issuer),
+   196     8x              'scope' => $this->scope,
+   197     8x              'token' => $this->token,
+   198     8x              'refreshAt' => $this->refreshAt,
+   199     8x          ];
    200             }
    201
    202             /**
    203              * Restore a strategy from what __serialize() wrote, or from what 1.6.1 serialized.
    204              *
    205              * A missing scope is read as null, because versions before 1.8.0 had none. A missing
    206              * token or refresh point is read as null too, so the strategy asks for a new token
    207              * before its next call. A token must be the SDK's own AccessToken, the only kind this
    208              * strategy ever fetches, so __debugInfo() never hands out another object.
    209              *
    210              * @param array<mixed> $data The serialized fields, keyed by property name
    211              *
    212              * @throws UnexpectedValueException If a credential field is missing, or a field has the wrong type
    213              */
    214             public function __unserialize(#[SensitiveParameter] array $data): void
    215             {
+   216    21x          $fields = PropertyNameUnmangler::unmangle($data);
+   217    21x          $scope = $fields['scope'] ?? null;
+   218    21x          $token = $fields['token'] ?? null;
+   219    21x          $refreshAt = $fields['refreshAt'] ?? null;
    220
+   221    21x          if (null !== $scope && ! is_string($scope)) {
+   222     1x              throw new UnexpectedValueException(sprintf(self::UNSERIALIZE_ERROR, 'scope'));
    223                 }
    224
+   225    20x          if (null !== $token && ! $token instanceof AccessToken) {
+   226     3x              throw new UnexpectedValueException(sprintf(self::UNSERIALIZE_ERROR, 'token'));
    227                 }
    228
+   229    17x          if (null !== $refreshAt && ! is_int($refreshAt)) {
+   230     1x              throw new UnexpectedValueException(sprintf(self::UNSERIALIZE_ERROR, 'refreshAt'));
    231                 }
    232
+   233    16x          $this->clientId = self::serializedString($fields, 'clientId');
+   234    16x          $this->clientSecret = new SensitiveParameterValue(self::serializedString($fields, 'clientSecret'));
+   235    15x          $this->audience = array_key_exists('audience', $fields) && null === $fields['audience']
+   236     2x              ? null
+   237    13x              : self::serializedString($fields, 'audience');
+   238    13x          $this->issuer = new SensitiveParameterValue(self::serializedString($fields, 'issuer'));
+   239    12x          $this->scope = $scope;
+   240    12x          $this->token = $token;
+   241    12x          $this->refreshAt = $refreshAt;
    242             }
    243
    244             /**
    245              * @inheritDoc
    246              */
    247             #[Override]
    248             public function clearToken(): void
    249             {
+   250   105x          $this->token = null;
+   251   105x          $this->refreshAt = null;
    252             }
    253
    254             /**
    255              * @inheritDoc
    256              *
    257              * @throws AuthenticationException  If a credential is blank or the issuer is not a valid http or https URL
    258              * @throws InvalidArgumentException If message translation parameters are invalid
    259              * @throws LogicException           If the held client secret or issuer is not a string
    260              * @throws ReflectionException      If exception location capture fails
    261              */
    262             #[Override]
    263             public function getAuthenticationRequest(StreamFactoryInterface $streamFactory): ?RequestContext
    264             {
+   265   149x          if ($this->hasUsableToken()) {
+   266     3x              return null;
    267                 }
    268
+   269   147x          $clientId = $this->requireField($this->clientId, 'the client ID is empty');
+   270   143x          $clientSecret = $this->requireField(HeldValue::string($this->clientSecret), 'the client secret is empty');
+   271   140x          $audience = $this->optionalField($this->audience, 'the audience is empty (pass null to send none)');
+   272   137x          $issuer = $this->requireField(HeldValue::string($this->issuer), 'the issuer is empty');
+   273   135x          $scope = $this->optionalField($this->scope, 'the scope is empty (pass null to send none)');
    274
+   275   133x          return new RequestContext(
+   276   133x              method: RequestMethod::POST,
+   277   133x              url: $this->tokenUrl($issuer),
+   278   133x              body: $streamFactory->createStream(http_build_query([
+   279   133x                  'grant_type' => 'client_credentials',
+   280   133x                  'client_id' => $clientId,
+   281   133x                  'client_secret' => $clientSecret,
+   282   133x                  'audience' => $audience,
+   283   133x                  'scope' => $scope,
+   284   133x              ], '', '&', PHP_QUERY_RFC1738)),
+   285   133x              headers: [
+   286   133x                  'Accept' => 'application/json',
+   287   133x                  'Content-Type' => 'application/x-www-form-urlencoded',
+   288   133x              ],
+   289   133x              useApiUrl: false,
+   290   133x              resendable: true,
+   291   133x          );
    292             }
    293
    294             /**
    295              * @inheritDoc
    296              *
    297              * @throws LogicException If the held token's value is not a string
    298              */
    299             #[Override]
    300             public function getAuthorizationHeader(): ?string
    301             {
+   302   139x          $token = $this->token;
    303
+   304   139x          if ($token instanceof AccessToken && $this->hasUsableToken()) {
+   305    79x              return 'Bearer ' . $token->getToken();
    306                 }
    307
+   308   132x          return null;
    309             }
    310
    311             /**
    312              * Get the current access token if available.
    313              *
    314              * Returns the stored access token, which may be null if no authentication
    315              * has been performed yet or if the token has been explicitly cleared.
    316              * The returned token may be expired; use the token's isExpired() method
    317              * to check validity.
    318              *
    319              * @return AccessTokenInterface|null The current access token, or null if not authenticated
    320              */
    321             public function getToken(): ?AccessTokenInterface
    322             {
+   323     9x          return $this->token;
    324             }
    325
    326             /**
    327              * Handle the authentication response and update the stored token.
    328              *
    329              * Processes the OAuth token response and stores the access token it carries,
    330              * together with the point from which it is no longer reused. The token itself
    331              * is treated as opaque. Any previous token is discarded first, so a response
    332              * that cannot be used leaves no token behind.
    333              *
    334              * @param ResponseInterface $response The authentication response from the OAuth server
    335              *
    336              * @throws AuthenticationException  If the token has already expired when it arrives
    337              * @throws ClientThrowable          If the response format is invalid, contains unexpected data types, or is missing required fields
    338              * @throws InvalidArgumentException If message translation parameters are invalid
    339              * @throws JsonException            If JSON parsing of the response fails
    340              * @throws ReflectionException      If location capture fails during exception creation
    341              * @throws RuntimeException         If reading the response body fails
    342              */
    343             #[Override]
    344             public function handleAuthenticationResponse(ResponseInterface $response): void
    345             {
+   346   104x          $this->clearToken();
    347
+   348   104x          $token = AccessToken::fromResponse($response);
    349
+   350    91x          if ($token->isExpired()) {
+   351     5x              throw AuthenticationError::TokenInvalid->exception();
    352                 }
    353
+   354    86x          $expires = $token->getExpires();
+   355    86x          $lifetime = $expires - time();
    356
+   357    86x          $this->token = $token;
+   358    86x          $this->refreshAt = $expires - min(self::EXPIRY_BUFFER_SECONDS, intdiv($lifetime, 2));
    359             }
    360
    361             /**
    362              * @inheritDoc
    363              */
    364             #[Override]
    365             public function requiresAuthentication(): bool
    366             {
+   367   126x          return true;
    368             }
    369
    370             /**
    371              * Read a required string field from a serialized strategy.
    372              *
    373              * @param array<string, mixed> $fields The serialized fields, keyed by property name
    374              * @param string               $name   The field to read (for example 'clientSecret')
    375              *
    376              * @throws UnexpectedValueException If the field is missing or is not a string
    377              *
    378              * @return string The field's value
    379              */
    380             private static function serializedString(#[SensitiveParameter] array $fields, string $name): string
    381             {
+   382    16x          if (isset($fields[$name]) && is_string($fields[$name])) {
+   383    16x              return $fields[$name];
    384                 }
    385
+   386     4x          throw new UnexpectedValueException(sprintf(self::UNSERIALIZE_ERROR, $name));
    387             }
    388
    389             /**
    390              * Check whether a token is held and has not reached its refresh point.
    391              *
    392              * @return bool True while the stored token may still be sent
    393              */
    394             private function hasUsableToken(): bool
    395             {
+   396   154x          return $this->token instanceof AccessToken
+   397   154x              && null !== $this->refreshAt
+   398   154x              && time() < $this->refreshAt;
    399             }
    400
    401             /**
    402              * Trim a field the issuer may not need, and reject it when it is set but blank.
    403              *
    404              * @param string|null $value  The configured value, or null for none
    405              * @param string      $reason The failure reason to report when the value is blank
    406              *                            (for example 'the scope is empty (pass null to send none)')
    407              *
    408              * @throws AuthenticationException  If the value is blank
    409              * @throws InvalidArgumentException If message translation parameters are invalid
    410              * @throws ReflectionException      If exception location capture fails
    411              *
    412              * @return string|null The trimmed value, or null, which http_build_query() leaves out of the token request
    413              */
    414             private function optionalField(?string $value, string $reason): ?string
    415             {
+   416   140x          return null === $value ? null : $this->requireField($value, $reason);
    417             }
    418
    419             /**
    420              * Trim a credential field and reject it when it is blank.
    421              *
    422              * @param string $value  The configured value
    423              * @param string $reason The failure reason to report when the value is blank (for example 'the issuer is empty')
    424              *
    425              * @throws AuthenticationException  If the value is blank
    426              * @throws InvalidArgumentException If message translation parameters are invalid
    427              * @throws ReflectionException      If exception location capture fails
    428              *
    429              * @return string The trimmed value
    430              */
    431             private function requireField(string $value, string $reason): string
    432             {
+   433   147x          $trimmed = trim($value, self::WHITESPACE);
    434
+   435   147x          if ('' === $trimmed) {
+   436    14x              throw AuthenticationError::TokenRequestFailed->exception(context: ['reason' => $reason]);
    437                 }
    438
+   439   143x          return $trimmed;
    440             }
    441
    442             /**
    443              * Build the token endpoint URL from the configured issuer.
    444              *
    445              * An issuer without a scheme gets https://. The issuer is rejected when it holds
    446              * whitespace or a control character, cannot be parsed, has a scheme other than
    447              * http or https, has no host, or carries credentials. Nothing else is checked: the
    448              * PSR-7 factory and the HTTP client reject what they cannot send. An issuer whose
    449              * path is empty or "/" gets the path /oauth/token; any other issuer is used exactly
    450              * as given, query string included.
    451              *
    452              * @param string $issuer The trimmed issuer (for example 'auth.example.com' or 'https://auth.example.com/oauth/token')
    453              *
    454              * @throws AuthenticationException  If the issuer is not a valid http or https URL or contains credentials
    455              * @throws InvalidArgumentException If message translation parameters are invalid
    456              * @throws ReflectionException      If exception location capture fails
    457              *
    458              * @return string The URL the token request is sent to
    459              */
    460             private function tokenUrl(#[SensitiveParameter] string $issuer): string
    461             {
+   462   133x          $url = '' !== HttpUrl::schemePrefix($issuer) ? $issuer : 'https://' . $issuer;
+   463   133x          $parts = HttpUrl::parse($url);
    464
+   465   133x          if (null === $parts) {
+   466     7x              throw AuthenticationError::TokenRequestFailed->exception(context: ['reason' => 'the issuer is not a valid http or https URL']);
    467                 }
    468
+   469   126x          if (isset($parts['user']) || isset($parts['pass'])) {
+   470     3x              throw AuthenticationError::TokenRequestFailed->exception(context: ['reason' => 'the issuer must not contain credentials']);
    471                 }
    472
+   473   123x          $path = $parts['path'] ?? '';
    474
+   475   123x          if ('' !== $path && '/' !== $path) {
+   476    12x              return $url;
    477                 }
    478
+   479   111x          $authorityStart = strlen($parts['scheme']) + 3;
+   480   111x          $baseLength = $authorityStart + strcspn($url, '?#', $authorityStart);
    481
+   482   111x          return rtrim(substr($url, 0, $baseLength), '/') . '/oauth/token' . substr($url, $baseLength);
    483             }
    484         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
