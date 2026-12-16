[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Authentication](README.md) / `ClientCredentialAuthentication.php`

# `src/Authentication/ClientCredentialAuthentication.php`

**100.0%** of lines covered: 90 of 90.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Authentication/ClientCredentialAuthentication.php) at `47f6198`

## Uncovered lines

None.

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
     22         use function http_build_query;
     23         use function intdiv;
     24         use function is_int;
     25         use function is_string;
     26         use function min;
     27         use function rtrim;
     28         use function sprintf;
     29         use function strcspn;
     30         use function strlen;
     31         use function substr;
     32         use function time;
     33         use function trim;
     34
     35         /**
     36          * OAuth 2.0 Client Credentials authentication strategy for OpenFGA client.
     37          *
     38          * This authentication strategy implements the OAuth 2.0 Client Credentials flow
     39          * for authenticating with the OpenFGA API. It requests a token from the issuer
     40          * with a form-encoded request, sends it with the Bearer scheme, and reuses it
     41          * until shortly before it expires.
     42          *
     43          * The token is treated as opaque: the SDK never decodes it, because the OpenFGA
     44          * API server verifies it. The issuer may be a bare host (https:// is assumed),
     45          * a base URL (the token path /oauth/token is added), or the full token endpoint
     46          * URL, which is used exactly as given.
     47          *
     48          * @see https://openfga.dev/docs/getting-started/setup-sdk-client#configuring-authentication Authentication configuration guide
     49          * @see https://datatracker.ietf.org/doc/html/rfc6749#section-4.4 OAuth 2.0 Client Credentials Grant
     50          */
     51         final class ClientCredentialAuthentication implements AuthenticationInterface
     52         {
     53             /**
     54              * Seconds before expiry at which a token stops being reused.
     55              */
     56             private const int EXPIRY_BUFFER_SECONDS = 10;
     57
     58             /**
     59              * The message for a serialized field that is missing or has the wrong type, given the field's name.
     60              */
     61             private const string UNSERIALIZE_ERROR = 'Cannot unserialize ClientCredentialAuthentication: '
     62                 . '%s is missing or has the wrong type.';
     63
     64             /**
     65              * The characters trimmed from both ends of a configured value.
     66              */
     67             private const string WHITESPACE = " \t\n\r\0\x0B\x0C";
     68
     69             /**
     70              * The OAuth client secret, held so that only the token request reveals it.
     71              */
     72             private readonly SensitiveParameterValue $clientSecret;
     73
     74             /**
     75              * The issuer as configured, held so that user info written into it stays hidden.
     76              */
     77             private readonly SensitiveParameterValue $issuer;
     78
     79             /**
     80              * Unix timestamp from which the current token is no longer reused, if any.
     81              */
     82             private ?int $refreshAt = null;
     83
     84             /**
     85              * The current access token, if any.
     86              */
     87             private ?AccessToken $token = null;
     88
     89             /**
     90              * Create a new client credentials authentication strategy.
     91              *
     92              * Initializes an OAuth 2.0 Client Credentials flow authentication strategy
     93              * with the required parameters for token acquisition. The strategy
     94              * automatically handles token requests and refreshes as needed.
     95              *
     96              * @param string $clientId     The OAuth client ID obtained from your authorization server
     97              * @param string $clientSecret The OAuth client secret obtained from your authorization server
     98              * @param string $audience     The OAuth audience parameter (typically the OpenFGA API address)
     99              * @param string $issuer       The issuer host, base URL or token endpoint URL (for example 'auth.example.com')
    100              */
    101             public function __construct(
    102                 private readonly string $clientId,
    103                 #[SensitiveParameter]
    104                 string $clientSecret,
    105                 private readonly string $audience,
    106                 #[SensitiveParameter]
    107                 string $issuer,
    108             ) {
+   109   114x          $this->clientSecret = new SensitiveParameterValue($clientSecret);
+   110   114x          $this->issuer = new SensitiveParameterValue($issuer);
    111             }
    112
    113             /**
    114              * Describe the strategy for var_dump() and print_r() without revealing its secret.
    115              *
    116              * The client secret is replaced with a placeholder, and anything in the issuer
    117              * before its last @ is shown as [redacted]. The current access token, if any, is
    118              * shown as an object that redacts its own value when dumped. dump(), var_export()
    119              * and array casts read the properties directly and see a SensitiveParameterValue in
    120              * place of the client secret and the issuer, and the token hides its own value from
    121              * them too. serialize() still writes out the secret, the issuer and the token.
    122              *
    123              * @throws LogicException If the held issuer is not a string
    124              *
    125              * @return array{
    126              *     clientId: string,
    127              *     clientSecret: string,
    128              *     audience: string,
    129              *     issuer: string,
    130              *     token: AccessToken|null,
    131              * } The configuration and current token, with the client secret redacted
    132              */
    133             public function __debugInfo(): array
    134             {
+   135    22x          return [
+   136    22x              'clientId' => $this->clientId,
+   137    22x              'clientSecret' => '[redacted]',
+   138    22x              'audience' => $this->audience,
+   139    22x              'issuer' => HttpUrl::withoutUserInfo(trim(HeldValue::string($this->issuer), self::WHITESPACE)),
+   140    22x              'token' => $this->token,
+   141    22x          ];
    142             }
    143
    144             /**
    145              * Serialize the strategy, its client secret and current token included.
    146              *
    147              * The client ID, the audience, the secret and the issuer as configured are written out
    148              * in full, with the SDK's own AccessToken this strategy last fetched (or null) and the
    149              * Unix timestamp from which that token is no longer reused (or null). A strategy
    150              * restored with unserialize() can reuse the token and fetch the next one. Store the
    151              * result as you would store the client secret itself.
    152              *
    153              * @throws LogicException If the held client secret or issuer is not a string
    154              *
    155              * @return array{
    156              *     clientId: string,
    157              *     clientSecret: string,
    158              *     audience: string,
    159              *     issuer: string,
    160              *     token: AccessToken|null,
    161              *     refreshAt: int|null,
    162              * } The configuration, the current token and its refresh point
    163              */
    164             public function __serialize(): array
    165             {
+   166     4x          return [
+   167     4x              'clientId' => $this->clientId,
+   168     4x              'clientSecret' => HeldValue::string($this->clientSecret),
+   169     4x              'audience' => $this->audience,
+   170     4x              'issuer' => HeldValue::string($this->issuer),
+   171     4x              'token' => $this->token,
+   172     4x              'refreshAt' => $this->refreshAt,
+   173     4x          ];
    174             }
    175
    176             /**
    177              * Restore a strategy from what __serialize() wrote, or from what 1.6.1 serialized.
    178              *
    179              * A missing token or refresh point is read as null, so the strategy asks for a new
    180              * token before its next call. A token must be the SDK's own AccessToken, the only
    181              * kind this strategy ever fetches, so __debugInfo() never hands out another object.
    182              *
    183              * @param array<mixed> $data The serialized fields, keyed by property name
    184              *
    185              * @throws UnexpectedValueException If a credential field is missing, or a field has the wrong type
    186              */
    187             public function __unserialize(#[SensitiveParameter] array $data): void
    188             {
+   189    13x          $fields = PropertyNameUnmangler::unmangle($data);
+   190    13x          $token = $fields['token'] ?? null;
+   191    13x          $refreshAt = $fields['refreshAt'] ?? null;
    192
+   193    13x          if (null !== $token && ! $token instanceof AccessToken) {
+   194     3x              throw new UnexpectedValueException(sprintf(self::UNSERIALIZE_ERROR, 'token'));
    195                 }
    196
+   197    10x          if (null !== $refreshAt && ! is_int($refreshAt)) {
+   198     1x              throw new UnexpectedValueException(sprintf(self::UNSERIALIZE_ERROR, 'refreshAt'));
    199                 }
    200
+   201     9x          $this->clientId = self::serializedString($fields, 'clientId');
+   202     9x          $this->clientSecret = new SensitiveParameterValue(self::serializedString($fields, 'clientSecret'));
+   203     8x          $this->audience = self::serializedString($fields, 'audience');
+   204     8x          $this->issuer = new SensitiveParameterValue(self::serializedString($fields, 'issuer'));
+   205     7x          $this->token = $token;
+   206     7x          $this->refreshAt = $refreshAt;
    207             }
    208
    209             /**
    210              * Clear the current access token and force re-authentication.
    211              *
    212              * Removes the stored access token, forcing the authentication strategy
    213              * to request a new token on the next API call. This is useful for
    214              * handling authentication errors or forcing token refresh.
    215              */
    216             public function clearToken(): void
    217             {
+   218    60x          $this->token = null;
+   219    60x          $this->refreshAt = null;
    220             }
    221
    222             /**
    223              * @inheritDoc
    224              *
    225              * @throws AuthenticationException  If a credential is blank or the issuer is not a valid http or https URL
    226              * @throws InvalidArgumentException If message translation parameters are invalid
    227              * @throws LogicException           If the held client secret or issuer is not a string
    228              * @throws ReflectionException      If exception location capture fails
    229              */
    230             #[Override]
    231             public function getAuthenticationRequest(StreamFactoryInterface $streamFactory): ?RequestContext
    232             {
+   233    91x          if ($this->hasUsableToken()) {
+   234     3x              return null;
    235                 }
    236
+   237    89x          $clientId = $this->requireField($this->clientId, 'the client ID is empty');
+   238    85x          $clientSecret = $this->requireField(HeldValue::string($this->clientSecret), 'the client secret is empty');
+   239    82x          $audience = $this->requireField($this->audience, 'the audience is empty');
+   240    80x          $issuer = $this->requireField(HeldValue::string($this->issuer), 'the issuer is empty');
    241
+   242    78x          return new RequestContext(
+   243    78x              method: RequestMethod::POST,
+   244    78x              url: $this->tokenUrl($issuer),
+   245    78x              body: $streamFactory->createStream(http_build_query([
+   246    78x                  'grant_type' => 'client_credentials',
+   247    78x                  'client_id' => $clientId,
+   248    78x                  'client_secret' => $clientSecret,
+   249    78x                  'audience' => $audience,
+   250    78x              ], '', '&', PHP_QUERY_RFC1738)),
+   251    78x              headers: [
+   252    78x                  'Accept' => 'application/json',
+   253    78x                  'Content-Type' => 'application/x-www-form-urlencoded',
+   254    78x              ],
+   255    78x              useApiUrl: false,
+   256    78x              resendable: true,
+   257    78x          );
    258             }
    259
    260             /**
    261              * @inheritDoc
    262              *
    263              * @throws LogicException If the held token's value is not a string
    264              */
    265             #[Override]
    266             public function getAuthorizationHeader(): ?string
    267             {
+   268    86x          $token = $this->token;
    269
+   270    86x          if ($token instanceof AccessToken && $this->hasUsableToken()) {
+   271    37x              return 'Bearer ' . $token->getToken();
    272                 }
    273
+   274    79x          return null;
    275             }
    276
    277             /**
    278              * Get the current access token if available.
    279              *
    280              * Returns the stored access token, which may be null if no authentication
    281              * has been performed yet or if the token has been explicitly cleared.
    282              * The returned token may be expired; use the token's isExpired() method
    283              * to check validity.
    284              *
    285              * @return AccessTokenInterface|null The current access token, or null if not authenticated
    286              */
    287             public function getToken(): ?AccessTokenInterface
    288             {
+   289     9x          return $this->token;
    290             }
    291
    292             /**
    293              * Handle the authentication response and update the stored token.
    294              *
    295              * Processes the OAuth token response and stores the access token it carries,
    296              * together with the point from which it is no longer reused. The token itself
    297              * is treated as opaque. Any previous token is discarded first, so a response
    298              * that cannot be used leaves no token behind.
    299              *
    300              * @param ResponseInterface $response The authentication response from the OAuth server
    301              *
    302              * @throws AuthenticationException  If the token has already expired when it arrives
    303              * @throws ClientThrowable          If the response format is invalid, contains unexpected data types, or is missing required fields
    304              * @throws InvalidArgumentException If message translation parameters are invalid
    305              * @throws JsonException            If JSON parsing of the response fails
    306              * @throws ReflectionException      If location capture fails during exception creation
    307              * @throws RuntimeException         If reading the response body fails
    308              */
    309             #[Override]
    310             public function handleAuthenticationResponse(ResponseInterface $response): void
    311             {
+   312    59x          $this->clearToken();
    313
+   314    59x          $token = AccessToken::fromResponse($response);
    315
+   316    49x          if ($token->isExpired()) {
+   317     5x              throw AuthenticationError::TokenInvalid->exception();
    318                 }
    319
+   320    44x          $expires = $token->getExpires();
+   321    44x          $lifetime = $expires - time();
    322
+   323    44x          $this->token = $token;
+   324    44x          $this->refreshAt = $expires - min(self::EXPIRY_BUFFER_SECONDS, intdiv($lifetime, 2));
    325             }
    326
    327             /**
    328              * @inheritDoc
    329              */
    330             #[Override]
    331             public function requiresAuthentication(): bool
    332             {
+   333    73x          return true;
    334             }
    335
    336             /**
    337              * Read a required string field from a serialized strategy.
    338              *
    339              * @param array<string, mixed> $fields The serialized fields, keyed by property name
    340              * @param string               $name   The field to read (for example 'clientSecret')
    341              *
    342              * @throws UnexpectedValueException If the field is missing or is not a string
    343              *
    344              * @return string The field's value
    345              */
    346             private static function serializedString(#[SensitiveParameter] array $fields, string $name): string
    347             {
+   348     9x          if (isset($fields[$name]) && is_string($fields[$name])) {
+   349     9x              return $fields[$name];
    350                 }
    351
+   352     2x          throw new UnexpectedValueException(sprintf(self::UNSERIALIZE_ERROR, $name));
    353             }
    354
    355             /**
    356              * Check whether a token is held and has not reached its refresh point.
    357              *
    358              * @return bool True while the stored token may still be sent
    359              */
    360             private function hasUsableToken(): bool
    361             {
+   362    96x          return $this->token instanceof AccessToken
+   363    96x              && null !== $this->refreshAt
+   364    96x              && time() < $this->refreshAt;
    365             }
    366
    367             /**
    368              * Trim a credential field and reject it when it is blank.
    369              *
    370              * @param string $value  The configured value
    371              * @param string $reason The failure reason to report when the value is blank (for example 'the issuer is empty')
    372              *
    373              * @throws AuthenticationException  If the value is blank
    374              * @throws InvalidArgumentException If message translation parameters are invalid
    375              * @throws ReflectionException      If exception location capture fails
    376              *
    377              * @return string The trimmed value
    378              */
    379             private function requireField(string $value, string $reason): string
    380             {
+   381    89x          $trimmed = trim($value, self::WHITESPACE);
    382
+   383    89x          if ('' === $trimmed) {
+   384    11x              throw AuthenticationError::TokenRequestFailed->exception(context: ['reason' => $reason]);
    385                 }
    386
+   387    85x          return $trimmed;
    388             }
    389
    390             /**
    391              * Build the token endpoint URL from the configured issuer.
    392              *
    393              * An issuer without a scheme gets https://. The issuer is rejected when it holds
    394              * whitespace or a control character, cannot be parsed, has a scheme other than
    395              * http or https, has no host, or carries credentials. Nothing else is checked: the
    396              * PSR-7 factory and the HTTP client reject what they cannot send. An issuer whose
    397              * path is empty or "/" gets the path /oauth/token; any other issuer is used exactly
    398              * as given, query string included.
    399              *
    400              * @param string $issuer The trimmed issuer (for example 'auth.example.com' or 'https://auth.example.com/oauth/token')
    401              *
    402              * @throws AuthenticationException  If the issuer is not a valid http or https URL or contains credentials
    403              * @throws InvalidArgumentException If message translation parameters are invalid
    404              * @throws ReflectionException      If exception location capture fails
    405              *
    406              * @return string The URL the token request is sent to
    407              */
    408             private function tokenUrl(#[SensitiveParameter] string $issuer): string
    409             {
+   410    78x          $url = '' !== HttpUrl::schemePrefix($issuer) ? $issuer : 'https://' . $issuer;
+   411    78x          $parts = HttpUrl::parse($url);
    412
+   413    78x          if (null === $parts) {
+   414     7x              throw AuthenticationError::TokenRequestFailed->exception(context: ['reason' => 'the issuer is not a valid http or https URL']);
    415                 }
    416
+   417    71x          if (isset($parts['user']) || isset($parts['pass'])) {
+   418     3x              throw AuthenticationError::TokenRequestFailed->exception(context: ['reason' => 'the issuer must not contain credentials']);
    419                 }
    420
+   421    68x          $path = $parts['path'] ?? '';
    422
+   423    68x          if ('' !== $path && '/' !== $path) {
+   424     8x              return $url;
    425                 }
    426
+   427    60x          $authorityStart = strlen($parts['scheme']) + 3;
+   428    60x          $baseLength = $authorityStart + strcspn($url, '?#', $authorityStart);
    429
+   430    60x          return rtrim(substr($url, 0, $baseLength), '/') . '/oauth/token' . substr($url, $baseLength);
    431             }
    432         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
