[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Authentication](README.md) / `ClientCredentialAuthentication.php`

# `src/Authentication/ClientCredentialAuthentication.php`

**100.0%** of lines covered: 90 of 90.

[View on GitHub](https://github.com/evansims/openfga-php/blob/48f7d283f929d0806b5f6c46375c9b056793007f/src/Authentication/ClientCredentialAuthentication.php) at `48f7d28`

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
     71              *
     72              * @var SensitiveParameterValue<mixed>
     73              */
     74             private readonly SensitiveParameterValue $clientSecret;
     75
     76             /**
     77              * The issuer as configured, held so that user info written into it stays hidden.
     78              *
     79              * @var SensitiveParameterValue<mixed>
     80              */
     81             private readonly SensitiveParameterValue $issuer;
     82
     83             /**
     84              * Unix timestamp from which the current token is no longer reused, if any.
     85              */
     86             private ?int $refreshAt = null;
     87
     88             /**
     89              * The current access token, if any.
     90              */
     91             private ?AccessToken $token = null;
     92
     93             /**
     94              * Create a new client credentials authentication strategy.
     95              *
     96              * Initializes an OAuth 2.0 Client Credentials flow authentication strategy
     97              * with the required parameters for token acquisition. The strategy
     98              * automatically handles token requests and refreshes as needed.
     99              *
    100              * @param string $clientId     The OAuth client ID obtained from your authorization server
    101              * @param string $clientSecret The OAuth client secret obtained from your authorization server
    102              * @param string $audience     The OAuth audience parameter (typically the OpenFGA API address)
    103              * @param string $issuer       The issuer host, base URL or token endpoint URL (for example 'auth.example.com')
    104              */
    105             public function __construct(
    106                 private readonly string $clientId,
    107                 #[SensitiveParameter]
    108                 string $clientSecret,
    109                 private readonly string $audience,
    110                 #[SensitiveParameter]
    111                 string $issuer,
    112             ) {
+   113   116x          $this->clientSecret = new SensitiveParameterValue($clientSecret);
+   114   116x          $this->issuer = new SensitiveParameterValue($issuer);
    115             }
    116
    117             /**
    118              * Describe the strategy for var_dump() and print_r() without revealing its secret.
    119              *
    120              * The client secret is replaced with a placeholder, and anything in the issuer
    121              * before its last @ is shown as [redacted]. The current access token, if any, is
    122              * shown as an object that redacts its own value when dumped. dump(), var_export()
    123              * and array casts read the properties directly and see a SensitiveParameterValue in
    124              * place of the client secret and the issuer, and the token hides its own value from
    125              * them too. serialize() still writes out the secret, the issuer and the token.
    126              *
    127              * @throws LogicException If the held issuer is not a string
    128              *
    129              * @return array{
    130              *     clientId: string,
    131              *     clientSecret: string,
    132              *     audience: string,
    133              *     issuer: string,
    134              *     token: AccessToken|null,
    135              * } The configuration and current token, with the client secret redacted
    136              */
    137             public function __debugInfo(): array
    138             {
+   139    22x          return [
+   140    22x              'clientId' => $this->clientId,
+   141    22x              'clientSecret' => '[redacted]',
+   142    22x              'audience' => $this->audience,
+   143    22x              'issuer' => HttpUrl::withoutUserInfo(trim(HeldValue::string($this->issuer), self::WHITESPACE)),
+   144    22x              'token' => $this->token,
+   145    22x          ];
    146             }
    147
    148             /**
    149              * Serialize the strategy, its client secret and current token included.
    150              *
    151              * The client ID, the audience, the secret and the issuer as configured are written out
    152              * in full, with the SDK's own AccessToken this strategy last fetched (or null) and the
    153              * Unix timestamp from which that token is no longer reused (or null). A strategy
    154              * restored with unserialize() can reuse the token and fetch the next one. Store the
    155              * result as you would store the client secret itself.
    156              *
    157              * @throws LogicException If the held client secret or issuer is not a string
    158              *
    159              * @return array{
    160              *     clientId: string,
    161              *     clientSecret: string,
    162              *     audience: string,
    163              *     issuer: string,
    164              *     token: AccessToken|null,
    165              *     refreshAt: int|null,
    166              * } The configuration, the current token and its refresh point
    167              */
    168             public function __serialize(): array
    169             {
+   170     4x          return [
+   171     4x              'clientId' => $this->clientId,
+   172     4x              'clientSecret' => HeldValue::string($this->clientSecret),
+   173     4x              'audience' => $this->audience,
+   174     4x              'issuer' => HeldValue::string($this->issuer),
+   175     4x              'token' => $this->token,
+   176     4x              'refreshAt' => $this->refreshAt,
+   177     4x          ];
    178             }
    179
    180             /**
    181              * Restore a strategy from what __serialize() wrote, or from what 1.6.1 serialized.
    182              *
    183              * A missing token or refresh point is read as null, so the strategy asks for a new
    184              * token before its next call. A token must be the SDK's own AccessToken, the only
    185              * kind this strategy ever fetches, so __debugInfo() never hands out another object.
    186              *
    187              * @param array<mixed> $data The serialized fields, keyed by property name
    188              *
    189              * @throws UnexpectedValueException If a credential field is missing, or a field has the wrong type
    190              */
    191             public function __unserialize(#[SensitiveParameter] array $data): void
    192             {
+   193    13x          $fields = PropertyNameUnmangler::unmangle($data);
+   194    13x          $token = $fields['token'] ?? null;
+   195    13x          $refreshAt = $fields['refreshAt'] ?? null;
    196
+   197    13x          if (null !== $token && ! $token instanceof AccessToken) {
+   198     3x              throw new UnexpectedValueException(sprintf(self::UNSERIALIZE_ERROR, 'token'));
    199                 }
    200
+   201    10x          if (null !== $refreshAt && ! is_int($refreshAt)) {
+   202     1x              throw new UnexpectedValueException(sprintf(self::UNSERIALIZE_ERROR, 'refreshAt'));
    203                 }
    204
+   205     9x          $this->clientId = self::serializedString($fields, 'clientId');
+   206     9x          $this->clientSecret = new SensitiveParameterValue(self::serializedString($fields, 'clientSecret'));
+   207     8x          $this->audience = self::serializedString($fields, 'audience');
+   208     8x          $this->issuer = new SensitiveParameterValue(self::serializedString($fields, 'issuer'));
+   209     7x          $this->token = $token;
+   210     7x          $this->refreshAt = $refreshAt;
    211             }
    212
    213             /**
    214              * Clear the current access token and force re-authentication.
    215              *
    216              * Removes the stored access token, forcing the authentication strategy
    217              * to request a new token on the next API call. This is useful for
    218              * handling authentication errors or forcing token refresh.
    219              */
    220             public function clearToken(): void
    221             {
+   222    61x          $this->token = null;
+   223    61x          $this->refreshAt = null;
    224             }
    225
    226             /**
    227              * @inheritDoc
    228              *
    229              * @throws AuthenticationException  If a credential is blank or the issuer is not a valid http or https URL
    230              * @throws InvalidArgumentException If message translation parameters are invalid
    231              * @throws LogicException           If the held client secret or issuer is not a string
    232              * @throws ReflectionException      If exception location capture fails
    233              */
    234             #[Override]
    235             public function getAuthenticationRequest(StreamFactoryInterface $streamFactory): ?RequestContext
    236             {
+   237    93x          if ($this->hasUsableToken()) {
+   238     3x              return null;
    239                 }
    240
+   241    91x          $clientId = $this->requireField($this->clientId, 'the client ID is empty');
+   242    87x          $clientSecret = $this->requireField(HeldValue::string($this->clientSecret), 'the client secret is empty');
+   243    84x          $audience = $this->requireField($this->audience, 'the audience is empty');
+   244    82x          $issuer = $this->requireField(HeldValue::string($this->issuer), 'the issuer is empty');
    245
+   246    80x          return new RequestContext(
+   247    80x              method: RequestMethod::POST,
+   248    80x              url: $this->tokenUrl($issuer),
+   249    80x              body: $streamFactory->createStream(http_build_query([
+   250    80x                  'grant_type' => 'client_credentials',
+   251    80x                  'client_id' => $clientId,
+   252    80x                  'client_secret' => $clientSecret,
+   253    80x                  'audience' => $audience,
+   254    80x              ], '', '&', PHP_QUERY_RFC1738)),
+   255    80x              headers: [
+   256    80x                  'Accept' => 'application/json',
+   257    80x                  'Content-Type' => 'application/x-www-form-urlencoded',
+   258    80x              ],
+   259    80x              useApiUrl: false,
+   260    80x              resendable: true,
+   261    80x          );
    262             }
    263
    264             /**
    265              * @inheritDoc
    266              *
    267              * @throws LogicException If the held token's value is not a string
    268              */
    269             #[Override]
    270             public function getAuthorizationHeader(): ?string
    271             {
+   272    88x          $token = $this->token;
    273
+   274    88x          if ($token instanceof AccessToken && $this->hasUsableToken()) {
+   275    38x              return 'Bearer ' . $token->getToken();
    276                 }
    277
+   278    81x          return null;
    279             }
    280
    281             /**
    282              * Get the current access token if available.
    283              *
    284              * Returns the stored access token, which may be null if no authentication
    285              * has been performed yet or if the token has been explicitly cleared.
    286              * The returned token may be expired; use the token's isExpired() method
    287              * to check validity.
    288              *
    289              * @return AccessTokenInterface|null The current access token, or null if not authenticated
    290              */
    291             public function getToken(): ?AccessTokenInterface
    292             {
+   293     9x          return $this->token;
    294             }
    295
    296             /**
    297              * Handle the authentication response and update the stored token.
    298              *
    299              * Processes the OAuth token response and stores the access token it carries,
    300              * together with the point from which it is no longer reused. The token itself
    301              * is treated as opaque. Any previous token is discarded first, so a response
    302              * that cannot be used leaves no token behind.
    303              *
    304              * @param ResponseInterface $response The authentication response from the OAuth server
    305              *
    306              * @throws AuthenticationException  If the token has already expired when it arrives
    307              * @throws ClientThrowable          If the response format is invalid, contains unexpected data types, or is missing required fields
    308              * @throws InvalidArgumentException If message translation parameters are invalid
    309              * @throws JsonException            If JSON parsing of the response fails
    310              * @throws ReflectionException      If location capture fails during exception creation
    311              * @throws RuntimeException         If reading the response body fails
    312              */
    313             #[Override]
    314             public function handleAuthenticationResponse(ResponseInterface $response): void
    315             {
+   316    60x          $this->clearToken();
    317
+   318    60x          $token = AccessToken::fromResponse($response);
    319
+   320    50x          if ($token->isExpired()) {
+   321     5x              throw AuthenticationError::TokenInvalid->exception();
    322                 }
    323
+   324    45x          $expires = $token->getExpires();
+   325    45x          $lifetime = $expires - time();
    326
+   327    45x          $this->token = $token;
+   328    45x          $this->refreshAt = $expires - min(self::EXPIRY_BUFFER_SECONDS, intdiv($lifetime, 2));
    329             }
    330
    331             /**
    332              * @inheritDoc
    333              */
    334             #[Override]
    335             public function requiresAuthentication(): bool
    336             {
+   337    75x          return true;
    338             }
    339
    340             /**
    341              * Read a required string field from a serialized strategy.
    342              *
    343              * @param array<string, mixed> $fields The serialized fields, keyed by property name
    344              * @param string               $name   The field to read (for example 'clientSecret')
    345              *
    346              * @throws UnexpectedValueException If the field is missing or is not a string
    347              *
    348              * @return string The field's value
    349              */
    350             private static function serializedString(#[SensitiveParameter] array $fields, string $name): string
    351             {
+   352     9x          if (isset($fields[$name]) && is_string($fields[$name])) {
+   353     9x              return $fields[$name];
    354                 }
    355
+   356     2x          throw new UnexpectedValueException(sprintf(self::UNSERIALIZE_ERROR, $name));
    357             }
    358
    359             /**
    360              * Check whether a token is held and has not reached its refresh point.
    361              *
    362              * @return bool True while the stored token may still be sent
    363              */
    364             private function hasUsableToken(): bool
    365             {
+   366    98x          return $this->token instanceof AccessToken
+   367    98x              && null !== $this->refreshAt
+   368    98x              && time() < $this->refreshAt;
    369             }
    370
    371             /**
    372              * Trim a credential field and reject it when it is blank.
    373              *
    374              * @param string $value  The configured value
    375              * @param string $reason The failure reason to report when the value is blank (for example 'the issuer is empty')
    376              *
    377              * @throws AuthenticationException  If the value is blank
    378              * @throws InvalidArgumentException If message translation parameters are invalid
    379              * @throws ReflectionException      If exception location capture fails
    380              *
    381              * @return string The trimmed value
    382              */
    383             private function requireField(string $value, string $reason): string
    384             {
+   385    91x          $trimmed = trim($value, self::WHITESPACE);
    386
+   387    91x          if ('' === $trimmed) {
+   388    11x              throw AuthenticationError::TokenRequestFailed->exception(context: ['reason' => $reason]);
    389                 }
    390
+   391    87x          return $trimmed;
    392             }
    393
    394             /**
    395              * Build the token endpoint URL from the configured issuer.
    396              *
    397              * An issuer without a scheme gets https://. The issuer is rejected when it holds
    398              * whitespace or a control character, cannot be parsed, has a scheme other than
    399              * http or https, has no host, or carries credentials. Nothing else is checked: the
    400              * PSR-7 factory and the HTTP client reject what they cannot send. An issuer whose
    401              * path is empty or "/" gets the path /oauth/token; any other issuer is used exactly
    402              * as given, query string included.
    403              *
    404              * @param string $issuer The trimmed issuer (for example 'auth.example.com' or 'https://auth.example.com/oauth/token')
    405              *
    406              * @throws AuthenticationException  If the issuer is not a valid http or https URL or contains credentials
    407              * @throws InvalidArgumentException If message translation parameters are invalid
    408              * @throws ReflectionException      If exception location capture fails
    409              *
    410              * @return string The URL the token request is sent to
    411              */
    412             private function tokenUrl(#[SensitiveParameter] string $issuer): string
    413             {
+   414    80x          $url = '' !== HttpUrl::schemePrefix($issuer) ? $issuer : 'https://' . $issuer;
+   415    80x          $parts = HttpUrl::parse($url);
    416
+   417    80x          if (null === $parts) {
+   418     7x              throw AuthenticationError::TokenRequestFailed->exception(context: ['reason' => 'the issuer is not a valid http or https URL']);
    419                 }
    420
+   421    73x          if (isset($parts['user']) || isset($parts['pass'])) {
+   422     3x              throw AuthenticationError::TokenRequestFailed->exception(context: ['reason' => 'the issuer must not contain credentials']);
    423                 }
    424
+   425    70x          $path = $parts['path'] ?? '';
    426
+   427    70x          if ('' !== $path && '/' !== $path) {
+   428     8x              return $url;
    429                 }
    430
+   431    62x          $authorityStart = strlen($parts['scheme']) + 3;
+   432    62x          $baseLength = $authorityStart + strcspn($url, '?#', $authorityStart);
    433
+   434    62x          return rtrim(substr($url, 0, $baseLength), '/') . '/oauth/token' . substr($url, $baseLength);
    435             }
    436         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
