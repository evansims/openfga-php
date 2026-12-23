<?php

declare(strict_types=1);

namespace OpenFGA\Tools;

use BackedEnum;
use Exception;
use FilesystemIterator;
use LogicException;
use OpenFGA\Exceptions\ClientThrowable;
use OpenFGA\{Language, Messages};
use OpenFGA\Translation\YamlParser;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use ReflectionEnum;
use ReflectionEnumBackedCase;
use ReflectionException;
use ReflectionMethod;
use ReflectionParameter;
use ReflectionType;
use RuntimeException;
use Symfony\Component\Finder\Exception\DirectoryNotFoundException;
use Symfony\Component\Finder\Finder;
use Twig\{Environment, TwigFilter};
use Twig\Error\{LoaderError, RuntimeError, SyntaxError};
use Twig\Loader\FilesystemLoader;
use UnitEnum;

use function array_column;
use function array_key_exists;
use function array_slice;
use function dirname;
use function in_array;
use function is_array;
use function is_bool;
use function is_float;
use function is_int;
use function is_object;
use function is_string;
use function sprintf;
use function strlen;

/**
 * @psalm-type ParameterDoc = array{name: string, type: string, typeDisplay: string, nativeType: string, documented: bool, description: string}
 * @psalm-type ReturnDoc = array{type: string, typeDisplay: string, nativeType: string, documented: bool, description: string}
 * @psalm-type ThrowsDoc = array{typeDisplay: string, description: string}
 * @psalm-type ExampleDoc = array{title: string, code: string}
 * @psalm-type MethodDoc = array{
 *     name: string,
 *     signature: string,
 *     description: string,
 *     sourceLink: string,
 *     examples: list<ExampleDoc>,
 *     category: string,
 *     parameters: list<ParameterDoc>,
 *     return: ReturnDoc,
 *     throws: list<ThrowsDoc>,
 *     inheritsDoc: bool,
 *     fromInterface?: string,
 *     isFromInterface?: true
 * }
 * @psalm-type ClassInfo = array{name: string, fullName: class-string, type: string, description: string, file: string}
 * @psalm-type DirectoryDoc = array{classes: list<ClassInfo>, subdirectories: list<string>}
 * @psalm-type ComponentInfo = array{
 *     name: string,
 *     fullName: class-string,
 *     namespace: string,
 *     description: string,
 *     link: string
 * }
 * @psalm-type ComponentIndex = array{
 *     interfaces: list<ComponentInfo>,
 *     classes: list<ComponentInfo>,
 *     enums: list<ComponentInfo>
 * }
 */
final class DocumentationGenerator
{
    private const string CODE_SPAN_OR_SPECIAL = '/(?<!`)(`+)(?!`).+?(?<!`)\1(?!`)|[&<>|]/';

    /**
     * Matches the namespace section of a class page, or the component count of a namespace page.
     */
    private const string GENERATED_PAGE = '/^(?:## Namespace\n+`OpenFGA[\w\\\\]*`|\*\*Total Components:\*\* \d+)$/m';

    /**
     * Matches a documented type that a signature shows: names, unions and one level of generics.
     */
    private const string SIGNATURE_TYPE = '/^[\w\\\\\[\]]+(?:<[^>]+>)?(?:\s*\|\s*[\w\\\\\[\]]+(?:<[^>]+>)?)*$/';

    /**
     * Matches the type at the start of a tag, whatever spaces its brackets, unions and callable return types hold.
     */
    private const string TAG_TYPE = '(?&atom)(?:(?:\s*\|\s*|(?<=:)\s+)(?&atom))*+';

    /**
     * Defines what TAG_TYPE refers to: a name with its bracketed parts, and a balanced pair of brackets.
     */
    private const string TAG_TYPE_PARTS = '(?(DEFINE)(?<atom>(?:[^\s|<>(){}\[\]]|(?&group))++)'
        . '(?<group>[<({\[](?:[^<>(){}\[\]]++|(?&group))*+[>)}\]]))';

    private const TRANSLATION_FILE_REGEX = '/messages\.([a-z]{2,}(?:_[A-Z]{2,})?)\.yaml$/';

    private readonly string $outputDir;

    private readonly string $projectRoot;

    private readonly string $srcDir;

    private readonly Environment $twig;

    /**
     * @var array<class-string, string>
     */
    private array $classMap = [];

    /**
     * The classes each source file imports, by the name the file gives them, keyed by the file's path.
     *
     * @var array<string, array<string, string>>
     */
    private array $imports = [];

    /**
     * The class each class-level template of the page being written stands for, by the template's name.
     *
     * @var array<string, string>
     */
    private array $templates = [];

    /**
     * The pages this run wrote, by inode, which stays the same when only the case of a page's name changes.
     *
     * @var array<int, true>
     */
    private array $writtenFiles = [];

    public function __construct(string $srcDir, string $outputDir)
    {
        $this->srcDir = rtrim($srcDir, '/');
        $this->outputDir = rtrim($outputDir, '/');
        $this->projectRoot = $this->findProjectRootFromSrc($srcDir);

        $loader = new FilesystemLoader(__DIR__);
        $this->twig = new Environment($loader);
        $this->twig->addFilter(new TwigFilter('markdown', $this->escapeMarkdown(...), ['is_safe' => ['html']]));
        $this->twig->addFilter(new TwigFilter('cell', $this->escapeTableCell(...), ['is_safe' => ['html']]));
    }

    /**
     * @throws DirectoryNotFoundException
     * @throws LoaderError
     * @throws LogicException
     * @throws RuntimeError
     * @throws RuntimeException
     * @throws SyntaxError
     */
    public function generate(): void
    {
        $this->writtenFiles = [];
        $this->buildClassMap();

        if ([] === $this->classMap) {
            throw new RuntimeException("Found no class in {$this->srcDir}.");
        }

        if (! is_dir($this->outputDir)) {
            mkdir($this->outputDir, 0o755, true);
        }

        $this->generateDocumentation();
        $this->generateTableOfContents();
        $this->generateMainApiIndex();
        $this->removeStalePages();
    }

    /**
     * @param ComponentInfo $a
     * @param ComponentInfo $b
     */
    private static function compareComponentNames(array $a, array $b): int
    {
        return strcmp($a['name'], $b['name']);
    }

    /**
     * Link to the API index from the README.md of a directory, however deep it is.
     *
     * @param string $directory
     */
    private function apiIndexLink(string $directory): string
    {
        return str_repeat('../', substr_count($directory, '/') + 1) . 'README.md';
    }

    /**
     * Apply specific markdown cleanup patterns.
     *
     * @param  string $content Markdown content
     * @return string Cleaned content
     */
    private function applyMarkdownCleanupPatterns(string $content): string
    {
        $rules = [
            // First, normalize all multiple blank lines to exactly one blank line
            ['/\n{3,}/', "\n\n"],

            // Ensure proper spacing around headers (single blank line before and after)
            // Add blank line before headers if missing (but not at start of document)
            ['/(?<!\n\n)(?<!^)\n(#{1,6}\s)/', "\n\n$1"],

            // Add blank line after headers if missing
            ['/(#{1,6}\s[^\n]+)\n(?!\n)/', "$1\n\n"],

            // Ensure proper spacing around code blocks, every one of which opens with ```php
            ['/(?<!\n)\n(```php)/', "\n\n$1"],
            ['/(```[^\n]*(?:\n(?!```)[^\n]*)*\n```)\n(?!\n)/', "$1\n\n"],

            // Remove blank lines that are just whitespace
            ['/\n[ \t]+\n/', "\n\n"],

            // Remove excessive leading whitespace from list items (fix table of contents formatting)
            ['/\n[ \t]{10,}(- \[)/', "\n$1"],

            // Fix spacing issues with consecutive headers (h2 followed by h3, h4, etc.)
            ['/(#{2}\s[^\n]+)\n\n\n(#{3,6}\s)/', "$1\n\n$2"],

            // Specific cleanup for method sections - ensure consistent spacing
            ['/(\n#{4}\s[^\n]+)\n\n\n(```php)/', "$1\n\n$2"],

            // Final pass: ensure we never have more than one blank line anywhere
            // BUT preserve table structure by NOT adding blank lines between table rows
            ['/\n{3,}/', "\n\n"],
        ];

        foreach ($rules as [$pattern, $replacement]) {
            $content = preg_replace($pattern, $replacement, $content) ?? $content;
        }

        return $content;
    }

    /**
     * @throws DirectoryNotFoundException
     * @throws LogicException
     * @throws RuntimeException
     */
    private function buildClassMap(): void
    {
        $finder = new Finder;
        $finder->files()->in($this->srcDir)->name('*.php');

        foreach ($finder as $file) {
            $filePath = $file->getRealPath();
            $className = $this->getClassNameFromFile($filePath);

            if (null === $className) {
                continue;
            }

            if (! class_exists($className) && ! interface_exists($className)) {
                throw new RuntimeException("Could not load {$className} from {$filePath}.");
            }

            if (! $this->isInternal((new ReflectionClass($className))->getDocComment())) {
                $this->classMap[$className] = $filePath;
            }
        }
    }

    /**
     * Build directory structure from class map.
     *
     * @return array<string, DirectoryDoc>
     */
    private function buildDirectoryStructure(): array
    {
        $classesByDirectory = [];
        $subdirectories = [];

        foreach (array_keys($this->classMap) as $className) {
            try {
                $reflection = new ReflectionClass($className);

                // Skip abstract classes that are not interfaces or enums
                if (! $this->isDocumented($className)) {
                    continue;
                }

                // Get the namespace path relative to OpenFGA
                $namespace = $reflection->getNamespaceName();

                if ('OpenFGA' === $namespace) {
                    $directory = '';
                } else {
                    $directory = str_replace('OpenFGA\\', '', $namespace);
                    $directory = str_replace('\\', '/', $directory);
                }

                // Track parent directories to identify subdirectories
                $this->trackSubdirectories($directory, $subdirectories);

                $classesByDirectory[$directory][] = [
                    'name' => $reflection->getShortName(),
                    'fullName' => $className,
                    'type' => $this->getClassType($reflection),
                    'description' => $this->extractDescriptionFromDocComment($this->docText($reflection->getDocComment())),
                    'file' => $reflection->getShortName() . '.md',
                ];
            } catch (Exception $e) {
                fwrite(STDOUT, "Error processing class {$className} for TOC: " . $e->getMessage() . "\n");
            }
        }

        $structure = [];

        foreach ($classesByDirectory as $directory => $classes) {
            usort($classes, static function (array $a, array $b): int {
                // Sort by type first (interfaces, then classes, then enums), then by name
                $typeOrder = ['interface' => 1, 'class' => 2, 'enum' => 3];
                $aTypeOrder = $typeOrder[$a['type']] ?? 4;
                $bTypeOrder = $typeOrder[$b['type']] ?? 4;

                if ($aTypeOrder !== $bTypeOrder) {
                    return $aTypeOrder <=> $bTypeOrder;
                }

                return strcmp($a['name'], $b['name']);
            });

            $structure[$directory] = [
                'classes' => $classes,
                'subdirectories' => $subdirectories[$directory] ?? [],
            ];
        }

        return $structure;
    }

