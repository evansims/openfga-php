<?php

declare(strict_types=1);

/**
 * Documentation Coverage Analyzer for OpenFGA PHP SDK.
 *
 * This tool analyzes PHP source code to identify documentation gaps and ensure
 * comprehensive API documentation coverage. It's designed to align with our
 * code quality standards and linting tools (Rector, PHP-CS-Fixer).
 *
 * Features:
 * - Scans all public methods and classes
 * - Recognizes @inheritDoc as valid documentation (per CLAUDE.md guidelines)
 * - Skips @return documentation for void methods (removed by linters)
 * - Identifies missing @param, @throws tags where meaningful
 * - Generates realistic coverage reports
 * - Aligns with interface-first design patterns
 *
 * Usage:
 *   php tools/docs-coverage.php [options]
 *
 * Options:
 *   --format=json|table|markdown  Output format (default: table)
 *   --min-coverage=90            Minimum coverage threshold (default: 90)
 *   --output=file.txt            Save report to file
 *   --exclude=pattern            Exclude files matching pattern
 *
 * Exit codes:
 *   0 - Coverage meets minimum threshold
 *   1 - Coverage below threshold
 *   2 - Tool error or configuration issue
 */

namespace OpenFGA\Tools;

// Load Composer autoloader to enable reflection
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}

use Exception;
use InvalidArgumentException;
use JsonException;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use RegexIterator;
use Throwable;

use function array_slice;
use function count;
use function in_array;
use function is_int;
use function sprintf;
use function strlen;

/**
 * Documentation coverage analyzer for PHP source code.
 *
 * @psalm-type Coverage = array{class_coverage: float|int, method_coverage: float|int, parameter_coverage: float|int, overall: float|int}
 */
final class DocumentationCoverageAnalyzer
{
    private const DEFAULT_MIN_COVERAGE = 90.0;

    private const OUTPUT_FORMATS = ['json', 'table', 'markdown'];

    /**
     * @var list<string>
     */
    private readonly array $excludePatterns;

    private readonly float $minCoverage;

    private readonly ?string $outputFile;

    private readonly string $outputFormat;

    private readonly string $srcDir;

    /**
     * @var list<string>
     */
    private array $issues = [];

    /**
     * @var array{total_classes: int, documented_classes: int, total_methods: int, documented_methods: int, total_parameters: int, documented_parameters: int, missing_returns: int, missing_throws: int}
     */
    private array $stats = [
        'total_classes' => 0,
        'documented_classes' => 0,
        'total_methods' => 0,
        'documented_methods' => 0,
        'total_parameters' => 0,
        'documented_parameters' => 0,
        'missing_returns' => 0,
        'missing_throws' => 0,
    ];

    /**
     * @param array<string, string|true> $options
     *
     * @throws InvalidArgumentException When an option is out of range or needs a value it lacks
     */
    public function __construct(array $options = [])
    {
        $exclude = self::stringOption($options, 'exclude');

        $this->srcDir = self::stringOption($options, 'src') ?? 'src';
        $this->minCoverage = (float) ($options['min-coverage'] ?? self::DEFAULT_MIN_COVERAGE);
        $this->outputFormat = self::stringOption($options, 'format') ?? 'table';
        $this->outputFile = self::stringOption($options, 'output');
        $this->excludePatterns = null !== $exclude ? [$exclude] : [];

        $this->validateOptions();
    }

