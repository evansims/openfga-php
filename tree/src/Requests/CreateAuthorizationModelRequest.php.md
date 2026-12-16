[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Requests](README.md) / `CreateAuthorizationModelRequest.php`

# `src/Requests/CreateAuthorizationModelRequest.php`

**100.0%** of lines covered: 22 of 22.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Requests/CreateAuthorizationModelRequest.php) at `47f6198`

## Uncovered lines

None.

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Requests;
      6
      7         use const JSON_THROW_ON_ERROR;
      8
      9         use InvalidArgumentException;
     10         use JsonException;
     11         use OpenFGA\Exceptions\{ClientError, ClientThrowable};
     12         use OpenFGA\Messages;
     13         use OpenFGA\Models\Collections\{ConditionsInterface, TypeDefinitionsInterface};
     14         use OpenFGA\Models\Enums\SchemaVersion;
     15         use OpenFGA\Network\{RequestContext, RequestMethod};
     16         use OpenFGA\Translation\Translator;
     17         use Override;
     18         use Psr\Http\Message\StreamFactoryInterface;
     19         use ReflectionException;
     20
     21         /**
     22          * Request for creating a new authorization model in OpenFGA.
     23          *
     24          * Authorization models define the permission structure for your application,
     25          * including object types, relationships, and how permissions are computed.
     26          * Models are immutable once created and identified by a unique ID.
     27          *
     28          * @see CreateAuthorizationModelRequestInterface For the complete API specification
     29          * @see https://openfga.dev/docs/api#/Authorization%20Models/WriteAuthorizationModel Authorization model creation API endpoint
     30          */
     31         final readonly class CreateAuthorizationModelRequest implements CreateAuthorizationModelRequestInterface
     32         {
     33             /**
     34              * @param string                   $store           The store ID
     35              * @param TypeDefinitionsInterface $typeDefinitions Type definitions
     36              * @param SchemaVersion            $schemaVersion   Schema version
     37              * @param ?ConditionsInterface     $conditions      Conditions (optional)
     38              *
     39              * @throws ClientThrowable          If the store ID is empty, "." or ".."
     40              * @throws InvalidArgumentException If message translation parameters are invalid
     41              * @throws ReflectionException      If exception location capture fails
     42              */
     43             public function __construct(
     44                 private string $store,
     45                 private TypeDefinitionsInterface $typeDefinitions,
     46                 private SchemaVersion $schemaVersion = SchemaVersion::V1_1,
     47                 private ?ConditionsInterface $conditions = null,
     48             ) {
+    49    13x          if ('' === $this->store) {
+    50     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_STORE_ID_EMPTY)]);
     51                 }
     52
+    53    12x          PathSegment::assertStore($this->store);
     54             }
     55
     56             /**
     57              * @inheritDoc
     58              */
     59             #[Override]
     60             public function getConditions(): ?ConditionsInterface
     61             {
+    62     9x          return $this->conditions;
     63             }
     64
     65             /**
     66              * @inheritDoc
     67              *
     68              * @throws JsonException
     69              */
     70             #[Override]
     71             public function getRequest(StreamFactoryInterface $streamFactory): RequestContext
     72             {
+    73     7x          $conditions = null;
+    74     7x          $conditionsCollection = $this->getConditions();
     75
+    76     7x          if ($conditionsCollection instanceof ConditionsInterface && 0 < $conditionsCollection->count()) {
+    77     2x              $conditions = $conditionsCollection->jsonSerialize();
     78                 }
     79
+    80     7x          $body = array_filter([
+    81     7x              'schema_version' => $this->getSchemaVersion()->value,
+    82     7x              'type_definitions' => $this->getTypeDefinitions()->jsonSerialize(),
+    83     7x              'conditions' => $conditions,
+    84     7x          ], static fn ($value): bool => null !== $value);
     85
+    86     7x          $stream = $streamFactory->createStream(json_encode($body, JSON_THROW_ON_ERROR));
     87
+    88     7x          return new RequestContext(
+    89     7x              method: RequestMethod::POST,
+    90     7x              url: '/stores/' . PathSegment::encode($this->store) . '/authorization-models',
+    91     7x              body: $stream,
+    92     7x          );
     93             }
     94
     95             /**
     96              * @inheritDoc
     97              */
     98             #[Override]
     99             public function getSchemaVersion(): SchemaVersion
    100             {
+   101     9x          return $this->schemaVersion;
    102             }
    103
    104             /**
    105              * @inheritDoc
    106              */
    107             #[Override]
    108             public function getStore(): string
    109             {
+   110     2x          return $this->store;
    111             }
    112
    113             /**
    114              * @inheritDoc
    115              */
    116             #[Override]
    117             public function getTypeDefinitions(): TypeDefinitionsInterface
    118             {
+   119     9x          return $this->typeDefinitions;
    120             }
    121         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
