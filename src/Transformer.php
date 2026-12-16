<?php

declare(strict_types=1);

namespace OpenFGA;

use InvalidArgumentException;
use OpenFGA\Dsl\ConditionSyntax;
use OpenFGA\Exceptions\{ClientThrowable, SerializationError};
use OpenFGA\Models\{AuthorizationModel, AuthorizationModelInterface, DifferenceV1Interface, ObjectRelationInterface, RelationMetadataInterface, TupleToUsersetV1Interface, UsersetInterface};
use OpenFGA\Models\Collections\{RelationMetadataCollection, RelationReferencesInterface, TypeDefinitionRelationsInterface, UsersetsInterface};
use OpenFGA\Models\Enums\SchemaVersion;
use OpenFGA\Schemas\{AuthorizationModelSchemas, SchemaValidatorInterface};
use OpenFGA\Translation\Translator;
use Override;
use ReflectionException;
use stdClass;

use function array_slice;
use function count;
use function is_array;
use function strlen;

/**
 * OpenFGA DSL Transformer implementation for authorization model conversions.
 *
 * This class provides complete implementation for converting between OpenFGA's
 * Domain Specific Language (DSL) format and structured authorization model objects.
 * It supports complex relationship definitions including unions, intersections,
 * exclusions, and computed usersets with proper precedence handling.
 *
 * The transformer parses DSL syntax including:
 * - Type definitions with relations
 * - Direct user assignments [user, organization#member]
 * - Computed usersets (owner, administrator)
 * - Tuple-to-userset relations (owner from parent)
 * - Boolean operations (and, or, but not)
 * - Parenthetical grouping for precedence
 * - Conditions on type restrictions [user with in_region]
 * - Condition blocks: condition in_region(region: string) { region == "us" }
 *
 * @see TransformerInterface For the interface specification
 * @see https://openfga.dev/docs/authorization-concepts OpenFGA authorization concepts
 */
final class Transformer implements TransformerInterface
{
    /**
     * The anchored intersection operator; (*NO_START_OPT) keeps each attempt from scanning the rest of the input.
     */
    private const string AND_PATTERN = '/(*NO_START_OPT)' . self::WHITESPACE_RUN . 'and' . self::WHITESPACE_RUN . '/iA';

    /**
     * The bytes that separate words on a line, as the grammar's WHITESPACE does: space, tab and form feed.
     */
    private const string BLANK = ConditionSyntax::BLANK;

    /**
     * The anchored exclusion operator; (*NO_START_OPT) keeps each attempt from scanning the rest of the input.
     */
    private const string BUT_NOT_PATTERN = '/(*NO_START_OPT)' . self::WHITESPACE_RUN . 'but'
        . self::WHITESPACE_RUN . 'not' . self::WHITESPACE_RUN . '/iA';

    /**
     * The UTF-8 byte order mark, which fromDsl() ignores at the start of its input.
     */
    private const string BYTE_ORDER_MARK = "\xEF\xBB\xBF";

    /**
     * A condition name after `with`, the grammar's IDENTIFIER: a condition name that is no keyword of the lexer.
     */
    private const string CONDITION_NAME = '(?!(?:' . self::RESERVED_WORDS . '|' . self::IDENTIFIER_KEYWORDS
        . ')(?![A-Za-z0-9_-]))' . ConditionSyntax::IDENTIFIER;

    /**
     * A line that defines a relation: `define`, blanks, the name, which group 1 captures, ":" with optional blanks
     * around it, and the expression, which group 2 captures.
     */
    private const string DEFINE_PATTERN = '/^define[' . self::BLANK . ']+(' . self::NAME . ')[' . self::BLANK . ']*:['
        . self::BLANK . ']*(.+)$/D';

    /**
     * The keywords of the lexer that the grammar's identifier rule admits as a type or relation name, but that its
     * conditionName rule (IDENTIFIER alone) does not admit as a condition name.
     */
    private const string IDENTIFIER_KEYWORDS = 'extend|model|module|relation|schema|type';

    /**
     * The line breaks of the grammar's NEWLINE: a carriage return and line feed, a carriage return or a line feed.
     */
    private const string LINE_BREAK_PATTERN = '/\r\n|\r|\n/';

