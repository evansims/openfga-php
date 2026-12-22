[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Authentication](README.md) / `AccessToken.php`

# `src/Authentication/AccessToken.php`

**100.0%** of lines covered: 64 of 64.

[View on GitHub](https://github.com/evansims/openfga-php/blob/693d5ea7a7f6c6546f2ea14cc1a25b66ecb7a769/src/Authentication/AccessToken.php) at `693d5ea`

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
      7         use const JSON_THROW_ON_ERROR;
      8
      9         use InvalidArgumentException;
     10         use LogicException;
     11         use OpenFGA\Exceptions\{SerializationError, SerializationException};
     12         use OpenFGA\Messages;
     13         use OpenFGA\Network\{ErrorText, HeldValue};
     14         use OpenFGA\Translation\Translator;
     15         use Override;
     16         use Psr\Http\Message\ResponseInterface;
     17         use ReflectionException;
     18         use SensitiveParameter;
     19         use SensitiveParameterValue;
     20         use UnexpectedValueException;
     21
     22         use function array_key_exists;
     23         use function get_debug_type;
     24         use function is_array;
     25         use function is_int;
     26         use function is_string;
     27         use function json_decode;
     28         use function min;
     29         use function sprintf;
     30         use function strcasecmp;
     31         use function strlen;
     32         use function time;
     33         use function trim;
     34
     35         /**
     36          * Immutable access token implementation for OpenFGA API authentication.
     37          *
     38          * This class represents an OAuth 2.0 access token with expiration tracking
     39          * and scope management. Access tokens are typically obtained through OAuth
     40          * flows and provide time-limited access to OpenFGA resources.
     41          *
     42          * @see AccessTokenInterface For the complete access token contract
     43          */
     44         final readonly class AccessToken implements AccessTokenInterface
     45         {
     46             /**
     47              * The longest a token from a response is used, in seconds: 24 hours.
     48              */
     49             private const int MAX_LIFETIME_SECONDS = 86_400;
     50
     51             /**
     52              * The largest token response body to read, in bytes.
     53              */
     54             private const int MAX_RESPONSE_BYTES = 1_048_576;
     55
     56             /**
     57              * The message for a serialized field that is missing or has the wrong type, given the field's name.
     58              */
     59             private const string UNSERIALIZE_ERROR = 'Cannot unserialize AccessToken: %s is missing or has the wrong type.';
     60
     61             /**
     62              * The access token value, held so that only getToken() and __toString() reveal it.
     63              *
     64              * @var SensitiveParameterValue<mixed>
     65              */
     66             private SensitiveParameterValue $token;
     67
     68             /**
     69              * Create a new access token instance.
     70              *
     71              * Creates an immutable access token with the provided credentials and metadata.
     72              * The expiration timestamp should be calculated as the current time plus the
     73              * token's lifetime in seconds (expires_in from OAuth response).
     74              *
     75              * @param string      $token   The access token value obtained from the authentication server
     76              * @param int         $expires Unix timestamp when the token expires and should no longer be used
     77              * @param string|null $scope   The optional token scope defining granted permissions, or null if no scope restrictions apply
     78              */
     79             public function __construct(
     80                 #[SensitiveParameter]
     81                 string $token,
     82                 private int $expires,
     83                 private ?string $scope = null,
     84             ) {
+    85   152x          $this->token = new SensitiveParameterValue($token);
     86             }
     87
     88             /**
     89              * Describe the token for var_dump() and print_r() without revealing its value.
     90              *
     91              * var_dump() and print_r() of a token, or of an object that holds one, show a
     92              * placeholder instead of the token value. dump(), var_export() and array casts
     93              * read the properties directly and see only a SensitiveParameterValue in its place.
     94              * serialize(), getToken() and __toString() still expose the value, so keep those
     95              * away from logs.
     96              *
     97              * @return array{token: string, expires: int, scope: string|null} The expiry and scope, with the token value redacted
     98              */
     99             public function __debugInfo(): array
    100             {
+   101    11x          return [
+   102    11x              'token' => '[redacted]',
+   103    11x              'expires' => $this->expires,
+   104    11x              'scope' => $this->scope,
+   105    11x          ];
    106             }
    107
    108             /**
    109              * Serialize the token, its value included.
    110              *
    111              * A token is serialized deliberately, to cache it between requests, so the value is
    112              * written out in full. Store the result as you would store the token itself.
    113              *
    114              * @throws LogicException If the held token is not a string
    115              *
    116              * @return array{token: string, expires: int, scope: string|null} The token value, expiry and scope
    117              */
    118             public function __serialize(): array
    119             {
+   120     7x          return [
+   121     7x              'token' => HeldValue::string($this->token),
+   122     7x              'expires' => $this->expires,
+   123     7x              'scope' => $this->scope,
+   124     7x          ];
    125             }
    126
    127             /**
    128              * @inheritDoc
    129              *
    130              * @throws LogicException If the held token is not a string
    131              */
    132             #[Override]
    133             public function __toString(): string
    134             {
+   135     2x          return HeldValue::string($this->token);
    136             }
    137
    138             /**
    139              * Restore a token from what __serialize() wrote, or from what 1.6.1 serialized.
    140              *
    141              * A missing scope is read as null.
    142              *
    143              * @param array<mixed> $data The serialized fields, keyed by property name
    144              *
    145              * @throws UnexpectedValueException If the token or the expiry is missing, or a field has the wrong type
    146              */
    147             public function __unserialize(#[SensitiveParameter] array $data): void
    148             {
+   149    16x          $fields = PropertyNameUnmangler::unmangle($data);
+   150    16x          $token = $fields['token'] ?? null;
+   151    16x          $expires = $fields['expires'] ?? null;
+   152    16x          $scope = $fields['scope'] ?? null;
    153
+   154    16x          if (! is_string($token)) {
+   155     3x              throw new UnexpectedValueException(sprintf(self::UNSERIALIZE_ERROR, 'token'));
    156                 }
    157
+   158    13x          if (! is_int($expires)) {
+   159     1x              throw new UnexpectedValueException(sprintf(self::UNSERIALIZE_ERROR, 'expires'));
    160                 }
    161
+   162    12x          if (null !== $scope && ! is_string($scope)) {
+   163     1x              throw new UnexpectedValueException(sprintf(self::UNSERIALIZE_ERROR, 'scope'));
    164                 }
    165
+   166    11x          $this->token = new SensitiveParameterValue($token);
+   167    11x          $this->expires = $expires;
+   168    11x          $this->scope = $scope;
    169             }
    170
    171             /**
    172              * @inheritDoc
    173              *
    174              * The token is treated as opaque: its contents are never decoded or checked here,
    175              * because the API server verifies it. The expected issuer and audience are unused.
    176              * An access_token that is empty or holds only whitespace is rejected as missing.
    177              * A token_type other than "Bearer", in any case, is rejected, because the SDK sends every
    178              * token with the Bearer scheme; a response without one is accepted. An expires_in over
    179              * 24 hours counts as 24 hours.
    180              * A response body larger than 1 MiB is rejected without reading more of it.
    181              *
    182              * @throws InvalidArgumentException If message translation parameters are invalid
    183              * @throws ReflectionException      If location capture fails during exception creation
    184              */
    185             #[Override]
    186             public static function fromResponse(ResponseInterface $response, ?string $expectedIssuer = null, ?string $expectedAudience = null): self
    187             {
+   188   147x          $stream = $response->getBody();
+   189   147x          $body = '';
    190
+   191   147x          while (! $stream->eof() && self::MAX_RESPONSE_BYTES >= strlen($body)) {
+   192   147x              $chunk = $stream->read(self::MAX_RESPONSE_BYTES + 1 - strlen($body));
    193
+   194   146x              if ('' === $chunk) {
+   195     1x                  break;
    196                     }
    197
+   198   145x              $body .= $chunk;
    199                 }
    200
+   201   146x          if (self::MAX_RESPONSE_BYTES < strlen($body)) {
+   202     1x              $message = Translator::trans(Messages::NETWORK_RESPONSE_TOO_LARGE, ['limit' => self::MAX_RESPONSE_BYTES]);
    203
+   204     1x              throw SerializationError::Response->exception(response: $response, context: ['message' => $message]);
    205                 }
    206
+   207   145x          $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
    208
+   209   141x          if (! is_array($data)) {
+   210     1x              throw SerializationError::Response->exception(response: $response, context: ['message' => Translator::trans(Messages::AUTH_INVALID_RESPONSE_FORMAT)]);
    211                 }
    212
+   213   140x          if (! isset($data['access_token'], $data['expires_in'])) {
+   214     5x              throw SerializationError::Response->exception(response: $response, context: ['message' => Translator::trans(Messages::AUTH_MISSING_REQUIRED_FIELDS)]);
    215                 }
    216
+   217   135x          if (! is_string($data['access_token'])) {
+   218     2x              throw SerializationError::InvalidItemType->exception(response: $response, context: ['message' => Translator::trans(Messages::AUTH_ACCESS_TOKEN_MUST_BE_STRING)]);
    219                 }
    220
+   221   133x          if ('' === trim($data['access_token'], " \t\n\r\0\x0B\x0C")) {
+   222     5x              throw SerializationError::Response->exception(response: $response, context: ['message' => Translator::trans(Messages::AUTH_MISSING_REQUIRED_FIELDS)]);
    223                 }
    224
+   225   128x          if (! is_int($data['expires_in'])) {
+   226     2x              throw SerializationError::InvalidItemType->exception(response: $response, context: ['message' => Translator::trans(Messages::AUTH_EXPIRES_IN_MUST_BE_INTEGER)]);
    227                 }
    228
+   229   126x          if (array_key_exists('token_type', $data)) {
+   230    32x              self::assertBearer($data['token_type'], $response);
    231                 }
    232
+   233   115x          return new self(
+   234   115x              token: $data['access_token'],
+   235   115x              expires: time() + min($data['expires_in'], self::MAX_LIFETIME_SECONDS),
+   236   115x              scope: isset($data['scope']) && is_string($data['scope']) ? $data['scope'] : null,
+   237   115x          );
    238             }
    239
    240             /**
    241              * @inheritDoc
    242              */
    243             #[Override]
    244             public function getExpires(): int
    245             {
+   246    85x          return $this->expires;
    247             }
    248
    249             /**
    250              * @inheritDoc
    251              */
    252             #[Override]
    253             public function getScope(): ?string
    254             {
+   255    11x          return $this->scope;
    256             }
    257
    258             /**
    259              * @inheritDoc
    260              *
    261              * @throws LogicException If the held token is not a string
    262              */
    263             #[Override]
    264             public function getToken(): string
    265             {
+   266   114x          return HeldValue::string($this->token);
    267             }
    268
    269             /**
    270              * @inheritDoc
    271              */
    272             #[Override]
    273             public function isExpired(): bool
    274             {
+   275   104x          return $this->expires <= time();
    276             }
    277
    278             /**
    279              * Refuse a token type the SDK cannot send, since it sends every token with the Bearer scheme.
    280              *
    281              * @param mixed             $type     The response's token_type (for example 'Bearer' or 'DPoP')
    282              * @param ResponseInterface $response The token response, attached to the exception
    283              *
    284              * @throws InvalidArgumentException If message translation parameters are invalid
    285              * @throws ReflectionException      If location capture fails during exception creation
    286              * @throws SerializationException   If the type is not a string, or is not "bearer" in any case
    287              */
    288             private static function assertBearer(mixed $type, ResponseInterface $response): void
    289             {
+   290    32x          if (is_string($type) && 0 === strcasecmp('bearer', $type)) {
+   291    21x              return;
    292                 }
    293
+   294    11x          $message = Translator::trans(
+   295    11x              Messages::AUTH_UNSUPPORTED_TOKEN_TYPE,
+   296    11x              ['type' => is_string($type) ? ErrorText::cut($type) : get_debug_type($type)],
+   297    11x          );
    298
+   299    11x          throw SerializationError::InvalidItemType->exception(response: $response, context: ['message' => $message]);
    300             }
    301         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