    /**
     * @throws JsonException
     */
    public function analyze(): int
    {
        // Only show progress if not in JSON mode
        if ('json' !== $this->outputFormat) {
            echo "🔍 Documentation Coverage Analysis\n";
            echo "==================================\n\n";
        }

        $this->scanSourceFiles();
        $coverage = $this->calculateCoverage();

        // Only show results summary if not in JSON mode
        if ('json' !== $this->outputFormat) {
            echo "📊 Coverage Results:\n";
            echo "  Classes: {$this->stats['documented_classes']}/{$this->stats['total_classes']} (" . number_format($coverage['class_coverage'], 1) . "%)\n";
            echo "  Methods: {$this->stats['documented_methods']}/{$this->stats['total_methods']} (" . number_format($coverage['method_coverage'], 1) . "%)\n";
            echo "  Parameters: {$this->stats['documented_parameters']}/{$this->stats['total_parameters']} (" . number_format($coverage['parameter_coverage'], 1) . "%)\n";
            echo '  Overall: ' . number_format($coverage['overall'], 1) . "%\n\n";

            if ([] !== $this->issues) {
                echo "⚠️  Documentation Issues Found:\n";

                foreach ($this->issues as $issue) {
                    echo "  - {$issue}\n";
                }
                echo "\n";
            }
        }

        $this->outputResults($coverage);

        if ($coverage['overall'] < $this->minCoverage) {
            if ('json' !== $this->outputFormat) {
                echo '❌ Coverage ' . number_format($coverage['overall'], 1) . "% is below minimum threshold {$this->minCoverage}%\n";
            }

            return 1;
        }

        if ('json' !== $this->outputFormat) {
            echo "✅ Coverage meets minimum threshold!\n";
        }

        return 0;
    }

    /**
     * Give the share of documented items as a percentage, or 100 when there is nothing to document.
     *
     * @param int $documented
     * @param int $total
     */
    private static function percentage(int $documented, int $total): float | int
    {
        if (0 >= $total) {
            return 100;
        }

        $ratio = $documented / $total;

        return is_int($ratio) ? $ratio * 100 : $ratio * 100.0;
    }

    /**
     * Read an option that needs a value, such as --format=json.
     *
     * @param array<string, string|true> $options
     * @param string                     $name
     *
     * @throws InvalidArgumentException When the option is given without a value, as in --format json
     */
    private static function stringOption(array $options, string $name): ?string
    {
        $value = $options[$name] ?? null;

        if (true === $value) {
            $example = match ($name) {
                'exclude' => 'Internal',
                'format' => 'json',
                'output' => 'coverage.json',
                'src' => 'src',
                default => 'value',
            };

            throw new InvalidArgumentException("--{$name} needs a value, as in --{$name}={$example}");
        }

        return $value;
    }