    /**
     * Calculate the visual display width of text accounting for East Asian characters.
     *
     * This method calculates the actual visual width as it would appear in a monospace
     * font, where East Asian fullwidth characters (CJK) take 2 columns and other
     * characters take 1 column. This is needed for proper table alignment in contexts
     * where visual alignment matters.
     *
     * @param  string $text Text to measure
     * @return int    Visual display width in columns
     */
    private function calculateDisplayWidth(string $text): int
    {
        // Convert to UTF-8 if not already
        if (! mb_check_encoding($text, 'UTF-8')) {
            $text = mb_scrub($text, 'UTF-8');
        }

        $width = 0;
        $length = mb_strlen($text, 'UTF-8');

        for ($i = 0; $i < $length; $i++) {
            $char = mb_substr($text, $i, 1, 'UTF-8');
            $codepoint = mb_ord($char, 'UTF-8');

            // Check if character is fullwidth (East Asian)
            if (false !== $codepoint && $this->isFullwidthCharacter($codepoint)) {
                $width += 2;
            } else {
                ++$width;
            }
        }

        return $width;
    }

    /**
     * Calculate method statistics for overview.
     *
     * @param  list<MethodDoc>                                                                            $methods
     * @return array{total: int, categories: array<string, int>, withExamples: int, withDescription: int}
     */
    private function calculateMethodStatistics(array $methods): array
    {
        $categories = [];
        $withExamples = 0;
        $withDescription = 0;

        foreach ($methods as $method) {
            $category = $method['category'];
            $categories[$category] = ($categories[$category] ?? 0) + 1;

            if ([] !== $method['examples']) {
                $withExamples++;
            }

            if ('' !== $method['description']) {
                $withDescription++;
            }
        }

        return [
            'total' => \count($methods),
            'categories' => $categories,
            'withExamples' => $withExamples,
            'withDescription' => $withDescription,
        ];
    }

    /**
     * Categorize method by common patterns.
     *
     * @param ReflectionMethod $method
     */
    private function categorizeMethod(ReflectionMethod $method): string
    {
        $methodName = strtolower($method->getName());

        $categories = [
            'Authorization' => ['check', 'expand', 'allow', 'verify', 'validate'],
            'CRUD Operations' => ['create', 'read', 'write', 'delete', 'update', 'remove'],
            'List Operations' => ['list', 'get', 'find', 'search', 'fetch'],
            'Store Management' => ['store', 'createstore', 'deletestore', 'getstore'],
            'Model Management' => ['model', 'authorization', 'schema'],
            'Tuple Operations' => ['tuple', 'relation', 'relationship'],
            'Utility' => ['assert', 'get', 'set', 'has', 'is'],
        ];

        foreach ($categories as $category => $patterns) {
            foreach ($patterns as $pattern) {
                if (str_contains($methodName, $pattern)) {
                    return $category;
                }
            }
        }

        return 'Other';
    }

    /**
     * Clean up markdown formatting for better readability and consistency.
     *
     * This method applies markdown best practices:
     * - Removes excessive blank lines (max 2 consecutive)
     * - Removes trailing whitespace from lines
     * - Removes lines with only whitespace
     * - Ensures proper spacing around headers and sections
     * - Normalizes line endings
     *
     * @param  string $content Raw markdown content
     * @return string Cleaned markdown content
     */
    private function cleanupMarkdown(string $content): string
    {
        // Normalize line endings
        $content = str_replace("\r\n", "\n", $content);
        $content = str_replace("\r", "\n", $content);

        // Split into lines for processing
        $lines = explode("\n", $content);
        $cleanedLines = [];
        $consecutiveBlankLines = 0;

        foreach ($lines as $line) {
            // Remove trailing whitespace
            $line = rtrim($line);

            // Check if line is blank (empty or only whitespace)
            if ('' === trim($line)) {
                $consecutiveBlankLines++;

                // Only allow maximum of 2 consecutive blank lines
                if (2 >= $consecutiveBlankLines) {
                    $cleanedLines[] = '';
                }
            } else {
                $consecutiveBlankLines = 0;
                $cleanedLines[] = $line;
            }
        }

        // Remove trailing blank lines at the end
        while ([] !== $cleanedLines && '' === end($cleanedLines)) {
            array_pop($cleanedLines);
        }

        // Ensure file ends with single newline
        $cleanedLines[] = '';

        // Join lines back together
        $content = implode("\n", $cleanedLines);

        // Apply additional cleanup patterns
        $content = $this->applyMarkdownCleanupPatterns($content);

        // Format tables for better readability
        return $this->formatTables($content);
    }

    /**
     * Write a type as Markdown, with a link to the page of each class that has one.
     *
     * @param string                $type
     * @param string                $currentNamespace
     * @param string                $currentFilePath
     * @param array<string, string> $imports          The classes the file that writes the type imports, by the name it
     *                                                gives them
     */
    private function convertToMarkdownLink(string $type, string $currentNamespace = 'OpenFGA', string $currentFilePath = '', array $imports = []): string
    {
        // Handle union types
        $types = $this->splitType($type, '|');

        if (1 < \count($types)) {
            $convertedTypes = array_map(fn ($t): string => $this->convertToMarkdownLink($t, $currentNamespace, $currentFilePath, $imports), $types);

            return implode(' | ', $convertedTypes); // Added spaces around |
        }

        // Handle array types (for example string[] or Type[])
        $isArray = false;

        if (str_ends_with($type, '[]')) {
            $isArray = true;
            $type = substr($type, 0, -2);
        }

        // Handle nullable types
        $isNullable = str_starts_with($type, '?');
        $type = ltrim($type, '?');

        // Handle generic types (for example array<string, Type>)
        $genericSuffix = '';

        if (1 === preg_match('/^([\w\\\\-]+)<(.+)>$/', $type, $matches)) {
            [, $type, $genericList] = $matches;
            $genericParams = $this->splitType($genericList, ',');
            $convertedParams = array_map(fn ($p): string => $this->convertToMarkdownLink($p, $currentNamespace, $currentFilePath, $imports), $genericParams);
            $genericSuffix = '<' . implode(', ', $convertedParams) . '>';
        }

        $type = ltrim($imports[$type] ?? $type, '\\');

        // Expanded list of built-in types
        $builtInTypes = [
            // Basic types
            'string', 'int', 'integer', 'bool', 'boolean', 'float', 'double',
            'array', 'object', 'mixed', 'null', 'true', 'false', 'void', 'iterable',
            'callable', 'self', 'static', 'parent', 'resource', 'scalar', 'number',
            'callback', 'never', 'class-string', 'array-key', 'int|string',
            // PHP 8.0+ types
            'positive-int', 'negative-int', 'non-empty-array', 'non-empty-string', 'numeric',
            'numeric-string', 'trait-string', 'array-key', 'list', 'callable-string',
            // PHP 8.1+ types
            'int-mask', 'int-mask-of', 'non-empty-list', 'non-empty-array', 'non-empty-string',
            'non-falsy-string', 'non-empty-lowercase-string', 'non-empty-uppercase-string',
            'non-empty-non-whitespace-string', 'non-empty-numeric-string', 'non-empty-scalar',
            // Common type aliases
            'boolean', 'integer', 'double', 'real', 'number', 'numeric', 'scalar',
            // PSR and framework specific
            '\DateTimeInterface', '\DateTime', '\DateTimeImmutable', '\Traversable',
            '\ArrayAccess', '\Countable', '\Iterator', '\IteratorAggregate', '\Serializable',
            '\Stringable', '\Throwable', '\Closure', '\Generator', '\WeakReference',
            // Common interface/class names that might appear in docblocks
            'stdClass', 'ArrayObject', 'SplFileInfo', 'SplFileObject', 'SplTempFileObject',
            'SplDoublyLinkedList', 'SplFixedArray', 'SplHeap', 'SplMaxHeap', 'SplMinHeap',
            'SplObjectStorage', 'SplPriorityQueue', 'SplQueue', 'SplStack', 'SplDoublyLinkedList',
            // PSR interfaces
            'Psr\Http\Message\MessageInterface', 'Psr\Http\Message\RequestInterface',
            'Psr\Http\Message\ResponseInterface', 'Psr\Http\Message\ServerRequestInterface',
            'Psr\Http\Message\StreamInterface', 'Psr\Http\Message\UploadedFileInterface',
            'Psr\Http\Message\UriInterface', 'Psr\Log\LoggerInterface',
            // Common scalar types with different casing
            'String', 'Int', 'Integer', 'Bool', 'Boolean', 'Float', 'Double', 'Array', 'Object',
            'Mixed', 'Null', 'True', 'False', 'Void', 'Iterable', 'Callable', 'Self', 'Static',
            'Parent', 'Resource', 'Scalar', 'Number', 'Callback', 'Never', 'Class-string',
            'Array-key', 'Positive-int', 'Negative-int', 'Non-empty-array', 'Non-empty-string',
            'Numeric', 'Numeric-string', 'Trait-string', 'List', 'Callable-string', 'Int-mask',
            'Int-mask-of', 'Non-empty-list', 'Non-empty-array', 'Non-empty-string', 'Non-falsy-string',
            'Non-empty-lowercase-string', 'Non-empty-uppercase-string', 'Non-empty-non-whitespace-string',
            'Non-empty-numeric-string', 'Non-empty-scalar',
        ];

        $lowerType = strtolower($type);

        if (in_array($lowerType, array_map('strtolower', $builtInTypes), true)) {
            $result = '`' . $type . '`' . $genericSuffix;

            if ($isArray) $result .= '[]';

            if ($isNullable) $result .= ' | `null`';

            return $result;
        }

        // Check if it's a class in our SDK
        $isDocumentedClass = false;
        $relativePath = '';
        $displayName = $type;

        // Handle fully qualified class names
        if (str_starts_with($type, 'OpenFGA\\')) {
            $isDocumentedClass = array_key_exists($type, $this->classMap);
            $relativePath = str_replace('OpenFGA\\', '', $type);
            $relativePath = str_replace('\\', '/', $relativePath);
            $displayName = $this->shortName($type);
        }
        // Handle relative class names (already in our SDK)
        elseif (array_key_exists('OpenFGA\\' . $type, $this->classMap)) {
            $isDocumentedClass = true;
            $relativePath = str_replace('\\', '/', $type);
            $displayName = $type;
        }
        // Handle relative class names with namespace parts
        else {
            // Try to find the class in the provided namespace
            $possibleFullName = $currentNamespace . '\\' . $type;

            if (array_key_exists($possibleFullName, $this->classMap)) {
                $isDocumentedClass = true;
                $relativePath = str_replace('OpenFGA\\', '', $possibleFullName);
                $relativePath = str_replace('\\', '/', $relativePath);
                $displayName = $type;
            } else {
                // If not found in current namespace, try common OpenFGA sub-namespaces
                $commonNamespaces = [
                    'OpenFGA\\Models',
                    'OpenFGA\\Models\\Collections',
                    'OpenFGA\\Results',
                    'OpenFGA\\Requests',
                    'OpenFGA\\Responses',
                    'OpenFGA\\Authentication',
                    'OpenFGA\\Exceptions',
                    'OpenFGA\\Models\\Enums',
                ];

                foreach ($commonNamespaces as $namespace) {
                    $possibleFullName = $namespace . '\\' . $type;

                    if (array_key_exists($possibleFullName, $this->classMap)) {
                        $isDocumentedClass = true;
                        $relativePath = str_replace('OpenFGA\\', '', $possibleFullName);
                        $relativePath = str_replace('\\', '/', $relativePath);
                        $displayName = $type;

                        break;
                    }
                }
            }
        }

        // If it's a documented class, create a markdown link
        if ($isDocumentedClass) {
            // Calculate relative path from current file to target file
            $targetPath = $relativePath . '.md';

            if ('' !== $currentFilePath) {
                $currentDir = dirname($currentFilePath);
                $targetDir = dirname($relativePath);

                // If both files are in the same directory, use just the filename
                if ($currentDir === $targetDir) {
                    $targetPath = basename($relativePath) . '.md';
                } elseif ('.' !== $currentDir) {
                    // Calculate relative path between different directories
                    $currentDepth = substr_count($currentDir, '/') + 1;
                    $targetPath = str_repeat('../', $currentDepth) . $targetPath;
                }
            }
            $result = "[`{$displayName}`]({$targetPath})";
        } else {
            // For other types, wrap in backticks and use the short names of the SDK's classes
            $result = '`' . (preg_replace('/\\\\?OpenFGA\\\\(?:\w+\\\\)*(\w+)/', '$1', $type) ?? $type) . '`';
        }

        // Add back generic suffix, array brackets, and nullable
        $result .= $genericSuffix;

        if ($isArray) $result .= '[]';

        if ($isNullable) $result .= ' | `null`';

        return $result;
    }

