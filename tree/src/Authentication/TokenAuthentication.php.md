[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Authentication](README.md) / `TokenAuthentication.php`

# `src/Authentication/TokenAuthentication.php`

**100.0%** of lines covered: 29 of 29.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Authentication/TokenAuthentication.php) at `47f6198`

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
      7         use LogicException;
      8         use OpenFGA\Network\RequestContext;
      9         use Override;
     10         use Psr\Http\Message\{ResponseInterface, StreamFactoryInterface};
     11         use SensitiveParameter;
     12         use SensitiveParameterValue;
     13         use UnexpectedValueException;
     14
     15         use function get_debug_type;
     16         use function is_string;
     17         use function preg_match;
     18         use function sprintf;
     19         use function strlen;
     20         use function strncasecmp;
     21         use function strspn;
     22         use function substr;
     23         use function trim;
     24
     25         /**
     26          * Token-based authentication strategy for OpenFGA client.
     27          *
     28          * This authentication strategy uses a pre-shared token (such as a Bearer token
     29          * or API key) for authentication with the OpenFGA API. A string token and the
     30          * value of a token object follow one rule: the value is trimmed, a leading Bearer
     31          * scheme (in any case) is removed, and the rest is sent as `Bearer <credential>`.
     32          * A blank value, a value that holds only the scheme, or a credential containing
     33          * a control character produces no header, so the call fails before it is sent.
     34          *
     35          * This strategy is suitable for scenarios where you have a long-lived token
     36          * or when implementing custom token refresh logic externally. The strategy
     37          * accepts either a string token or an AccessTokenInterface instance for
     38          * maximum flexibility.
     39          *
     40          * @see https://openfga.dev/docs/getting-started/setup-sdk-client#configuring-authentication Authentication configuration guide
     41          */
     42         final readonly class TokenAuthentication implements AuthenticationInterface
     43         {
     44             /**
     45              * The message for a serialized field that is missing or has the wrong type, given the field's name.
     46              */
     47             private const string UNSERIALIZE_ERROR = 'Cannot unserialize TokenAuthentication: '
     48                 . '%s is missing or has the wrong type.';
     49
     50             /**
     51              * The characters stripped from both ends of a token and accepted after the scheme.
     52              */
     53             private const string WHITESPACE = " \t\n\r\0\x0B\x0C";
     54
     55             /**
     56              * The string token or token object, held so that only getToken() reveals it.
     57              */
     58             private SensitiveParameterValue $token;
     59
     60             /**
     61              * Create a new token authentication strategy.
     62              *
     63              * Accepts either a string token (for simple bearer tokens or API keys)
     64              * or an AccessTokenInterface instance (for tokens with expiration tracking).
     65              * String tokens are treated as never-expiring credentials.
     66              *
     67              * @param AccessTokenInterface|string $token The authentication token to use for API requests
     68              */
     69             public function __construct(
     70                 #[SensitiveParameter]
     71                 AccessTokenInterface | string $token,
     72             ) {
+    73   115x          $this->token = new SensitiveParameterValue($token);
     74             }
     75
     76             /**
     77              * Describe the strategy for var_dump() and print_r() without revealing its token.
     78              *
     79              * A string token is replaced with a placeholder. The SDK's own AccessToken is
     80              * returned as the object, since it hides its value itself. Any other token object
     81              * is named by its class only and never returned: dump() from symfony/var-dumper
     82              * reads the properties of every object __debugInfo() returns, so your own
     83              * AccessTokenInterface implementation could otherwise show its value there. An
     84              * anonymous class is named as its parent class or first interface and then
     85              * "@anonymous", without the NUL byte and file path its ::class name carries.
     86              * dump(), var_export() and array casts read this strategy's properties directly and
     87              * see only a SensitiveParameterValue in place of either kind of token. serialize()
     88              * and getToken() still expose the token.
     89              *
     90              * @throws LogicException If the held token is neither a string nor an access token
     91              *
     92              * @return array{token: AccessToken|string} The SDK's token object, or the placeholder or class name in its place
     93              */
     94             public function __debugInfo(): array
     95             {
+    96    14x          $token = $this->token();
     97
     98                 return [
     99                     'token' => match (true) {
+   100    14x                  is_string($token) => '[redacted]',
+   101     7x                  $token instanceof AccessToken => $token,
+   102    14x                  default => get_debug_type($token),
    103                     },
    104                 ];
    105             }
    106
    107             /**
    108              * Serialize the strategy, its token included.
    109              *
    110              * A string token is written out in full, and a token object is serialized as it
    111              * serializes itself. Store the result as you would store the token.
    112              *
    113              * @throws LogicException If the held token is neither a string nor an access token
    114              *
    115              * @return array{token: AccessTokenInterface|string} The string token or token object
    116              */
    117             public function __serialize(): array
    118             {
+   119     5x          return ['token' => $this->token()];
    120             }
    121
    122             /**
    123              * Restore a strategy from what __serialize() wrote, or from what 1.6.1 serialized.
    124              *
    125              * @param array<mixed> $data The serialized fields, keyed by property name
    126              *
    127              * @throws UnexpectedValueException If the token is missing or is neither a string nor an access token
    128              */
    129             public function __unserialize(#[SensitiveParameter] array $data): void
    130             {
+   131    10x          $token = PropertyNameUnmangler::unmangle($data)['token'] ?? null;
    132
+   133    10x          if (! is_string($token) && ! $token instanceof AccessTokenInterface) {
+   134     3x              throw new UnexpectedValueException(sprintf(self::UNSERIALIZE_ERROR, 'token'));
    135                 }
    136
+   137     7x          $this->token = new SensitiveParameterValue($token);
    138             }
    139
    140             /**
    141              * @inheritDoc
    142              */
    143             #[Override]
    144             public function getAuthenticationRequest(StreamFactoryInterface $streamFactory): ?RequestContext
    145             {
+   146    13x          return null;
    147             }
    148
    149             /**
    150              * @inheritDoc
    151              *
    152              * A token object that has expired produces no header. Otherwise the string token,
    153              * or the token object's value, is turned into a Bearer header by one rule, so a
    154              * value that already carries the scheme is never prefixed twice.
    155              *
    156              * @throws LogicException If the held token is neither a string nor an access token
    157              */
    158             #[Override]
    159             public function getAuthorizationHeader(): ?string
    160             {
+   161   100x          $token = $this->token();
    162
+   163   100x          if (is_string($token)) {
+   164    79x              return self::bearerHeader($token);
    165                 }
    166
+   167    22x          if ($token->isExpired()) {
+   168     6x              return null;
    169                 }
    170
+   171    17x          return self::bearerHeader($token->getToken());
    172             }
    173
    174             /**
    175              * Get the current authentication token.
    176              *
    177              * Returns the token that was provided during construction. This can be
    178              * either a string token or an AccessTokenInterface instance depending
    179              * on what was originally provided to the constructor.
    180              *
    181              * @throws LogicException If the held token is neither a string nor an access token
    182              *
    183              * @return AccessTokenInterface|string The authentication token used by this strategy
    184              */
    185             public function getToken(): AccessTokenInterface | string
    186             {
+   187    22x          return $this->token();
    188             }
    189
    190             /**
    191              * @inheritDoc
    192              */
    193             #[Override]
    194             public function handleAuthenticationResponse(ResponseInterface $response): void
    195             {
+   196     1x      }
    197
    198             /**
    199              * @inheritDoc
    200              */
    201             #[Override]
    202             public function requiresAuthentication(): bool
    203             {
+   204    13x          return true;
    205             }
    206
    207             /**
    208              * Turn a token value into a Bearer authorization header.
    209              *
    210              * The value is stripped of whitespace, NUL and form feed at both ends. When it
    211              * starts with the scheme "bearer" (in any case) followed by whitespace or the end
    212              * of the value, the credential is what follows, stripped again; otherwise the
    213              * credential is the whole value. A blank credential, or one that contains a control
    214              * character, produces no header.
    215              *
    216              * @param  string      $value The token value (for example 'key1' or 'Bearer key1')
    217              * @return string|null The header value `Bearer <credential>`, or null when the value holds no usable credential
    218              */
    219             private static function bearerHeader(#[SensitiveParameter] string $value): ?string
    220             {
+   221    95x          $credential = trim($value, self::WHITESPACE);
    222
    223                 if (
+   224    95x              0 === strncasecmp($credential, 'bearer', 6)
+   225    95x              && (6 === strlen($credential) || 0 < strspn($credential, self::WHITESPACE, 6))
    226                 ) {
+   227    21x              $credential = trim(substr($credential, 6), self::WHITESPACE);
    228                 }
    229
+   230    95x          if ('' === $credential || 1 === preg_match('/[\x00-\x1F\x7F]/', $credential)) {
+   231    20x              return null;
    232                 }
    233
+   234    75x          return 'Bearer ' . $credential;
    235             }
    236
    237             /**
    238              * Read the token out of its SensitiveParameterValue.
    239              *
    240              * @throws LogicException If the held value is neither a string nor an access token
    241              *
    242              * @return AccessTokenInterface|string The string token or token object given to the constructor
    243              */
    244             private function token(): AccessTokenInterface | string
    245             {
+   246   110x          if (is_string($this->token->getValue()) || $this->token->getValue() instanceof AccessTokenInterface) {
+   247   110x              return $this->token->getValue();
    248                 }
    249
    250                 throw new LogicException('The token must be a string or an access token.');
    251             }
    252         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
