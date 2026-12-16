[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Responses](README.md) / `GetStoreResponse.php`

# `src/Responses/GetStoreResponse.php`

**100.0%** of lines covered: 31 of 31.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Responses/GetStoreResponse.php) at `47f6198`

## Uncovered lines

None.

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Responses;
      6
      7         use DateTimeImmutable;
      8         use InvalidArgumentException;
      9         use OpenFGA\Exceptions\{NetworkException, SerializationException};
     10         use OpenFGA\Models\{Store, StoreInterface};
     11         use OpenFGA\Network\RequestManager;
     12         use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty, SchemaValidatorInterface};
     13         use Override;
     14         use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface as HttpResponseInterface};
     15         use ReflectionException;
     16
     17         /**
     18          * Response containing detailed information about a specific store.
     19          *
     20          * This response provides comprehensive store metadata including its unique identifier,
     21          * name, and timestamps for creation, updates, and deletion (if applicable). Use this
     22          * to retrieve information about an authorization store.
     23          *
     24          * @see GetStoreResponseInterface For the complete API specification
     25          * @see https://openfga.dev/docs/api#/Stores/GetStore
     26          */
     27         final class GetStoreResponse extends Response implements GetStoreResponseInterface
     28         {
     29             private static ?SchemaInterface $schema = null;
     30
     31             /**
     32              * Create a new get store response instance.
     33              *
     34              * @param string             $id        The unique identifier of the store
     35              * @param string             $name      The human-readable name of the store
     36              * @param DateTimeImmutable  $createdAt The timestamp when the store was created
     37              * @param DateTimeImmutable  $updatedAt The timestamp when the store was last updated
     38              * @param ?DateTimeImmutable $deletedAt The timestamp when the store was deleted, if applicable
     39              */
     40             public function __construct(
     41                 private readonly string $id,
     42                 private readonly string $name,
     43                 private readonly DateTimeImmutable $createdAt,
     44                 private readonly DateTimeImmutable $updatedAt,
     45                 private readonly ?DateTimeImmutable $deletedAt = null,
     46             ) {
+    47    12x      }
     48
     49             /**
     50              * @inheritDoc
     51              *
     52              * @throws InvalidArgumentException If message translation parameters are invalid
     53              * @throws NetworkException         If the API returns an error response
     54              * @throws ReflectionException      If exception location capture fails
     55              * @throws SerializationException   If JSON parsing or schema validation fails
     56              */
     57             #[Override]
     58             public static function fromResponse(
     59                 HttpResponseInterface $response,
     60                 HttpRequestInterface $request,
     61                 SchemaValidatorInterface $validator,
     62             ): GetStoreResponseInterface {
     63                 // Handle successful responses
+    64     7x          if (200 === $response->getStatusCode()) {
+    65     1x              $data = self::parseResponse($response, $request);
     66
+    67     1x              $validator->registerSchema(self::schema());
     68
+    69     1x              return $validator->validateAndTransform($data, self::class);
     70                 }
     71
     72                 // Handle network errors
+    73     6x          RequestManager::handleResponseException(
+    74     6x              response: $response,
+    75     6x              request: $request,
+    76     6x          );
     77             }
     78
     79             /**
     80              * @inheritDoc
     81              */
     82             #[Override]
     83             public static function schema(): SchemaInterface
     84             {
+    85     3x          return self::$schema ??= new Schema(
+    86     3x              className: self::class,
+    87     3x              properties: [
+    88     3x                  new SchemaProperty(name: 'id', type: 'string', required: true),
+    89     3x                  new SchemaProperty(name: 'name', type: 'string', required: true),
+    90     3x                  new SchemaProperty(name: 'created_at', type: 'string', format: 'datetime', required: true),
+    91     3x                  new SchemaProperty(name: 'updated_at', type: 'string', format: 'datetime', required: true),
+    92     3x                  new SchemaProperty(name: 'deleted_at', type: 'string', format: 'datetime', required: false),
+    93     3x              ],
+    94     3x          );
     95             }
     96
     97             /**
     98              * @inheritDoc
     99              */
    100             #[Override]
    101             public function getCreatedAt(): DateTimeImmutable
    102             {
+   103     8x          return $this->createdAt;
    104             }
    105
    106             /**
    107              * @inheritDoc
    108              */
    109             #[Override]
    110             public function getDeletedAt(): ?DateTimeImmutable
    111             {
+   112     8x          return $this->deletedAt;
    113             }
    114
    115             /**
    116              * @inheritDoc
    117              */
    118             #[Override]
    119             public function getId(): string
    120             {
+   121     9x          return $this->id;
    122             }
    123
    124             /**
    125              * @inheritDoc
    126              */
    127             #[Override]
    128             public function getName(): string
    129             {
+   130     9x          return $this->name;
    131             }
    132
    133             /**
    134              * @inheritDoc
    135              */
    136             #[Override]
    137             public function getStore(): StoreInterface
    138             {
+   139     5x          return new Store(
+   140     5x              id: $this->getId(),
+   141     5x              name: $this->getName(),
+   142     5x              createdAt: $this->getCreatedAt(),
+   143     5x              updatedAt: $this->getUpdatedAt(),
+   144     5x              deletedAt: $this->getDeletedAt(),
+   145     5x          );
    146             }
    147
    148             /**
    149              * @inheritDoc
    150              */
    151             #[Override]
    152             public function getUpdatedAt(): DateTimeImmutable
    153             {
+   154     8x          return $this->updatedAt;
    155             }
    156         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