    /**
     * The largest DSL input, in bytes, that fromDsl() parses.
     */
    private const int MAX_DSL_BYTES = 262_144;

    /**
     * The deepest parenthesis nesting allowed on one line of DSL input.
     */
    private const int MAX_NESTING_DEPTH = 100;

    /**
     * A type or relation name as the OpenFGA CLI grammar reads one (its extended_identifier), in ASCII ranges.
     *
     * The name is a letter or "_", then letters, digits, "_" or "-" (the grammar's IDENTIFIER), or then runs of
     * letters, digits and "_" joined by single ".", "/" or "-" (its EXTENDED_IDENTIFIER). It is not one of the
     * RESERVED_WORDS, which the lexer reads as keywords that the identifier rule does not admit.
     */
    private const string NAME = '(?!(?:' . self::RESERVED_WORDS . ')(?![A-Za-z0-9_.\/-]))'
        . '[A-Za-z_](?:[A-Za-z0-9_-]*+|[A-Za-z0-9_]*+(?:[.\/-][A-Za-z0-9_]++)*+)';

    /**
     * A rewrite term or a type restriction that is one name (viewer, user), which group 1 captures.
     */
    private const string NAME_PATTERN = '/^(' . self::NAME . ')$/D';

    /**
     * A rewrite term or a type restriction naming a type's relation (group#member), which groups 1 and 2 capture.
     */
    private const string OBJECT_RELATION_PATTERN = '/^(' . self::NAME . ')#(' . self::NAME . ')$/D';

    /**
     * The anchored union operator; (*NO_START_OPT) keeps each attempt from scanning the rest of the input.
     */
    private const string OR_PATTERN = '/(*NO_START_OPT)' . self::WHITESPACE_RUN . 'or' . self::WHITESPACE_RUN . '/iA';

    /**
     * The words the lexer reads as keywords, in its default mode, that the grammar's identifier rule does not admit.
     */
    private const string RESERVED_WORDS = 'and|condition|define|false|from|in|null|or|relations|true|with';

    /**
     * The condition at the end of a type restriction: a blank, `with`, blanks and a condition name.
     */
    private const string RESTRICTION_CONDITION_PATTERN = '/[' . self::BLANK . ']with[' . self::BLANK . ']+('
        . self::CONDITION_NAME . ')$/D';

    /**
     * A type restriction naming a type's wildcard (user:*), which group 1 captures.
     */
    private const string RESTRICTION_WILDCARD_PATTERN = '/^(' . self::NAME . '):\*$/D';

    /**
     * A line that sets the schema version: `schema`, blanks, and the version, which group 1 captures.
     */
    private const string SCHEMA_PATTERN = '/^schema[' . self::BLANK . ']+(.+)$/D';

    /**
     * A line with a trailing comment, which starts at a blank then "#"; group 1 captures the text before it.
     */
    private const string TRAILING_COMMENT_PATTERN = '/^(.*?)[' . self::BLANK . ']#/';

    /**
     * A rewrite term reading a relation through another (viewer from parent), which groups 1 and 2 capture.
     */
    private const string TUPLE_TO_USERSET_PATTERN = '/^(' . self::NAME . ')[' . self::BLANK . ']+from['
        . self::BLANK . ']+(' . self::NAME . ')$/D';

    /**
     * A line that declares a type: `type`, blanks, and the name, which group 1 captures.
     */
    private const string TYPE_PATTERN = '/^type[' . self::BLANK . ']+(' . self::NAME . ')$/D';

    /**
     * A run of blanks (spaces, tabs and form feeds), the same in every locale, as the operator patterns match it.
     */
    private const string WHITESPACE_RUN = '[' . self::BLANK . ']+';

