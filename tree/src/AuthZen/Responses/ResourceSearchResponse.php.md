[evansims/openfga-php](../../../../README.md) / [src](../../README.md) / [AuthZen](../README.md) / [Responses](README.md) / `ResourceSearchResponse.php`

# `src/AuthZen/Responses/ResourceSearchResponse.php`

**100.0%** of lines covered: 21 of 21.

[View on GitHub](https://github.com/evansims/openfga-php/blob/3e3e6b4db0466c6a253835d5cd7c16b6f6e3e693/src/AuthZen/Responses/ResourceSearchResponse.php) at `3e3e6b4`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-17 | added | 100.0% | [#162 feat: add an experimental AuthZEN client](https://github.com/evansims/openfga-php/pull/162) |

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\AuthZen\Responses;
      6
      7         use InvalidArgumentException;
      8         use OpenFGA\AuthZen\Models\Collections\{Resources, ResourcesInterface};
      9         use OpenFGA\AuthZen\Models\{Page, PageInterface, Resource};
     10         use OpenFGA\Exceptions\{NetworkException, SerializationException};
     11         use OpenFGA\Network\RequestManager;
     12         use OpenFGA\Responses\Response;
     13         use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty, SchemaValidatorInterface};
     14         use Override;
     15         use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface as HttpResponseInterface};
     16         use ReflectionException;
     17
     18         /**
     19          * The resources an AuthZEN resource search found, decoded from the server's response.
     20          *
     21          * A response without results reads as no results, and one without a page as unpaged.
     22          *
     23          * @experimental Experimental in OpenFGA; may change in a minor release.
     24          *
     25          * @see ResourceSearchResponseInterface
     26          * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
     27          */
     28         final class ResourceSearchResponse extends Response implements ResourceSearchResponseInterface
     29         {
     30             private readonly ResourcesInterface $results;
     31
     32             private static ?SchemaInterface $schema = null;
     33
     34             /**
     35              * @param ResourcesInterface|null $results The resources in this page, or null for none
     36              * @param PageInterface|null      $page    The paging details, or null when the server does not page its results
     37              *
     38              * @experimental Experimental in OpenFGA; may change in a minor release.
     39              */
     40             public function __construct(
     41                 ?ResourcesInterface $results = null,
     42                 private readonly ?PageInterface $page = null,
     43             ) {
+    44    16x          $this->results = $results ?? new Resources;
     45             }
     46
     47             /**
     48              * @inheritDoc
     49              *
     50              * @throws InvalidArgumentException If message translation parameters are invalid
     51              * @throws NetworkException         If the API returns an error response, such as 404 when AuthZEN is not enabled
     52              * @throws ReflectionException      If exception location capture fails
     53              * @throws SerializationException   If JSON parsing or schema validation fails
     54              *
     55              * @experimental Experimental in OpenFGA; may change in a minor release.
     56              */
     57             #[Override]
     58             public static function fromResponse(
     59                 HttpResponseInterface $response,
     60                 HttpRequestInterface $request,
     61                 SchemaValidatorInterface $validator,
     62             ): ResourceSearchResponseInterface {
+    63    17x          if (200 === $response->getStatusCode()) {
+    64    14x              $data = self::parseResponse($response, $request);
     65
+    66    14x              $validator->registerSchema(Resource::schema());
+    67    14x              $validator->registerSchema(Resources::schema());
+    68    14x              $validator->registerSchema(Page::schema());
+    69    14x              $validator->registerSchema(self::schema());
     70
+    71    14x              return $validator->validateAndTransform($data, self::class);
     72                 }
     73
+    74     3x          RequestManager::handleResponseException(
+    75     3x              response: $response,
+    76     3x              request: $request,
+    77     3x          );
     78             }
     79
     80             /**
     81              * @inheritDoc
     82              *
     83              * @experimental Experimental in OpenFGA; may change in a minor release.
     84              */
     85             #[Override]
     86             public static function schema(): SchemaInterface
     87             {
+    88    14x          return self::$schema ??= new Schema(
+    89    14x              className: self::class,
+    90    14x              properties: [
+    91    14x                  new SchemaProperty(name: 'results', type: 'object', className: Resources::class, required: false),
+    92    14x                  new SchemaProperty(name: 'page', type: 'object', className: Page::class, required: false),
+    93    14x              ],
+    94    14x          );
     95             }
     96
     97             /**
     98              * @inheritDoc
     99              *
    100              * @experimental Experimental in OpenFGA; may change in a minor release.
    101              */
    102             #[Override]
    103             public function getPage(): ?PageInterface
    104             {
+   105     8x          return $this->page;
    106             }
    107
    108             /**
    109              * @inheritDoc
    110              *
    111              * @experimental Experimental in OpenFGA; may change in a minor release.
    112              */
    113             #[Override]
    114             public function getResults(): ResourcesInterface
    115             {
+   116     5x          return $this->results;
    117             }
    118         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
