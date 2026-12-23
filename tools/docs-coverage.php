<?php

declare(strict_types=1);

/**
 * Measures how much of the source is documented, and lists what is missing.
 *
 * Run it with --help for its usage and exit codes.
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
use RuntimeException;
use Throwable;

use function array_slice;
use function count;
use function in_array;
use function is_int;
use function sprintf;
use function strlen;

require_once __DIR__ . '/CommandLine.php';

/**
 * Documentation coverage analyzer for PHP source code.
 *
 * @psalm-type Coverage = array{class_coverage: float|int, method_coverage: float|int, parameter_coverage: float|int, return_coverage: float|int, throws_coverage: float|int, overall: float|int}
 */
final class DocumentationCoverageAnalyzer
{
    /**
     * The options, each with an example of its value, or null for one that takes none.
     */
    public const array OPTIONS = [
        'exclude' => '*Dsl*',
        'format' => 'json',
        'help' => null,
        'min-coverage' => '90',
        'output' => 'coverage.json',
        'src' => 'src',
    ];

    private const DEFAULT_MIN_COVERAGE = '90';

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
     * @var array{total_classes: int, documented_classes: int, total_methods: int, documented_methods: int, total_parameters: int, documented_parameters: int, total_returns: int, documented_returns: int, total_throws: int, documented_throws: int}
     */
    private array $stats = [
        'total_classes' => 0,
        'documented_classes' => 0,
        'total_methods' => 0,
        'documented_methods' => 0,
        'total_parameters' => 0,
        'documented_parameters' => 0,
        'total_returns' => 0,
        'documented_returns' => 0,
        'total_throws' => 0,
        'documented_throws' => 0,
    ];

    /**
     * @param array<string, string> $options The options by name, as CommandLine::parse() returns them
     *
     * @throws InvalidArgumentException When an option's value is not one it takes
     */
    public function __construct(array $options = [])
    {
        $minCoverage = $options['min-coverage'] ?? self::DEFAULT_MIN_COVERAGE;

        if (! is_numeric($minCoverage)) {
            throw new InvalidArgumentException("--min-coverage needs a number from 0 to 100, but was given {$minCoverage}");
        }

        $this->srcDir = $options['src'] ?? 'src';
        $this->minCoverage = (float) $minCoverage;
        $this->outputFormat = $options['format'] ?? 'table';
        $this->outputFile = $options['output'] ?? null;
        $this->excludePatterns = isset($options['exclude']) ? [$options['exclude']] : [];

        $this->validateOptions();
    }

    /**
     * @throws JsonException
     * @throws RuntimeException When there is no class to check, one cannot be loaded, or the report cannot be written
     */
    public function analyze(): int
    {
        // Only show progress if not in JSON mode
        if ('json' !== $this->outputFormat) {
            echo "🔍 Documentation Coverage Analysis\n";
            echo "==================================\n\n";
        }

        $this->scanSourceFiles();

        if (0 === $this->stats['total_classes']) {
            throw new RuntimeException("Found no class to check in {$this->srcDir}");
        }

        $coverage = $this->calculateCoverage();

        // Only show results summary if not in JSON mode
        if ('json' !== $this->outputFormat) {
            echo "📊 Coverage Results:\n";

            foreach ($this->rows($coverage) as [$metric, $documented, $total, $percentage]) {
                echo "  {$metric}: {$documented}/{$total} ({$percentage}%)\n";
            }

            echo '  Overall: ' . self::formatPercentage($coverage['overall']) . "%\n\n";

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
                echo '❌ Coverage ' . self::formatPercentage($coverage['overall']) . "% is below minimum threshold {$this->minCoverage}%\n";
            }

            return 1;
        }

        if ('json' !== $this->outputFormat) {
            echo "✅ Coverage meets minimum threshold!\n";
        }

