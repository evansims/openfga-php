<?php

declare(strict_types=1);

namespace OpenFGA;

use InvalidArgumentException;
use OpenFGA\Exceptions\{ClientThrowable, SerializationError};
use OpenFGA\Models\{AuthorizationModel, AuthorizationModelInterface, DifferenceV1Interface, ObjectRelationInterface, RelationMetadataInterface, TupleToUsersetV1Interface, UsersetInterface};
use OpenFGA\Models\Collections\{ConditionsInterface, RelationReferencesInterface, UsersetsInterface};
use OpenFGA\Models\Collections\{RelationMetadataCollection, TypeDefinitionRelationsInterface};
use OpenFGA\Models\{ConditionInterface, ConditionParameterInterface};
use OpenFGA\Models\Enums\SchemaVersion;
use OpenFGA\Schemas\SchemaValidatorInterface;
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
     * The anchored exclusion operator; (*NO_START_OPT) keeps each attempt from scanning the rest of the input.
     */
    private const string BUT_NOT_PATTERN = '/(*NO_START_OPT)' . self::WHITESPACE_RUN . 'but'
        . self::WHITESPACE_RUN . 'not' . self::WHITESPACE_RUN . '/iA';

    /**
     * A condition parameter: its name, which group 1 captures, then its type, a list or map of a type or a type.
     */
    private const string CONDITION_PARAMETER_PATTERN = '/^(' . self::IDENTIFIER . ')[' . self::WHITESPACE . ']*:['
        . self::WHITESPACE . ']*((?:list|map)<(?:' . self::CONDITION_PARAMETER_TYPES . ')>|(?:'
        . self::CONDITION_PARAMETER_TYPES . '))$/D';

    /**
     * The types a condition parameter, or the elements of its list or map, can have in the DSL.
     */
    private const string CONDITION_PARAMETER_TYPES = 'bool|string|int|uint|double|duration|timestamp|ipaddress';

    /**
     * The start of the first line of a condition block, trimmed: the keyword, the condition's name and a "(".
     */
    private const string CONDITION_START_PATTERN = '/^condition[' . self::WHITESPACE . ']+(' . self::IDENTIFIER . ')['
        . self::WHITESPACE . ']*\(/';

    /**
     * A name in the DSL grammar, written with ASCII ranges so it matches the same bytes in every locale.
     */
    private const string IDENTIFIER = '[A-Za-z_][A-Za-z0-9_-]*';

    /**
     * The largest DSL input, in bytes, that fromDsl() parses.
     */
    private const int MAX_DSL_BYTES = 262_144;

    /**
     * The deepest parenthesis nesting allowed on one line of DSL input.
     */
    private const int MAX_NESTING_DEPTH = 100;

    /**
     * The anchored union operator; (*NO_START_OPT) keeps each attempt from scanning the rest of the input.
     */
    private const string OR_PATTERN = '/(*NO_START_OPT)' . self::WHITESPACE_RUN . 'or' . self::WHITESPACE_RUN . '/iA';

    /**
     * The prefix of every TypeName value, which the DSL leaves out (TYPE_NAME_STRING is written string).
     */
    private const string TYPE_NAME_PREFIX = 'TYPE_NAME_';

    /**
     * The whitespace bytes, the same in every locale, that surround an operator and start each operator match.
     */
    private const string WHITESPACE = " \t\n\v\f\r";

    /**
     * A run of whitespace bytes, as the operator patterns match it.
     */
    private const string WHITESPACE_RUN = '[' . self::WHITESPACE . ']+';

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

        $lines = preg_split('/\r?\n/', $dsl);
        $schemaVersion = SchemaVersion::V1_1;
        $typeDefinitions = [];

        $currentType = null;
        $relations = [];
        $relationMetadata = [];

        if (! is_array($lines)) {
            throw SerializationError::InvalidItemType->exception(context: ['message' => Translator::trans(Messages::DSL_PARSE_FAILED)]);
        }

        [$lines, $conditionBlocks] = self::splitConditionBlocks($lines);

        foreach ($lines as $line) {
            $line = trim($line);

            if ('' === $line) {
                continue;
            }

            if (str_starts_with($line, '#')) {
                continue;
            }

            if ('model' === $line) {
                continue;
            }

            if (str_starts_with($line, 'schema')) {
                $version = trim(substr($line, strlen('schema')));

                if ('' !== $version) {
                    $schemaVersion = SchemaVersion::from($version);
                }

                continue;
            }

            if (1 === preg_match('/^type\s+(\w+)/', $line, $m) && isset($m[1])) { /* @phpstan-ignore-line isset.offset */
                if (null !== $currentType) {
                    $typeDefinitions[] = self::buildTypeDefinition($currentType, $relations, $relationMetadata);
                    $relations = [];
                    $relationMetadata = [];
                }
                $currentType = $m[1];

                continue;
            }

            if ('relations' === $line) {
                continue;
            }

            if (1 === preg_match('/^define\s+(\w+)\s*:\s*(.+)$/', $line, $m) && isset($m[1], $m[2])) { /** @phpstan-ignore-line isset.offset */
                $relName = $m[1];
                $expr = $m[2];
                $parseResult = self::parseExpressionWithMetadata($expr);
                $relations[$relName] = $parseResult['userset'];
                $relationMetadata[$relName] = $parseResult['metadata'];
            }
        }

        if (null !== $currentType) {
            $typeDefinitions[] = self::buildTypeDefinition($currentType, $relations, $relationMetadata);
        }

        $data = [
            'id' => uniqid('model_', true),
            'schema_version' => $schemaVersion->value,
            'type_definitions' => $typeDefinitions,
            'conditions' => self::parseConditionBlocks($conditionBlocks),
        ];

        return $validator->validateAndTransform($data, AuthorizationModel::class);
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

        $lines = [...$lines, ...self::renderConditions($model->getConditions())];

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

            if ("\n" === $char) {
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
     * Parse one condition block into the condition the API takes, `{name, expression, parameters}`.
     *
     * The parameter list is the text between the block's first "(" and the next ")"; the expression is the text
     * between the first "{" after that and the last "}", trimmed and otherwise kept as written, so a "}" inside a
     * string literal stays part of it. Blank and "#" comment lines after the last "}" are skipped.
     *
     * @param non-empty-list<string> $lines The block's lines, from its `condition` line (for example
     *                                      `['condition in_region(region: string) {', '  region == "us"', '}']`)
     *
     * @throws ClientThrowable          If the block is not written as a condition, or a parameter is invalid
     * @throws InvalidArgumentException If translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return array{name: string, expression: string, parameters: array<string, array<string, mixed>>}
     */
    private static function parseConditionBlock(array $lines): array
    {
        $first = trim($lines[0]);
        $last = count($lines) - 1;

        while (0 < $last && ('' === trim($lines[$last]) || str_starts_with(trim($lines[$last]), '#'))) {
            --$last;
        }

        $text = implode("\n", array_slice($lines, 0, $last + 1));
        $open = strpos($text, '(');
        $close = false === $open ? false : strpos($text, ')', $open);
        $brace = false === $close ? false : strpos($text, '{', $close);
        $end = strrpos($text, '}');

        if (1 !== preg_match(self::CONDITION_START_PATTERN, $first, $m)
            || false === $open || false === $close || false === $brace || false === $end || $end < $brace
            || '' !== trim(substr($text, $close + 1, $brace - $close - 1), self::WHITESPACE)
            || '' !== trim(substr($text, $end + 1), self::WHITESPACE)) {
            $message = Translator::trans(Messages::DSL_INVALID_CONDITION, ['condition' => $first]);

            throw SerializationError::InvalidItemType->exception(context: ['message' => $message]);
        }

        return [
            'name' => $m[1],
            'expression' => trim(substr($text, $brace + 1, $end - $brace - 1), self::WHITESPACE),
            'parameters' => self::parseConditionParameters($m[1], substr($text, $open + 1, $close - $open - 1)),
        ];
    }

    /**
     * Parse every condition block into the map of conditions the API takes, keyed by condition name.
     *
     * @param list<non-empty-list<string>> $blocks The lines of each block, as splitConditionBlocks() returns them
     *
     * @throws ClientThrowable          If a block is invalid or a condition name is used twice
     * @throws InvalidArgumentException If translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return array<string, array{name: string, expression: string, parameters: array<string, array<string, mixed>>}>
     */
    private static function parseConditionBlocks(array $blocks): array
    {
        $conditions = [];

        foreach ($blocks as $block) {
            $condition = self::parseConditionBlock($block);

            if (isset($conditions[$condition['name']])) {
                $message = Translator::trans(Messages::DSL_DUPLICATE_CONDITION, ['condition' => $condition['name']]);

                throw SerializationError::InvalidItemType->exception(context: ['message' => $message]);
            }

            $conditions[$condition['name']] = $condition;
        }

        return $conditions;
    }

    /**
     * Parse a condition's parameter list into the map of parameter types the API takes, keyed by parameter name.
     *
     * Parameters are separated by commas, each written `name: type`, where the type is one of bool, string, int,
     * uint, double, duration, timestamp and ipaddress, or a list or map of one of them (for example list<string>).
     *
     * @param string $condition The condition's name, for error messages (for example 'in_region')
     * @param string $text      The text between the parentheses (for example 'allowed: list<string>, region: string')
     *
     * @throws ClientThrowable          If a parameter is not written as a name and a type, or a name is used twice
     * @throws InvalidArgumentException If translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return array<string, array<string, mixed>>
     */
    private static function parseConditionParameters(string $condition, string $text): array
    {
        $parameters = [];

        foreach (explode(',', $text) as $declaration) {
            $declaration = trim($declaration, self::WHITESPACE);

            if (1 !== preg_match(self::CONDITION_PARAMETER_PATTERN, $declaration, $m)) {
                $message = Translator::trans(
                    Messages::DSL_INVALID_CONDITION_PARAMETER,
                    ['condition' => $condition, 'parameter' => $declaration],
                );

                throw SerializationError::InvalidItemType->exception(context: ['message' => $message]);
            }

            [, $name, $type] = $m;

            if (isset($parameters[$name])) {
                $message = Translator::trans(
                    Messages::DSL_DUPLICATE_CONDITION_PARAMETER,
                    ['condition' => $condition, 'parameter' => $name],
                );

                throw SerializationError::InvalidItemType->exception(context: ['message' => $message]);
            }

            $generic = strpos($type, '<');

            $parameters[$name] = false === $generic
                ? ['type_name' => self::TYPE_NAME_PREFIX . strtoupper($type)]
                : [
                    'type_name' => self::TYPE_NAME_PREFIX . strtoupper(substr($type, 0, $generic)),
                    'generic_types' => [
                        ['type_name' => self::TYPE_NAME_PREFIX . strtoupper(substr($type, $generic + 1, -1))],
                    ],
                ];
        }

        return $parameters;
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
        $butNotParts = array_map('trim', self::splitRespectingParenthesesWithRegex($expr, self::BUT_NOT_PATTERN));

        if (1 < count($butNotParts)) {
            // Process multiple "but not" operations from left to right
            $result = self::parseSingleTermWithMetadata($butNotParts[0]);
            $counter = count($butNotParts);

            for ($i = 1; $i < $counter; ++$i) {
                // Handle the subtract part - strip parentheses if present
                $subtractExpr = trim($butNotParts[$i]);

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
        $andTerms = array_map('trim', self::splitRespectingParenthesesWithRegex($expr, self::AND_PATTERN));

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
        $term = trim($term);
        $directlyRelatedUserTypes = [];

        // Handle parentheses - parse as a grouped expression
        if (str_starts_with($term, '(') && str_ends_with($term, ')')) {
            return self::parseUnionExpression(substr($term, 1, -1));
        }

        // Handle tuple-to-userset pattern: "relation from another_relation"
        if (1 === preg_match('/^(\w+)\s+from\s+(\w+)$/', $term, $m)) {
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
            $types = array_map('trim', explode(',', $m[1]));

            foreach ($types as $type) {
                $directlyRelatedUserTypes[] = self::parseTypeRestriction($type);
            }

            return [
                'userset' => ['this' => new stdClass],
                'directly_related_user_types' => $directlyRelatedUserTypes,
            ];
        }

        // Handle computed userset with object: "object#relation"
        if (1 === preg_match('/^(\w+)#(\w+)$/', $term, $m)) {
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
        if (1 === preg_match('/^(\w+)$/', $term, $m)) {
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
     * A restriction is a type, a type's wildcard or a type's relation, and may end in `with` and the name of a
     * condition: `user`, `user:* with non_expired_grant`, `group#member with in_region`.
     *
     * @param string $restriction The restriction, trimmed (for example 'user with in_region')
     *
     * @throws ClientThrowable          If anything but one condition name follows `with`
     * @throws InvalidArgumentException If translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return array<string, mixed>
     */
    private static function parseTypeRestriction(string $restriction): array
    {
        $words = preg_split('/[' . self::WHITESPACE . ']+/', $restriction);
        $condition = '';

        if (is_array($words) && 'with' === ($words[1] ?? null)) {
            $condition = $words[2] ?? '';

            if (3 !== count($words) || 1 !== preg_match('/^' . self::IDENTIFIER . '$/D', $condition)) {
                $message = Translator::trans(Messages::DSL_UNRECOGNIZED_TERM, ['term' => $restriction]);

                throw SerializationError::InvalidItemType->exception(context: ['message' => $message]);
            }

            $restriction = $words[0];
        }

        if (1 === preg_match('/^(\w+)#(\w+)$/', $restriction, $m)) {
            return ['type' => $m[1], 'relation' => $m[2], 'condition' => $condition];
        }

        if (1 === preg_match('/^(\w+):\*$/', $restriction, $m)) {
            return ['type' => $m[1], 'wildcard' => new stdClass, 'condition' => $condition];
        }

        return ['type' => $restriction, 'condition' => $condition];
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
        $orTerms = array_map('trim', self::splitRespectingParenthesesWithRegex($expr, self::OR_PATTERN));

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
     * Render the type of a condition parameter as the DSL writes it, such as `string` or `list<string>`.
     *
     * The type is its TypeName value without TYPE_NAME_, in lower case; a list or a map is followed by its first
     * generic type in angle brackets. A type the DSL cannot express is written by the same rule, so
     * TypeName::ANY is written `any` and a list without a generic type `list`, which fromDsl() refuses.
     *
     * @param ConditionParameterInterface $parameter The parameter's type (for example a TypeName::LIST of STRING)
     */
    private static function renderConditionParameterType(ConditionParameterInterface $parameter): string
    {
        $prefix = strlen(self::TYPE_NAME_PREFIX);
        $typeName = $parameter->getTypeName();
        $type = strtolower(substr($typeName->value, $prefix));
        $genericType = $parameter->getGenericTypes()?->first();

        if (! $typeName->isCollection() || ! $genericType instanceof ConditionParameterInterface) {
            return $type;
        }

        return $type . '<' . strtolower(substr($genericType->getTypeName()->value, $prefix)) . '>';
    }

    /**
     * Render a model's conditions as DSL condition blocks, ordered by name, each followed by a blank line.
     *
     * Each block is `condition name(parameter: type, ...) {`, the expression after two spaces, then `}`, with
     * the parameters ordered by name.
     *
     * @param ConditionsInterface|null $conditions The model's conditions, if it has any
     *
     * @throws ClientThrowable If reading a condition's parameters fails
     *
     * @return list<string> The lines of the blocks
     */
    private static function renderConditions(?ConditionsInterface $conditions): array
    {
        if (! $conditions instanceof ConditionsInterface) {
            return [];
        }

        $sorted = array_values($conditions->toArray());
        usort(
            $sorted,
            static fn (ConditionInterface $a, ConditionInterface $b): int => strcmp($a->getName(), $b->getName()),
        );

        $lines = [];

        foreach ($sorted as $condition) {
            $parameters = [];

            foreach ($condition->getParameters() ?? [] as $name => $parameter) {
                $parameters[$name] = $name . ': ' . self::renderConditionParameterType($parameter);
            }

            ksort($parameters, SORT_STRING);

            $lines[] = 'condition ' . $condition->getName() . '(' . implode(', ', $parameters) . ') {';
            $lines[] = '  ' . $condition->getExpression();
            $lines[] = '}';
            $lines[] = '';
        }

        return $lines;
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
     * Separate the lines of the type definitions from the lines of each condition block.
     *
     * A block starts at a line that, trimmed, begins `condition`, a name and "(", and runs to the line before the
     * next such line or to the end of the input, so no line of a block reaches the type and relation parser.
     *
     * @param  list<string>                                            $lines The lines of the DSL input
     * @return array{0: list<string>, 1: list<non-empty-list<string>>} The lines before any block, and each block
     */
    private static function splitConditionBlocks(array $lines): array
    {
        $model = [];
        $blocks = [];
        $block = null;

        foreach ($lines as $line) {
            if (1 === preg_match(self::CONDITION_START_PATTERN, trim($line))) {
                if (null !== $block) {
                    $blocks[] = $block;
                }

                $block = [$line];
            } elseif (null === $block) {
                $model[] = $line;
            } else {
                $block[] = $line;
            }
        }

        if (null !== $block) {
            $blocks[] = $block;
        }

        return [$model, $blocks];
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
        if (! str_contains(self::WHITESPACE, $str[$offset])) {
            return false;
        }

        return 0 === $offset || ! str_contains(self::WHITESPACE, $str[$offset - 1]);
    }
}