    /**
     * @inheritDoc
     *
     * @throws InvalidArgumentException If DSL parsing fails or translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     */
    #[Override]
    public static function fromDsl(string $dsl, SchemaValidatorInterface $validator): AuthorizationModelInterface
    {
        self::assertWithinLimits($dsl);

        if (str_starts_with($dsl, self::BYTE_ORDER_MARK)) {
            $dsl = substr($dsl, strlen(self::BYTE_ORDER_MARK));
        }

        $lines = preg_split(self::LINE_BREAK_PATTERN, $dsl, -1, PREG_SPLIT_OFFSET_CAPTURE);
        $model = false;
        $schemaVersion = null;
        $typeDefinitions = [];

        $currentType = null;
        $relations = [];
        $relationMetadata = [];

        if (! is_array($lines)) {
            throw SerializationError::InvalidItemType->exception(context: ['message' => Translator::trans(Messages::DSL_PARSE_FAILED)]);
        }

        $section = '';

        foreach ($lines as $index => [$line, $offset]) {
            if (ConditionSyntax::startsSection($line)) {
                $section = substr($dsl, $offset);
                $lines = array_slice($lines, 0, $index);

                break;
            }
        }

        foreach ($lines as [$line]) {
            $line = trim($line, self::BLANK);

            if ('' === $line || str_starts_with($line, '#')) {
                continue;
            }

            $declaration = self::withoutTrailingComment($line);

            if (null === $currentType && ! $model && null === $schemaVersion && 'model' === $declaration) {
                $model = true;

                continue;
            }

            if (null === $currentType && null === $schemaVersion
                && 1 === preg_match(self::SCHEMA_PATTERN, $declaration, $m)) {
                $schemaVersion = SchemaVersion::tryFrom($m[1]) ?? self::refuseLine($line);

                continue;
            }

            if (1 === preg_match(self::TYPE_PATTERN, $declaration, $m)) {
                if (null !== $currentType) {
                    $typeDefinitions[] = self::buildTypeDefinition($currentType, $relations, $relationMetadata);
                    $relations = [];
                    $relationMetadata = [];
                }
                $currentType = $m[1];

                continue;
            }

            if (null !== $currentType && 'relations' === $declaration) {
                continue;
            }

            if (null === $currentType || 1 !== preg_match(self::DEFINE_PATTERN, $declaration, $m)) {
                self::refuseLine($line);
            }

            $parseResult = self::parseExpressionWithMetadata($m[2]);
            $relations[$m[1]] = $parseResult['userset'];
            $relationMetadata[$m[1]] = $parseResult['metadata'];
        }

        if (null !== $currentType) {
            $typeDefinitions[] = self::buildTypeDefinition($currentType, $relations, $relationMetadata);
        }

        $data = [
            'id' => uniqid('model_', true),
            'schema_version' => ($schemaVersion ?? SchemaVersion::V1_1)->value,
            'type_definitions' => $typeDefinitions,
            'conditions' => ConditionSyntax::read($section),
        ];

        return AuthorizationModelSchemas::register($validator)->validateAndTransform($data, AuthorizationModel::class);
    }

    /**
     * @inheritDoc
     *
     * @throws ClientThrowable          If rendering a relation expression fails
     * @throws InvalidArgumentException If model conversion fails or translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     */
    #[Override]
    public static function toDsl(AuthorizationModelInterface $model): string
    {
        $lines = [];
        $lines[] = 'model';
        $lines[] = '  schema ' . $model->getSchemaVersion()->value;
        $lines[] = ''; // Blank line after schema

        foreach ($model->getTypeDefinitions() as $typeDefinition) {
            $lines[] = 'type ' . $typeDefinition->getType();
            $relations = $typeDefinition->getRelations();

            if ($relations instanceof TypeDefinitionRelationsInterface && 0 < count($relations)) {
                $lines[] = '  relations';

                // Get metadata for this type to access directly_related_user_types
                $metadata = $typeDefinition->getMetadata();
                $relationMetadataCollection = $metadata?->getRelations();

                foreach ($relations as $name => $userset) {
                    $relMetadata = null;

                    // Check if the collection has the relation by key
                    if ($relationMetadataCollection instanceof RelationMetadataCollection && $relationMetadataCollection->has($name)) {
                        $metadata = $relationMetadataCollection->get($name);
                        $relMetadata = $metadata instanceof RelationMetadataInterface ? $metadata : null;
                    }
                    $lines[] = '    define ' . $name . ': ' . self::renderExpression($userset, $relMetadata);
                }
            }

            $lines[] = ''; // Blank line after each type definition
        }

        $conditions = ConditionSyntax::write($model->getConditions());

        if ('' !== $conditions) {
            $lines[] = $conditions;
        }

        // Remove the trailing blank line
        if ('' === end($lines)) {
            array_pop($lines);
        }

        return implode("\n", $lines);
    }

