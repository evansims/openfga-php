[evansims/openfga-php](../../README.md) / [src](README.md) / `Transformer.php`

# `src/Transformer.php`

**100.0%** of lines covered: 335 of 335.

[View on GitHub](https://github.com/evansims/openfga-php/blob/8352251b8c127e6a5a3ce16f39105a971ec8e7e1/src/Transformer.php) at `8352251`

## Uncovered lines

None.

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA;
      6
      7         use InvalidArgumentException;
      8         use OpenFGA\Dsl\ConditionSyntax;
      9         use OpenFGA\Exceptions\{ClientThrowable, SerializationError};
     10         use OpenFGA\Models\{AuthorizationModel, AuthorizationModelInterface, DifferenceV1Interface, ObjectRelationInterface, RelationMetadataInterface, TupleToUsersetV1Interface, UsersetInterface};
     11         use OpenFGA\Models\Collections\{RelationMetadataCollection, RelationReferencesInterface, TypeDefinitionRelationsInterface, UsersetsInterface};
     12         use OpenFGA\Models\Enums\SchemaVersion;
     13         use OpenFGA\Schemas\{AuthorizationModelSchemas, SchemaValidatorInterface};
     14         use OpenFGA\Translation\Translator;
     15         use Override;
     16         use ReflectionException;
     17         use stdClass;
     18
     19         use function array_slice;
     20         use function count;
     21         use function in_array;
     22         use function is_array;
     23         use function is_string;
     24         use function strlen;
     25
     26         /**
     27          * OpenFGA DSL Transformer implementation for authorization model conversions.
     28          *
     29          * This class provides complete implementation for converting between OpenFGA's
     30          * Domain Specific Language (DSL) format and structured authorization model objects.
     31          * It supports complex relationship definitions including unions, intersections,
     32          * exclusions, and computed usersets with proper precedence handling.
     33          *
     34          * The transformer parses DSL syntax including:
     35          * - Type definitions with relations
     36          * - Direct user assignments [user, organization#member]
     37          * - Computed usersets (owner, administrator)
     38          * - Tuple-to-userset relations (owner from parent)
     39          * - Boolean operations (and, or, but not)
     40          * - Parenthetical grouping for precedence
     41          * - Conditions on type restrictions [user with in_region]
     42          * - Condition blocks: condition in_region(region: string) { region == "us" }
     43          *
     44          * @see TransformerInterface For the interface specification
     45          * @see https://openfga.dev/docs/authorization-concepts OpenFGA authorization concepts
     46          */
     47         final class Transformer implements TransformerInterface
     48         {
     49             /**
     50              * The anchored intersection operator, in lower case only as the OpenFGA CLI's lexer reads it; (*NO_START_OPT)
     51              * keeps each attempt from scanning the rest of the input.
     52              */
     53             private const string AND_PATTERN = '/(*NO_START_OPT)' . self::WHITESPACE_RUN . 'and' . self::WHITESPACE_RUN . '/A';
     54
     55             /**
     56              * The bytes that separate words on a line, as the grammar's WHITESPACE does: space, tab and form feed.
     57              */
     58             private const string BLANK = ConditionSyntax::BLANK;
     59
     60             /**
     61              * The anchored exclusion operator, in lower case only as the OpenFGA CLI's lexer reads it; (*NO_START_OPT) keeps
     62              * each attempt from scanning the rest of the input.
     63              */
     64             private const string BUT_NOT_PATTERN = '/(*NO_START_OPT)' . self::WHITESPACE_RUN . 'but'
     65                 . self::WHITESPACE_RUN . 'not' . self::WHITESPACE_RUN . '/A';
     66
     67             /**
     68              * The UTF-8 byte order mark, which fromDsl() ignores at the start of its input.
     69              */
     70             private const string BYTE_ORDER_MARK = "\xEF\xBB\xBF";
     71
     72             /**
     73              * A condition name after `with`, the grammar's IDENTIFIER: a condition name that is no keyword of the lexer.
     74              */
     75             private const string CONDITION_NAME = '(?!(?:' . self::RESERVED_WORDS . '|' . self::IDENTIFIER_KEYWORDS
     76                 . ')(?!' . ConditionSyntax::IDENTIFIER_BYTE . '))' . ConditionSyntax::IDENTIFIER;
     77
     78             /**
     79              * A line that defines a relation: `define`, blanks, the name, which group 1 captures, ":" with optional blanks
     80              * around it, and the expression, which group 2 captures.
     81              */
     82             private const string DEFINE_PATTERN = '/^define[' . self::BLANK . ']+(' . self::NAME . ')[' . self::BLANK . ']*:['
     83                 . self::BLANK . ']*(.+)$/D';
     84
     85             /**
     86              * The keywords of the lexer that the grammar's identifier rule admits as a type or relation name, but that its
     87              * conditionName rule (IDENTIFIER alone) does not admit as a condition name.
     88              */
     89             private const string IDENTIFIER_KEYWORDS = 'extend|model|module|relation|schema|type';
     90
     91             /**
     92              * The largest DSL input, in bytes, that fromDsl() parses.
     93              */
     94             private const int MAX_DSL_BYTES = 262_144;
     95
     96             /**
     97              * The deepest parenthesis nesting allowed on one line of DSL input.
     98              */
     99             private const int MAX_NESTING_DEPTH = 100;
    100
    101             /**
    102              * A type or relation name as the OpenFGA CLI grammar reads one (its extended_identifier), in ASCII ranges.
    103              *
    104              * The name is a letter or "_", then letters, digits, "_" or "-" (the grammar's IDENTIFIER), or then runs of
    105              * letters, digits and "_" joined by single ".", "/" or "-" (its EXTENDED_IDENTIFIER). It is not one of the
    106              * RESERVED_WORDS, which the lexer reads as keywords that the identifier rule does not admit.
    107              */
    108             private const string NAME = '(?!(?:' . self::RESERVED_WORDS . ')(?![A-Za-z0-9_.\/-]))'
    109                 . self::NAME_START . '(?:' . ConditionSyntax::IDENTIFIER_BYTE . '*+|[A-Za-z0-9_]*+(?:[.\/-][A-Za-z0-9_]++)*+)';
    110
    111             /**
    112              * A rewrite term or a type restriction that is one name (viewer, user), which group 1 captures.
    113              */
    114             private const string NAME_PATTERN = '/^(' . self::NAME . ')$/D';
    115
    116             /**
    117              * The first byte of a name, a letter or "_", in ASCII ranges.
    118              */
    119             private const string NAME_START = '[A-Za-z_]';
    120
    121             /**
    122              * A rewrite term or a type restriction naming a type's relation (group#member), which groups 1 and 2 capture.
    123              */
    124             private const string OBJECT_RELATION_PATTERN = '/^(' . self::NAME . ')#(' . self::NAME . ')$/D';
    125
    126             /**
    127              * The anchored union operator, in lower case only as the OpenFGA CLI's lexer reads it; (*NO_START_OPT) keeps each
    128              * attempt from scanning the rest of the input.
    129              */
    130             private const string OR_PATTERN = '/(*NO_START_OPT)' . self::WHITESPACE_RUN . 'or' . self::WHITESPACE_RUN . '/A';
    131
    132             /**
    133              * The words the lexer reads as keywords, in its default mode, that the grammar's identifier rule does not admit.
    134              */
    135             private const string RESERVED_WORDS = 'and|condition|define|false|from|in|null|or|relations|true|with';
    136
    137             /**
    138              * The condition at the end of a type restriction: a blank, `with`, blanks and a condition name.
    139              */
    140             private const string RESTRICTION_CONDITION_PATTERN = '/[' . self::BLANK . ']with[' . self::BLANK . ']+('
    141                 . self::CONDITION_NAME . ')$/D';
    142
    143             /**
    144              * A type restriction naming a type's wildcard (user:*), which group 1 captures.
    145              */
    146             private const string RESTRICTION_WILDCARD_PATTERN = '/^(' . self::NAME . '):\*$/D';
    147
    148             /**
    149              * A line that sets the schema version: `schema`, blanks, and the version, which group 1 captures.
    150              */
    151             private const string SCHEMA_PATTERN = '/^schema[' . self::BLANK . ']+(.+)$/D';
    152
    153             /**
    154              * A line with a trailing comment, which starts at a blank then "#"; group 1 captures the text before it.
    155              */
    156             private const string TRAILING_COMMENT_PATTERN = '/^(.*?)[' . self::BLANK . ']#/';
    157
    158             /**
    159              * A rewrite term reading a relation through another (viewer from parent), which groups 1 and 2 capture.
    160              */
    161             private const string TUPLE_TO_USERSET_PATTERN = '/^(' . self::NAME . ')[' . self::BLANK . ']+from['
    162                 . self::BLANK . ']+(' . self::NAME . ')$/D';
    163
    164             /**
    165              * A line that declares a type: `type`, blanks, and the name, which group 1 captures.
    166              */
    167             private const string TYPE_PATTERN = '/^type[' . self::BLANK . ']+(' . self::NAME . ')$/D';
    168
    169             /**
    170              * A run of blanks (spaces, tabs and form feeds), the same in every locale, as the operator patterns match it.
    171              */
    172             private const string WHITESPACE_RUN = '[' . self::BLANK . ']+';
    173
    174             /**
    175              * @inheritDoc
    176              *
    177              * @throws InvalidArgumentException If DSL parsing fails or translation parameters are invalid
    178              * @throws ReflectionException      If exception location capture fails
    179              */
    180             #[Override]
    181             public static function fromDsl(string $dsl, SchemaValidatorInterface $validator): AuthorizationModelInterface
    182             {
+   183   513x          self::assertWithinLimits($dsl);
    184
+   185   509x          if (str_starts_with($dsl, self::BYTE_ORDER_MARK)) {
+   186     1x              $dsl = substr($dsl, strlen(self::BYTE_ORDER_MARK));
    187                 }
    188
+   189   509x          $lines = preg_split(ConditionSyntax::LINE_BREAK_PATTERN, $dsl, -1, PREG_SPLIT_OFFSET_CAPTURE);
+   190   509x          $model = false;
+   191   509x          $schemaVersion = null;
+   192   509x          $typeDefinitions = [];
    193
+   194   509x          $currentType = null;
+   195   509x          $relations = [];
+   196   509x          $relationMetadata = [];
+   197   509x          $declaredTypes = [];
    198
+   199   509x          if (! is_array($lines)) {
    200                     throw SerializationError::InvalidItemType->exception(context: ['message' => Translator::trans(Messages::DSL_PARSE_FAILED)]);
    201                 }
    202
+   203   509x          $section = '';
    204
+   205   509x          foreach ($lines as $index => [$line, $offset]) {
+   206   509x              if (ConditionSyntax::startsSection($line)) {
+   207    47x                  $section = substr($dsl, $offset);
+   208    47x                  $lines = array_slice($lines, 0, $index);
    209
+   210    47x                  break;
    211                     }
    212                 }
    213
+   214   509x          foreach ($lines as [$line]) {
+   215   509x              $line = trim($line, self::BLANK);
    216
+   217   509x              if ('' === $line || str_starts_with($line, '#')) {
+   218   487x                  continue;
    219                     }
    220
+   221   509x              $declaration = self::withoutTrailingComment($line);
    222
+   223   509x              if (null === $currentType && ! $model && null === $schemaVersion && 'model' === $declaration) {
+   224   484x                  $model = true;
    225
+   226   484x                  continue;
    227                     }
    228
+   229   509x              if (null === $currentType && null === $schemaVersion
+   230   509x                  && 1 === preg_match(self::SCHEMA_PATTERN, $declaration, $m)) {
+   231   484x                  $schemaVersion = SchemaVersion::tryFrom($m[1]) ?? self::refuseLine($line);
    232
+   233   483x                  continue;
    234                     }
    235
+   236   505x              if (1 === preg_match(self::TYPE_PATTERN, $declaration, $m)) {
+   237   487x                  if (isset($declaredTypes[$m[1]])) {
+   238     3x                      self::refuse(Messages::DSL_DUPLICATE_TYPE, ['type' => $m[1]]);
    239                         }
    240
+   241   487x                  $declaredTypes[$m[1]] = true;
    242
+   243   487x                  if (null !== $currentType) {
+   244   469x                      $typeDefinitions[] = self::buildTypeDefinition($currentType, $relations, $relationMetadata);
+   245   469x                      $relations = [];
+   246   469x                      $relationMetadata = [];
    247                         }
+   248   487x                  $currentType = $m[1];
    249
+   250   487x                  continue;
    251                     }
    252
+   253   489x              if (null !== $currentType && 'relations' === $declaration) {
+   254   466x                  continue;
    255                     }
    256
+   257   489x              if (null === $currentType || 1 !== preg_match(self::DEFINE_PATTERN, $declaration, $m)) {
+   258    56x                  self::refuseLine($line);
    259                     }
    260
+   261   463x              if (isset($relations[$m[1]])) {
+   262     3x                  self::refuse(Messages::DSL_DUPLICATE_RELATION, ['relation' => $m[1], 'type' => $currentType]);
    263                     }
    264
+   265   463x              $parseResult = self::parseExpressionWithMetadata($m[2]);
+   266   415x              $relations[$m[1]] = $parseResult['userset'];
+   267   415x              $relationMetadata[$m[1]] = $parseResult['metadata'];
    268                 }
    269
+   270   300x          if (null !== $currentType) {
+   271   297x              $typeDefinitions[] = self::buildTypeDefinition($currentType, $relations, $relationMetadata);
    272                 }
    273
+   274   300x          $data = [
+   275   300x              'id' => uniqid('model_', true),
+   276   300x              'schema_version' => ($schemaVersion ?? SchemaVersion::V1_1)->value,
+   277   300x              'type_definitions' => $typeDefinitions,
+   278   300x              'conditions' => ConditionSyntax::read($section),
+   279   300x          ];
    280
+   281   278x          return AuthorizationModelSchemas::register($validator)->validateAndTransform($data, AuthorizationModel::class);
    282             }
    283
    284             /**
    285              * @inheritDoc
    286              *
    287              * @throws ClientThrowable          If rendering a relation expression fails
    288              * @throws InvalidArgumentException If model conversion fails or translation parameters are invalid
    289              * @throws ReflectionException      If exception location capture fails
    290              */
    291             #[Override]
    292             public static function toDsl(AuthorizationModelInterface $model): string
    293             {
+   294   346x          $lines = [];
+   295   346x          $lines[] = 'model';
+   296   346x          $lines[] = '  schema ' . $model->getSchemaVersion()->value;
+   297   346x          $lines[] = ''; // Blank line after schema
    298
+   299   346x          foreach ($model->getTypeDefinitions() as $typeDefinition) {
+   300   344x              $lines[] = 'type ' . $typeDefinition->getType();
+   301   344x              $relations = $typeDefinition->getRelations();
    302
+   303   344x              if ($relations instanceof TypeDefinitionRelationsInterface && 0 < count($relations)) {
+   304   343x                  $lines[] = '  relations';
    305
    306                         // Get metadata for this type to access directly_related_user_types
+   307   343x                  $metadata = $typeDefinition->getMetadata();
+   308   343x                  $relationMetadataCollection = $metadata?->getRelations();
    309
+   310   343x                  foreach ($relations as $name => $userset) {
+   311   343x                      $relMetadata = null;
    312
    313                             // Check if the collection has the relation by key
+   314   343x                      if ($relationMetadataCollection instanceof RelationMetadataCollection && $relationMetadataCollection->has($name)) {
+   315   343x                          $metadata = $relationMetadataCollection->get($name);
+   316   343x                          $relMetadata = $metadata instanceof RelationMetadataInterface ? $metadata : null;
    317                             }
+   318   343x                      $lines[] = '    define ' . $name . ': ' . self::renderExpression($userset, $relMetadata);
    319                         }
    320                     }
    321
+   322   344x              $lines[] = ''; // Blank line after each type definition
    323                 }
    324
+   325   346x          $conditions = ConditionSyntax::write($model->getConditions());
    326
+   327   346x          if ('' !== $conditions) {
+   328     8x              $lines[] = $conditions;
    329                 }
    330
    331                 // Remove the trailing blank line
+   332   346x          if ('' === end($lines)) {
+   333   338x              array_pop($lines);
    334                 }
    335
+   336   346x          return implode("\n", $lines);
    337             }
    338
    339             /**
    340              * Reject DSL input that is too large or nests parentheses too deeply, before any parsing.
    341              *
    342              * Both limits keep a hostile or broken model from exhausting memory or the stack: the input
    343              * may be at most 262,144 bytes, and no line may nest parentheses more than 100 levels deep.
    344              *
    345              * @param string $dsl The DSL input to check
    346              *
    347              * @throws ClientThrowable          If the input is too large or nests parentheses too deeply
    348              * @throws InvalidArgumentException If translation parameters are invalid
    349              * @throws ReflectionException      If exception location capture fails
    350              */
    351             private static function assertWithinLimits(string $dsl): void
    352             {
+   353   513x          $length = strlen($dsl);
    354
+   355   513x          if (self::MAX_DSL_BYTES < $length) {
+   356     1x              $message = Translator::trans(Messages::DSL_INPUT_TOO_LARGE, ['limit' => self::MAX_DSL_BYTES]);
    357
+   358     1x              throw SerializationError::InvalidItemType->exception(context: ['message' => $message]);
    359                 }
    360
+   361   512x          $depth = 0;
    362
+   363   512x          for ($i = 0; $i < $length; ++$i) {
+   364   512x              $char = $dsl[$i];
    365
+   366   512x              if (str_contains(ConditionSyntax::LINE_BREAKS, $char)) {
+   367   509x                  $depth = 0;
+   368   512x              } elseif (')' === $char) {
+   369   233x                  $depth = max(0, $depth - 1);
+   370   512x              } elseif ('(' === $char && self::MAX_NESTING_DEPTH < ++$depth) {
+   371     3x                  $message = Translator::trans(Messages::DSL_NESTING_TOO_DEEP, ['limit' => self::MAX_NESTING_DEPTH]);
    372
+   373     3x                  throw SerializationError::InvalidItemType->exception(context: ['message' => $message]);
    374                     }
    375                 }
    376             }
    377
    378             /**
    379              * @param  string                                          $type
    380              * @param  array<string, array<string, mixed>>             $relations
    381              * @param  array<string, array<string, mixed>>             $relationMetadata
    382              * @return (((array|mixed)[]|string|null)[]|string|null)[]
    383              *
    384              * @psalm-return array{type: string, relations: array<string, array<string, mixed>>, metadata: array{relations: array<string, array<string, mixed>>, module: '', source_info: null}|null}
    385              */
    386             private static function buildTypeDefinition(string $type, array $relations, array $relationMetadata): array
    387             {
+   388   477x          $typeDefinition = [
+   389   477x              'type' => $type,
+   390   477x              'relations' => $relations,
+   391   477x          ];
    392
    393                 // Build metadata if there are relations
+   394   477x          if ([] !== $relationMetadata) {
+   395   288x              $typeDefinition['metadata'] = [
+   396   288x                  'relations' => $relationMetadata,
+   397   288x                  'module' => '',
+   398   288x                  'source_info' => null,
+   399   288x              ];
    400                 } else {
+   401   474x              $typeDefinition['metadata'] = null;
    402                 }
    403
+   404   477x          return $typeDefinition;
    405             }
    406
    407             /**
    408              * Determine whether an operand of a union, intersection or difference is written in parentheses.
    409              *
    410              * Every operand that is itself a union, intersection or difference is, whatever its parent's operator. Each
    411              * parenthesis level then holds one kind of operator and a `but not` at most once, as the OpenFGA CLI reads, and a
    412              * union in a union or an intersection in an intersection reads back as the same nesting.
    413              *
    414              * @param  UsersetInterface $operand The operand, such as the union in `(owner or editor) but not blocked`
    415              * @return bool             True if the operand is a union, intersection or difference
    416              */
    417             private static function needsParentheses(UsersetInterface $operand): bool
    418             {
+   419   324x          return $operand->getUnion() instanceof UsersetsInterface
+   420   324x              || $operand->getIntersection() instanceof UsersetsInterface
+   421   324x              || $operand->getDifference() instanceof DifferenceV1Interface;
    422             }
    423
    424             /**
    425              * Parse exclusion expressions (highest precedence).
    426              *
    427              * @param string $expr
    428              *
    429              * @throws ClientThrowable          If parsing fails
    430              * @throws InvalidArgumentException If expression is invalid or translation parameters are invalid
    431              * @throws ReflectionException      If exception location capture fails
    432              *
    433              * @return array{userset: array<string, mixed>, directly_related_user_types: array<array<string, mixed>>}
    434              */
    435             private static function parseExclusionExpression(string $expr): array
    436             {
+   437   458x          $butNotParts = self::trimEach(self::splitRespectingParenthesesWithRegex($expr, self::BUT_NOT_PATTERN));
    438
+   439   458x          if (1 < count($butNotParts)) {
    440                     // Process multiple "but not" operations from left to right
+   441   123x              $result = self::parseSingleTermWithMetadata($butNotParts[0]);
+   442   123x              $counter = count($butNotParts);
    443
+   444   123x              for ($i = 1; $i < $counter; ++$i) {
+   445   123x                  $excludeResult = self::parseUnionExpression($butNotParts[$i]);
    446
+   447   121x                  $result = [
+   448   121x                      'userset' => [
+   449   121x                          'difference' => [
+   450   121x                              'base' => $result['userset'],
+   451   121x                              'subtract' => $excludeResult['userset'],
+   452   121x                          ],
+   453   121x                      ],
+   454   121x                      'directly_related_user_types' => array_merge(
+   455   121x                          $result['directly_related_user_types'],
+   456   121x                          $excludeResult['directly_related_user_types'],
+   457   121x                      ),
+   458   121x                  ];
    459                     }
    460
+   461   121x              return $result;
    462                 }
    463
+   464   458x          return self::parseSingleTermWithMetadata($expr);
    465             }
    466
    467             /**
    468              * @param string $expr
    469              *
    470              * @throws ClientThrowable          If parsing fails
    471              * @throws InvalidArgumentException If expression is invalid or translation parameters are invalid
    472              * @throws ReflectionException      If exception location capture fails
    473              *
    474              * @return array[]
    475              *
    476              * @psalm-return array{userset: array<string, mixed>, metadata: array{directly_related_user_types: array<array<string, mixed>>, module: '', source_info: null}}
    477              */
    478             private static function parseExpressionWithMetadata(string $expr): array
    479             {
    480                 // Parse with operator precedence: "but not" > "and" > "or"
+   481   463x          $result = self::parseUnionExpression($expr);
    482
    483                 // Build metadata
+   484   415x          $metadata = [
+   485   415x              'directly_related_user_types' => $result['directly_related_user_types'],
+   486   415x              'module' => '',
+   487   415x              'source_info' => null,
+   488   415x          ];
    489
+   490   415x          return [
+   491   415x              'userset' => $result['userset'],
+   492   415x              'metadata' => $metadata,
+   493   415x          ];
    494             }
    495
    496             /**
    497              * Parse intersection expressions (medium precedence).
    498              *
    499              * @param string $expr
    500              *
    501              * @throws ClientThrowable          If parsing fails
    502              * @throws InvalidArgumentException If expression is invalid or translation parameters are invalid
    503              * @throws ReflectionException      If exception location capture fails
    504              *
    505              * @return array{userset: array<string, mixed>, directly_related_user_types: array<array<string, mixed>>}
    506              */
    507             private static function parseIntersectionExpression(string $expr): array
    508             {
+   509   458x          $andTerms = self::trimEach(self::splitRespectingParenthesesWithRegex($expr, self::AND_PATTERN));
    510
+   511   458x          if (1 === count($andTerms)) {
+   512   458x              return self::parseExclusionExpression($andTerms[0]);
    513                 }
    514
+   515   106x          $parsedTerms = [];
+   516   106x          $directlyRelatedUserTypes = [];
    517
+   518   106x          foreach ($andTerms as $andTerm) {
+   519   106x              $termResult = self::parseExclusionExpression($andTerm);
+   520   106x              $parsedTerms[] = $termResult['userset'];
+   521   106x              $directlyRelatedUserTypes = array_merge($directlyRelatedUserTypes, $termResult['directly_related_user_types']);
    522                 }
    523
+   524   105x          return [
+   525   105x              'userset' => ['intersection' => ['child' => $parsedTerms]],
+   526   105x              'directly_related_user_types' => $directlyRelatedUserTypes,
+   527   105x          ];
    528             }
    529
    530             /**
    531              * @param string $term
    532              *
    533              * @throws ClientThrowable          If parsing fails
    534              * @throws InvalidArgumentException If term is invalid or translation parameters are invalid
    535              * @throws ReflectionException      If exception location capture fails
    536              *
    537              * @return array{userset: array<string, mixed>, directly_related_user_types: array<array<string, mixed>>}
    538              */
    539             private static function parseSingleTermWithMetadata(string $term): array
    540             {
+   541   458x          $term = trim($term, self::BLANK);
+   542   458x          $directlyRelatedUserTypes = [];
    543
+   544   458x          $grouped = self::withoutEnclosingParentheses($term);
    545
+   546   458x          if ($grouped !== $term && '' !== trim($grouped, self::BLANK)) {
+   547   172x              return self::parseUnionExpression($grouped);
    548                 }
    549
    550                 // Handle tuple-to-userset pattern: "relation from another_relation"
+   551   458x          if (1 === preg_match(self::TUPLE_TO_USERSET_PATTERN, $term, $m)) {
+   552    69x              return [
+   553    69x                  'userset' => [
+   554    69x                      'tupleToUserset' => [
+   555    69x                          'tupleset' => [
+   556    69x                              'object' => '',
+   557    69x                              'relation' => $m[2],
+   558    69x                          ],
+   559    69x                          'computedUserset' => [
+   560    69x                              'object' => '',
+   561    69x                              'relation' => $m[1],
+   562    69x                          ],
+   563    69x                      ],
+   564    69x                  ],
+   565    69x                  'directly_related_user_types' => [],
+   566    69x              ];
    567                 }
    568
    569                 // Handle direct type assignments: [user] or [user, organization#member]
+   570   458x          if (1 === preg_match('/^\[(.+)\]$/D', $term, $m)) {
+   571   446x              $types = self::trimEach(explode(',', $m[1]));
    572
+   573   446x              if (in_array('', $types, true)) {
+   574     5x                  self::refuse(Messages::DSL_UNRECOGNIZED_TERM, ['term' => $term]);
    575                     }
    576
+   577   446x              foreach ($types as $type) {
+   578   446x                  $directlyRelatedUserTypes[] = self::parseTypeRestriction($type);
    579                     }
    580
+   581   408x              return [
+   582   408x                  'userset' => ['this' => new stdClass],
+   583   408x                  'directly_related_user_types' => $directlyRelatedUserTypes,
+   584   408x              ];
    585                 }
    586
    587                 // Handle computed userset with object: "object#relation"
+   588   229x          if (1 === preg_match(self::OBJECT_RELATION_PATTERN, $term, $m)) {
+   589     1x              return [
+   590     1x                  'userset' => [
+   591     1x                      'computedUserset' => [
+   592     1x                          'object' => $m[1],
+   593     1x                          'relation' => $m[2],
+   594     1x                      ],
+   595     1x                  ],
+   596     1x                  'directly_related_user_types' => [],
+   597     1x              ];
    598                 }
    599
    600                 // Handle simple computed userset: just "relation"
+   601   228x          if (1 === preg_match(self::NAME_PATTERN, $term, $m)) {
+   602   172x              return [
+   603   172x                  'userset' => [
+   604   172x                      'computedUserset' => [
+   605   172x                          'object' => '',
+   606   172x                          'relation' => $m[1],
+   607   172x                      ],
+   608   172x                  ],
+   609   172x                  'directly_related_user_types' => [],
+   610   172x              ];
    611                 }
    612
+   613    60x          self::refuse(Messages::DSL_UNRECOGNIZED_TERM, ['term' => $term]);
    614             }
    615
    616             /**
    617              * Parse one type restriction from a relation's [...] list into a directly related user type.
    618              *
    619              * A restriction is exactly a type, a type's wildcard or a type's relation, optionally followed by `with` and the
    620              * name of a condition: `user`, `user:* with non_expired_grant`, `group#member with in_region`. A type or
    621              * relation name is a NAME and a condition name a CONDITION_NAME, both in ASCII ranges, so they read the same in
    622              * every locale.
    623              *
    624              * @param string $restriction The restriction, trimmed (for example 'user with in_region')
    625              *
    626              * @throws ClientThrowable          If the restriction has any other form
    627              * @throws InvalidArgumentException If translation parameters are invalid
    628              * @throws ReflectionException      If exception location capture fails
    629              *
    630              * @return array<string, mixed>
    631              */
    632             private static function parseTypeRestriction(string $restriction): array
    633             {
+   634   446x          $base = $restriction;
+   635   446x          $condition = '';
    636
+   637   446x          if (1 === preg_match(self::RESTRICTION_CONDITION_PATTERN, $restriction, $c)) {
+   638    46x              $base = rtrim(substr($restriction, 0, strlen($restriction) - strlen($c[0])), self::BLANK);
+   639    46x              $condition = $c[1];
    640                 }
    641
+   642   446x          if (1 === preg_match(self::OBJECT_RELATION_PATTERN, $base, $m)) {
+   643    72x              return ['type' => $m[1], 'relation' => $m[2], 'condition' => $condition];
    644                 }
    645
+   646   446x          if (1 === preg_match(self::RESTRICTION_WILDCARD_PATTERN, $base, $m)) {
+   647    75x              return ['type' => $m[1], 'wildcard' => new stdClass, 'condition' => $condition];
    648                 }
    649
+   650   445x          if (1 === preg_match(self::NAME_PATTERN, $base)) {
+   651   408x              return ['type' => $base, 'condition' => $condition];
    652                 }
    653
+   654    76x          self::refuse(Messages::DSL_UNRECOGNIZED_TERM, ['term' => $restriction]);
    655             }
    656
    657             /**
    658              * Parse union expressions (lowest precedence).
    659              *
    660              * @param string $expr
    661              *
    662              * @throws ClientThrowable          If parsing fails
    663              * @throws InvalidArgumentException If expression is invalid or translation parameters are invalid
    664              * @throws ReflectionException      If exception location capture fails
    665              *
    666              * @return array{userset: array<string, mixed>, directly_related_user_types: array<array<string, mixed>>}
    667              */
    668             private static function parseUnionExpression(string $expr): array
    669             {
+   670   463x          $orTerms = self::trimEach(self::splitRespectingParenthesesWithRegex($expr, self::OR_PATTERN));
    671
+   672   458x          if (1 === count($orTerms)) {
+   673   457x              return self::parseIntersectionExpression($orTerms[0]);
    674                 }
    675
+   676   140x          $parsedTerms = [];
+   677   140x          $directlyRelatedUserTypes = [];
    678
+   679   140x          foreach ($orTerms as $orTerm) {
+   680   140x              $termResult = self::parseIntersectionExpression($orTerm);
+   681   139x              $parsedTerms[] = $termResult['userset'];
+   682   139x              $directlyRelatedUserTypes = array_merge($directlyRelatedUserTypes, $termResult['directly_related_user_types']);
    683                 }
    684
+   685   137x          return [
+   686   137x              'userset' => ['union' => ['child' => $parsedTerms]],
+   687   137x              'directly_related_user_types' => $directlyRelatedUserTypes,
+   688   137x          ];
    689             }
    690
    691             /**
    692              * Throw the error for DSL input the transformer cannot read, with its message filled in.
    693              *
    694              * Each parameter is quoted through ConditionSyntax::printable(), so a control byte in a line or a term the message
    695              * quotes is shown as its Unicode control picture, never hidden.
    696              *
    697              * @param Messages                  $message    The message to throw (for example Messages::DSL_UNRECOGNIZED_TERM)
    698              * @param array<string, int|string> $parameters The message's parameters (for example ['term' => 'user:**'])
    699              *
    700              * @throws ClientThrowable          Always
    701              * @throws InvalidArgumentException If translation parameters are invalid
    702              * @throws ReflectionException      If exception location capture fails
    703              */
    704             private static function refuse(Messages $message, array $parameters): never
    705             {
+   706   212x          $quoted = array_map(
+   707   212x              static fn (int | string $value): int | string => is_string($value)
+   708   212x                  ? ConditionSyntax::printable($value)
+   709   212x                  : $value,
+   710   212x              $parameters,
+   711   212x          );
    712
+   713   212x          $text = Translator::trans($message, $quoted);
    714
+   715   212x          throw SerializationError::InvalidItemType->exception(context: ['message' => $text]);
    716             }
    717
    718             /**
    719              * Throw the error for a line before the condition section that is none of the forms a line can take.
    720              *
    721              * @param string $line The line, trimmed (for example 'typ user')
    722              *
    723              * @throws ClientThrowable          Always
    724              * @throws InvalidArgumentException If translation parameters are invalid
    725              * @throws ReflectionException      If exception location capture fails
    726              */
    727             private static function refuseLine(string $line): never
    728             {
+   729    57x          self::refuse(Messages::DSL_UNRECOGNIZED_LINE, ['line' => $line]);
    730             }
    731
    732             /**
    733              * Render direct relationships using metadata.
    734              *
    735              * Each directly related user type is written as `type`, `type#relation` for a userset, or `type:*` for a
    736              * wildcard reference (public access), followed by `with` and the name of its condition if it has one.
    737              *
    738              * @param ?RelationMetadataInterface $metadata
    739              *
    740              * @throws ClientThrowable          If rendering fails
    741              * @throws InvalidArgumentException If metadata validation fails or translation parameters are invalid
    742              * @throws ReflectionException      If exception location capture fails
    743              */
    744             private static function renderDirectRelationships(?RelationMetadataInterface $metadata): string
    745             {
+   746   340x          if (! $metadata instanceof RelationMetadataInterface) {
    747                     return 'self';
    748                 }
    749
+   750   340x          $directTypes = $metadata->getDirectlyRelatedUserTypes();
    751
+   752   340x          if (! $directTypes instanceof RelationReferencesInterface || 0 === count($directTypes)) {
    753                     return 'self';
    754                 }
    755
+   756   340x          $types = [];
    757
+   758   340x          foreach ($directTypes as $directType) {
+   759   340x              $type = $directType->getType();
+   760   340x              $relation = $directType->getRelation();
    761
+   762   340x              $restriction = match (true) {
+   763   340x                  null !== $directType->getWildcard() => $type . ':*',
+   764   340x                  null !== $relation && '' !== $relation => $type . '#' . $relation,
+   765   340x                  default => $type,
+   766   340x              };
+   767   340x              $condition = $directType->getCondition();
    768
+   769   340x              $types[] = null === $condition || '' === $condition ? $restriction : $restriction . ' with ' . $condition;
    770                 }
    771
+   772   340x          if ([] === $types) {
    773                     return 'self';
    774                 }
    775
+   776   340x          return '[' . implode(', ', $types) . ']';
    777             }
    778
    779             /**
    780              * @param UsersetInterface           $userset
    781              * @param ?RelationMetadataInterface $metadata
    782              *
    783              * @throws ClientThrowable          If rendering fails
    784              * @throws InvalidArgumentException If computed userset is invalid or translation parameters are invalid
    785              * @throws ReflectionException      If exception location capture fails
    786              */
    787             private static function renderExpression(UsersetInterface $userset, ?RelationMetadataInterface $metadata = null): string
    788             {
+   789   343x          $union = $userset->getUnion();
    790
+   791   343x          if ($union instanceof UsersetsInterface) {
+   792   207x              return self::renderOperands($union, ' or ', $metadata);
    793                 }
    794
+   795   343x          $intersection = $userset->getIntersection();
    796
+   797   343x          if ($intersection instanceof UsersetsInterface) {
+   798   189x              return self::renderOperands($intersection, ' and ', $metadata);
    799                 }
    800
+   801   343x          $difference = $userset->getDifference();
    802
+   803   343x          if ($difference instanceof DifferenceV1Interface) {
+   804   197x              return self::renderOperand($difference->getBase(), $metadata) . ' but not '
+   805   197x                  . self::renderOperand($difference->getSubtract(), $metadata);
    806                 }
    807
    808                 // Handle tuple-to-userset (from) operations
+   809   343x          $tupleToUserset = $userset->getTupleToUserset();
    810
+   811   343x          if ($tupleToUserset instanceof TupleToUsersetV1Interface) {
+   812   113x              $tupleset = $tupleToUserset->getTupleset();
+   813   113x              $computedUserset = $tupleToUserset->getComputedUserset();
    814
+   815   113x              $relation = $computedUserset->getRelation();
+   816   113x              $fromRelation = $tupleset->getRelation();
    817
+   818   113x              return $relation . ' from ' . $fromRelation;
    819                 }
    820
    821                 // Handle computed usersets
+   822   343x          $computedUserset = $userset->getComputedUserset();
    823
+   824   343x          if ($computedUserset instanceof ObjectRelationInterface) {
+   825   231x              $object = $computedUserset->getObject();
+   826   231x              $relation = $computedUserset->getRelation();
    827
    828                     // Existing logic for constructing the string
+   829   231x              if (null === $object || '' === $object) {
    830                         // $relation is guaranteed to be a non-empty string due to ObjectRelation constructor validation.
+   831   231x                  return $relation;
    832                     }
    833
    834                     // If object is not empty, relation is already validated to be non-empty string.
    835                     return $object . '#' . $relation;
    836                 }
    837
    838                 // Handle direct relationships (this)
+   839   340x          if (null !== $userset->getDirect()) {
+   840   340x              return self::renderDirectRelationships($metadata);
    841                 }
    842
    843                 return 'self';
    844             }
    845
    846             /**
    847              * Render one operand of a union, intersection or difference, in parentheses when it is itself one of them.
    848              *
    849              * @param UsersetInterface           $operand  The operand, such as the difference in `a but not (b but not c)`
    850              * @param ?RelationMetadataInterface $metadata The relation's metadata, which holds its directly related types
    851              *
    852              * @throws ClientThrowable          If rendering fails
    853              * @throws InvalidArgumentException If computed userset is invalid or translation parameters are invalid
    854              * @throws ReflectionException      If exception location capture fails
    855              */
    856             private static function renderOperand(UsersetInterface $operand, ?RelationMetadataInterface $metadata): string
    857             {
+   858   324x          $rendered = self::renderExpression($operand, $metadata);
    859
+   860   324x          return self::needsParentheses($operand) ? '(' . $rendered . ')' : $rendered;
    861             }
    862
    863             /**
    864              * Render the operands of a union or an intersection, joined by its operator.
    865              *
    866              * @param UsersetsInterface          $operands The operands, such as the children of `viewer or editor`
    867              * @param string                     $operator The operator with its spaces, ' or ' or ' and '
    868              * @param ?RelationMetadataInterface $metadata The relation's metadata, which holds its directly related types
    869              *
    870              * @throws ClientThrowable          If rendering fails
    871              * @throws InvalidArgumentException If computed userset is invalid or translation parameters are invalid
    872              * @throws ReflectionException      If exception location capture fails
    873              */
    874             private static function renderOperands(
    875                 UsersetsInterface $operands,
    876                 string $operator,
    877                 ?RelationMetadataInterface $metadata,
    878             ): string {
+   879   295x          $parts = [];
    880
+   881   295x          foreach ($operands as $operand) {
+   882   295x              $parts[] = self::renderOperand($operand, $metadata);
    883                 }
    884
+   885   295x          return implode($operator, $parts);
    886             }
    887
    888             /**
    889              * Split a string by a regular expression pattern, but respect parentheses.
    890              *
    891              * The string is read once. Outside parentheses, the anchored pattern is tried only at the first byte
    892              * of each whitespace run: an operator that does not match there cannot match later in the same run.
    893              *
    894              * @param string $str     The expression to split (for example 'viewer or editor')
    895              * @param string $pattern An anchored operator pattern that starts with a WHITESPACE run (for example OR_PATTERN)
    896              *
    897              * @throws ClientThrowable          If parsing fails
    898              * @throws InvalidArgumentException If input is invalid or parentheses are unbalanced or translation parameters are invalid
    899              * @throws ReflectionException      If exception location capture fails
    900              *
    901              * @return string[]
    902              *
    903              * @psalm-return list<string>
    904              */
    905             private static function splitRespectingParenthesesWithRegex(string $str, string $pattern): array
    906             {
+   907   464x          if ('' === $str) {
    908                     throw SerializationError::InvalidItemType->exception(context: ['message' => Translator::trans(Messages::DSL_INPUT_EMPTY)]);
    909                 }
    910
+   911   464x          if ('' === $pattern) {
    912                     throw SerializationError::InvalidItemType->exception(context: ['message' => Translator::trans(Messages::DSL_PATTERN_EMPTY)]);
    913                 }
    914
+   915   464x          $parts = [];
+   916   464x          $depth = 0;
+   917   464x          $start = 0;
+   918   464x          $len = strlen($str);
    919
+   920   464x          for ($i = 0; $i < $len; ++$i) {
+   921   464x              if ('(' === $str[$i]) {
+   922   189x                  ++$depth;
    923
+   924   189x                  continue;
    925                     }
    926
+   927   464x              if (')' === $str[$i]) {
+   928   186x                  --$depth;
    929
+   930   186x                  if (0 > $depth) {
+   931     3x                      self::refuse(Messages::DSL_UNBALANCED_PARENTHESES_CLOSING, ['position' => $i, 'term' => $str]);
    932                         }
    933
+   934   184x                  continue;
    935                     }
    936
+   937   464x              if (0 !== $depth || ! self::startsWhitespaceRun($str, $i)) {
+   938   464x                  continue;
    939                     }
    940
+   941   343x              if (1 === preg_match($pattern, $str, $matches, 0, $i) && isset($matches[0])) {
+   942   217x                  $parts[] = substr($str, $start, $i - $start);
+   943   217x                  $start = $i + max(1, strlen($matches[0]));
+   944   217x                  $i = $start - 1;
    945                     }
    946                 }
    947
+   948   462x          if (0 !== $depth) {
+   949     6x              self::refuse(Messages::DSL_UNBALANCED_PARENTHESES_OPENING, [
+   950     6x                  'count' => $depth,
+   951     6x                  'parentheses' => 1 === $depth ? 'parenthesis' : 'parentheses',
+   952     6x                  'term' => $str,
+   953     6x              ]);
    954                 }
    955
+   956   459x          $rest = substr($str, $start);
    957
+   958   459x          if ('' !== $rest) {
+   959   459x              $parts[] = $rest;
    960                 }
    961
+   962   459x          return $parts;
    963             }
    964
    965             /**
    966              * Check whether the byte at an offset is whitespace that does not follow other whitespace.
    967              *
    968              * @param  string $str    The expression being split
    969              * @param  int    $offset The byte offset to check, within the expression
    970              * @return bool   True if the byte starts a run of whitespace
    971              */
    972             private static function startsWhitespaceRun(string $str, int $offset): bool
    973             {
+   974   461x          if (! str_contains(self::BLANK, $str[$offset])) {
+   975   461x              return false;
    976                 }
    977
+   978   343x          return 0 === $offset || ! str_contains(self::BLANK, $str[$offset - 1]);
    979             }
    980
    981             /**
    982              * Trim the blanks, spaces, tabs and form feeds, from both ends of each part, and no other byte.
    983              *
    984              * @param  array<int, string> $parts The parts of an expression or a restriction list (for example [' viewer '])
    985              * @return list<string>       The parts, trimmed (for example ['viewer'])
    986              */
    987             private static function trimEach(array $parts): array
    988             {
+   989   458x          return array_values(array_map(static fn (string $part): string => trim($part, self::BLANK), $parts));
    990             }
    991
    992             /**
    993              * Remove one pair of parentheses that encloses a whole term, and nothing else.
    994              *
    995              * The "(" at the start is removed only when the ")" at the end is the one that closes it, counting depth, so
    996              * `(a or b)` gives `a or b` while `(a) (b)` is returned unchanged.
    997              *
    998              * @param  string $term The term, trimmed (for example '(viewer or editor)')
    999              * @return string The term inside its enclosing parentheses, or the term itself if none enclose it whole
   1000              */
   1001             private static function withoutEnclosingParentheses(string $term): string
   1002             {
+  1003   458x          $last = strlen($term) - 1;
   1004
+  1005   458x          if (1 > $last || '(' !== $term[0] || ')' !== $term[$last]) {
+  1006   457x              return $term;
   1007                 }
   1008
+  1009   180x          $depth = 0;
   1010
+  1011   180x          for ($i = 0; $i < $last; ++$i) {
+  1012   180x              if ('(' === $term[$i]) {
+  1013   180x                  ++$depth;
+  1014   175x              } elseif (')' === $term[$i] && 0 === --$depth) {
+  1015     2x                  return $term;
   1016                     }
   1017                 }
   1018
+  1019   178x          return substr($term, 1, -1);
   1020             }
   1021
   1022             /**
   1023              * Remove a trailing comment, a blank then "#" and the rest of the line, and the blanks before it.
   1024              *
   1025              * A "#" with no blank before it, as in group#member, does not start a comment.
   1026              *
   1027              * @param  string $line The line, trimmed (for example 'type user # people')
   1028              * @return string The line without its trailing comment (for example 'type user')
   1029              */
   1030             private static function withoutTrailingComment(string $line): string
   1031             {
+  1032   509x          if (1 !== preg_match(self::TRAILING_COMMENT_PATTERN, $line, $m)) {
+  1033   509x              return $line;
   1034                 }
   1035
+  1036     5x          return rtrim($m[1], self::BLANK);
   1037             }
   1038         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