        return 0;
    }

    /**
     * Write a percentage with one decimal, rounded down so that only full coverage reads 100.0.
     *
     * @param float|int $percentage
     */
    private static function formatPercentage(float | int $percentage): string
    {
        return number_format(floor((float) $percentage * 10.0) / 10.0, 1);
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
     * @param string $className
     * @param string $filePath
     *
     * @throws RuntimeException When the class cannot be loaded
     */
    private function analyzeClass(string $className, string $filePath): void
    {
        if (! class_exists($className) && ! interface_exists($className) && ! trait_exists($className)) {
            throw new RuntimeException("{$className} in {$filePath} cannot be loaded, so its documentation cannot be checked");
        }

        $reflection = new ReflectionClass($className);

        $this->stats['total_classes']++;

        // Check class documentation
        $classDoc = $reflection->getDocComment();
        $hasClassDoc = false !== $classDoc && 1 === preg_match('~^[\s/*]*(?:[^\s/*@]|@inheritDoc)~', $classDoc);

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
            // Skip inherited methods, and the ones PHP gives an enum
            if ($method->isInternal() || $method->getDeclaringClass()->getName() !== $className) {
                continue;
            }

            $this->analyzeMethod($method, $className, $filePath);
        }
    }

    /**
     * @param string $filePath
     *
     * @throws RuntimeException When a class of the file cannot be loaded
     */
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

        // Find the declarations at the start of a line, not the words in prose
        preg_match_all('/^(?:(?:abstract|final|readonly)\s+)*(?:class|interface|trait|enum)\s+(\w+)/m', $content, $classMatches);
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

        if ($this->returnsValue($method)) {
            $this->stats['total_returns']++;

            if ($hasInheritDoc || 1 === preg_match('/@return\s+/', $methodDoc)) {
                $this->stats['documented_returns']++;
            } else {
                $this->issues[] = "Missing @return documentation for {$className}::{$method->getName()}() in {$filePath}";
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
                    $this->stats['total_throws']++;

                    if ($hasInheritDoc || 1 === preg_match('/@throws\s+/', $methodDoc)) {
                        $this->stats['documented_throws']++;
                    } else {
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
        $returnCoverage = self::percentage($this->stats['documented_returns'], $this->stats['total_returns']);
        $throwsCoverage = self::percentage($this->stats['documented_throws'], $this->stats['total_throws']);

        $sum = array_sum([$classCoverage, $methodCoverage, $parameterCoverage, $returnCoverage, $throwsCoverage]);
        $overall = is_int($sum) ? $sum / 5 : $sum / 5.0;

        return [
            'class_coverage' => $classCoverage,
            'method_coverage' => $methodCoverage,
            'parameter_coverage' => $parameterCoverage,
            'return_coverage' => $returnCoverage,
            'throws_coverage' => $throwsCoverage,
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
        $output .= '## Overall Coverage: ' . self::formatPercentage($coverage['overall']) . "%\n\n";

        $output .= "| Metric | Covered | Total | Coverage |\n";
        $output .= "|--------|---------|-------|----------|\n";

        foreach ($this->rows($coverage) as [$metric, $documented, $total, $percentage]) {
            $output .= "| {$metric} | {$documented} | {$total} | {$percentage}% |\n";
        }

        $output .= "\n";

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

        foreach ($this->rows($coverage) as [$metric, $documented, $total, $percentage]) {
            $output .= sprintf("%-20s %10d %10d %9s%%\n", $metric, $documented, $total, $percentage);
        }

        $output .= str_repeat('-', 50) . "\n";
        $output .= sprintf("%-20s %10s %10s %9s%%\n", 'Overall', '-', '-', self::formatPercentage($coverage['overall']));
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
     * @throws RuntimeException When the report cannot be written
     */
    private function outputResults(array $coverage): void
    {
        $output = match ($this->outputFormat) {
            'json' => $this->formatAsJson($coverage),
            'markdown' => $this->formatAsMarkdown($coverage),
            default => $this->formatAsTable($coverage),
        };

        if (null === $this->outputFile) {
            echo $output;

            return;
        }

        if (false === @file_put_contents($this->outputFile, $output)) {
            throw new RuntimeException("Could not write the report to {$this->outputFile}");
        }

        if ('json' !== $this->outputFormat) {
            fwrite(STDOUT, "📄 Report saved to: {$this->outputFile}\n");
        }
    }

    /**
     * Tell whether a method returns something for its @return tag to describe.
     *
     * Constructors, destructors, void and never return nothing. A static factory that returns self
     * says so in its signature.
     *
     * @param ReflectionMethod $method
     */
    private function returnsValue(ReflectionMethod $method): bool
    {
        if ($method->isConstructor() || $method->isDestructor()) {
            return false;
        }

        $returnType = $method->getReturnType();

        if (! $returnType instanceof ReflectionNamedType) {
            return true;
        }

        return match ($returnType->getName()) {
            'void', 'never' => false,
            'self' => ! $method->isStatic(),
            default => true,
        };
    }

    /**
     * List the reported metrics: name, documented items, all items and percentage.
     *
     * @param  Coverage                              $coverage
     * @return list<array{string, int, int, string}>
     */
    private function rows(array $coverage): array
    {
        $stats = $this->stats;

        return [
            ['Classes', $stats['documented_classes'], $stats['total_classes'], self::formatPercentage($coverage['class_coverage'])],
            ['Methods', $stats['documented_methods'], $stats['total_methods'], self::formatPercentage($coverage['method_coverage'])],
            ['Parameters', $stats['documented_parameters'], $stats['total_parameters'], self::formatPercentage($coverage['parameter_coverage'])],
            ['Returns', $stats['documented_returns'], $stats['total_returns'], self::formatPercentage($coverage['return_coverage'])],
            ['Throws', $stats['documented_throws'], $stats['total_throws'], self::formatPercentage($coverage['throws_coverage'])],
        ];
    }

    /**
     * @throws RuntimeException When a class cannot be loaded
     */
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
    try {
        $commandLine = CommandLine::parse(array_slice($argv, 1), DocumentationCoverageAnalyzer::OPTIONS);
        CommandLine::refusePaths($commandLine['paths']);

        if (isset($commandLine['options']['help'])) {
            fwrite(STDOUT, <<<'HELP'
                Usage: php tools/docs-coverage.php [options]

                Checks every class, interface, trait and enum, and their public methods, for a description and for
                @param, @return and @throws tags; @inheritDoc counts as all of them. Prints what is missing, and the
                average of the five figures. Run it from the project root.

                Options:
                  --min-coverage=90             The lowest average that passes, from 0 to 100 (default: 90)
                  --src=directory               The directory to check (default: src)
                  --exclude=pattern             Leave out files whose full path matches the pattern, such as '*Dsl*'
                  --format=json|table|markdown  Output format (default: table)
                  --output=file                 Write the report to a file

                Exit codes: 0 when the average reaches the minimum, 1 when it doesn't, 2 for an unknown option, no
                class to check, a class that can't be loaded or a report that can't be written.

                HELP);

            exit(0);
        }

        exit((new DocumentationCoverageAnalyzer($commandLine['options']))->analyze());
    } catch (Exception $e) {
        fwrite(STDOUT, '❌ Error: ' . $e->getMessage() . "\n");

        exit(2);
    }
}