    /**
     * List the lines of a docblock without its comment marks and the spaces around each line.
     *
     * @param  string       $docComment
     * @return list<string>
     */
    private function docLines(string $docComment): array
    {
        return array_map(
            static fn (string $line): string => trim(preg_replace('~^\s*(?:/\*\*|\*(?!/))|\*/\s*$~', '', $line) ?? $line),
            explode("\n", $docComment),
        );
    }

    private function docText(string | false $docComment): string
    {
        return false === $docComment ? '' : $docComment;
    }

    /**
     * Escape text for a Markdown page: angle brackets, ampersands and pipes outside code spans.
     *
     * Markdown shows the content of a code span as written, so an entity there would be visible.
     *
     * @param string $text
     */
    private function escapeMarkdown(string $text): string
    {
        return preg_replace_callback(
            self::CODE_SPAN_OR_SPECIAL,
            /** @param array{0: string} $matches */
            static fn (array $matches): string => match ($matches[0]) {
                '&' => '&amp;',
                '<' => '&lt;',
                '>' => '&gt;',
                '|' => '&#124;',
                default => $matches[0],
            },
            $text,
        ) ?? $text;
    }

    /**
     * Escape text for a cell of a Markdown table, where a pipe ends the cell even inside a code span.
     *
     * @param string $text
     */
    private function escapeTableCell(string $text): string
    {
        return str_replace('|', '\|', $this->escapeMarkdown($text));
    }

    /**
     * Join an example's lines, dropping blank lines around it and the indentation every line shares.
     *
     * @param list<string> $codeLines
     */
    private function exampleCode(array $codeLines): string
    {
        // Remove empty lines at start and end
        $nonBlankLines = array_filter($codeLines, static fn (string $line): bool => '' !== trim($line));

        if ([] === $nonBlankLines) {
            return '';
        }
        $first = array_key_first($nonBlankLines);
        $codeLines = array_slice($codeLines, $first, array_key_last($nonBlankLines) - $first + 1);

        // Find minimum indentation (excluding empty lines)
        $minIndent = PHP_INT_MAX;

        foreach ($nonBlankLines as $line) {
            $minIndent = min($minIndent, strlen($line) - strlen(ltrim($line)));
        }

        // Remove common indentation and normalize
        if (0 < $minIndent) {
            $codeLines = array_map(
                static fn (string $line): string => '' === trim($line) ? '' : substr($line, $minIndent),
                $codeLines,
            );
        }

        return implode("\n", $codeLines);
    }

    /**
     * Write a parameter's default value as PHP, with a list or map written in short array syntax.
     *
     * @param mixed $default
     */
    private function exportDefaultValue(mixed $default): string
    {
        if (! is_array($default)) {
            return $this->exportValue($default);
        }

        $isList = array_is_list($default);
        $exportedParts = [];

        foreach (array_map($this->exportValue(...), $default) as $key => $exportedValue) {
            $exportedParts[] = $isList ? $exportedValue : var_export($key, true) . ' => ' . $exportedValue;
        }

        return '[' . implode(', ', $exportedParts) . ']';
    }

    /**
     * Write a value as PHP, naming an enum case by its class rather than linking to it.
     *
     * @param mixed $value
     */
    private function exportValue(mixed $value): string
    {
        if ($value instanceof UnitEnum) {
            return $value::class . '::' . $value->name;
        }

        return var_export($value, true);
    }

    private function extractDescriptionFromDocComment(string $docComment): string
    {
        $description = [];

        foreach ($this->docLines($docComment) as $line) {
            if (str_starts_with($line, '@')) {
                break;
            }

            if ('' !== $line) {
                $description[] = $line;
            }
        }

        return implode(' ', $description);
    }

    /**
     * Extract code examples from @example tags in docblocks.
     *
     * @param  string           $docComment
     * @return list<ExampleDoc>
     */
    private function extractExamplesFromDocComment(string $docComment): array
    {
        if ('' === $docComment) {
            return [];
        }

        $examples = [];
        $lines = explode("\n", $docComment);
        $currentExample = null;
        $inExample = false;

        foreach ($lines as $line) {
            $trimmedLine = trim($line, "/* \t\n\r");

            if (1 === preg_match('/@example(?:\s+(.*))?$/', $trimmedLine, $matches)) {
                // Start of new example
                if (null !== $currentExample) {
                    $examples[] = $currentExample;
                }
                $currentExample = [
                    'title' => isset($matches[1]) ? trim($matches[1]) : 'Example',
                    'code' => [],
                ];
                $inExample = true;
            } elseif ($inExample) {
                // Check if we hit another tag
                if (1 === preg_match('/^@\w+/', $trimmedLine)) {
                    $inExample = false;

                    if (null !== $currentExample) {
                        $examples[] = $currentExample;
                        $currentExample = null;
                    }
                } elseif (null !== $currentExample) {
                    // Remove only the comment prefix (* and whitespace), preserve code indentation
                    $currentExample['code'][] = preg_replace('/^\s*\*\s?/', '', $line) ?? $line;
                }
            }
        }

        // Add final example if exists
        if (null !== $currentExample) {
            $examples[] = $currentExample;
        }

        return array_map(
            fn (array $example): array => ['title' => $example['title'], 'code' => $this->exampleCode($example['code'])],
            $examples,
        );
    }

    private function extractParamTypeFromDocComment(string $docComment, string $paramName): ?string
    {
        foreach ($this->tagTexts($docComment, 'param') as $text) {
            if (1 === preg_match('/^[&.]*\$(\w+)/', $this->withoutType($text), $matches) && $matches[1] === $paramName) {
                return $this->withoutTemplates($this->typeOf($text), $docComment);
            }
        }

        return null;
    }

    /**
     * Read the description of a docblock's @return tag, up to the next tag.
     *
     * @param string $docComment
     */
    private function extractReturnDescription(string $docComment): string
    {
        return $this->withoutType($this->tagTexts($docComment, 'return')[0] ?? '');
    }

    private function extractReturnTypeFromDocComment(string $docComment): ?string
    {
        $text = $this->tagTexts($docComment, 'return')[0] ?? '';

        return '' === $text ? null : $this->withoutTemplates($this->typeOf($text), $docComment);
    }

    /**
     * Read the exceptions a docblock's @throws tags name, linking types relative to the page being written.
     *
     * @param  string                $docComment
     * @param  string                $namespace
     * @param  string                $currentFilePath
     * @param  array<string, string> $imports
     * @return list<ThrowsDoc>
     */
    private function extractThrowsFromDocComment(string $docComment, string $namespace, string $currentFilePath, array $imports): array
    {
        $throws = [];

        foreach ($this->tagTexts($docComment, 'throws') as $text) {
            if ('' !== $text) {
                $type = $this->convertToMarkdownLink($this->typeOf($text), $namespace, $currentFilePath, $imports);
                $throws[] = [
                    'typeDisplay' => $this->escapeMarkdown($type),
                    'description' => $this->withoutType($text),
                ];
            }
        }

        return $throws;
    }

    /**
     * Find the project root directory by looking for composer.json.
     *
     * @param string $startPath
     */
    private function findProjectRoot(string $startPath): ?string
    {
        $currentPath = is_file($startPath) ? dirname($startPath) : $startPath;

        while ('/' !== $currentPath && '' !== $currentPath) {
            if (file_exists($currentPath . '/composer.json')) {
                return $currentPath;
            }
            $currentPath = dirname($currentPath);
        }

        return null;
    }

    /**
     * Find the project root directory from the src directory path.
     *
     * @param string $srcDir
     */
    private function findProjectRootFromSrc(string $srcDir): string
    {
        $projectRoot = $this->findProjectRoot($srcDir);

        return $projectRoot ?? dirname($srcDir);
    }

    /**
     * Find classes related to the current class.
     *
     * @param  ReflectionClass<object>                                                                 $class
     * @return list<array{class: class-string, shortName: string, relationship: string, link: string}>
     */
    private function findRelatedClasses(ReflectionClass $class): array
    {
        $related = [];
        $className = $class->getName();
        $shortName = $class->getShortName();

        foreach (array_keys($this->classMap) as $otherClassName) {
            if ($otherClassName === $className || ! $this->isDocumented($otherClassName)) {
                continue;
            }

            $otherShortName = $this->shortName($otherClassName);

            // Look for naming patterns that suggest relationships
            $patterns = [
                // Interface/Implementation pairs
                $shortName . 'Interface' => 'interface',
                str_replace('Interface', '', $shortName) => 'implementation',
                // Request/Response pairs
                str_replace('Request', 'Response', $shortName) => 'response',
                str_replace('Response', 'Request', $shortName) => 'request',
                // Collection relationships
                str_replace('s', '', $shortName) . 's' => 'collection',
                str_replace('Collection', '', $shortName) => 'item',
            ];

            foreach ($patterns as $pattern => $relationship) {
                if ($otherShortName === $pattern) {
                    $related[] = [
                        'class' => $otherClassName,
                        'shortName' => $otherShortName,
                        'relationship' => $relationship,
                        'link' => $this->generateRelatedClassLink($otherClassName, $class->getNamespaceName()),
                    ];
                }
            }
        }

        return $related;
    }

