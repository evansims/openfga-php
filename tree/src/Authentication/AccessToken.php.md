[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Authentication](README.md) / `AccessToken.php`

# `src/Authentication/AccessToken.php`

**100.0%** of lines covered: 55 of 55.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Authentication/AccessToken.php) at `47f6198`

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
     54              */
     55             private SensitiveParameterValue $token;
     56
     57             /**
     58              * Create a new access token instance.
     59              *
     60              * Creates an immutable access token with the provided credentials and metadata.
     61              * The expiration timestamp should be calculated as the current time plus the
     62              * token's lifetime in seconds (expires_in from OAuth response).
     63              *
     64              * @param string      $token   The access token value obtained from the authentication server
     65              * @param int         $expires Unix timestamp when the token expires and should no longer be used
     66              * @param string|null $scope   The optional token scope defining granted permissions, or null if no scope restrictions apply
     67              */
     68             public function __construct(
     69                 #[SensitiveParameter]
     70                 string $token,
     71                 private int $expires,
     72                 private ?string $scope = null,
     73             ) {
+    74   113x          $this->token = new SensitiveParameterValue($token);
     75             }
     76
     77             /**
     78              * Describe the token for var_dump() and print_r() without revealing its value.
     79              *
     80              * var_dump() and print_r() of a token, or of an object that holds one, show a
     81              * placeholder instead of the token value. dump(), var_export() and array casts
     82              * read the properties directly and see only a SensitiveParameterValue in its place.
     83              * serialize(), getToken() and __toString() still expose the value, so keep those
     84              * away from logs.
     85              *
     86              * @return array{token: string, expires: int, scope: string|null} The expiry and scope, with the token value redacted
     87              */
     88             public function __debugInfo(): array
     89             {
+    90    11x          return [
+    91    11x              'token' => '[redacted]',
+    92    11x              'expires' => $this->expires,
+    93    11x              'scope' => $this->scope,
+    94    11x          ];
     95             }
     96
     97             /**
     98              * Serialize the token, its value included.
     99              *
    100              * A token is serialized deliberately, to cache it between requests, so the value is
    101              * written out in full. Store the result as you would store the token itself.
    102              *
    103              * @throws LogicException If the held token is not a string
    104              *
    105              * @return array{token: string, expires: int, scope: string|null} The token value, expiry and scope
    106              */
    107             public function __serialize(): array
    108             {
+   109     7x          return [
+   110     7x              'token' => HeldValue::string($this->token),
+   111     7x              'expires' => $this->expires,
+   112     7x              'scope' => $this->scope,
+   113     7x          ];
    114             }
    115
    116             /**
    117              * @inheritDoc
    118              *
    119              * @throws LogicException If the held token is not a string
    120              */
    121             #[Override]
    122             public function __toString(): string
    123             {
+   124     2x          return HeldValue::string($this->token);
    125             }
    126
    127             /**
    128              * Restore a token from what __serialize() wrote, or from what 1.6.1 serialized.
    129              *
    130              * A missing scope is read as null.
    131              *
    132              * @param array<mixed> $data The serialized fields, keyed by property name
    133              *
    134              * @throws UnexpectedValueException If the token or the expiry is missing, or a field has the wrong type
    135              */
    136             public function __unserialize(#[SensitiveParameter] array $data): void
    137             {
+   138    16x          $fields = PropertyNameUnmangler::unmangle($data);
+   139    16x          $token = $fields['token'] ?? null;
+   140    16x          $expires = $fields['expires'] ?? null;
+   141    16x          $scope = $fields['scope'] ?? null;
    142
+   143    16x          if (! is_string($token)) {
+   144     3x              throw new UnexpectedValueException(sprintf(self::UNSERIALIZE_ERROR, 'token'));
    145                 }
    146
+   147    13x          if (! is_int($expires)) {
+   148     1x              throw new UnexpectedValueException(sprintf(self::UNSERIALIZE_ERROR, 'expires'));
    149                 }
    150
+   151    12x          if (null !== $scope && ! is_string($scope)) {
+   152     1x              throw new UnexpectedValueException(sprintf(self::UNSERIALIZE_ERROR, 'scope'));
    153                 }
    154
+   155    11x          $this->token = new SensitiveParameterValue($token);
+   156    11x          $this->expires = $expires;
+   157    11x          $this->scope = $scope;
    158             }
    159
    160             /**
    161              * @inheritDoc
    162              *
    163              * The token is treated as opaque: its contents are never decoded or checked here,
    164              * because the API server verifies it. The expected issuer and audience are unused.
    165              * An access_token that is empty or holds only whitespace is rejected as missing.
    166              * A response body larger than 1 MiB is rejected without reading more of it.
    167              *
    168              * @throws InvalidArgumentException If message translation parameters are invalid
    169              * @throws ReflectionException      If location capture fails during exception creation
    170              */
    171             #[Override]
    172             public static function fromResponse(ResponseInterface $response, ?string $expectedIssuer = null, ?string $expectedAudience = null): self
    173             {
+   174    96x          $stream = $response->getBody();
+   175    96x          $body = '';
    176
+   177    96x          while (! $stream->eof() && self::MAX_RESPONSE_BYTES >= strlen($body)) {
+   178    96x              $chunk = $stream->read(self::MAX_RESPONSE_BYTES + 1 - strlen($body));
    179
+   180    96x              if ('' === $chunk) {
+   181     1x                  break;
    182                     }
    183
+   184    95x              $body .= $chunk;
    185                 }
    186
+   187    96x          if (self::MAX_RESPONSE_BYTES < strlen($body)) {
+   188     1x              $message = Translator::trans(Messages::NETWORK_RESPONSE_TOO_LARGE, ['limit' => self::MAX_RESPONSE_BYTES]);
    189
+   190     1x              throw SerializationError::Response->exception(response: $response, context: ['message' => $message]);
    191                 }
    192
+   193    95x          $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
    194
+   195    91x          if (! is_array($data)) {
+   196     1x              throw SerializationError::Response->exception(response: $response, context: ['message' => Translator::trans(Messages::AUTH_INVALID_RESPONSE_FORMAT)]);
    197                 }
    198
+   199    90x          if (! isset($data['access_token'], $data['expires_in'])) {
+   200     5x              throw SerializationError::Response->exception(response: $response, context: ['message' => Translator::trans(Messages::AUTH_MISSING_REQUIRED_FIELDS)]);
    201                 }
    202
+   203    85x          if (! is_string($data['access_token'])) {
+   204     2x              throw SerializationError::InvalidItemType->exception(response: $response, context: ['message' => Translator::trans(Messages::AUTH_ACCESS_TOKEN_MUST_BE_STRING)]);
    205                 }
    206
+   207    83x          if ('' === trim($data['access_token'], " \t\n\r\0\x0B\x0C")) {
+   208     5x              throw SerializationError::Response->exception(response: $response, context: ['message' => Translator::trans(Messages::AUTH_MISSING_REQUIRED_FIELDS)]);
    209                 }
    210
+   211    78x          if (! is_int($data['expires_in'])) {
+   212     2x              throw SerializationError::InvalidItemType->exception(response: $response, context: ['message' => Translator::trans(Messages::AUTH_EXPIRES_IN_MUST_BE_INTEGER)]);
    213                 }
    214
+   215    76x          return new self(
+   216    76x              token: $data['access_token'],
+   217    76x              expires: time() + $data['expires_in'],
+   218    76x              scope: isset($data['scope']) && is_string($data['scope']) ? $data['scope'] : null,
+   219    76x          );
    220             }
    221
    222             /**
    223              * @inheritDoc
    224              */
    225             #[Override]
    226             public function getExpires(): int
    227             {
+   228    50x          return $this->expires;
    229             }
    230
    231             /**
    232              * @inheritDoc
    233              */
    234             #[Override]
    235             public function getScope(): ?string
    236             {
+   237    11x          return $this->scope;
    238             }
    239
    240             /**
    241              * @inheritDoc
    242              *
    243              * @throws LogicException If the held token is not a string
    244              */
    245             #[Override]
    246             public function getToken(): string
    247             {
+   248    81x          return HeldValue::string($this->token);
    249             }
    250
    251             /**
    252              * @inheritDoc
    253              */
    254             #[Override]
    255             public function isExpired(): bool
    256             {
+   257    74x          return $this->expires <= time();
    258             }
    259         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