    /**
     * Reject DSL input that is too large or nests parentheses too deeply, before any parsing.
     *
     * Both limits keep a hostile or broken model from exhausting memory or the stack: the input
     * may be at most 262,144 bytes, and no line may nest parentheses more than 100 levels deep.
     *
     * @param string $dsl The DSL input to check
     *
     * @throws ClientThrowable          If the input is too large or nests parentheses too deeply
     * @throws InvalidArgumentException If translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     */
    private static function assertWithinLimits(string $dsl): void
    {
        $length = strlen($dsl);

        if (self::MAX_DSL_BYTES < $length) {
            $message = Translator::trans(Messages::DSL_INPUT_TOO_LARGE, ['limit' => self::MAX_DSL_BYTES]);

            throw SerializationError::InvalidItemType->exception(context: ['message' => $message]);
        }

        $depth = 0;

        for ($i = 0; $i < $length; ++$i) {
            $char = $dsl[$i];

            if ("\n" === $char || "\r" === $char) {
                $depth = 0;
            } elseif (')' === $char) {
                $depth = max(0, $depth - 1);
            } elseif ('(' === $char && self::MAX_NESTING_DEPTH < ++$depth) {
                $message = Translator::trans(Messages::DSL_NESTING_TOO_DEEP, ['limit' => self::MAX_NESTING_DEPTH]);

                throw SerializationError::InvalidItemType->exception(context: ['message' => $message]);
            }
        }
    }

    /**
     * @param  string                                          $type
     * @param  array<string, array<string, mixed>>             $relations
     * @param  array<string, array<string, mixed>>             $relationMetadata
     * @return (((array|mixed)[]|string|null)[]|string|null)[]
     *
     * @psalm-return array{type: string, relations: array<string, array<string, mixed>>, metadata: array{relations: array<string, array<string, mixed>>, module: '', source_info: null}|null}
     */
    private static function buildTypeDefinition(string $type, array $relations, array $relationMetadata): array
    {
        $typeDefinition = [
            'type' => $type,
            'relations' => $relations,
        ];

        // Build metadata if there are relations
        if ([] !== $relationMetadata) {
            $typeDefinition['metadata'] = [
                'relations' => $relationMetadata,
                'module' => '',
                'source_info' => null,
            ];
        } else {
            $typeDefinition['metadata'] = null;
        }

        return $typeDefinition;
    }

    /**
     * Determine if parentheses are needed around an expression in a given context.
     *
     * @param  UsersetInterface $userset The userset expression to check
     * @param  string           $context The context ('union', 'intersection', etc.)
     * @return bool             True if parentheses are needed
     */
    private static function needsParentheses(UsersetInterface $userset, string $context): bool
    {
        // For union context, wrap intersections in parentheses
        if ('union' === $context) {
            return $userset->getIntersection() instanceof UsersetsInterface;
        }

        // For intersection context, wrap unions in parentheses
        if ('intersection' === $context) {
            return $userset->getUnion() instanceof UsersetsInterface;
        }

        return false;
    }

    /**
     * Parse exclusion expressions (highest precedence).
     *
     * @param string $expr
     *
     * @throws ClientThrowable          If parsing fails
     * @throws InvalidArgumentException If expression is invalid or translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return array{userset: array<string, mixed>, directly_related_user_types: array<array<string, mixed>>}
     */
    private static function parseExclusionExpression(string $expr): array
    {
        // Check for "but not" pattern using regular expression for flexible spacing and case-insensitive matching
        $butNotParts = self::trimEach(self::splitRespectingParenthesesWithRegex($expr, self::BUT_NOT_PATTERN));

        if (1 < count($butNotParts)) {
            // Process multiple "but not" operations from left to right
            $result = self::parseSingleTermWithMetadata($butNotParts[0]);
            $counter = count($butNotParts);

            for ($i = 1; $i < $counter; ++$i) {
                // Handle the subtract part - strip parentheses if present
                $subtractExpr = trim($butNotParts[$i], self::BLANK);

                if (str_starts_with($subtractExpr, '(') && str_ends_with($subtractExpr, ')')) {
                    $subtractExpr = substr($subtractExpr, 1, -1);
                }
                $excludeResult = self::parseUnionExpression($subtractExpr);

                $result = [
                    'userset' => [
                        'difference' => [
                            'base' => $result['userset'],
                            'subtract' => $excludeResult['userset'],
                        ],
                    ],
                    'directly_related_user_types' => array_merge(
                        $result['directly_related_user_types'],
                        $excludeResult['directly_related_user_types'],
                    ),
                ];
            }

            return $result;
        }

        return self::parseSingleTermWithMetadata($expr);
    }

