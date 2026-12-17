[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Responses](README.md) / `CheckResponse.php`

# `src/Responses/CheckResponse.php`

**100.0%** of lines covered: 18 of 18.

[View on GitHub](https://github.com/evansims/openfga-php/blob/3e3e6b4db0466c6a253835d5cd7c16b6f6e3e693/src/Responses/CheckResponse.php) at `3e3e6b4`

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
      7         use InvalidArgumentException;
      8         use OpenFGA\Exceptions\{NetworkException, SerializationException};
      9         use OpenFGA\Network\RequestManager;
     10         use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty, SchemaValidatorInterface};
     11         use Override;
     12         use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface as HttpResponseInterface};
     13         use ReflectionException;
     14
     15         /**
     16          * Response containing the result of an authorization check.
     17          *
     18          * This response indicates whether a user has a specific relationship with an object,
     19          * along with optional resolution details explaining how the decision was reached.
     20          * Use this to make authorization decisions in your application.
     21          *
     22          * @see CheckResponseInterface For the complete API specification
     23          * @see https://openfga.dev/docs/api#/Relationship%20Queries/Check
     24          */
     25         final class CheckResponse extends Response implements CheckResponseInterface
     26         {
     27             private static ?SchemaInterface $schema = null;
     28
     29             /**
     30              * Create a new check response instance.
     31              *
     32              * @param ?bool   $allowed    Whether the check request was allowed or not
     33              * @param ?string $resolution The resolution explanation for the check result
     34              */
     35             public function __construct(
     36                 private readonly ?bool $allowed = null,
     37                 private readonly ?string $resolution = null,
     38             ) {
+    39     8x      }
     40
     41             /**
     42              * @inheritDoc
     43              *
     44              * @throws InvalidArgumentException If message translation parameters are invalid
     45              * @throws NetworkException         If the API returns an error response
     46              * @throws ReflectionException      If exception location capture fails
     47              * @throws SerializationException   If JSON parsing or schema validation fails
     48              */
     49             #[Override]
     50             public static function fromResponse(
     51                 HttpResponseInterface $response,
     52                 HttpRequestInterface $request,
     53                 SchemaValidatorInterface $validator,
     54             ): CheckResponseInterface {
+    55    10x          if (200 === $response->getStatusCode()) {
+    56     5x              $data = self::parseResponse($response, $request);
     57
+    58     5x              $validator->registerSchema(self::schema());
     59
+    60     5x              return $validator->validateAndTransform($data, self::class);
     61                 }
     62
+    63     5x          RequestManager::handleResponseException(
+    64     5x              response: $response,
+    65     5x              request: $request,
+    66     5x          );
     67             }
     68
     69             /**
     70              * @inheritDoc
     71              */
     72             #[Override]
     73             public static function schema(): SchemaInterface
     74             {
+    75     7x          return self::$schema ??= new Schema(
+    76     7x              className: self::class,
+    77     7x              properties: [
+    78     7x                  new SchemaProperty(name: 'allowed', type: 'boolean', required: false),
+    79     7x                  new SchemaProperty(name: 'resolution', type: 'string', required: false),
+    80     7x              ],
+    81     7x          );
     82             }
     83
     84             /**
     85              * @inheritDoc
     86              */
     87             #[Override]
     88             public function getAllowed(): ?bool
     89             {
+    90     4x          return $this->allowed;
     91             }
     92
     93             /**
     94              * @inheritDoc
     95              */
     96             #[Override]
     97             public function getResolution(): ?string
     98             {
+    99     4x          return $this->resolution;
    100             }
    101         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
