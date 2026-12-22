[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Responses](README.md) / `ListStoresResponse.php`

# `src/Responses/ListStoresResponse.php`

**100.0%** of lines covered: 20 of 20.

[View on GitHub](https://github.com/evansims/openfga-php/blob/58d607d424188299c9373ade314102d3b89c2ff0/src/Responses/ListStoresResponse.php) at `58d607d`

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
      8         use JsonException;
      9         use OpenFGA\Exceptions\ClientThrowable;
     10         use OpenFGA\Models\Collections\{Stores, StoresInterface};
     11         use OpenFGA\Models\{Store};
     12         use OpenFGA\Network\RequestManager;
     13         use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty, SchemaValidatorInterface};
     14         use Override;
     15         use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface as HttpResponseInterface};
     16         use ReflectionException;
     17
     18         /**
     19          * Response containing a paginated list of available stores.
     20          *
     21          * This response provides access to stores that the authenticated user or application
     22          * can access, with pagination support for handling large numbers of stores. Each
     23          * store includes its ID, name, and creation metadata.
     24          *
     25          * @see ListStoresResponseInterface For the complete API specification
     26          */
     27         final class ListStoresResponse extends Response implements ListStoresResponseInterface
     28         {
     29             private static ?SchemaInterface $schema = null;
     30
     31             /**
     32              * Create a new list stores response instance.
     33              *
     34              * @param StoresInterface $stores            The collection of stores for the current page
     35              * @param ?string         $continuationToken Pagination token for fetching additional results, or null if no more pages exist
     36              */
     37             public function __construct(
     38                 private readonly StoresInterface $stores,
     39                 private readonly ?string $continuationToken = null,
     40             ) {
+    41   137x      }
     42
     43             /**
     44              * @inheritDoc
     45              *
     46              * @throws ClientThrowable          If the response format is invalid or status code indicates an error
     47              * @throws InvalidArgumentException If message translation parameters are invalid
     48              * @throws JsonException            If the response body is not valid JSON
     49              * @throws ReflectionException      If exception location capture fails
     50              */
     51             #[Override]
     52             public static function fromResponse(
     53                 HttpResponseInterface $response,
     54                 HttpRequestInterface $request,
     55                 SchemaValidatorInterface $validator,
     56             ): ListStoresResponseInterface {
+    57   148x          if (200 === $response->getStatusCode()) {
+    58   110x              $data = self::parseResponse($response, $request);
     59
+    60   109x              $validator->registerSchema(Store::schema());
+    61   109x              $validator->registerSchema(Stores::schema());
+    62   109x              $validator->registerSchema(self::schema());
     63
+    64   109x              return $validator->validateAndTransform($data, self::class);
     65                 }
     66
+    67    40x          RequestManager::handleResponseException(
+    68    40x              response: $response,
+    69    40x              request: $request,
+    70    40x          );
     71             }
     72
     73             /**
     74              * @inheritDoc
     75              */
     76             #[Override]
     77             public static function schema(): SchemaInterface
     78             {
+    79   111x          return self::$schema ??= new Schema(
+    80   111x              className: self::class,
+    81   111x              properties: [
+    82   111x                  new SchemaProperty(name: 'stores', type: 'object', className: Stores::class, required: true),
+    83   111x                  new SchemaProperty(name: 'continuation_token', type: 'string', required: false),
+    84   111x              ],
+    85   111x          );
     86             }
     87
     88             /**
     89              * @inheritDoc
     90              */
     91             #[Override]
     92             public function getContinuationToken(): ?string
     93             {
+    94    24x          return '' === $this->continuationToken ? null : $this->continuationToken;
     95             }
     96
     97             /**
     98              * @inheritDoc
     99              */
    100             #[Override]
    101             public function getStores(): StoresInterface
    102             {
+   103    31x          return $this->stores;
    104             }
    105         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
