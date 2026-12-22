[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Authentication](README.md) / `TokenAuthentication.php`

# `src/Authentication/TokenAuthentication.php`

**100.0%** of lines covered: 29 of 29.

[View on GitHub](https://github.com/evansims/openfga-php/blob/15127cddcf7bde5100df88922aa482040319b7bf/src/Authentication/TokenAuthentication.php) at `15127cd`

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
     57              *
     58              * @var SensitiveParameterValue<mixed>
     59              */
     60             private SensitiveParameterValue $token;
     61
     62             /**
     63              * Create a new token authentication strategy.
     64              *
     65              * Accepts either a string token (for simple bearer tokens or API keys)
     66              * or an AccessTokenInterface instance (for tokens with expiration tracking).
     67              * String tokens are treated as never-expiring credentials.
     68              *
     69              * @param AccessTokenInterface|string $token The authentication token to use for API requests
     70              */
     71             public function __construct(
     72                 #[SensitiveParameter]
     73                 AccessTokenInterface | string $token,
     74             ) {
+    75   118x          $this->token = new SensitiveParameterValue($token);
     76             }
     77
     78             /**
     79              * Describe the strategy for var_dump() and print_r() without revealing its token.
     80              *
     81              * A string token is replaced with a placeholder. The SDK's own AccessToken is
     82              * returned as the object, since it hides its value itself. Any other token object
     83              * is named by its class only and never returned: dump() from symfony/var-dumper
     84              * reads the properties of every object __debugInfo() returns, so your own
     85              * AccessTokenInterface implementation could otherwise show its value there. An
     86              * anonymous class is named as its parent class or first interface and then
     87              * "@anonymous", without the NUL byte and file path its ::class name carries.
     88              * dump(), var_export() and array casts read this strategy's properties directly and
     89              * see only a SensitiveParameterValue in place of either kind of token. serialize()
     90              * and getToken() still expose the token.
     91              *
     92              * @throws LogicException If the held token is neither a string nor an access token
     93              *
     94              * @return array{token: AccessToken|string} The SDK's token object, or the placeholder or class name in its place
     95              */
     96             public function __debugInfo(): array
     97             {
+    98    14x          $token = $this->token();
     99
    100                 return [
    101                     'token' => match (true) {
+   102    14x                  is_string($token) => '[redacted]',
+   103     7x                  $token instanceof AccessToken => $token,
+   104    14x                  default => get_debug_type($token),
    105                     },
    106                 ];
    107             }
    108
    109             /**
    110              * Serialize the strategy, its token included.
    111              *
    112              * A string token is written out in full, and a token object is serialized as it
    113              * serializes itself. Store the result as you would store the token.
    114              *
    115              * @throws LogicException If the held token is neither a string nor an access token
    116              *
    117              * @return array{token: AccessTokenInterface|string} The string token or token object
    118              */
    119             public function __serialize(): array
    120             {
+   121     5x          return ['token' => $this->token()];
    122             }
    123
    124             /**
    125              * Restore a strategy from what __serialize() wrote, or from what 1.6.1 serialized.
    126              *
    127              * @param array<mixed> $data The serialized fields, keyed by property name
    128              *
    129              * @throws UnexpectedValueException If the token is missing or is neither a string nor an access token
    130              */
    131             public function __unserialize(#[SensitiveParameter] array $data): void
    132             {
+   133    10x          $token = PropertyNameUnmangler::unmangle($data)['token'] ?? null;
    134
+   135    10x          if (! is_string($token) && ! $token instanceof AccessTokenInterface) {
+   136     3x              throw new UnexpectedValueException(sprintf(self::UNSERIALIZE_ERROR, 'token'));
    137                 }
    138
+   139     7x          $this->token = new SensitiveParameterValue($token);
    140             }
    141
    142             /**
    143              * @inheritDoc
    144              */
    145             #[Override]
    146             public function getAuthenticationRequest(StreamFactoryInterface $streamFactory): ?RequestContext
    147             {
+   148    13x          return null;
    149             }
    150
    151             /**
    152              * @inheritDoc
    153              *
    154              * A token object that has expired produces no header. Otherwise the string token,
    155              * or the token object's value, is turned into a Bearer header by one rule, so a
    156              * value that already carries the scheme is never prefixed twice.
    157              *
    158              * @throws LogicException If the held token is neither a string nor an access token
    159              */
    160             #[Override]
    161             public function getAuthorizationHeader(): ?string
    162             {
+   163   101x          $token = $this->token();
    164
+   165   101x          if (is_string($token)) {
+   166    80x              return self::bearerHeader($token);
    167                 }
    168
+   169    22x          if ($token->isExpired()) {
+   170     6x              return null;
    171                 }
    172
+   173    17x          return self::bearerHeader($token->getToken());
    174             }
    175
    176             /**
    177              * Get the current authentication token.
    178              *
    179              * Returns the token that was provided during construction. This can be
    180              * either a string token or an AccessTokenInterface instance depending
    181              * on what was originally provided to the constructor.
    182              *
    183              * @throws LogicException If the held token is neither a string nor an access token
    184              *
    185              * @return AccessTokenInterface|string The authentication token used by this strategy
    186              */
    187             public function getToken(): AccessTokenInterface | string
    188             {
+   189    22x          return $this->token();
    190             }
    191
    192             /**
    193              * @inheritDoc
    194              */
    195             #[Override]
    196             public function handleAuthenticationResponse(ResponseInterface $response): void
    197             {
+   198     1x      }
    199
    200             /**
    201              * @inheritDoc
    202              */
    203             #[Override]
    204             public function requiresAuthentication(): bool
    205             {
+   206    13x          return true;
    207             }
    208
    209             /**
    210              * Turn a token value into a Bearer authorization header.
    211              *
    212              * The value is stripped of whitespace, NUL and form feed at both ends. When it
    213              * starts with the scheme "bearer" (in any case) followed by whitespace or the end
    214              * of the value, the credential is what follows, stripped again; otherwise the
    215              * credential is the whole value. A blank credential, or one that contains a control
    216              * character, produces no header.
    217              *
    218              * @param  string      $value The token value (for example 'key1' or 'Bearer key1')
    219              * @return string|null The header value `Bearer <credential>`, or null when the value holds no usable credential
    220              */
    221             private static function bearerHeader(#[SensitiveParameter] string $value): ?string
    222             {
+   223    96x          $credential = trim($value, self::WHITESPACE);
    224
    225                 if (
+   226    96x              0 === strncasecmp($credential, 'bearer', 6)
+   227    96x              && (6 === strlen($credential) || 0 < strspn($credential, self::WHITESPACE, 6))
    228                 ) {
+   229    21x              $credential = trim(substr($credential, 6), self::WHITESPACE);
    230                 }
    231
+   232    96x          if ('' === $credential || 1 === preg_match('/[\x00-\x1F\x7F]/', $credential)) {
+   233    20x              return null;
    234                 }
    235
+   236    76x          return 'Bearer ' . $credential;
    237             }
    238
    239             /**
    240              * Read the token out of its SensitiveParameterValue.
    241              *
    242              * @throws LogicException If the held value is neither a string nor an access token
    243              *
    244              * @return AccessTokenInterface|string The string token or token object given to the constructor
    245              */
    246             private function token(): AccessTokenInterface | string
    247             {
+   248   111x          if (is_string($this->token->getValue()) || $this->token->getValue() instanceof AccessTokenInterface) {
+   249   111x              return $this->token->getValue();
    250                 }
    251
    252                 throw new LogicException('The token must be a string or an access token.');
    253             }
    254         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
