[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Authentication](README.md) / `ClientCredentialAuthentication.php`

# `src/Authentication/ClientCredentialAuthentication.php`

**100.0%** of lines covered: 91 of 91.

[View on GitHub](https://github.com/evansims/openfga-php/blob/693d5ea7a7f6c6546f2ea14cc1a25b66ecb7a769/src/Authentication/ClientCredentialAuthentication.php) at `693d5ea`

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
+   113   158x          $this->clientSecret = new SensitiveParameterValue($clientSecret);
+   114   158x          $this->issuer = new SensitiveParameterValue($issuer);
    115             }
    116
    117             /**
    118              * Describe the strategy for var_dump() and print_r() without revealing its secret.
    119              *
    120              * The client secret is replaced with a placeholder. The issuer is shown without its query
    121              * string or fragment, and anything in it before its last @ is shown as [redacted].
    122              * The current access token, if any, is shown as an object that redacts its own value
    123              * when dumped. dump(), var_export() and array casts read the properties directly and
    124              * see a SensitiveParameterValue in place of the client secret and the issuer, and the
    125              * token hides its own value from them too. serialize() still writes out the secret, the issuer and the token.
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
+   139    29x          $issuer = trim(HeldValue::string($this->issuer), self::WHITESPACE);
    140
+   141    29x          return [
+   142    29x              'clientId' => $this->clientId,
+   143    29x              'clientSecret' => '[redacted]',
+   144    29x              'audience' => $this->audience,
+   145    29x              'issuer' => '' === $issuer ? '' : HttpUrl::shown($issuer),
+   146    29x              'token' => $this->token,
+   147    29x          ];
    148             }
    149
    150             /**
    151              * Serialize the strategy, its client secret and current token included.
    152              *
    153              * The client ID, the audience, the secret and the issuer as configured are written out
    154              * in full, with the SDK's own AccessToken this strategy last fetched (or null) and the
    155              * Unix timestamp from which that token is no longer reused (or null). A strategy
    156              * restored with unserialize() can reuse the token and fetch the next one. Store the
    157              * result as you would store the client secret itself.
    158              *
    159              * @throws LogicException If the held client secret or issuer is not a string
    160              *
    161              * @return array{
    162              *     clientId: string,
    163              *     clientSecret: string,
    164              *     audience: string,
    165              *     issuer: string,
    166              *     token: AccessToken|null,
    167              *     refreshAt: int|null,
    168              * } The configuration, the current token and its refresh point
    169              */
    170             public function __serialize(): array
    171             {
+   172     4x          return [
+   173     4x              'clientId' => $this->clientId,
+   174     4x              'clientSecret' => HeldValue::string($this->clientSecret),
+   175     4x              'audience' => $this->audience,
+   176     4x              'issuer' => HeldValue::string($this->issuer),
+   177     4x              'token' => $this->token,
+   178     4x              'refreshAt' => $this->refreshAt,
+   179     4x          ];
    180             }
    181
    182             /**
    183              * Restore a strategy from what __serialize() wrote, or from what 1.6.1 serialized.
    184              *
    185              * A missing token or refresh point is read as null, so the strategy asks for a new
    186              * token before its next call. A token must be the SDK's own AccessToken, the only
    187              * kind this strategy ever fetches, so __debugInfo() never hands out another object.
    188              *
    189              * @param array<mixed> $data The serialized fields, keyed by property name
    190              *
    191              * @throws UnexpectedValueException If a credential field is missing, or a field has the wrong type
    192              */
    193             public function __unserialize(#[SensitiveParameter] array $data): void
    194             {
+   195    13x          $fields = PropertyNameUnmangler::unmangle($data);
+   196    13x          $token = $fields['token'] ?? null;
+   197    13x          $refreshAt = $fields['refreshAt'] ?? null;
    198
+   199    13x          if (null !== $token && ! $token instanceof AccessToken) {
+   200     3x              throw new UnexpectedValueException(sprintf(self::UNSERIALIZE_ERROR, 'token'));
    201                 }
    202
+   203    10x          if (null !== $refreshAt && ! is_int($refreshAt)) {
+   204     1x              throw new UnexpectedValueException(sprintf(self::UNSERIALIZE_ERROR, 'refreshAt'));
    205                 }
    206
+   207     9x          $this->clientId = self::serializedString($fields, 'clientId');
+   208     9x          $this->clientSecret = new SensitiveParameterValue(self::serializedString($fields, 'clientSecret'));
+   209     8x          $this->audience = self::serializedString($fields, 'audience');
+   210     8x          $this->issuer = new SensitiveParameterValue(self::serializedString($fields, 'issuer'));
+   211     7x          $this->token = $token;
+   212     7x          $this->refreshAt = $refreshAt;
    213             }
    214
    215             /**
    216              * Clear the current access token and force re-authentication.
    217              *
    218              * Removes the stored access token, forcing the authentication strategy
    219              * to request a new token on the next API call. This is useful for
    220              * handling authentication errors or forcing token refresh.
    221              */
    222             public function clearToken(): void
    223             {
+   224    93x          $this->token = null;
+   225    93x          $this->refreshAt = null;
    226             }
    227
    228             /**
    229              * @inheritDoc
    230              *
    231              * @throws AuthenticationException  If a credential is blank or the issuer is not a valid http or https URL
    232              * @throws InvalidArgumentException If message translation parameters are invalid
    233              * @throws LogicException           If the held client secret or issuer is not a string
    234              * @throws ReflectionException      If exception location capture fails
    235              */
    236             #[Override]
    237             public function getAuthenticationRequest(StreamFactoryInterface $streamFactory): ?RequestContext
    238             {
+   239   125x          if ($this->hasUsableToken()) {
+   240     3x              return null;
    241                 }
    242
+   243   123x          $clientId = $this->requireField($this->clientId, 'the client ID is empty');
+   244   119x          $clientSecret = $this->requireField(HeldValue::string($this->clientSecret), 'the client secret is empty');
+   245   116x          $audience = $this->requireField($this->audience, 'the audience is empty');
+   246   114x          $issuer = $this->requireField(HeldValue::string($this->issuer), 'the issuer is empty');
    247
+   248   112x          return new RequestContext(
+   249   112x              method: RequestMethod::POST,
+   250   112x              url: $this->tokenUrl($issuer),
+   251   112x              body: $streamFactory->createStream(http_build_query([
+   252   112x                  'grant_type' => 'client_credentials',
+   253   112x                  'client_id' => $clientId,
+   254   112x                  'client_secret' => $clientSecret,
+   255   112x                  'audience' => $audience,
+   256   112x              ], '', '&', PHP_QUERY_RFC1738)),
+   257   112x              headers: [
+   258   112x                  'Accept' => 'application/json',
+   259   112x                  'Content-Type' => 'application/x-www-form-urlencoded',
+   260   112x              ],
+   261   112x              useApiUrl: false,
+   262   112x              resendable: true,
+   263   112x          );
    264             }
    265
    266             /**
    267              * @inheritDoc
    268              *
    269              * @throws LogicException If the held token's value is not a string
    270              */
    271             #[Override]
    272             public function getAuthorizationHeader(): ?string
    273             {
+   274   123x          $token = $this->token;
    275
+   276   123x          if ($token instanceof AccessToken && $this->hasUsableToken()) {
+   277    66x              return 'Bearer ' . $token->getToken();
    278                 }
    279
+   280   115x          return null;
    281             }
    282
    283             /**
    284              * Get the current access token if available.
    285              *
    286              * Returns the stored access token, which may be null if no authentication
    287              * has been performed yet or if the token has been explicitly cleared.
    288              * The returned token may be expired; use the token's isExpired() method
    289              * to check validity.
    290              *
    291              * @return AccessTokenInterface|null The current access token, or null if not authenticated
    292              */
    293             public function getToken(): ?AccessTokenInterface
    294             {
+   295    11x          return $this->token;
    296             }
    297
    298             /**
    299              * Handle the authentication response and update the stored token.
    300              *
    301              * Processes the OAuth token response and stores the access token it carries,
    302              * together with the point from which it is no longer reused. The token itself
    303              * is treated as opaque. Any previous token is discarded first, so a response
    304              * that cannot be used leaves no token behind.
    305              *
    306              * @param ResponseInterface $response The authentication response from the OAuth server
    307              *
    308              * @throws AuthenticationException  If the token has already expired when it arrives
    309              * @throws ClientThrowable          If the response format is invalid, contains unexpected data types, or is missing required fields
    310              * @throws InvalidArgumentException If message translation parameters are invalid
    311              * @throws JsonException            If JSON parsing of the response fails
    312              * @throws ReflectionException      If location capture fails during exception creation
    313              * @throws RuntimeException         If reading the response body fails
    314              */
    315             #[Override]
    316             public function handleAuthenticationResponse(ResponseInterface $response): void
    317             {
+   318    92x          $this->clearToken();
    319
+   320    92x          $token = AccessToken::fromResponse($response);
    321
+   322    79x          if ($token->isExpired()) {
+   323     5x              throw AuthenticationError::TokenInvalid->exception();
    324                 }
    325
+   326    74x          $expires = $token->getExpires();
+   327    74x          $lifetime = $expires - time();
    328
+   329    74x          $this->token = $token;
+   330    74x          $this->refreshAt = $expires - min(self::EXPIRY_BUFFER_SECONDS, intdiv($lifetime, 2));
    331             }
    332
    333             /**
    334              * @inheritDoc
    335              */
    336             #[Override]
    337             public function requiresAuthentication(): bool
    338             {
+   339   107x          return true;
    340             }
    341
    342             /**
    343              * Read a required string field from a serialized strategy.
    344              *
    345              * @param array<string, mixed> $fields The serialized fields, keyed by property name
    346              * @param string               $name   The field to read (for example 'clientSecret')
    347              *
    348              * @throws UnexpectedValueException If the field is missing or is not a string
    349              *
    350              * @return string The field's value
    351              */
    352             private static function serializedString(#[SensitiveParameter] array $fields, string $name): string
    353             {
+   354     9x          if (isset($fields[$name]) && is_string($fields[$name])) {
+   355     9x              return $fields[$name];
    356                 }
    357
+   358     2x          throw new UnexpectedValueException(sprintf(self::UNSERIALIZE_ERROR, $name));
    359             }
    360
    361             /**
    362              * Check whether a token is held and has not reached its refresh point.
    363              *
    364              * @return bool True while the stored token may still be sent
    365              */
    366             private function hasUsableToken(): bool
    367             {
+   368   133x          return $this->token instanceof AccessToken
+   369   133x              && null !== $this->refreshAt
+   370   133x              && time() < $this->refreshAt;
    371             }
    372
    373             /**
    374              * Trim a credential field and reject it when it is blank.
    375              *
    376              * @param string $value  The configured value
    377              * @param string $reason The failure reason to report when the value is blank (for example 'the issuer is empty')
    378              *
    379              * @throws AuthenticationException  If the value is blank
    380              * @throws InvalidArgumentException If message translation parameters are invalid
    381              * @throws ReflectionException      If exception location capture fails
    382              *
    383              * @return string The trimmed value
    384              */
    385             private function requireField(string $value, string $reason): string
    386             {
+   387   123x          $trimmed = trim($value, self::WHITESPACE);
    388
+   389   123x          if ('' === $trimmed) {
+   390    11x              throw AuthenticationError::TokenRequestFailed->exception(context: ['reason' => $reason]);
    391                 }
    392
+   393   119x          return $trimmed;
    394             }
    395
    396             /**
    397              * Build the token endpoint URL from the configured issuer.
    398              *
    399              * An issuer without a scheme gets https://. The issuer is rejected when it holds
    400              * whitespace or a control character, cannot be parsed, has a scheme other than
    401              * http or https, has no host, or carries credentials. Nothing else is checked: the
    402              * PSR-7 factory and the HTTP client reject what they cannot send. An issuer whose
    403              * path is empty or "/" gets the path /oauth/token; any other issuer is used exactly
    404              * as given, query string included.
    405              *
    406              * @param string $issuer The trimmed issuer (for example 'auth.example.com' or 'https://auth.example.com/oauth/token')
    407              *
    408              * @throws AuthenticationException  If the issuer is not a valid http or https URL or contains credentials
    409              * @throws InvalidArgumentException If message translation parameters are invalid
    410              * @throws ReflectionException      If exception location capture fails
    411              *
    412              * @return string The URL the token request is sent to
    413              */
    414             private function tokenUrl(#[SensitiveParameter] string $issuer): string
    415             {
+   416   112x          $url = '' !== HttpUrl::schemePrefix($issuer) ? $issuer : 'https://' . $issuer;
+   417   112x          $parts = HttpUrl::parse($url);
    418
+   419   112x          if (null === $parts) {
+   420     7x              throw AuthenticationError::TokenRequestFailed->exception(context: ['reason' => 'the issuer is not a valid http or https URL']);
    421                 }
    422
+   423   105x          if (isset($parts['user']) || isset($parts['pass'])) {
+   424     3x              throw AuthenticationError::TokenRequestFailed->exception(context: ['reason' => 'the issuer must not contain credentials']);
    425                 }
    426
+   427   102x          $path = $parts['path'] ?? '';
    428
+   429   102x          if ('' !== $path && '/' !== $path) {
+   430    12x              return $url;
    431                 }
    432
+   433    90x          $authorityStart = strlen($parts['scheme']) + 3;
+   434    90x          $baseLength = $authorityStart + strcspn($url, '?#', $authorityStart);
    435
+   436    90x          return rtrim(substr($url, 0, $baseLength), '/') . '/oauth/token' . substr($url, $baseLength);
    437             }
    438         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
