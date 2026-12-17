[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Responses](README.md) / `CreateStoreResponse.php`

# `src/Responses/CreateStoreResponse.php`

**100.0%** of lines covered: 22 of 22.

[View on GitHub](https://github.com/evansims/openfga-php/blob/3e3e6b4db0466c6a253835d5cd7c16b6f6e3e693/src/Responses/CreateStoreResponse.php) at `3e3e6b4`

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
     10         use OpenFGA\Network\RequestManager;
     11         use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty, SchemaValidatorInterface};
     12         use Override;
     13         use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface as HttpResponseInterface};
     14         use ReflectionException;
     15
     16         /**
     17          * Response confirming successful creation of a new store.
     18          *
     19          * This response provides the details of the newly created authorization store,
     20          * including its unique identifier, name, and creation timestamps. Use the store
     21          * ID for subsequent operations like managing authorization models and tuples.
     22          *
     23          * @see CreateStoreResponseInterface For the complete API specification
     24          * @see https://openfga.dev/docs/api#/Stores/CreateStore
     25          */
     26         final class CreateStoreResponse extends Response implements CreateStoreResponseInterface
     27         {
     28             private static ?SchemaInterface $schema = null;
     29
     30             /**
     31              * Create a new store creation response instance.
     32              *
     33              * @param string            $id        The unique identifier of the created store
     34              * @param string            $name      The human-readable name of the created store
     35              * @param DateTimeImmutable $createdAt The timestamp when the store was created
     36              * @param DateTimeImmutable $updatedAt The timestamp when the store was last updated
     37              */
     38             public function __construct(
     39                 private readonly string $id,
     40                 private readonly string $name,
     41                 private readonly DateTimeImmutable $createdAt,
     42                 private readonly DateTimeImmutable $updatedAt,
     43             ) {
+    44    11x      }
     45
     46             /**
     47              * @inheritDoc
     48              *
     49              * @throws InvalidArgumentException If message translation parameters are invalid
     50              * @throws NetworkException         If the API returns an error response
     51              * @throws ReflectionException      If exception location capture fails
     52              * @throws SerializationException   If JSON parsing or schema validation fails
     53              */
     54             #[Override]
     55             public static function fromResponse(
     56                 HttpResponseInterface $response,
     57                 HttpRequestInterface $request,
     58                 SchemaValidatorInterface $validator,
     59             ): CreateStoreResponseInterface {
     60                 // Handle successful responses
+    61    13x          if (201 === $response->getStatusCode()) {
+    62     4x              $data = self::parseResponse($response, $request);
     63
+    64     3x              $validator->registerSchema(self::schema());
     65
+    66     3x              return $validator->validateAndTransform($data, self::class);
     67                 }
     68
     69                 // Handle network errors
+    70     9x          RequestManager::handleResponseException(
+    71     9x              response: $response,
+    72     9x              request: $request,
+    73     9x          );
     74             }
     75
     76             /**
     77              * @inheritDoc
     78              */
     79             #[Override]
     80             public static function schema(): SchemaInterface
     81             {
+    82     5x          return self::$schema ??= new Schema(
+    83     5x              className: self::class,
+    84     5x              properties: [
+    85     5x                  new SchemaProperty(name: 'id', type: 'string', required: true),
+    86     5x                  new SchemaProperty(name: 'name', type: 'string', required: true),
+    87     5x                  new SchemaProperty(name: 'created_at', type: 'string', format: 'datetime', required: true),
+    88     5x                  new SchemaProperty(name: 'updated_at', type: 'string', format: 'datetime', required: true),
+    89     5x              ],
+    90     5x          );
     91             }
     92
     93             /**
     94              * @inheritDoc
     95              */
     96             #[Override]
     97             public function getCreatedAt(): DateTimeImmutable
     98             {
+    99     6x          return $this->createdAt;
    100             }
    101
    102             /**
    103              * @inheritDoc
    104              */
    105             #[Override]
    106             public function getId(): string
    107             {
+   108     5x          return $this->id;
    109             }
    110
    111             /**
    112              * @inheritDoc
    113              */
    114             #[Override]
    115             public function getName(): string
    116             {
+   117     7x          return $this->name;
    118             }
    119
    120             /**
    121              * @inheritDoc
    122              */
    123             #[Override]
    124             public function getUpdatedAt(): DateTimeImmutable
    125             {
+   126     6x          return $this->updatedAt;
    127             }
    128         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
