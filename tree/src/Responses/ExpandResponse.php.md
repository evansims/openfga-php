[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Responses](README.md) / `ExpandResponse.php`

# `src/Responses/ExpandResponse.php`

**100.0%** of lines covered: 34 of 34.

[View on GitHub](https://github.com/evansims/openfga-php/blob/a1facae8b7c2b4e4a88c76ad9fb6703f5464a8f7/src/Responses/ExpandResponse.php) at `a1facae`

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
      9         use OpenFGA\Models\{Collections\Nodes, Collections\Users, Collections\UsersList, Collections\UsersetUnion, Collections\Usersets, Computed, DifferenceV1, Leaf, Node, NodeUnion, ObjectRelation, TupleToUsersetV1, UsersListUser, Userset, UsersetTree, UsersetTreeDifference, UsersetTreeInterface, UsersetTreeTupleToUserset, UsersetUser};
     10         use OpenFGA\Network\RequestManager;
     11         use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty, SchemaValidatorInterface};
     12         use Override;
     13         use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface as HttpResponseInterface};
     14         use ReflectionException;
     15
     16         /**
     17          * Response containing the expanded userset tree for a relationship query.
     18          *
     19          * This response provides a hierarchical tree structure showing how a relationship
     20          * is computed, including all the users, usersets, and computed relationships that
     21          * contribute to the final authorization decision.
     22          *
     23          * @see ExpandResponseInterface For the complete API specification
     24          * @see https://openfga.dev/docs/api#/Relationship%20Queries/Expand
     25          */
     26         final class ExpandResponse extends Response implements ExpandResponseInterface
     27         {
     28             private static ?SchemaInterface $schema = null;
     29
     30             /**
     31              * Create a new expand response instance.
     32              *
     33              * @param ?UsersetTreeInterface $tree The expanded userset tree structure
     34              */
     35             public function __construct(
     36                 private readonly ?UsersetTreeInterface $tree = null,
     37             ) {
+    38    10x      }
     39
     40             /**
     41              * @inheritDoc
     42              *
     43              * @throws InvalidArgumentException If message translation parameters are invalid
     44              * @throws NetworkException         If the API returns an error response
     45              * @throws ReflectionException      If exception location capture fails
     46              * @throws SerializationException   If JSON parsing or schema validation fails
     47              */
     48             #[Override]
     49             public static function fromResponse(
     50                 HttpResponseInterface $response,
     51                 HttpRequestInterface $request,
     52                 SchemaValidatorInterface $validator,
     53             ): ExpandResponseInterface {
     54                 // Handle successful responses
+    55    12x          if (200 === $response->getStatusCode()) {
+    56     6x              $data = self::parseResponse($response, $request);
     57
     58                     // Register all schemas needed for UsersetTree
+    59     5x              $validator->registerSchema(ObjectRelation::schema());
+    60     5x              $validator->registerSchema(TupleToUsersetV1::schema());
+    61     5x              $validator->registerSchema(DifferenceV1::schema());
+    62     5x              $validator->registerSchema(Usersets::schema());
+    63     5x              $validator->registerSchema(UsersetUser::schema());
+    64     5x              $validator->registerSchema(UsersListUser::schema());
+    65     5x              $validator->registerSchema(Users::schema());
+    66     5x              $validator->registerSchema(UsersList::schema());
+    67     5x              $validator->registerSchema(Userset::schema());
+    68     5x              $validator->registerSchema(UsersetUnion::schema());
+    69     5x              $validator->registerSchema(Node::schema());
+    70     5x              $validator->registerSchema(NodeUnion::schema());
+    71     5x              $validator->registerSchema(Nodes::schema());
+    72     5x              $validator->registerSchema(Leaf::schema());
+    73     5x              $validator->registerSchema(Computed::schema());
+    74     5x              $validator->registerSchema(UsersetTreeTupleToUserset::schema());
+    75     5x              $validator->registerSchema(UsersetTreeDifference::schema());
+    76     5x              $validator->registerSchema(UsersetTree::schema());
+    77     5x              $validator->registerSchema(self::schema());
     78
+    79     5x              return $validator->validateAndTransform($data, self::class);
     80                 }
     81
     82                 // Handle network errors
+    83     6x          RequestManager::handleResponseException(
+    84     6x              response: $response,
+    85     6x              request: $request,
+    86     6x          );
     87             }
     88
     89             /**
     90              * @inheritDoc
     91              */
     92             #[Override]
     93             public static function schema(): SchemaInterface
     94             {
+    95     8x          return self::$schema ??= new Schema(
+    96     8x              className: self::class,
+    97     8x              properties: [
+    98     8x                  new SchemaProperty(name: 'tree', type: 'object', className: UsersetTree::class, required: false),
+    99     8x              ],
+   100     8x          );
    101             }
    102
    103             /**
    104              * @inheritDoc
    105              */
    106             #[Override]
    107             public function getTree(): ?UsersetTreeInterface
    108             {
+   109     6x          return $this->tree;
    110             }
    111         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
