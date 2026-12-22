[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Authentication](README.md) / `AccessToken.php`

# `src/Authentication/AccessToken.php`

**100.0%** of lines covered: 55 of 55.

[View on GitHub](https://github.com/evansims/openfga-php/blob/48f7d283f929d0806b5f6c46375c9b056793007f/src/Authentication/AccessToken.php) at `48f7d28`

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
      7         use const JSON_THROW_ON_ERROR;
      8
      9         use InvalidArgumentException;
     10         use LogicException;
     11         use OpenFGA\Exceptions\SerializationError;
     12         use OpenFGA\Messages;
     13         use OpenFGA\Network\HeldValue;
     14         use OpenFGA\Translation\Translator;
     15         use Override;
     16         use Psr\Http\Message\ResponseInterface;
     17         use ReflectionException;
     18         use SensitiveParameter;
     19         use SensitiveParameterValue;
     20         use UnexpectedValueException;
     21
     22         use function is_array;
     23         use function is_int;
     24         use function is_string;
     25         use function json_decode;
     26         use function sprintf;
     27         use function strlen;
     28         use function time;
     29         use function trim;
     30
     31         /**
     32          * Immutable access token implementation for OpenFGA API authentication.
     33          *
     34          * This class represents an OAuth 2.0 access token with expiration tracking
     35          * and scope management. Access tokens are typically obtained through OAuth
     36          * flows and provide time-limited access to OpenFGA resources.
     37          *
     38          * @see AccessTokenInterface For the complete access token contract
     39          */
     40         final readonly class AccessToken implements AccessTokenInterface
     41         {
     42             /**
     43              * The largest token response body to read, in bytes.
     44              */
     45             private const int MAX_RESPONSE_BYTES = 1_048_576;
     46
     47             /**
     48              * The message for a serialized field that is missing or has the wrong type, given the field's name.
     49              */
     50             private const string UNSERIALIZE_ERROR = 'Cannot unserialize AccessToken: %s is missing or has the wrong type.';
     51
     52             /**
     53              * The access token value, held so that only getToken() and __toString() reveal it.
     54              *
     55              * @var SensitiveParameterValue<mixed>
     56              */
     57             private SensitiveParameterValue $token;
     58
     59             /**
     60              * Create a new access token instance.
     61              *
     62              * Creates an immutable access token with the provided credentials and metadata.
     63              * The expiration timestamp should be calculated as the current time plus the
     64              * token's lifetime in seconds (expires_in from OAuth response).
     65              *
     66              * @param string      $token   The access token value obtained from the authentication server
     67              * @param int         $expires Unix timestamp when the token expires and should no longer be used
     68              * @param string|null $scope   The optional token scope defining granted permissions, or null if no scope restrictions apply
     69              */
     70             public function __construct(
     71                 #[SensitiveParameter]
     72                 string $token,
     73                 private int $expires,
     74                 private ?string $scope = null,
     75             ) {
+    76   114x          $this->token = new SensitiveParameterValue($token);
     77             }
     78
     79             /**
     80              * Describe the token for var_dump() and print_r() without revealing its value.
     81              *
     82              * var_dump() and print_r() of a token, or of an object that holds one, show a
     83              * placeholder instead of the token value. dump(), var_export() and array casts
     84              * read the properties directly and see only a SensitiveParameterValue in its place.
     85              * serialize(), getToken() and __toString() still expose the value, so keep those
     86              * away from logs.
     87              *
     88              * @return array{token: string, expires: int, scope: string|null} The expiry and scope, with the token value redacted
     89              */
     90             public function __debugInfo(): array
     91             {
+    92    11x          return [
+    93    11x              'token' => '[redacted]',
+    94    11x              'expires' => $this->expires,
+    95    11x              'scope' => $this->scope,
+    96    11x          ];
     97             }
     98
     99             /**
    100              * Serialize the token, its value included.
    101              *
    102              * A token is serialized deliberately, to cache it between requests, so the value is
    103              * written out in full. Store the result as you would store the token itself.
    104              *
    105              * @throws LogicException If the held token is not a string
    106              *
    107              * @return array{token: string, expires: int, scope: string|null} The token value, expiry and scope
    108              */
    109             public function __serialize(): array
    110             {
+   111     7x          return [
+   112     7x              'token' => HeldValue::string($this->token),
+   113     7x              'expires' => $this->expires,
+   114     7x              'scope' => $this->scope,
+   115     7x          ];
    116             }
    117
    118             /**
    119              * @inheritDoc
    120              *
    121              * @throws LogicException If the held token is not a string
    122              */
    123             #[Override]
    124             public function __toString(): string
    125             {
+   126     2x          return HeldValue::string($this->token);
    127             }
    128
    129             /**
    130              * Restore a token from what __serialize() wrote, or from what 1.6.1 serialized.
    131              *
    132              * A missing scope is read as null.
    133              *
    134              * @param array<mixed> $data The serialized fields, keyed by property name
    135              *
    136              * @throws UnexpectedValueException If the token or the expiry is missing, or a field has the wrong type
    137              */
    138             public function __unserialize(#[SensitiveParameter] array $data): void
    139             {
+   140    16x          $fields = PropertyNameUnmangler::unmangle($data);
+   141    16x          $token = $fields['token'] ?? null;
+   142    16x          $expires = $fields['expires'] ?? null;
+   143    16x          $scope = $fields['scope'] ?? null;
    144
+   145    16x          if (! is_string($token)) {
+   146     3x              throw new UnexpectedValueException(sprintf(self::UNSERIALIZE_ERROR, 'token'));
    147                 }
    148
+   149    13x          if (! is_int($expires)) {
+   150     1x              throw new UnexpectedValueException(sprintf(self::UNSERIALIZE_ERROR, 'expires'));
    151                 }
    152
+   153    12x          if (null !== $scope && ! is_string($scope)) {
+   154     1x              throw new UnexpectedValueException(sprintf(self::UNSERIALIZE_ERROR, 'scope'));
    155                 }
    156
+   157    11x          $this->token = new SensitiveParameterValue($token);
+   158    11x          $this->expires = $expires;
+   159    11x          $this->scope = $scope;
    160             }
    161
    162             /**
    163              * @inheritDoc
    164              *
    165              * The token is treated as opaque: its contents are never decoded or checked here,
    166              * because the API server verifies it. The expected issuer and audience are unused.
    167              * An access_token that is empty or holds only whitespace is rejected as missing.
    168              * A response body larger than 1 MiB is rejected without reading more of it.
    169              *
    170              * @throws InvalidArgumentException If message translation parameters are invalid
    171              * @throws ReflectionException      If location capture fails during exception creation
    172              */
    173             #[Override]
    174             public static function fromResponse(ResponseInterface $response, ?string $expectedIssuer = null, ?string $expectedAudience = null): self
    175             {
+   176    97x          $stream = $response->getBody();
+   177    97x          $body = '';
    178
+   179    97x          while (! $stream->eof() && self::MAX_RESPONSE_BYTES >= strlen($body)) {
+   180    97x              $chunk = $stream->read(self::MAX_RESPONSE_BYTES + 1 - strlen($body));
    181
+   182    97x              if ('' === $chunk) {
+   183     1x                  break;
    184                     }
    185
+   186    96x              $body .= $chunk;
    187                 }
    188
+   189    97x          if (self::MAX_RESPONSE_BYTES < strlen($body)) {
+   190     1x              $message = Translator::trans(Messages::NETWORK_RESPONSE_TOO_LARGE, ['limit' => self::MAX_RESPONSE_BYTES]);
    191
+   192     1x              throw SerializationError::Response->exception(response: $response, context: ['message' => $message]);
    193                 }
    194
+   195    96x          $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
    196
+   197    92x          if (! is_array($data)) {
+   198     1x              throw SerializationError::Response->exception(response: $response, context: ['message' => Translator::trans(Messages::AUTH_INVALID_RESPONSE_FORMAT)]);
    199                 }
    200
+   201    91x          if (! isset($data['access_token'], $data['expires_in'])) {
+   202     5x              throw SerializationError::Response->exception(response: $response, context: ['message' => Translator::trans(Messages::AUTH_MISSING_REQUIRED_FIELDS)]);
    203                 }
    204
+   205    86x          if (! is_string($data['access_token'])) {
+   206     2x              throw SerializationError::InvalidItemType->exception(response: $response, context: ['message' => Translator::trans(Messages::AUTH_ACCESS_TOKEN_MUST_BE_STRING)]);
    207                 }
    208
+   209    84x          if ('' === trim($data['access_token'], " \t\n\r\0\x0B\x0C")) {
+   210     5x              throw SerializationError::Response->exception(response: $response, context: ['message' => Translator::trans(Messages::AUTH_MISSING_REQUIRED_FIELDS)]);
    211                 }
    212
+   213    79x          if (! is_int($data['expires_in'])) {
+   214     2x              throw SerializationError::InvalidItemType->exception(response: $response, context: ['message' => Translator::trans(Messages::AUTH_EXPIRES_IN_MUST_BE_INTEGER)]);
    215                 }
    216
+   217    77x          return new self(
+   218    77x              token: $data['access_token'],
+   219    77x              expires: time() + $data['expires_in'],
+   220    77x              scope: isset($data['scope']) && is_string($data['scope']) ? $data['scope'] : null,
+   221    77x          );
    222             }
    223
    224             /**
    225              * @inheritDoc
    226              */
    227             #[Override]
    228             public function getExpires(): int
    229             {
+   230    51x          return $this->expires;
    231             }
    232
    233             /**
    234              * @inheritDoc
    235              */
    236             #[Override]
    237             public function getScope(): ?string
    238             {
+   239    11x          return $this->scope;
    240             }
    241
    242             /**
    243              * @inheritDoc
    244              *
    245              * @throws LogicException If the held token is not a string
    246              */
    247             #[Override]
    248             public function getToken(): string
    249             {
+   250    82x          return HeldValue::string($this->token);
    251             }
    252
    253             /**
    254              * @inheritDoc
    255              */
    256             #[Override]
    257             public function isExpired(): bool
    258             {
+   259    75x          return $this->expires <= time();
    260             }
    261         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