    /**
     * @param string $expr
     *
     * @throws ClientThrowable          If parsing fails
     * @throws InvalidArgumentException If expression is invalid or translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return array[]
     *
     * @psalm-return array{userset: array<string, mixed>, metadata: array{directly_related_user_types: array<array<string, mixed>>, module: '', source_info: null}}
     */
    private static function parseExpressionWithMetadata(string $expr): array
    {
        // Parse with operator precedence: "but not" > "and" > "or"
        $result = self::parseUnionExpression($expr);

        // Build metadata
        $metadata = [
            'directly_related_user_types' => $result['directly_related_user_types'],
            'module' => '',
            'source_info' => null,
        ];

        return [
            'userset' => $result['userset'],
            'metadata' => $metadata,
        ];
    }

    /**
     * Parse intersection expressions (medium precedence).
     *
     * @param string $expr
     *
     * @throws ClientThrowable          If parsing fails
     * @throws InvalidArgumentException If expression is invalid or translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return array{userset: array<string, mixed>, directly_related_user_types: array<array<string, mixed>>}
     */
    private static function parseIntersectionExpression(string $expr): array
    {
        $andTerms = self::trimEach(self::splitRespectingParenthesesWithRegex($expr, self::AND_PATTERN));

        if (1 === count($andTerms)) {
            return self::parseExclusionExpression($andTerms[0]);
        }

        $parsedTerms = [];
        $directlyRelatedUserTypes = [];

        foreach ($andTerms as $andTerm) {
            $termResult = self::parseExclusionExpression($andTerm);
            $parsedTerms[] = $termResult['userset'];
            $directlyRelatedUserTypes = array_merge($directlyRelatedUserTypes, $termResult['directly_related_user_types']);
        }

        return [
            'userset' => ['intersection' => ['child' => $parsedTerms]],
            'directly_related_user_types' => $directlyRelatedUserTypes,
        ];
    }

    /**
     * @param string $term
     *
     * @throws ClientThrowable          If parsing fails
     * @throws InvalidArgumentException If term is invalid or translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return array{userset: array<string, mixed>, directly_related_user_types: array<array<string, mixed>>}
     */
    private static function parseSingleTermWithMetadata(string $term): array
    {
        $term = trim($term, self::BLANK);
        $directlyRelatedUserTypes = [];

        // Handle parentheses - parse as a grouped expression
        if (str_starts_with($term, '(') && str_ends_with($term, ')')) {
            return self::parseUnionExpression(substr($term, 1, -1));
        }

        // Handle tuple-to-userset pattern: "relation from another_relation"
        if (1 === preg_match(self::TUPLE_TO_USERSET_PATTERN, $term, $m)) {
            return [
                'userset' => [
                    'tupleToUserset' => [
                        'tupleset' => [
                            'object' => '',
                            'relation' => $m[2],
                        ],
                        'computedUserset' => [
                            'object' => '',
                            'relation' => $m[1],
                        ],
                    ],
                ],
                'directly_related_user_types' => [],
            ];
        }

        // Handle direct type assignments: [user] or [user, organization#member]
        if (1 === preg_match('/^\[(.+)\]$/', $term, $m)) {
            $types = self::trimEach(explode(',', $m[1]));

            foreach ($types as $type) {
                $directlyRelatedUserTypes[] = self::parseTypeRestriction($type);
            }

            return [
                'userset' => ['this' => new stdClass],
                'directly_related_user_types' => $directlyRelatedUserTypes,
            ];
        }

        // Handle computed userset with object: "object#relation"
        if (1 === preg_match(self::OBJECT_RELATION_PATTERN, $term, $m)) {
            return [
                'userset' => [
                    'computedUserset' => [
                        'object' => $m[1],
                        'relation' => $m[2],
                    ],
                ],
                'directly_related_user_types' => [],
            ];
        }

        // Handle simple computed userset: just "relation"
        if (1 === preg_match(self::NAME_PATTERN, $term, $m)) {
            return [
                'userset' => [
                    'computedUserset' => [
                        'object' => '',
                        'relation' => $m[1],
                    ],
                ],
                'directly_related_user_types' => [],
            ];
        }

        // Fallback for unrecognized patterns
        throw SerializationError::InvalidItemType->exception(context: ['message' => Translator::trans(Messages::DSL_UNRECOGNIZED_TERM, ['term' => $term])]);
    }