    /**
     * Format a constant value for display in documentation.
     *
     * Removes unnecessary quotes from string values while preserving proper
     * formatting for other types.
     *
     * @param mixed $value
     */
    private function formatConstantValue(mixed $value): string
    {
        if (is_string($value)) {
            return $value;
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (null === $value) {
            return 'null';
        }

        if (is_array($value)) {
            if ([] === $value) {
                return '[]';
            }

            // For simple arrays, show a formatted representation
            return '[' . implode(', ', array_map(fn ($v): string => $this->formatConstantValue($v), $value)) . ']';
        }

        if (is_object($value)) {
            // For enum cases or other objects, try to get a meaningful representation
            if ($value instanceof BackedEnum) {
                return (string) $value->value;
            }

            if ($value instanceof UnitEnum) {
                return $value->name;
            }

            if (method_exists($value, '__toString')) {
                return (string) $value;
            }

            return $value::class;
        }

        // For numbers and other scalar types
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        return get_debug_type($value);
    }

    /**
     * Format markdown tables for better readability by aligning columns.
     *
     * This method finds markdown tables and properly aligns all columns by:
     * - Calculating the maximum width for each column
     * - Padding all cells to match the maximum width
     * - Ensuring proper spacing and alignment
     *
     * @param  string $content Markdown content with tables
     * @return string Content with properly formatted tables
     */
    private function formatTables(string $content): string
    {
        // Pattern to match markdown tables (header + separator + data rows)
        $tablePattern = '/(?:^|\n)((?:\|[^\n]*\|\n)+)/m';

        return preg_replace_callback(
            $tablePattern,
            /** @param array{0: string, 1: string} $matches */
            function (array $matches): string {
                [$table, $tableBody] = $matches;
                $lines = explode("\n", trim($tableBody));

                if (2 > \count($lines)) {
                    return $table; // Not a valid table
                }

                // Parse all rows
                $rows = [];
                $separatorIndex = -1;

                foreach ($lines as $line) {
                    $line = trim($line);

                    if ('' === $line) {
                        continue;
                    }

                    // Check if this is a separator row (contains only |, -, :, and spaces)
                    if (1 === preg_match('/^\|[\s\-:|]+\|$/', $line)) {
                        $separatorIndex = \count($rows);
                        $rows[] = $this->parseSeparatorRow($line);
                    } else {
                        $rows[] = $this->parseTableRow($line);
                    }
                }

                if (-1 === $separatorIndex || 2 > \count($rows)) {
                    return $table; // Not a valid table structure
                }

                // Ensure all rows have the same number of columns
                $maxColumns = max(array_map(count(...), $rows));
                $paddedRows = [];

                foreach ($rows as $row) {
                    $paddedRows[] = array_pad($row, $maxColumns, '');
                }

                // Calculate maximum width for each column based on actual display width
                $columnWidths = [];

                foreach ($paddedRows as $rowIndex => $row) {
                    // Skip separator row for width calculation
                    if ($rowIndex === $separatorIndex) {
                        continue;
                    }

                    foreach ($row as $colIndex => $cell) {
                        // Calculate display width accounting for multibyte characters
                        $cellWidth = $this->calculateDisplayWidth($cell);
                        $columnWidths[$colIndex] = max($columnWidths[$colIndex] ?? 0, $cellWidth);
                    }
                }

                // Ensure minimum column widths
                $columnWidths = array_map(static fn (int $width): int => max($width, 3), $columnWidths);

                // Format the table
                $formattedRows = [];

                foreach ($paddedRows as $rowIndex => $row) {
                    $formattedCells = [];

                    foreach ($columnWidths as $colIndex => $width) {
                        if ($rowIndex === $separatorIndex) {
                            $formattedCells[] = str_repeat('-', $width);

                            continue;
                        }

                        $cellContent = $row[$colIndex] ?? '';

                        // Since spaces are always single-width, pad by the difference between target and actual visual width
                        $formattedCells[] = $cellContent . str_repeat(' ', max(0, $width - $this->calculateDisplayWidth($cellContent)));
                    }
                    $formattedRows[] = '| ' . implode(' | ', $formattedCells) . ' |';
                }

                return "\n" . implode("\n", $formattedRows) . "\n";
            },
            $content,
        ) ?? $content;
    }

    /**
     * Generate breadcrumb navigation for a directory.
     *
     * @param string $directory
     */
    private function generateBreadcrumb(string $directory): string
    {
        $breadcrumbs = ['[API Documentation](' . $this->apiIndexLink($directory) . ')', ...explode('/', $directory)];

        return implode(' > ', $breadcrumbs);
    }

    /**
     * @param class-string $className
     * @param string       $file
     * @param bool         $isInterface
     * @param bool         $isEnum
     *
     * @throws LoaderError
     * @throws ReflectionException
     * @throws RuntimeError
     * @throws RuntimeException    When the page cannot be written
     * @throws SyntaxError
     */
    private function generateClassDocumentation(string $className, string $file, bool $isInterface = false, bool $isEnum = false): void
    {
        $reflection = new ReflectionClass($className);

        // Skip abstract classes (but not interfaces or enums)
        if (! $this->isDocumented($className)) {
            return;
        }

        $this->templates = $this->templatesOf($reflection);

        // Calculate the output file path for relative link generation
        $namespacePath = str_replace('OpenFGA\\', '', $className);
        $namespacePath = str_replace('\\', '/', $namespacePath);
        $currentFilePath = $namespacePath . '.md';

        $interfaces = [];

        foreach ($reflection->getInterfaces() as $interfaceName => $interface) {
            $interfaces[$interfaceName] = $this->convertToMarkdownLink($interface->getName(), $reflection->getNamespaceName(), $currentFilePath);
        }

        // Process Constants if it's not an interface
        $constants = [];

        if (! $isInterface) {
            foreach ($reflection->getReflectionConstants() as $constant) {
                if ($constant->isPublic() && ! $constant->isEnumCase() && ! $this->isInternal($constant->getDocComment())) {
                    $constants[] = [
                        'name' => $constant->getName(),
                        'value' => $this->formatConstantValue($constant->getValue()),
                        'description' => $this->extractDescriptionFromDocComment($this->docText($constant->getDocComment())),
                    ];
                }
            }
        }

        // Process Enum Cases if it's an enum
        $cases = [];

        if ($isEnum && enum_exists($className)) {
            $reflectionEnum = new ReflectionEnum($className);
            $isBacked = $reflectionEnum->isBacked();

            foreach ($reflectionEnum->getCases() as $case) {
                if ($this->isInternal($case->getDocComment())) {
                    continue;
                }

                $value = null;

                if ($isBacked && $case instanceof ReflectionEnumBackedCase) {
                    $value = $case->getBackingValue();
                }
                $cases[] = [
                    'name' => $case->getName(),
                    'value' => $value,
                    'description' => $this->extractDescriptionFromDocComment($this->docText($case->getDocComment())),
                ];
            }
        }

        // Get interface methods documentation if this is a class (not an interface or enum)
        $interfaceMethods = [];

        if (! $isInterface && ! $isEnum) {
            $interfaceMethods = $this->getInterfaceMethodsDocumentation($reflection, $currentFilePath);
        }

        // Process methods, except magic ones and the cases(), from() and tryFrom() that PHP gives an enum
        $methods = [];

        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if (str_starts_with($method->getName(), '__') || ($method->isStatic() && $method->isInternal())) {
                continue;
            }

            if (
                $this->isInternal($method->getDocComment())
                || ($method->hasPrototype() && $this->isInternal($method->getPrototype()->getDocComment()))
            ) {
                unset($interfaceMethods[$method->getName()]);

                continue;
            }

            $methodData = $this->methodDocumentation($method, $reflection->getNamespaceName(), $currentFilePath);

            // If this method is from an interface, merge the documentation
            if (isset($interfaceMethods[$method->getName()])) {
                $methodData = $this->withInterfaceDocumentation($methodData, $interfaceMethods[$method->getName()]);

                // Remove from interface methods to avoid duplication
                unset($interfaceMethods[$method->getName()]);
            }

            $methods[] = $methodData;
        }

        // Generate output path
        $namespace = $reflection->getNamespaceName();

        // Handle root namespace (OpenFGA) differently
        if ('OpenFGA' === $namespace) {
            $outputPath = $this->outputDir;
        } else {
            $relativePath = str_replace('OpenFGA\\', '', $namespace);
            $relativePath = str_replace('\\', '/', $relativePath);
            $outputPath = $this->outputDir . '/' . $relativePath;

            if (! is_dir($outputPath)) {
                mkdir($outputPath, 0o755, true);
            }
        }

        // Ensure the output directory exists
        if (! is_dir($outputPath)) {
            mkdir($outputPath, 0o755, true);
        }

        // Add any remaining interface methods that weren't implemented in the class
        foreach ($interfaceMethods as $methodData) {
            $methodData['isFromInterface'] = true;
            $methods[] = $methodData;
        }

        // Sort methods alphabetically by name
        usort($methods, static fn (array $a, array $b): int => strcmp($a['name'], $b['name']));

        $classData = [
            'className' => $reflection->getShortName(),
            'namespace' => $reflection->getNamespaceName(),
            'isInterface' => $isInterface,
            'isEnum' => $isEnum,
            'classDescription' => $this->extractDescriptionFromDocComment($this->docText($reflection->getDocComment())),
            'sourceFile' => $this->getSourceFileLink($file),
            'interfaces' => $interfaces,
            'methods' => $methods,
            'constants' => $constants,
            'cases' => $cases,
            'methodStats' => $this->calculateMethodStatistics($methods),
            'relatedClasses' => $this->findRelatedClasses($reflection),
        ];

        // Add translation tables for Messages class
        if (Messages::class === $className) {
            $translationData = $this->loadTranslationData();
            $classData['translations'] = $this->organizeMessageTranslations($translationData);
            $classData['availableLocales'] = array_keys($translationData);
        }

        // Render and save
        $outputFile = $outputPath . '/' . $reflection->getShortName() . '.md';
        $content = $this->twig->render('documentation.twig', $classData);

        // Clean up markdown formatting
        $content = $this->cleanupMarkdown($content);

        $this->writePage($outputFile, $content);
    }

