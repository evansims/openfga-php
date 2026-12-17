[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Models](README.md) / `AuthorizationModel.php`

# `src/Models/AuthorizationModel.php`

**100.0%** of lines covered: 22 of 22.

[View on GitHub](https://github.com/evansims/openfga-php/blob/fda6cb8374d10eaa686b6d60144d0c384d4210df/src/Models/AuthorizationModel.php) at `fda6cb8`

## Uncovered lines

None.

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Models;
      6
      7         use InvalidArgumentException;
      8         use OpenFGA\Exceptions\ClientThrowable;
      9         use OpenFGA\Models\Collections\{Conditions, ConditionsInterface, TypeDefinitions, TypeDefinitionsInterface};
     10         use OpenFGA\Models\Enums\SchemaVersion;
     11         use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty};
     12         use OpenFGA\Transformer;
     13         use Override;
     14         use ReflectionException;
     15         use stdClass;
     16
     17         /**
     18          * Defines the authorization rules and relationships for your application.
     19          *
     20          * An AuthorizationModel is the core configuration that tells OpenFGA how
     21          * permissions work in your system. It defines object types (like documents, folders),
     22          * relationships (like owner, editor, viewer), and the rules for how those
     23          * relationships grant access.
     24          *
     25          * Think of this as your application's "permission blueprint" - it describes
     26          * all the ways users can be related to objects and what those relationships mean
     27          * for access control decisions.
     28          */
     29         final class AuthorizationModel implements AuthorizationModelInterface
     30         {
     31             public const string OPENAPI_MODEL = 'AuthorizationModel';
     32
     33             private static ?SchemaInterface $schema = null;
     34
     35             /**
     36              * @param string                   $id              authorization model ID
     37              * @param SchemaVersion            $schemaVersion   schema version of the authorization model
     38              * @param TypeDefinitionsInterface $typeDefinitions type definitions for the authorization model
     39              * @param ConditionsInterface|null $conditions      conditions for the authorization model
     40              */
     41             public function __construct(
     42                 private readonly string $id,
     43                 private readonly SchemaVersion $schemaVersion,
     44                 private readonly TypeDefinitionsInterface $typeDefinitions,
     45                 private readonly ?ConditionsInterface $conditions = null,
     46             ) {
+    47   681x      }
     48
     49             /**
     50              * @inheritDoc
     51              */
     52             #[Override]
     53             public static function schema(): SchemaInterface
     54             {
+    55   979x          return self::$schema ??= new Schema(
+    56   979x              className: self::class,
+    57   979x              properties: [
+    58   979x                  new SchemaProperty(name: 'id', type: 'string', required: true),
+    59   979x                  new SchemaProperty(name: 'schema_version', type: 'string', required: true),
+    60   979x                  new SchemaProperty(name: 'type_definitions', type: 'object', className: TypeDefinitions::class, required: true),
+    61   979x                  new SchemaProperty(name: 'conditions', type: 'object', className: Conditions::class, required: false),
+    62   979x              ],
+    63   979x          );
     64             }
     65
     66             /**
     67              * @inheritDoc
     68              *
     69              * @throws ClientThrowable          If the authorization model cannot be converted to DSL format
     70              * @throws InvalidArgumentException If message translation parameters are invalid
     71              * @throws ReflectionException      If exception location capture fails
     72              */
     73             #[Override]
     74             public function dsl(): string
     75             {
+    76     1x          return Transformer::toDsl($this);
     77             }
     78
     79             /**
     80              * @inheritDoc
     81              */
     82             #[Override]
     83             public function getConditions(): ?ConditionsInterface
     84             {
+    85   370x          return $this->conditions;
     86             }
     87
     88             /**
     89              * @inheritDoc
     90              */
     91             #[Override]
     92             public function getId(): string
     93             {
+    94   113x          return $this->id;
     95             }
     96
     97             /**
     98              * @inheritDoc
     99              */
    100             #[Override]
    101             public function getSchemaVersion(): SchemaVersion
    102             {
+   103   350x          return $this->schemaVersion;
    104             }
    105
    106             /**
    107              * @inheritDoc
    108              */
    109             #[Override]
    110             public function getTypeDefinitions(): TypeDefinitionsInterface
    111             {
+   112   412x          return $this->typeDefinitions;
    113             }
    114
    115             /**
    116              * @inheritDoc
    117              */
    118             #[Override]
    119             public function jsonSerialize(): array
    120             {
    121                 /**
    122                  * @var array{
    123                  *     conditions?: array<string, array{
    124                  *         expression: string,
    125                  *         metadata?: array<string, mixed>,
    126                  *         name: string,
    127                  *         parameters?: array<string, mixed>|stdClass
    128                  *     }>,
    129                  *     id: string,
    130                  *     schema_version: string,
    131                  *     type_definitions: array<int, array{
    132                  *         metadata?: array<string, mixed>,
    133                  *         relations: array<string, mixed>|stdClass,
    134                  *         type: string
    135                  *     }>
    136                  * }
    137                  */
+   138   179x          return array_filter([
+   139   179x              'id' => $this->id,
+   140   179x              'schema_version' => $this->schemaVersion->value,
+   141   179x              'type_definitions' => $this->typeDefinitions->jsonSerialize(),
+   142   179x              'conditions' => null === $this->conditions || 0 === $this->conditions->count()
    143                         ? null
+   144   179x                  : $this->conditions->jsonSerialize(),
+   145   179x          ], static fn ($value): bool => null !== $value);
    146             }
    147         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