    /**
     * Parse one type restriction from a relation's [...] list into a directly related user type.
     *
     * A restriction is exactly a type, a type's wildcard or a type's relation, optionally followed by `with` and the
     * name of a condition: `user`, `user:* with non_expired_grant`, `group#member with in_region`. A type or
     * relation name is a NAME and a condition name a CONDITION_NAME, both in ASCII ranges, so they read the same in
     * every locale.
     *
     * @param string $restriction The restriction, trimmed (for example 'user with in_region')
     *
     * @throws ClientThrowable          If the restriction has any other form
     * @throws InvalidArgumentException If translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return array<string, mixed>
     */
    private static function parseTypeRestriction(string $restriction): array
    {
        $base = $restriction;
        $condition = '';

        if (1 === preg_match(self::RESTRICTION_CONDITION_PATTERN, $restriction, $c)) {
            $base = rtrim(substr($restriction, 0, strlen($restriction) - strlen($c[0])), self::BLANK);
            $condition = $c[1];
        }

        if (1 === preg_match(self::OBJECT_RELATION_PATTERN, $base, $m)) {
            return ['type' => $m[1], 'relation' => $m[2], 'condition' => $condition];
        }

        if (1 === preg_match(self::RESTRICTION_WILDCARD_PATTERN, $base, $m)) {
            return ['type' => $m[1], 'wildcard' => new stdClass, 'condition' => $condition];
        }

        if (1 === preg_match(self::NAME_PATTERN, $base)) {
            return ['type' => $base, 'condition' => $condition];
        }

        $message = Translator::trans(Messages::DSL_UNRECOGNIZED_TERM, ['term' => $restriction]);

        throw SerializationError::InvalidItemType->exception(context: ['message' => $message]);
    }

    /**
     * Parse union expressions (lowest precedence).
     *
     * @param string $expr
     *
     * @throws ClientThrowable          If parsing fails
     * @throws InvalidArgumentException If expression is invalid or translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return array{userset: array<string, mixed>, directly_related_user_types: array<array<string, mixed>>}
     */
    private static function parseUnionExpression(string $expr): array
    {
        $orTerms = self::trimEach(self::splitRespectingParenthesesWithRegex($expr, self::OR_PATTERN));

        if (1 === count($orTerms)) {
            return self::parseIntersectionExpression($orTerms[0]);
        }

        $parsedTerms = [];
        $directlyRelatedUserTypes = [];

        foreach ($orTerms as $orTerm) {
            $termResult = self::parseIntersectionExpression($orTerm);
            $parsedTerms[] = $termResult['userset'];
            $directlyRelatedUserTypes = array_merge($directlyRelatedUserTypes, $termResult['directly_related_user_types']);
        }

        return [
            'userset' => ['union' => ['child' => $parsedTerms]],
            'directly_related_user_types' => $directlyRelatedUserTypes,
        ];
    }

    /**
     * Throw the error for a line before the condition section that is none of the forms a line can take.
     *
     * @param string $line The line, trimmed (for example 'typ user')
     *
     * @throws ClientThrowable          Always
     * @throws InvalidArgumentException If translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     */
    private static function refuseLine(string $line): never
    {
        $message = Translator::trans(Messages::DSL_UNRECOGNIZED_LINE, ['line' => $line]);

        throw SerializationError::InvalidItemType->exception(context: ['message' => $message]);
    }