    /**
     * Generate a markdown table for all components.
     *
     * @param ComponentIndex $componentIndex
     */
    private function generateComponentIndexTable(array $componentIndex): string
    {
        $markdown = [];

        // Interfaces section
        if ([] !== $componentIndex['interfaces']) {
            $markdown[] = '### All Interfaces';
            $markdown[] = '';
            $markdown[] = '| Interface | Namespace | Description |';
            $markdown[] = '|-----------|-----------|-------------|';

            foreach ($componentIndex['interfaces'] as $component) {
                $link = "[`{$component['name']}`]({$component['link']})";
                $namespace = str_replace('OpenFGA\\', '', $component['namespace']);
                $markdown[] = "| {$link} | `{$namespace}` | {$this->escapeTableCell($component['description'])} |";
            }

            $markdown[] = '';
        }

        // Classes section
        if ([] !== $componentIndex['classes']) {
            $markdown[] = '### All Classes';
            $markdown[] = '';
            $markdown[] = '| Class | Namespace | Description |';
            $markdown[] = '|-------|-----------|-------------|';

            foreach ($componentIndex['classes'] as $component) {
                $link = "[`{$component['name']}`]({$component['link']})";
                $namespace = str_replace('OpenFGA\\', '', $component['namespace']);
                $markdown[] = "| {$link} | `{$namespace}` | {$this->escapeTableCell($component['description'])} |";
            }

            $markdown[] = '';
        }

        // Enums section
        if ([] !== $componentIndex['enums']) {
            $markdown[] = '### All Enumerations';
            $markdown[] = '';
            $markdown[] = '| Enum | Namespace | Description |';
            $markdown[] = '|------|-----------|-------------|';

            foreach ($componentIndex['enums'] as $component) {
                $link = "[`{$component['name']}`]({$component['link']})";
                $namespace = str_replace('OpenFGA\\', '', $component['namespace']);
                $markdown[] = "| {$link} | `{$namespace}` | {$this->escapeTableCell($component['description'])} |";
            }

            $markdown[] = '';
        }

        return implode("\n", $markdown);
    }

    /**
     * Generate README.md file for a specific directory.
     *
     * @param DirectoryDoc $data
     * @param string       $directory
     *
     * @throws RuntimeException When the page cannot be written
     */
    private function generateDirectoryReadme(string $directory, array $data): void
    {
        $classes = $data['classes'];
        $subdirectories = $data['subdirectories'];

        if ([] === $classes && [] === $subdirectories) {
            return;
        }

        // Determine output directory
        if ('' === $directory) {
            $outputPath = $this->outputDir;
            $directoryName = 'OpenFGA SDK';
            $breadcrumb = '';
        } else {
            $outputPath = $this->outputDir . '/' . $directory;
            $directoryName = basename($directory);
            $breadcrumb = $this->generateBreadcrumb($directory);
        }

        // Ensure directory exists
        if (! is_dir($outputPath)) {
            mkdir($outputPath, 0o755, true);
        }

        // Group classes by type
        $groupedClasses = [
            'interface' => [],
            'class' => [],
            'enum' => [],
        ];

        foreach ($classes as $classInfo) {
            $groupedClasses[$classInfo['type']][] = $classInfo;
        }

        // Generate content
        $content = $this->generateReadmeContent($directoryName, $breadcrumb, $groupedClasses, $directory, $subdirectories);

        // Write README.md file
        $readmePath = $outputPath . '/README.md';
        $this->writePage($readmePath, $content);
    }

    /**
     * Write a page for every class.
     *
     * @throws RuntimeException When a page cannot be generated; the message lists every such class
     */
    private function generateDocumentation(): void
    {
        echo "Generating documentation...\n";
        $interfaceCount = 0;
        $classCount = 0;
        $skippedCount = 0;
        $problems = [];

        foreach ($this->classMap as $className => $file) {
            try {
                $reflection = new ReflectionClass($className);
                $isInterface = $reflection->isInterface();
                $isEnum = $reflection->isEnum();

                // Skip abstract classes that are not interfaces or enums
                if (! $this->isDocumented($className)) {
                    $skippedCount++;

                    continue;
                }

                if ($isInterface) {
                    $interfaceCount++;
                } else {
                    $classCount++;
                }

                $this->generateClassDocumentation($className, $file, $isInterface, $isEnum);
            } catch (Exception $e) {
                $problems[] = "{$className}: {$e->getMessage()}";
            }
        }

        if ([] !== $problems) {
            throw new RuntimeException(implode("\n", $problems));
        }

        echo "Generated {$classCount} classes, {$interfaceCount} interfaces, and skipped {$skippedCount} abstract classes.\n";
    }

    /**
     * Generate the main API documentation index page.
     *
     * @throws LoaderError
     * @throws RuntimeError
     * @throws RuntimeException When the page cannot be written
     * @throws SyntaxError
     */
    private function generateMainApiIndex(): void
    {
        // echo "Generating main API documentation index...\n";

        // Build a complete component index grouped by type
        $componentIndex = [
            'interfaces' => [],
            'classes' => [],
            'enums' => [],
        ];

        foreach (array_keys($this->classMap) as $className) {
            try {
                $reflection = new ReflectionClass($className);

                // Skip abstract classes that are not interfaces or enums
                if (! $this->isDocumented($className)) {
                    continue;
                }

                $componentInfo = [
                    'name' => $reflection->getShortName(),
                    'fullName' => $className,
                    'namespace' => $reflection->getNamespaceName(),
                    'description' => $this->truncateDescription(
                        $this->extractDescriptionFromDocComment($this->docText($reflection->getDocComment())),
                        120,
                    ),
                    'link' => $this->getComponentLink($className),
                ];

                if ($reflection->isInterface()) {
                    $componentIndex['interfaces'][] = $componentInfo;
                } elseif ($reflection->isEnum()) {
                    $componentIndex['enums'][] = $componentInfo;
                } else {
                    $componentIndex['classes'][] = $componentInfo;
                }
            } catch (Exception) {
                // echo "Error processing $className for API index: " . $e->getMessage() . "\n";
            }
        }

        // Sort each category by name
        usort($componentIndex['interfaces'], self::compareComponentNames(...));
        usort($componentIndex['classes'], self::compareComponentNames(...));
        usort($componentIndex['enums'], self::compareComponentNames(...));

        // Generate the component index table
        $allComponents = $this->generateComponentIndexTable($componentIndex);

        // Render the main API index
        $content = $this->twig->render('api-toc.twig', [
            'allComponents' => $allComponents,
            'generatedDate' => date('Y-m-d H:i:s'),
        ]);

        // Clean up markdown
        $content = $this->cleanupMarkdown($content);

        // Write the main index file
        $indexPath = $this->outputDir . '/API-Index.md';
        $this->writePage($indexPath, $content);

        // echo "Main API documentation index generated at: $indexPath\n";
    }

    /**
     * Generate the content for a README.md file.
     *
     * @param array<string, list<ClassInfo>> $groupedClasses
     * @param list<string>                   $subdirectories
     * @param string                         $directoryName
     * @param string                         $breadcrumb
     * @param string                         $directory
     */
    private function generateReadmeContent(string $directoryName, string $breadcrumb, array $groupedClasses, string $directory, array $subdirectories = []): string
    {
        $content = [];

        // Header
        $content[] = "# {$directoryName}";
        $content[] = '';

        // Breadcrumb (if not root)
        if ('' !== $breadcrumb) {
            $content[] = $breadcrumb;
            $content[] = '';
        }

        // Description based on directory name
        $description = $this->getDirectoryDescription($directory);

        if ('' !== $description) {
            $content[] = $description;
            $content[] = '';
        }

        // Statistics
        $totalClasses = array_sum(array_map(count(...), $groupedClasses));
        $content[] = "**Total Components:** {$totalClasses}";
        $content[] = '';

        // Subdirectories section (if any exist)
        if ([] !== $subdirectories) {
            $content[] = '## Subdirectories';
            $content[] = '';
            $content[] = '| Directory | Description |';
            $content[] = '|-----------|-------------|';

            sort($subdirectories); // Sort alphabetically

            foreach ($subdirectories as $subdir) {
                $subdirPath = '' !== $directory ? "{$directory}/{$subdir}" : $subdir;
                $subdirDescription = $this->getDirectoryDescription($subdirPath);
                $content[] = "| [`{$subdir}`](./{$subdir}/README.md) | {$subdirDescription} |";
            }

            $content[] = '';
        }

        // Table of contents by type
        foreach ($groupedClasses as $type => $classes) {
            if ([] === $classes) {
                continue;
            }

            $typeTitle = ucfirst($type) . 's';

            if ('class' === $type) {
                $typeTitle = 'Classes';
            } elseif ('interface' === $type) {
                $typeTitle = 'Interfaces';
            } elseif ('enum' === $type) {
                $typeTitle = 'Enumerations';
            }

            $content[] = "## {$typeTitle}";
            $content[] = '';

            // Create table
            $content[] = '| Name | Description |';
            $content[] = '|------|-------------|';

            foreach ($classes as $classInfo) {
                $name = "[`{$classInfo['name']}`](./{$classInfo['file']})";
                $description = $this->truncateDescription($classInfo['description'], 100);
                $content[] = "| {$name} | {$this->escapeTableCell($description)} |";
            }

            $content[] = '';
        }

        // Footer with navigation
        if ('' !== $breadcrumb) {
            $content[] = '---';
            $content[] = '';
            $content[] = '[← Back to API Documentation](' . $this->apiIndexLink($directory) . ')';
        }

        return implode("\n", $content) . "\n";
    }

    /**
     * Generate markdown link for related class.
     *
     * @param string $targetClassName
     * @param string $currentNamespace
     */
    private function generateRelatedClassLink(string $targetClassName, string $currentNamespace): string
    {
        $targetPath = str_replace('OpenFGA\\', '', $targetClassName);
        $targetPath = str_replace('\\', '/', $targetPath);
        $currentPath = 'OpenFGA' === $currentNamespace ? '' : str_replace('OpenFGA\\', '', $currentNamespace);
        $currentPath = str_replace('\\', '/', $currentPath);

        $targetShortName = $this->shortName($targetClassName);

        // Calculate relative path
        if ('' !== $currentPath) {
            $currentDepth = substr_count($currentPath, '/') + 1;
            $relativePath = str_repeat('../', $currentDepth) . $targetPath . '.md';
        } else {
            $relativePath = $targetPath . '.md';
        }

        return "[{$targetShortName}]({$relativePath})";
    }

    /**
     * Generate table-of-contents README.md files for each subdirectory.
     *
     * @throws RuntimeException When a page cannot be written
     */
    private function generateTableOfContents(): void
    {
        // Generate README.md for each directory
        foreach ($this->buildDirectoryStructure() as $directory => $directoryDoc) {
            $this->generateDirectoryReadme($directory, $directoryDoc);
        }
    }

