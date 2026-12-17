[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Responses](README.md) / `ListUsersResponse.php`

# `src/Responses/ListUsersResponse.php`

**100.0%** of lines covered: 26 of 26.

[View on GitHub](https://github.com/evansims/openfga-php/blob/3e3e6b4db0466c6a253835d5cd7c16b6f6e3e693/src/Responses/ListUsersResponse.php) at `3e3e6b4`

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
      9         use OpenFGA\Models\Collections\{Users, UsersInterface, Usersets};
     10         use OpenFGA\Models\{DifferenceV1, ObjectRelation, TupleToUsersetV1, TypedWildcard, User, UserObject, Userset, UsersetUser};
     11         use OpenFGA\Network\RequestManager;
     12         use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty, SchemaValidatorInterface};
     13         use Override;
     14         use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface as HttpResponseInterface};
     15         use ReflectionException;
     16
     17         /**
     18          * Response containing a list of users that have a specific relationship with an object.
     19          *
     20          * This response provides a collection of users (including user objects, usersets,
     21          * and typed wildcards) that have the specified relationship with the target object.
     22          * Use this to discover who has access to resources in your authorization system.
     23          *
     24          * @see ListUsersResponseInterface For the complete API specification
     25          * @see https://openfga.dev/docs/api#/Relationship%20Queries/ListUsers
     26          */
     27         final class ListUsersResponse extends Response implements ListUsersResponseInterface
     28         {
     29             private static ?SchemaInterface $schema = null;
     30
     31             /**
     32              * Create a new list users response instance.
     33              *
     34              * @param UsersInterface $users The collection of users that have the specified relationship with the object
     35              */
     36             public function __construct(
     37                 private readonly UsersInterface $users,
     38             ) {
+    39    10x      }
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
     54             ): ListUsersResponseInterface {
+    55     7x          if (200 === $response->getStatusCode()) {
+    56     1x              $data = self::parseResponse($response, $request);
     57
+    58     1x              $validator->registerSchema(UserObject::schema());
+    59     1x              $validator->registerSchema(UsersetUser::schema());
+    60     1x              $validator->registerSchema(TypedWildcard::schema());
+    61     1x              $validator->registerSchema(ObjectRelation::schema());
+    62     1x              $validator->registerSchema(TupleToUsersetV1::schema());
+    63     1x              $validator->registerSchema(Usersets::schema());
+    64     1x              $validator->registerSchema(Userset::schema());
+    65     1x              $validator->registerSchema(DifferenceV1::schema());
+    66     1x              $validator->registerSchema(User::schema());
+    67     1x              $validator->registerSchema(Users::schema());
+    68     1x              $validator->registerSchema(self::schema());
     69
+    70     1x              return $validator->validateAndTransform($data, self::class);
     71                 }
     72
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
+    88     3x                  new SchemaProperty(name: 'users', type: 'object', className: Users::class, required: true),
+    89     3x              ],
+    90     3x          );
     91             }
     92
     93             /**
     94              * @inheritDoc
     95              */
     96             #[Override]
     97             public function getUsers(): UsersInterface
     98             {
+    99     8x          return $this->users;
    100             }
    101         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