    private function analyzeClass(string $className, string $filePath): void
    {
        // Class might not be autoloadable, skip
        if (! class_exists($className) && ! interface_exists($className) && ! trait_exists($className)) {
            return;
        }

        $reflection = new ReflectionClass($className);

        $this->stats['total_classes']++;

        // Check class documentation
        $classDoc = $reflection->getDocComment();
        $hasClassDoc = false !== $classDoc && '' !== trim(str_replace(['/**', '*/', '*'], '', $classDoc));

        if ($hasClassDoc) {
            $this->stats['documented_classes']++;
        } else {
            // Allow certain patterns to have minimal documentation requirements:
            // - Enum classes (generally self-documenting)
            // - Exception classes (often standard patterns)
            // - Simple value objects with clear names
            // - Test support classes (in tests/Support/)
            $isEnum = $reflection->isEnum();
            $isException = $reflection->isSubclassOf(Throwable::class);
            $isTestSupport = str_contains($filePath, 'tests/Support/');

            if (! $isEnum && ! $isException && ! $isTestSupport) {
                $this->issues[] = "Missing class documentation: {$className} in {$filePath}";
            } else {
                // Count as documented since these are typically self-documenting
                $this->stats['documented_classes']++;
            }
        }

        // Analyze public methods
        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            // Skip inherited methods
            if ($method->getDeclaringClass()->getName() !== $className) {
                continue;
            }

            $this->analyzeMethod($method, $className, $filePath);
        }
    }

    private function analyzeFile(string $filePath): void
    {
        $content = file_get_contents($filePath);

        if (false === $content) {
            return;
        }

        $workingDirectory = getcwd();
        $relativePath = false === $workingDirectory ? $filePath : str_replace($workingDirectory . '/', '', $filePath);

        if ('json' !== $this->outputFormat) {
            echo "Analyzing: {$relativePath}\n";
        }

        // Extract namespace and class name
        if (1 === preg_match('/namespace\s+([^;]+);/', $content, $namespaceMatches)) {
            $namespace = trim($namespaceMatches[1]);
        } else {
            return; // Skip files without namespace
        }

        // Find all class/interface definitions
        preg_match_all('/(?:class|interface|trait)\s+(\w+)/', $content, $classMatches);
        $classNames = $classMatches[1] ?? [];

        foreach ($classNames as $className) {
            $fullClassName = $namespace . '\\' . $className;
            $this->analyzeClass($fullClassName, $relativePath);
        }
    }

    private function analyzeMethod(ReflectionMethod $method, string $className, string $filePath): void
    {
        $this->stats['total_methods']++;

        $methodDoc = $method->getDocComment();
        $hasMethodDoc = false !== $methodDoc && '' !== trim(str_replace(['/**', '*/', '*'], '', $methodDoc));

        if (! $hasMethodDoc) {
            $methodName = $method->getName();

            // Check if this method has the #[Override] attribute
            $hasOverrideAttribute = false;

            foreach ($method->getAttributes() as $attribute) {
                if ('Override' === $attribute->getName()) {
                    $hasOverrideAttribute = true;

                    break;
                }
            }

            // Skip documentation requirements for test support classes
            $isTestSupport = str_contains($filePath, 'tests/Support/');

            if ($isTestSupport) {
                $this->stats['documented_methods']++;

                return;
            }

            // For constructors with only dependency injection (no complex logic),
            // documentation may be less critical if the class itself is well-documented
            if ('__construct' === $methodName) {
                $reflection = $method->getDeclaringClass();

                // Check if the class has good documentation
                $classDoc = $reflection->getDocComment();
                $hasGoodClassDoc = false !== $classDoc && 50 < strlen(trim(str_replace(['/**', '*/', '*'], '', $classDoc)));

                // Check if all constructor parameters are typed dependencies (likely DI)
                $allParamsAreTypedDependencies = true;

                foreach ($method->getParameters() as $param) {
                    $type = $param->getType();

                    if (! $type instanceof ReflectionNamedType || $type->isBuiltin()) {
                        $allParamsAreTypedDependencies = false;

                        break;
                    }
                }

                // For internal/utility classes with simple DI constructors, be more lenient
                $isInternalUtility = str_contains($filePath, '/Network/')
                                    || str_contains($filePath, '/Services/')
                                    || $reflection->isFinal();

                if ($hasGoodClassDoc && $allParamsAreTypedDependencies && $isInternalUtility) {
                    $this->stats['documented_methods']++;

                    return;
                }
            }

            // Methods with #[Override] attribute implementing interfaces should have at least @inheritDoc
            if ($hasOverrideAttribute) {
                $this->issues[] = "Missing @inheritDoc documentation for overridden method: {$className}::{$methodName}() in {$filePath}";
            } else {
                $this->issues[] = "Missing method documentation: {$className}::{$methodName}() in {$filePath}";
            }

            return;
        }

        $this->stats['documented_methods']++;

        // Check if method uses @inheritDoc, which means it inherits documentation from interface/parent
        $hasInheritDoc = 1 === preg_match('/@inheritDoc/', $methodDoc);

        // For very simple getter methods that just return a property, be more lenient
        $methodName = $method->getName();
        $isSimpleGetter = str_starts_with($methodName, 'get') || str_starts_with($methodName, 'is') || str_starts_with($methodName, 'has');

        if ($isSimpleGetter && ! $hasInheritDoc) {
            // Check if this is likely a trivial getter by examining the method
            try {
                $methodLines = $this->getMethodBodyLines($method);
                $methodBody = implode("\n", $methodLines);

                // Pattern for simple getters that just return a property
                $trivialGetterPatterns = [
                    '/^\s*return\s+\$this->\w+;\s*$/s',  // return $this->property;
                    '/^\s*return\s+\$this->\w+\s*\?\?\s*\w+;\s*$/s',  // return $this->property ?? default;
                    '/^\s*return\s+\$this->\w+\s*===?\s*\w+;\s*$/s',  // return $this->property === value;
                ];

                $isTrivialGetter = false;

                foreach ($trivialGetterPatterns as $pattern) {
                    if (1 === preg_match($pattern, $methodBody)) {
                        $isTrivialGetter = true;

                        break;
                    }
                }

                // Skip detailed documentation requirements for trivial getters in value objects
                $reflection = $method->getDeclaringClass();
                $isValueObject = $reflection->isFinal() || str_contains($method->getDeclaringClass()->getName(), 'Model');

                if ($isTrivialGetter && $isValueObject) {
                    // Don't report as missing if it's a trivial getter
                    return;
                }
            } catch (Exception) {
                // If we can't analyze the method body, continue with normal checks
            }
        }

        // Check parameter documentation
        foreach ($method->getParameters() as $parameter) {
            $this->stats['total_parameters']++;

            $paramName = $parameter->getName();
            // Check for regular parameter documentation or variadic parameter documentation
            $regularParamPattern = '/@param\s+[^\s]+(?:\s+[^\s]+)*\s+\$' . preg_quote($paramName, '/') . '(?:\s|$)/';
            $variadicParamPattern = '/@param\s+[^\s]+(?:\s+[^\s]+)*\s+\.\.\.\$' . preg_quote($paramName, '/') . '(?:\s|$)/';
            $hasParamDoc = 1 === preg_match($regularParamPattern, $methodDoc) || 1 === preg_match($variadicParamPattern, $methodDoc);

            if ($hasParamDoc || $hasInheritDoc) {
                $this->stats['documented_parameters']++;
            } else {
                $this->issues[] = "Missing @param documentation for \${$paramName} in {$className}::{$method->getName()}() in {$filePath}";
            }
        }

        // Check return documentation - but only if it would be meaningful
        // Skip @return documentation checks for:
        // 1. void methods (useless @return void tags are removed by linters)
        // 2. __construct methods (constructors don't need @return documentation)
        // 3. methods with @inheritDoc (inherit return documentation from interface)
        if (! $hasInheritDoc && '__construct' !== $method->getName()) {
            $returnType = $method->getReturnType();
            $needsReturnDoc = true;

            // Don't require @return documentation for:
            // 1. void methods (Rector/PHP-CS-Fixer remove these)
            // 2. Methods with explicit return type that matches the class (like static factory methods)
            if (null !== $returnType) {
                $returnTypeName = $returnType instanceof ReflectionNamedType
                    ? $returnType->getName()
                    : (string) $returnType;

                if ('void' === $returnTypeName) {
                    $needsReturnDoc = false;
                }

                // For static factory methods that return 'self', the return type is clear from signature
                if ('self' === $returnTypeName && $method->isStatic()) {
                    $needsReturnDoc = false;
                }
            }

            if ($needsReturnDoc) {
                $hasReturnDoc = 1 === preg_match('/@return\s+/', $methodDoc);

                if (! $hasReturnDoc) {
                    $this->stats['missing_returns']++;
                    $this->issues[] = "Missing @return documentation for {$className}::{$method->getName()}() in {$filePath}";
                }
            }
        }

        // Check for @throws documentation if method can throw exceptions
        // Only check files that exist and contain the method body
        $sourceFile = $method->getFileName();

        if (false !== $sourceFile && file_exists($sourceFile)) {
            $methodStartLine = $method->getStartLine();
            $methodEndLine = $method->getEndLine();

            // Extract just the method body for more accurate detection
            $lines = false !== $methodStartLine && false !== $methodEndLine ? file($sourceFile) : false;

            if (false !== $lines && false !== $methodStartLine && false !== $methodEndLine) {
                $methodLines = array_slice($lines, $methodStartLine - 1, $methodEndLine - $methodStartLine + 1);
                $methodBody = implode('', $methodLines);

                // Look for explicit throws in the method body (not just comments or docblocks)
                if (1 === preg_match('/throw\s+new\s+/', $methodBody)) {
                    $hasThrowsDoc = 1 === preg_match('/@throws\s+/', $methodDoc);

                    if (! $hasThrowsDoc && ! $hasInheritDoc) {
                        $this->stats['missing_throws']++;
                        $this->issues[] = "Missing @throws documentation for {$className}::{$method->getName()}() in {$filePath}";
                    }
                }
            }
        }
    }

    /**
     * @return Coverage
     */
    private function calculateCoverage(): array
    {
        $classCoverage = self::percentage($this->stats['documented_classes'], $this->stats['total_classes']);
        $methodCoverage = self::percentage($this->stats['documented_methods'], $this->stats['total_methods']);
        $parameterCoverage = self::percentage($this->stats['documented_parameters'], $this->stats['total_parameters']);

        $sum = array_sum([$classCoverage, $methodCoverage, $parameterCoverage]);
        $overall = is_int($sum) ? $sum / 3 : $sum / 3.0;

        return [
            'class_coverage' => $classCoverage,
            'method_coverage' => $methodCoverage,
            'parameter_coverage' => $parameterCoverage,
            'overall' => $overall,
        ];
    }

    /**
     * @param Coverage $coverage
     *
     * @throws JsonException
     */
    private function formatAsJson(array $coverage): string
    {
        return json_encode([
            'coverage' => $coverage,
            'stats' => $this->stats,
            'issues' => $this->issues,
            'timestamp' => date('c'),
        ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
    }

    /**
     * @param Coverage $coverage
     */
    private function formatAsMarkdown(array $coverage): string
    {
        $output = "# Documentation Coverage Report\n\n";
        $output .= 'Generated: ' . date('Y-m-d H:i:s') . "\n\n";
        $output .= '## Overall Coverage: ' . number_format($coverage['overall'], 1) . "%\n\n";

        $output .= "| Metric | Covered | Total | Coverage |\n";
        $output .= "|--------|---------|-------|----------|\n";
        $output .= "| Classes | {$this->stats['documented_classes']} | {$this->stats['total_classes']} | " . number_format($coverage['class_coverage'], 1) . "% |\n";
        $output .= "| Methods | {$this->stats['documented_methods']} | {$this->stats['total_methods']} | " . number_format($coverage['method_coverage'], 1) . "% |\n";
        $output .= "| Parameters | {$this->stats['documented_parameters']} | {$this->stats['total_parameters']} | " . number_format($coverage['parameter_coverage'], 1) . "% |\n\n";

        if ([] !== $this->issues) {
            $output .= "## Issues to Address\n\n";

            foreach (array_slice($this->issues, 0, 20) as $issue) {
                $output .= "- {$issue}\n";
            }

            if (20 < count($this->issues)) {
                $output .= "\n... and " . (count($this->issues) - 20) . " more issues\n";
            }
        }

        return $output;
    }

    /**
     * @param Coverage $coverage
     */
    private function formatAsTable(array $coverage): string
    {
        $output = "\n📋 Documentation Coverage Report\n";
        $output .= str_repeat('=', 50) . "\n\n";

        $output .= sprintf("%-20s %10s %10s %10s\n", 'Metric', 'Covered', 'Total', 'Coverage');
        $output .= str_repeat('-', 50) . "\n";
        $output .= sprintf("%-20s %10d %10d %9.1f%%\n", 'Classes', $this->stats['documented_classes'], $this->stats['total_classes'], $coverage['class_coverage']);
        $output .= sprintf("%-20s %10d %10d %9.1f%%\n", 'Methods', $this->stats['documented_methods'], $this->stats['total_methods'], $coverage['method_coverage']);
        $output .= sprintf("%-20s %10d %10d %9.1f%%\n", 'Parameters', $this->stats['documented_parameters'], $this->stats['total_parameters'], $coverage['parameter_coverage']);
        $output .= str_repeat('-', 50) . "\n";
        $output .= sprintf("%-20s %10s %10s %9.1f%%\n", 'Overall', '-', '-', $coverage['overall']);
        $output .= "\n";

        if ([] !== $this->issues) {
            $output .= "Issues to address:\n";
            $output .= '- ' . implode("\n- ", array_slice($this->issues, 0, 10)) . "\n";

            if (10 < count($this->issues)) {
                $output .= '... and ' . (count($this->issues) - 10) . " more issues\n";
            }
        }

        return $output;
    }

    /**
     * @param  ReflectionMethod $method
     * @return list<string>
     */
    private function getMethodBodyLines(ReflectionMethod $method): array
    {
        $sourceFile = $method->getFileName();

        if (false === $sourceFile || ! file_exists($sourceFile)) {
            return [];
        }

        $startLine = $method->getStartLine();
        $endLine = $method->getEndLine();

        if (false === $startLine || false === $endLine) {
            return [];
        }

        $lines = file($sourceFile);

        if (false === $lines) {
            return [];
        }

        $methodLines = array_slice($lines, $startLine - 1, $endLine - $startLine + 1);

        // Find the opening brace and return only the body
        $bodyStarted = false;
        $braceCount = 0;
        $bodyLines = [];

        foreach ($methodLines as $line) {
            $bracePosition = strpos($line, '{');

            if (! $bodyStarted && false !== $bracePosition) {
                $bodyStarted = true;
                $braceCount++;
                // If there's content after the opening brace on the same line, include it
                $afterBrace = substr($line, $bracePosition + 1);

                if ('' !== trim($afterBrace)) {
                    $bodyLines[] = $afterBrace;
                }

                continue;
            }

            if ($bodyStarted) {
                $braceCount += substr_count($line, '{');
                $braceCount -= substr_count($line, '}');

                if (0 >= $braceCount) {
                    // Don't include the closing brace line
                    break;
                }

                $bodyLines[] = $line;
            }
        }

        return $bodyLines;
    }

    /**
     * @param Coverage $coverage
     *
     * @throws JsonException
     */
    private function outputResults(array $coverage): void
    {
        $output = match ($this->outputFormat) {
            'json' => $this->formatAsJson($coverage),
            'markdown' => $this->formatAsMarkdown($coverage),
            default => $this->formatAsTable($coverage),
        };

        $outputFile = $this->outputFile;

        if (null !== $outputFile && '' !== $outputFile) {
            file_put_contents($outputFile, $output);
            fwrite(STDOUT, "📄 Report saved to: {$outputFile}\n");
        } else {
            echo $output;
        }
    }

    private function scanSourceFiles(): void
    {
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($this->srcDir));
        $phpFiles = new RegexIterator($iterator, '/\.php$/');

        foreach ($phpFiles as $_) {
            $filePath = $iterator->getRealPath();

            if (false === $filePath) {
                continue;
            }

            // Skip excluded patterns
            $skip = false;

            foreach ($this->excludePatterns as $pattern) {
                if (fnmatch($pattern, $filePath)) {
                    $skip = true;

                    break;
                }
            }

            if (! $skip) {
                $this->analyzeFile($filePath);
            }
        }
    }

    /**
     * @throws InvalidArgumentException When an option is out of range
     */
    private function validateOptions(): void
    {
        if (! is_dir($this->srcDir)) {
            throw new InvalidArgumentException("Source directory '{$this->srcDir}' does not exist");
        }

        if (! in_array($this->outputFormat, self::OUTPUT_FORMATS, true)) {
            throw new InvalidArgumentException('Invalid output format. Use: ' . implode(', ', self::OUTPUT_FORMATS));
        }

        if (0 > $this->minCoverage || 100 < $this->minCoverage) {
            throw new InvalidArgumentException('Minimum coverage must be between 0 and 100');
        }
    }
}

// CLI execution
if (isset($argv[0]) && 'docs-coverage.php' === basename($argv[0])) {
    $options = [];

    // Parse command line arguments
    foreach ($argv as $arg) {
        if (str_starts_with($arg, '--')) {
            [$key, $value] = explode('=', substr($arg, 2), 2) + [null, true];
            $options[$key] = $value;
        }
    }

    try {
        $analyzer = new DocumentationCoverageAnalyzer($options);

        exit($analyzer->analyze());
    } catch (Exception $e) {
        fwrite(STDOUT, '❌ Error: ' . $e->getMessage() . "\n");

        exit(2);
    }
}