    private function getClassNameFromFile(string $file): ?string
    {
        $content = @file_get_contents($file);

        if (false === $content) {
            return null;
        }

        if (1 !== preg_match('/namespace\s+([^;]+);/s', $content, $namespaceMatches)) {
            return null;
        }

        [, $namespace] = $namespaceMatches;

        // Look for class, interface, or enum definition at the beginning of a line
        // This regex ensures we match actual declarations, not text within docblocks
        // Supports all PHP class modifiers: abstract, final, readonly in any order
        if (1 === preg_match('/^\s*(?:(?:abstract|final|readonly)\s+)*(class|interface|enum)\s+(\w+)/m', $content, $matches)) {
            [, , $name] = $matches;

            return $namespace . '\\' . $name;
        }

        return null;
    }

    /**
     * Get the type of a class (interface, class, or enum).
     *
     * @param ReflectionClass<object> $reflection
     */
    private function getClassType(ReflectionClass $reflection): string
    {
        if ($reflection->isInterface()) {
            return 'interface';
        }

        if ($reflection->isEnum()) {
            return 'enum';
        }

        return 'class';
    }

    /**
     * Get the relative link path for a component.
     *
     * @param string $className
     */
    private function getComponentLink(string $className): string
    {
        $path = str_replace('OpenFGA\\', '', $className);
        $path = str_replace('\\', '/', $path);

        return "./{$path}.md";
    }

    /**
     * Get a description for a directory based on its purpose.
     *
     * @param string $directory
     */
    private function getDirectoryDescription(string $directory): string
    {
        $descriptions = [
            '' => 'The client, the DSL transformer, and the language and message enums, with links to every namespace.',
            'Authentication' => 'Authentication providers and token management for OpenFGA API access.',
            'AuthZen' => "The client's AuthZEN calls, which ask authorization questions in the OpenID AuthZEN shape.",
            'AuthZen/Models' => 'The subjects, actions, resources, and results of AuthZEN requests.',
            'AuthZen/Models/Collections' => 'Type-safe collections of AuthZEN evaluations, results, subjects, actions, and resources.',
            'AuthZen/Models/Enums' => 'Enumeration types for AuthZEN requests.',
            'AuthZen/Requests' => 'Request objects for the AuthZEN endpoints.',
            'AuthZen/Responses' => 'Response objects for the AuthZEN endpoints.',
            'Context' => 'Ambient context that lets helper functions leave out the client, store, and model.',
            'Models' => 'Domain models representing OpenFGA entities like stores, tuples, and authorization models.',
            'Models/Collections' => 'Type-safe collections for managing groups of domain objects.',
            'Models/Enums' => 'Enumeration types for consistent value constraints across the SDK.',
            'Requests' => 'Request objects for all OpenFGA API operations.',
            'Responses' => 'Response objects containing API results and metadata.',
            'Services' => 'Business logic services that orchestrate between repositories and external systems.',
            'Repositories' => 'Data access interfaces and implementations for managing OpenFGA resources.',
            'Exceptions' => 'Exception hierarchy for type-safe error handling throughout the SDK.',
            'Results' => 'Result pattern implementation for functional error handling without exceptions.',
            'Network' => 'HTTP client abstractions, retry strategies, and low-level networking components.',
            'Observability' => 'Telemetry providers and monitoring integrations for operational visibility.',
            'Events' => 'Event system for cross-cutting concerns like logging and metrics collection.',
            'Integration' => 'Framework integration helpers and service providers.',
            'Language' => 'DSL parser and transformer for human-readable authorization models.',
            'Translation' => 'Internationalization support and message translation utilities.',
            'Schemas' => 'JSON schema validation for ensuring data integrity and type safety.',
        ];

        return $descriptions[$directory] ?? '';
    }

    /**
     * Extracts method documentation from all implemented interfaces.
     *
     * @param  ReflectionClass<object>  $reflection      The reflection of the class to get interface methods from
     * @param  string                   $currentFilePath
     * @return array<string, MethodDoc> Array of method documentation keyed by method name
     */
    private function getInterfaceMethodsDocumentation(ReflectionClass $reflection, string $currentFilePath = ''): array
    {
        $interfaceMethods = [];

        // Get all interfaces recursively
        $interfaces = $reflection->getInterfaces();

        foreach ($interfaces as $interface) {
            foreach ($interface->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                $methodName = $method->getName();

                // Skip magic methods and constructors
                if (str_starts_with($methodName, '__') || $this->isInternal($method->getDocComment())) {
                    continue;
                }

                // Only include if we haven't seen this method name before
                if (! isset($interfaceMethods[$methodName])) {
                    $methodData = $this->methodDocumentation($method, $interface->getNamespaceName(), $currentFilePath);
                    $methodData['fromInterface'] = $interface->getName();
                    $interfaceMethods[$methodName] = $methodData;
                }
            }
        }

        return $interfaceMethods;
    }

    /**
     * Get the display name for a locale code using the Language enum.
     *
     * @param  string $locale The locale code (e.g., 'en', 'pt_BR')
     * @return string The display name (e.g., 'English', 'Portuguese (Brazilian)')
     */
    private function getLocaleDisplayName(string $locale): string
    {
        $language = Language::fromLocale($locale);

        return null !== $language ? $language->displayName() : $locale;
    }

    private function getMethodSignature(ReflectionMethod $method): string
    {
        $params = [];
        $modifiers = $method->isStatic() ? 'public static function' : 'public function';
        $namespace = $method->getDeclaringClass()->getNamespaceName();

        foreach ($method->getParameters() as $param) {
            // Get raw type without markdown links for the signature
            $paramStr = $this->getParameterType($param, $namespace, false) . ' ';
            $paramStr .= ($param->isPassedByReference() ? '&' : '') . '$' . $param->getName();

            if ($param->isDefaultValueAvailable()) {
                $paramStr .= ' = ' . $this->exportDefaultValue($param->getDefaultValue());
            }

            $params[] = $paramStr;
        }

        // Get raw return type without markdown links for the signature
        $returnType = $this->getReturnType($method, $namespace, false);
        $returnTypeStr = '' !== $returnType ? ': ' . $returnType : '';

        // For multi-line formatting, check if the signature would be long
        $singleLineSignature = sprintf(
            '%s %s(%s)%s',
            $modifiers,
            $method->getName(),
            implode(', ', $params),
            $returnTypeStr,
        );

        // If signature is longer than 120 characters or has more than 3 parameters, use multi-line format
        if (120 < strlen($singleLineSignature) || 3 < \count($params)) {
            if ([] === $params) {
                return sprintf('%s %s()%s', $modifiers, $method->getName(), $returnTypeStr);
            }

            return sprintf(
                "%s %s(\n    %s,\n)%s",
                $modifiers,
                $method->getName(),
                implode(",\n    ", $params),
                $returnTypeStr,
            );
        }

        return $singleLineSignature;
    }

    /**
     * Generate a GitHub source link for a method with line number.
     *
     * @param ReflectionMethod $method
     */
    private function getMethodSourceLink(ReflectionMethod $method): string
    {
        $filePath = $method->getFileName();

        if (false === $filePath) {
            return '';
        }

        $relativePath = $this->getRelativePathFromProjectRoot($filePath);
        $lineNumber = $method->getStartLine();

        return "https://github.com/evansims/openfga-php/blob/main/{$relativePath}#L{$lineNumber}";
    }

    /**
     * Get a nested value from an array using dot notation.
     *
     * @param array<string, mixed> $array
     * @param string               $key
     */
    private function getNestedValue(array $array, string $key): ?string
    {
        return $this->valueAt($array, explode('.', $key));
    }

    private function getParameterType(ReflectionParameter $param, string $namespace = 'OpenFGA', bool $withLinks = true, string $currentFilePath = ''): string
    {
        // Try to get the type from PHPDoc first
        $method = $param->getDeclaringFunction();

        if ($method instanceof ReflectionMethod) {
            $docComment = $method->getDocComment();

            if (false !== $docComment) {
                $paramType = $this->extractParamTypeFromDocComment($docComment, $param->getName());

                if (null !== $paramType && ($withLinks || 1 === preg_match(self::SIGNATURE_TYPE, $paramType))) {
                    return $withLinks
                        ? $this->convertToMarkdownLink($paramType, $namespace, $currentFilePath, $this->importsOf($method))
                        : $paramType;
                }
            }
        }

        // Fall back to reflection-based type
        $type = $param->getType();

        if (null !== $type) {
            $typeStr = $method instanceof ReflectionMethod ? $this->nativeType($type, $method) : (string) $type;

            return $withLinks ? $this->convertToMarkdownLink($typeStr, $namespace, $currentFilePath) : $typeStr;
        }

        return 'mixed';
    }

    /**
     * Convert absolute file path to relative path from project root.
     *
     * @param string $filePath
     */
    private function getRelativePathFromProjectRoot(string $filePath): string
    {
        // Find the project root by looking for composer.json
        $projectRoot = $this->findProjectRoot($filePath);

        if (null !== $projectRoot) {
            return str_replace($projectRoot . '/', '', $filePath);
        }

        // Fallback: assume src directory structure
        if (str_contains($filePath, '/src/')) {
            $parts = explode('/src/', $filePath);

            return 'src/' . end($parts);
        }

        return basename($filePath);
    }

    private function getReturnType(ReflectionMethod $method, string $namespace = 'OpenFGA', bool $withLinks = true, string $currentFilePath = ''): string
    {
        // First, try to get the return type from PHPDoc
        $docComment = $method->getDocComment();

        if (false !== $docComment) {
            $returnType = $this->extractReturnTypeFromDocComment($docComment);

            if (null !== $returnType && ($withLinks || 1 === preg_match(self::SIGNATURE_TYPE, $returnType))) {
                return $withLinks
                    ? $this->convertToMarkdownLink($returnType, $namespace, $currentFilePath, $this->importsOf($method))
                    : $returnType;
            }
        }

        // Fall back to reflection-based return type
        $returnType = $method->getReturnType();

        if (null !== $returnType) {
            $typeStr = $this->nativeType($returnType, $method);

            return $withLinks ? $this->convertToMarkdownLink($typeStr, $namespace, $currentFilePath) : $typeStr;
        }

        return '';
    }

    /**
     * Generate a GitHub source link for a file.
     *
     * @param string $filePath
     */
    private function getSourceFileLink(string $filePath): string
    {
        // Convert absolute path to relative path from project root
        $relativePath = $this->getRelativePathFromProjectRoot($filePath);

        return "https://github.com/evansims/openfga-php/blob/main/{$relativePath}";
    }

