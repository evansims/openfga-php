[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Schemas](README.md) / `AuthorizationModelSchemas.php`

# `src/Schemas/AuthorizationModelSchemas.php`

**100.0%** of lines covered: 23 of 23.

[View on GitHub](https://github.com/evansims/openfga-php/blob/15127cddcf7bde5100df88922aa482040319b7bf/src/Schemas/AuthorizationModelSchemas.php) at `15127cd`

## Uncovered lines

None.

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Schemas;
      6
      7         use InvalidArgumentException;
      8         use OpenFGA\Exceptions\ClientThrowable;
      9         use OpenFGA\Models\{
     10             AuthorizationModel,
     11             Condition,
     12             ConditionMetadata,
     13             ConditionParameter,
     14             DifferenceV1,
     15             Metadata,
     16             ObjectRelation,
     17             RelationMetadata,
     18             RelationReference,
     19             SourceInfo,
     20             TupleToUsersetV1,
     21             TypeDefinition,
     22             Userset,
     23         };
     24         use OpenFGA\Models\Collections\{
     25             AuthorizationModels,
     26             ConditionGenericTypes,
     27             ConditionParameters,
     28             Conditions,
     29             RelationMetadataCollection,
     30             RelationReferences,
     31             TypeDefinitionRelations,
     32             TypeDefinitions,
     33             Usersets,
     34         };
     35         use ReflectionException;
     36
     37         /**
     38          * The one list of schemas a validator needs to read an authorization model or a list of models.
     39          *
     40          * The client, the responses that read one model or a page of models, and the DSL transformer each
     41          * read authorization models, with type definitions, relations, metadata and conditions. Registering
     42          * this list keeps every one of them able to read every part of a model, so a validator you build
     43          * yourself reads the same models as the one the client builds. Registering it again is harmless: a
     44          * schema replaces the one registered for its class.
     45          *
     46          * @internal
     47          *
     48          * @see https://openfga.dev/docs/configuration-language OpenFGA authorization models
     49          */
     50         final class AuthorizationModelSchemas
     51         {
     52             /**
     53              * Register every schema an authorization model or a list of models needs on a validator.
     54              *
     55              * Call it before you read a model with a validator of your own, such as
     56              * `AuthorizationModelSchemas::register(new SchemaValidator)`.
     57              *
     58              * @param SchemaValidatorInterface $validator The validator to register the schemas on
     59              *
     60              * @throws ClientThrowable          If a collection schema names a class that does not exist
     61              * @throws InvalidArgumentException If message translation parameters are invalid
     62              * @throws ReflectionException      If exception location capture fails
     63              *
     64              * @return SchemaValidatorInterface The same validator, with the schemas registered
     65              */
     66             public static function register(SchemaValidatorInterface $validator): SchemaValidatorInterface
     67             {
+    68  1051x          return $validator
+    69  1051x              ->registerSchema(AuthorizationModel::schema())
+    70  1051x              ->registerSchema(AuthorizationModels::schema())
+    71  1051x              ->registerSchema(TypeDefinitions::schema())
+    72  1051x              ->registerSchema(TypeDefinition::schema())
+    73  1051x              ->registerSchema(TypeDefinitionRelations::schema())
+    74  1051x              ->registerSchema(Userset::schema())
+    75  1051x              ->registerSchema(Usersets::schema())
+    76  1051x              ->registerSchema(ObjectRelation::schema())
+    77  1051x              ->registerSchema(TupleToUsersetV1::schema())
+    78  1051x              ->registerSchema(DifferenceV1::schema())
+    79  1051x              ->registerSchema(Metadata::schema())
+    80  1051x              ->registerSchema(RelationMetadata::schema())
+    81  1051x              ->registerSchema(RelationMetadataCollection::schema())
+    82  1051x              ->registerSchema(RelationReferences::schema())
+    83  1051x              ->registerSchema(RelationReference::schema())
+    84  1051x              ->registerSchema(SourceInfo::schema())
+    85  1051x              ->registerSchema(ConditionMetadata::schema())
+    86  1051x              ->registerSchema(ConditionParameter::schema())
+    87  1051x              ->registerSchema(ConditionGenericTypes::schema())
+    88  1051x              ->registerSchema(ConditionParameters::schema())
+    89  1051x              ->registerSchema(Condition::schema())
+    90  1051x              ->registerSchema(Conditions::schema());
     91             }
     92         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