    /**
     * Render direct relationships using metadata.
     *
     * Each directly related user type is written as `type`, `type#relation` for a userset, or `type:*` for a
     * wildcard reference (public access), followed by `with` and the name of its condition if it has one.
     *
     * @param ?RelationMetadataInterface $metadata
     *
     * @throws ClientThrowable          If rendering fails
     * @throws InvalidArgumentException If metadata validation fails or translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     */
    private static function renderDirectRelationships(?RelationMetadataInterface $metadata): string
    {
        if (! $metadata instanceof RelationMetadataInterface) {
            return 'self';
        }

        $directTypes = $metadata->getDirectlyRelatedUserTypes();

        if (! $directTypes instanceof RelationReferencesInterface || 0 === count($directTypes)) {
            return 'self';
        }

        $types = [];

        foreach ($directTypes as $directType) {
            $type = $directType->getType();
            $relation = $directType->getRelation();

            $restriction = match (true) {
                null !== $directType->getWildcard() => $type . ':*',
                null !== $relation && '' !== $relation => $type . '#' . $relation,
                default => $type,
            };
            $condition = $directType->getCondition();

            $types[] = null === $condition || '' === $condition ? $restriction : $restriction . ' with ' . $condition;
        }

        if ([] === $types) {
            return 'self';
        }

        return '[' . implode(', ', $types) . ']';
    }

    /**
     * @param UsersetInterface           $userset
     * @param ?RelationMetadataInterface $metadata
     *
     * @throws ClientThrowable          If rendering fails
     * @throws InvalidArgumentException If computed userset is invalid or translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     */
    private static function renderExpression(UsersetInterface $userset, ?RelationMetadataInterface $metadata = null): string
    {
        // Handle union (or) operations
        $union = $userset->getUnion();

        if ($union instanceof UsersetsInterface) {
            $parts = [];

            foreach ($union as $child) {
                $childRendered = self::renderExpression($child, $metadata);
                // Use helper to determine if parentheses are needed
                $parts[] = self::needsParentheses($child, 'union') ? '(' . $childRendered . ')' : $childRendered;
            }

            return implode(' or ', $parts);
        }

        // Handle intersection (and) operations
        $intersection = $userset->getIntersection();

        if ($intersection instanceof UsersetsInterface) {
            $parts = [];

            foreach ($intersection as $child) {
                $childRendered = self::renderExpression($child, $metadata);

                // If child is a union, wrap in parentheses
                if ($child->getUnion() instanceof UsersetsInterface) {
                    $parts[] = '(' . $childRendered . ')';
                } else {
                    $parts[] = $childRendered;
                }
            }

            return implode(' and ', $parts);
        }

        // Handle exclusion (but not) operations
        $difference = $userset->getDifference();

        if ($difference instanceof DifferenceV1Interface) {
            $baseUserset = $difference->getBase();
            $base = self::renderExpression($baseUserset, $metadata);

            // Wrap base in parentheses if it's a union or intersection
            if ($baseUserset->getUnion() instanceof UsersetsInterface || $baseUserset->getIntersection() instanceof UsersetsInterface) {
                $base = '(' . $base . ')';
            }

            $subtractUserset = $difference->getSubtract();
            $subtract = self::renderExpression($subtractUserset, $metadata);

            // Wrap subtract in parentheses if it's a union or intersection
            if ($subtractUserset->getUnion() instanceof UsersetsInterface || $subtractUserset->getIntersection() instanceof UsersetsInterface) {
                $subtract = '(' . $subtract . ')';
            }

            return $base . ' but not ' . $subtract;
        }

        // Handle tuple-to-userset (from) operations
        $tupleToUserset = $userset->getTupleToUserset();

        if ($tupleToUserset instanceof TupleToUsersetV1Interface) {
            $tupleset = $tupleToUserset->getTupleset();
            $computedUserset = $tupleToUserset->getComputedUserset();

            $relation = $computedUserset->getRelation();
            $fromRelation = $tupleset->getRelation();

            return $relation . ' from ' . $fromRelation;
        }

        // Handle computed usersets
        $computedUserset = $userset->getComputedUserset();

        if ($computedUserset instanceof ObjectRelationInterface) {
            $object = $computedUserset->getObject();
            $relation = $computedUserset->getRelation();

            // Existing logic for constructing the string
            if (null === $object || '' === $object) {
                // $relation is guaranteed to be a non-empty string due to ObjectRelation constructor validation.
                return $relation;
            }

            // If object is not empty, relation is already validated to be non-empty string.
            return $object . '#' . $relation;
        }

        // Handle direct relationships (this)
        if (null !== $userset->getDirect()) {
            return self::renderDirectRelationships($metadata);
        }

        return 'self';
    }