    /**
     * List the classes imported by the file that declares a class or method, by the name the file gives them.
     *
     * @param  ReflectionClass<object>|ReflectionMethod $declaration
     * @return array<string, string>
     */
    private function importsOf(ReflectionClass | ReflectionMethod $declaration): array
    {
        $file = $declaration->getFileName();

        if (false === $file) {
            return [];
        }

        if (isset($this->imports[$file])) {
            return $this->imports[$file];
        }

        $imports = [];
        preg_match_all('/^use (?!function |const )([\w\\\\]+)(?:\{([^}]+)\}|( as \w+))?;/m', (string) file_get_contents($file), $uses, PREG_SET_ORDER);

        foreach ($uses as $use) {
            [, $prefix, $group, $alias] = $use + ['', '', '', ''];
            $names = '' === $group ? [$alias] : explode(',', $group);

            foreach ($names as $name) {
                $parts = explode(' as ', $name, 2);
                $class = $prefix . trim($parts[0]);
                $imports[trim($parts[1] ?? $this->shortName($class))] = $class;
            }
        }

        return $this->imports[$file] = $imports;
    }

    /**
     * Take the interface's documented type for a class that documents none, unless the class narrows the native type.
     *
     * @param  ParameterDoc|ReturnDoc                   $doc
     * @param  ParameterDoc|ReturnDoc                   $interfaceDoc
     * @return array{type: string, typeDisplay: string}
     */
    private function inheritedType(array $doc, array $interfaceDoc): array
    {
        $inherits = ! $doc['documented'] && $interfaceDoc['documented'] && $doc['nativeType'] === $interfaceDoc['nativeType'];
        $source = $inherits ? $interfaceDoc : $doc;

        return ['type' => $source['type'], 'typeDisplay' => $source['typeDisplay']];
    }

    /**
     * Tell whether a class gets its own page, which every class but an abstract one does.
     *
     * @param class-string $className
     */
    private function isDocumented(string $className): bool
    {
        $reflection = new ReflectionClass($className);

        return ! $reflection->isAbstract() || $reflection->isInterface() || $reflection->isEnum();
    }

    /**
     * Check if a Unicode codepoint represents a fullwidth character.
     *
     * Based on Unicode East Asian Width property, fullwidth characters
     * typically take up 2 columns in fixed-width displays.
     *
     * @param  int  $codepoint Unicode codepoint
     * @return bool True if character is fullwidth
     */
    private function isFullwidthCharacter(int $codepoint): bool
    {
        // East Asian fullwidth ranges (common ones used in our translations)
        return
            // CJK Unified Ideographs
            (0x4E00 <= $codepoint && 0x9FFF >= $codepoint)
            // CJK Unified Ideographs Extension A
            || (0x3400 <= $codepoint && 0x4DBF >= $codepoint)
            // CJK Compatibility Ideographs
            || (0xF900 <= $codepoint && 0xFAFF >= $codepoint)
            // Hiragana
            || (0x3040 <= $codepoint && 0x309F >= $codepoint)
            // Katakana
            || (0x30A0 <= $codepoint && 0x30FF >= $codepoint)
            // Katakana Phonetic Extensions
            || (0x31F0 <= $codepoint && 0x31FF >= $codepoint)
            // Hangul Syllables
            || (0xAC00 <= $codepoint && 0xD7AF >= $codepoint)
            // CJK Symbols and Punctuation (some)
            || (0x3000 <= $codepoint && 0x303F >= $codepoint)
            // Fullwidth ASCII variants
            || (0xFF01 <= $codepoint && 0xFF5E >= $codepoint)
            // Halfwidth and Fullwidth Forms
            || (0xFF00 <= $codepoint && 0xFFEF >= $codepoint);
    }

    /**
     * Whether a docblock marks what it documents as internal to the SDK.
     *
     * Only an `@internal` tag at the start of a docblock line counts, so prose or an inline tag that
     * mentions it does not. Internal classes, methods, constants and cases are left out of the API docs.
     *
     * @param  false|string $docComment The docblock, or false when there is none
     * @return bool         True when the docblock has an `@internal` tag
     */
    private function isInternal(string | false $docComment): bool
    {
        return false !== $docComment && 1 === preg_match('/^[\s\/*]*@internal(?![\w-])/m', $docComment);
    }

    /**
     * Load translation data for all available locales.
     *
     * @return array<string, array<string, mixed>>
     */
    private function loadTranslationData(): array
    {
        $translationsDir = $this->projectRoot . '/translations';

        if (! is_dir($translationsDir)) {
            return [];
        }

        $translations = [];
        $translationFiles = glob($translationsDir . '/messages.*.yaml');

        if (false === $translationFiles) {
            return [];
        }

        foreach ($translationFiles as $file) {
            $filename = basename($file);

            if (1 === preg_match(self::TRANSLATION_FILE_REGEX, $filename, $matches)) {
                [, $locale] = $matches;

                try {
                    $translations[$locale] = YamlParser::parseFile($file);
                } catch (ClientThrowable | Exception $e) {
                    fwrite(STDOUT, "Warning: Could not parse translation file {$file}: " . $e->getMessage() . "\n");
                }
            }
        }

        return $translations;
    }

    /**
     * Document a public method for its page, linking types relative to the page being written.
     *
     * @param  ReflectionMethod $method
     * @param  string           $namespace
     * @param  string           $currentFilePath
     * @return MethodDoc
     */
    private function methodDocumentation(ReflectionMethod $method, string $namespace, string $currentFilePath): array
    {
        $docComment = $this->docText($method->getDocComment());

        // Process parameters - validate against reflection
        $paramDescriptions = $this->validateAndExtractParameters($method);
        $parameters = [];

        foreach ($method->getParameters() as $param) {
            $paramName = $param->getName();
            $type = $this->getParameterType($param, $namespace, true, $currentFilePath);
            $parameters[] = [
                'name' => '$' . $paramName,
                'type' => $type,
                'typeDisplay' => $this->escapeTableCell($type),
                'nativeType' => $this->nativeType($param->getType(), $method),
                'documented' => null !== $this->extractParamTypeFromDocComment($docComment, $paramName),
                'description' => $paramDescriptions[$paramName] ?? '',
            ];
        }

        $returnType = $this->getReturnType($method, $namespace, true, $currentFilePath);

        return [
            'name' => $method->getName(),
            'signature' => $this->getMethodSignature($method),
            'description' => $this->extractDescriptionFromDocComment($docComment),
            'sourceLink' => $this->getMethodSourceLink($method),
            'examples' => $this->extractExamplesFromDocComment($docComment),
            'category' => $this->categorizeMethod($method),
            'parameters' => $parameters,
            'return' => [
                'type' => $returnType,
                'typeDisplay' => $this->escapeMarkdown($returnType),
                'nativeType' => $this->nativeType($method->getReturnType(), $method),
                'documented' => null !== $this->extractReturnTypeFromDocComment($docComment),
                'description' => $this->extractReturnDescription($docComment),
            ],
            'throws' => $this->extractThrowsFromDocComment($docComment, $namespace, $currentFilePath, $this->importsOf($method)),
            'inheritsDoc' => str_contains($docComment, '@inheritDoc'),
        ];
    }

    /**
     * Write a native type, naming the class that declares the method self.
     *
     * PHP 8.5 reads self in a type as the name of its class where earlier versions read self, so without this the
     * reference would depend on the PHP version that generates it.
     *
     * @param ?ReflectionType  $type
     * @param ReflectionMethod $method The method the type belongs to
     */
    private function nativeType(?ReflectionType $type, ReflectionMethod $method): string
    {
        $class = preg_quote($method->getDeclaringClass()->getName(), '/');

        return preg_replace("/(?<![\\w\\\\]){$class}(?![\\w\\\\])/", 'self', (string) $type) ?? (string) $type;
    }

    /**
     * Extract message keys from the Messages enum and organize them with their translations.
     *
     * @param  array<string, array<string, mixed>>                                           $translations
     * @return array<string, array<string, array{displayName: string, translation: string}>>
     */
    private function organizeMessageTranslations(array $translations): array
    {
        $organized = [];

        foreach (Messages::cases() as $case) {
            $messageKey = $case->value;
            $organized[$messageKey] = [];

            foreach ($translations as $locale => $data) {
                $value = $this->getNestedValue($data, $messageKey);

                if (null !== $value) {
                    $organized[$messageKey][$locale] = [
                        'displayName' => $this->getLocaleDisplayName($locale),
                        'translation' => $value,
                    ];
                }
            }
        }

        return $organized;
    }

    /**
     * Parse a separator row into individual cells.
     *
     * @param  string       $line Separator row line
     * @return list<string> Array of separator contents
     */
    private function parseSeparatorRow(string $line): array
    {
        // Remove leading/trailing |
        $line = trim($line, '| ');

        // Split by | and trim each cell
        $cells = array_map('trim', explode('|', $line));

        // Convert separator cells to simple dashes for processing
        return array_map(static fn (string $cell): string => str_repeat('-', max(3, strlen($cell))), $cells);
    }

    /**
     * Parse a table row into individual cells.
     *
     * @param  string       $line Table row line
     * @return list<string> Array of cell contents
     */
    private function parseTableRow(string $line): array
    {
        // Remove leading/trailing |
        $line = trim($line, '| ');

        // Split by unescaped | and trim each cell
        $cells = preg_split('/(?<!\\\\)\|/', $line);

        return array_map('trim', false === $cells ? [$line] : $cells);
    }

    /**
     * Remove the pages of classes and namespaces that are gone, and the directories that leaves empty.
     *
     * A Markdown file this run did not write is removed only when it is laid out like a generated page; any other is
     * named and kept.
     *
     * @throws RuntimeException When a page cannot be read or removed
     */
    private function removeStalePages(): void
    {
        $entries = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->outputDir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($entries as $_) {
            $path = $entries->getPathname();
            $page = $entries->getSubPathname();

            if ($entries->isDir()) {
                if (! (new FilesystemIterator($path))->valid()) {
                    rmdir($path);
                }

                continue;
            }

            if (! str_ends_with($path, '.md') || isset($this->writtenFiles[(int) fileinode($path)])) {
                continue;
            }

            $content = file_get_contents($path);

            if (false === $content) {
                throw new RuntimeException("Could not read {$path}.");
            }

            if (1 !== preg_match(self::GENERATED_PAGE, $content)) {
                fwrite(STDOUT, "Kept {$page}, which this generator did not write.\n");

                continue;
            }

            if (! unlink($path)) {
                throw new RuntimeException("Could not remove {$path}.");
            }

            fwrite(STDOUT, "Removed {$page}: nothing in the source has this page any more.\n");
        }
    }

    private function shortName(string $className): string
    {
        $separator = strrpos($className, '\\');

        return false === $separator ? $className : substr($className, $separator + 1);
    }

    /**
     * Split a type at a separator, leaving the separators inside its brackets alone.
     *
     * @param  string       $type
     * @param  string       $separator The one-character separator, | or ,
     * @return list<string>
     */
    private function splitType(string $type, string $separator): array
    {
        $parts = [];
        $part = '';
        $depth = 0;

        foreach (str_split($type) as $character) {
            if ($separator === $character && 0 === $depth) {
                $parts[] = trim($part);
                $part = '';

                continue;
            }

            $depth += match ($character) {
                '<', '(', '{', '[' => 1,
                '>', ')', '}', ']' => -1,
                default => 0,
            };
            $part .= $character;
        }

        return [...$parts, trim($part)];
    }