    /**
     * Split a string by a regular expression pattern, but respect parentheses.
     *
     * The string is read once. Outside parentheses, the anchored pattern is tried only at the first byte
     * of each whitespace run: an operator that does not match there cannot match later in the same run.
     *
     * @param string $str     The expression to split (for example 'viewer or editor')
     * @param string $pattern An anchored operator pattern that starts with a WHITESPACE run (for example OR_PATTERN)
     *
     * @throws ClientThrowable          If parsing fails
     * @throws InvalidArgumentException If input is invalid or parentheses are unbalanced or translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return string[]
     *
     * @psalm-return list<string>
     */
    private static function splitRespectingParenthesesWithRegex(string $str, string $pattern): array
    {
        if ('' === $str) {
            throw SerializationError::InvalidItemType->exception(context: ['message' => Translator::trans(Messages::DSL_INPUT_EMPTY)]);
        }

        if ('' === $pattern) {
            throw SerializationError::InvalidItemType->exception(context: ['message' => Translator::trans(Messages::DSL_PATTERN_EMPTY)]);
        }

        $parts = [];
        $depth = 0;
        $start = 0;
        $len = strlen($str);

        for ($i = 0; $i < $len; ++$i) {
            if ('(' === $str[$i]) {
                ++$depth;

                continue;
            }

            if (')' === $str[$i]) {
                --$depth;

                if (0 > $depth) {
                    throw SerializationError::InvalidItemType->exception(context: ['message' => Translator::trans(Messages::DSL_UNBALANCED_PARENTHESES_CLOSING, ['position' => $i])]);
                }

                continue;
            }

            if (0 !== $depth || ! self::startsWhitespaceRun($str, $i)) {
                continue;
            }

            if (1 === preg_match($pattern, $str, $matches, 0, $i) && isset($matches[0])) {
                $parts[] = substr($str, $start, $i - $start);
                $start = $i + max(1, strlen($matches[0]));
                $i = $start - 1;
            }
        }

        if (0 !== $depth) {
            throw SerializationError::InvalidItemType->exception(context: ['message' => Translator::trans(Messages::DSL_UNBALANCED_PARENTHESES_OPENING, ['count' => $depth, 'parentheses' => 1 === $depth ? 'parenthesis' : 'parentheses'])]);
        }

        $rest = substr($str, $start);

        if ('' !== $rest) {
            $parts[] = $rest;
        }

        return $parts;
    }

    /**
     * Check whether the byte at an offset is whitespace that does not follow other whitespace.
     *
     * @param  string $str    The expression being split
     * @param  int    $offset The byte offset to check, within the expression
     * @return bool   True if the byte starts a run of whitespace
     */
    private static function startsWhitespaceRun(string $str, int $offset): bool
    {
        if (! str_contains(self::BLANK, $str[$offset])) {
            return false;
        }

        return 0 === $offset || ! str_contains(self::BLANK, $str[$offset - 1]);
    }

    /**
     * Trim the blanks, spaces, tabs and form feeds, from both ends of each part, and no other byte.
     *
     * @param  array<int, string> $parts The parts of an expression or a restriction list (for example [' viewer '])
     * @return list<string>       The parts, trimmed (for example ['viewer'])
     */
    private static function trimEach(array $parts): array
    {
        return array_values(array_map(static fn (string $part): string => trim($part, self::BLANK), $parts));
    }

    /**
     * Remove a trailing comment, a blank then "#" and the rest of the line, and the blanks before it.
     *
     * A "#" with no blank before it, as in group#member, does not start a comment.
     *
     * @param  string $line The line, trimmed (for example 'type user # people')
     * @return string The line without its trailing comment (for example 'type user')
     */
    private static function withoutTrailingComment(string $line): string
    {
        if (1 !== preg_match(self::TRAILING_COMMENT_PATTERN, $line, $m)) {
            return $line;
        }

        return rtrim($m[1], self::BLANK);
    }
}