    /**
     * Read the text of each tag of one name, with the lines it continues on joined to its first.
     *
     * A tag runs to the next tag or the end of the docblock.
     *
     * @param  string       $docComment
     * @param  string       $tag        The tag without its @, for example param
     * @return list<string>
     */
    private function tagTexts(string $docComment, string $tag): array
    {
        $texts = [];
        $current = null;

        foreach ([...$this->docLines($docComment), '@end'] as $line) {
            if (1 === preg_match('/^@([\w-]+)(.*)$/', $line, $matches)) {
                if (null !== $current) {
                    $texts[] = trim($current);
                }

                $current = $tag === $matches[1] ? $matches[2] : null;
            } elseif (null !== $current && '' !== $line) {
                $current .= ' ' . $line;
            }
        }

        return $texts;
    }

    /**
     * Find the class each class-level template stands for on a class's page.
     *
     * That is the class its @extends or @implements names, as in IndexedCollection<StoreInterface>, or else the bound of
     * the template, as in T of ModelInterface.
     *
     * @param  ReflectionClass<object> $class
     * @return array<string, string>   Fully qualified class names, by template name
     */
    private function templatesOf(ReflectionClass $class): array
    {
        $ancestors = [$class, ...array_values($class->getInterfaces())];

        for ($parent = $class->getParentClass(); false !== $parent; $parent = $parent->getParentClass()) {
            $ancestors[] = $parent;
        }

        $templates = [];
        $names = [];

        foreach ($ancestors as $ancestor) {
            foreach ($this->tagTexts($this->docText($ancestor->getDocComment()), 'template') as $text) {
                if (1 === preg_match('/^(\w+)(?: of (\S+))?/', $text, $matches)) {
                    $names[$ancestor->getShortName()][] = $matches[1];

                    if (isset($matches[2])) {
                        $templates[$matches[1]] = $this->importsOf($ancestor)[$matches[2]] ?? $matches[2];
                    }
                }
            }
        }

        $docComment = $this->docText($class->getDocComment());

        foreach ([...$this->tagTexts($docComment, 'extends'), ...$this->tagTexts($docComment, 'implements')] as $text) {
            if (1 === preg_match('/^([\w\\\\]+)<(.+)>$/', $text, $matches)) {
                foreach ($this->splitType($matches[2], ',') as $position => $argument) {
                    $name = $names[$this->shortName($matches[1])][$position] ?? null;

                    if (null !== $name) {
                        $templates[$name] = ltrim($argument, '\\');
                    }
                }
            }
        }

        return $templates;
    }

    /**
     * Track subdirectories for each parent directory.
     *
     * @param array<string, list<string>> $subdirectories
     * @param string                      $directory
     *
     * @param-out array<string, list<string>> $subdirectories
     */
    private function trackSubdirectories(string $directory, array &$subdirectories): void
    {
        if ('' === $directory) {
            return;
        }

        $currentPath = '';

        foreach (explode('/', $directory) as $part) {
            // Track this as a subdirectory of its parent, the root for a top-level directory
            $parentPath = $currentPath;
            $currentPath .= ('' === $currentPath ? '' : '/') . $part;

            $children = $subdirectories[$parentPath] ?? [];

            if (! in_array($part, $children, true)) {
                $children[] = $part;
            }
            $subdirectories[$parentPath] = $children;
        }
    }

    /**
     * Truncate description text for table display, at the end of a word and outside a code span.
     *
     * @param ?string $description
     * @param int     $maxLength
     */
    private function truncateDescription(?string $description, int $maxLength): string
    {
        if (null === $description || '' === $description) {
            return '';
        }

        // Remove newlines and excessive whitespace
        $description = preg_replace('/\s+/', ' ', trim($description)) ?? '';

        if (mb_strlen($description) <= $maxLength) {
            return $description;
        }

        $start = mb_substr($description, 0, $maxLength - 2);
        $start = substr($start, 0, (int) strrpos($start, ' '));

        if (1 === substr_count($start, '`') % 2) {
            $start = substr($start, 0, (int) strrpos($start, '`'));
        }

        return rtrim($start, ' ,;:') . '...';
    }

    /**
     * Read the type a tag's text starts with, on one line and without the padding of a multi-line array shape.
     *
     * @param string $text The text after a tag such as @param or @return
     */
    private function typeOf(string $text): string
    {
        $type = trim(substr($text, 0, strlen($text) - strlen($this->withoutType($text))));

        return preg_replace(['/\s+/', '/([{(<]) /', '/,? ([})>])/'], [' ', '$1', '$1'], $type) ?? $type;
    }

    /**
     * Validate PHPDoc parameters match method signature and extract descriptions.
     *
     * @param  ReflectionMethod      $method
     * @return array<string, string>
     */
    private function validateAndExtractParameters(ReflectionMethod $method): array
    {
        $names = array_map(static fn (ReflectionParameter $p): string => $p->getName(), $method->getParameters());
        $descriptions = [];

        foreach ($this->tagTexts($this->docText($method->getDocComment()), 'param') as $text) {
            if (
                1 === preg_match('/^[&.]*\$(\w+)\s*(.*)$/', $this->withoutType($text), $matches)
                && in_array($matches[1], $names, true)
            ) {
                $descriptions[$matches[1]] = $matches[2];
            }
        }

        return $descriptions;
    }

    /**
     * Follow a path of keys into nested arrays to the string at its end.
     *
     * @param list<string> $keys
     * @param mixed        $node
     */
    private function valueAt(mixed $node, array $keys): ?string
    {
        if ([] === $keys) {
            return is_string($node) ? $node : null;
        }

        $key = $keys[0];

        if (! is_array($node) || ! array_key_exists($key, $node)) {
            return null;
        }

        return $this->valueAt($node[$key], array_slice($keys, 1));
    }

    /**
     * Fill the gaps in a class method's documentation from the interface method it implements.
     *
     * @param  MethodDoc $methodData
     * @param  MethodDoc $interfaceMethod
     * @return MethodDoc
     */
    private function withInterfaceDocumentation(array $methodData, array $interfaceMethod): array
    {
        // Use interface method description if class method doesn't have one
        if ('' === $methodData['description']) {
            $methodData['description'] = $interfaceMethod['description'];
        }

        // Merge parameter descriptions
        $parameters = [];

        foreach ($methodData['parameters'] as $parameter) {
            $parameters[] = $this->withInterfaceParameter($parameter, $interfaceMethod['parameters']);
        }
        $methodData['parameters'] = $parameters;

        // Use interface return type and description if class method doesn't have them
        ['type' => $methodData['return']['type'], 'typeDisplay' => $methodData['return']['typeDisplay']] = $this->inheritedType(
            $methodData['return'],
            $interfaceMethod['return'],
        );

        if ('' === $methodData['return']['description']) {
            $methodData['return']['description'] = $interfaceMethod['return']['description'];
        }

        $methodData['throws'] = $this->withInterfaceThrows($methodData, $interfaceMethod['throws']);

        // Inherit examples from interface if class method doesn't have any
        if ([] === $methodData['examples'] && [] !== $interfaceMethod['examples']) {
            $methodData['examples'] = $interfaceMethod['examples'];
        }

        // Mark as from interface for rendering
        if (isset($interfaceMethod['fromInterface'])) {
            $methodData['fromInterface'] = $interfaceMethod['fromInterface'];
        }

        return $methodData;
    }

    /**
     * Fill the gaps in a parameter's documentation from the interface method's parameter of the same name.
     *
     * @param  ParameterDoc       $parameter
     * @param  list<ParameterDoc> $interfaceParameters
     * @return ParameterDoc
     */
    private function withInterfaceParameter(array $parameter, array $interfaceParameters): array
    {
        foreach ($interfaceParameters as $interfaceParameter) {
            if ($interfaceParameter['name'] === $parameter['name']) {
                ['type' => $parameter['type'], 'typeDisplay' => $parameter['typeDisplay']] = $this->inheritedType(
                    $parameter,
                    $interfaceParameter,
                );

                if ('' === $parameter['description']) {
                    $parameter['description'] = $interfaceParameter['description'];
                }

                break;
            }
        }

        return $parameter;
    }

    /**
     * Add what the interface documents about a class method's exceptions.
     *
     * The interface's own exceptions are added only when the class documents none or inherits the documentation, so a
     * class that says it throws fewer is taken at its word.
     *
     * @param  MethodDoc       $methodData
     * @param  list<ThrowsDoc> $interfaceThrows
     * @return list<ThrowsDoc>
     */
    private function withInterfaceThrows(array $methodData, array $interfaceThrows): array
    {
        $throws = [];
        $inherited = array_column($interfaceThrows, 'description', 'typeDisplay');

        foreach ($methodData['throws'] as $throw) {
            if ('' === $throw['description']) {
                $throw['description'] = $inherited[$throw['typeDisplay']] ?? '';
            }

            $throws[] = $throw;
        }

        if ([] !== $throws && ! $methodData['inheritsDoc']) {
            return $throws;
        }

        $documented = array_column($throws, 'typeDisplay');

        foreach ($interfaceThrows as $throw) {
            if (! in_array($throw['typeDisplay'], $documented, true)) {
                $throws[] = $throw;
            }
        }

        return $throws;
    }

    /**
     * Put the classes the page's templates stand for in a documented type, except where the method declares its own.
     *
     * @param string $type
     * @param string $docComment The docblock of the method the type is in
     */
    private function withoutTemplates(string $type, string $docComment): string
    {
        foreach ($this->templates as $name => $class) {
            if (1 !== preg_match("/@template\\s+{$name}\\b/", $docComment)) {
                $type = preg_replace_callback("/(?<![\\w\\\\$'-]){$name}(?![\\w\\\\'-])/", static fn (): string => $class, $type) ?? $type;
            }
        }

        return $type;
    }

    /**
     * Drop the type a tag's text starts with, whatever spaces the type's brackets hold.
     *
     * @param string $text The text after a tag such as @param or @return
     */
    private function withoutType(string $text): string
    {
        return ltrim(preg_replace('/^' . self::TAG_TYPE . self::TAG_TYPE_PARTS . '/', '', $text) ?? $text);
    }

    /**
     * Write one page of the API reference.
     *
     * @param string $path
     * @param string $content
     *
     * @throws RuntimeException When the file cannot be written
     */
    private function writePage(string $path, string $content): void
    {
        if (false === file_put_contents($path, $content)) {
            throw new RuntimeException("Could not write {$path}.");
        }

        $this->writtenFiles[(int) fileinode($path)] = true;
    }
}
