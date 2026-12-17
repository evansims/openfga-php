<?php

declare(strict_types=1);

/**
 * Vale Documentation Linter Tool
 *
 * This tool uses Vale to lint documentation files for style consistency.
 * It provides a standardized way to check documentation quality across
 * the OpenFGA PHP SDK project using Google and Microsoft writing style guides.
 *
 * The tool automatically excludes the docs/API directory since it contains
 * auto-generated documentation that is already covered by linting the source files.
 * It also filters out common false positives that aren't relevant for code documentation.
 *
 * Usage:
 *   php tools/docs-lint.php [path]
 *
 * Examples:
 *   php tools/docs-lint.php                    # Lint all documentation (excludes docs/API)
 *   php tools/docs-lint.php README.md          # Lint specific file
 *   php tools/docs-lint.php docs/              # Lint docs directory (excludes docs/API)
 *
 * Exit codes:
 *   0 - No issues found
 *   1 - Style issues found (warnings and errors both fail; .vale.ini hides suggestions)
 *   2 - Vale not found or configuration error
 */

/**
 * Vale documentation linter wrapper.
 */
final class ValeLinter
{
    /**
     * Default paths to lint when no arguments provided.
     */
    private const array DEFAULT_PATHS = [
        'README.md',
        'CHANGELOG.md', 
        'CLAUDE.md',
        'docs/',
    ];

    /**
     * Vale configuration file path.
     */
    private const string VALE_CONFIG = '.vale.ini';

    /**
     * Main execution method.
     *
     * @param list<string> $arguments
     */
    public function run(array $arguments): int
    {
        echo "🔍 Vale Documentation Linter\n";
        echo "============================\n\n";

        if (!$this->checkValeInstallation()) {
            return 2;
        }

        if (!$this->checkConfiguration()) {
            return 2;
        }

        $paths = $this->determinePaths($arguments);
        $filteredPaths = $this->filterPaths($paths);
        
        fwrite(STDOUT, "Linting paths: " . implode(', ', $paths) . "\n");
        
        // Show if we're excluding API docs
        if (in_array('docs/', $paths, true) || in_array('docs', $paths, true)) {
            echo "Note: Excluding docs/API directory (auto-generated content)\n";
        }
        
        echo "\n";

        return $this->executeVale($filteredPaths);
    }

    /**
     * Check if Vale is installed and accessible.
     */
    private function checkValeInstallation(): bool
    {
        $output = [];
        $returnCode = 0;
        
        exec('which vale 2>/dev/null', $output, $returnCode);
        
        if ($returnCode !== 0) {
            echo "❌ Error: Vale is not installed or not in PATH.\n";
            echo "   Please install Vale: https://vale.sh/docs/vale-cli/installation/\n";
            return false;
        }

        // Get Vale version
        exec('vale --version 2>/dev/null', $versionOutput);
        echo "✅ Vale found: " . ($versionOutput[0] ?? 'unknown version') . "\n";
        
        return true;
    }

    /**
     * Check if Vale configuration exists and is valid.
     */
    private function checkConfiguration(): bool
    {
        if (!file_exists(self::VALE_CONFIG)) {
            echo "❌ Error: Vale configuration file not found: " . self::VALE_CONFIG . "\n";
            echo "   Please create a .vale.ini configuration file.\n";
            return false;
        }

        echo "✅ Vale configuration found: " . self::VALE_CONFIG . "\n";

        // Check if styles directory exists
        $config = parse_ini_file(self::VALE_CONFIG, true, INI_SCANNER_RAW);
        $stylesPath = is_array($config) && is_string($config['StylesPath'] ?? null) ? $config['StylesPath'] : 'styles';
        
        if (!is_dir($stylesPath)) {
            echo "❌ Error: Styles directory not found: $stylesPath\n";
            echo "   Please ensure the styles directory exists and contains Vale style packages.\n";
            return false;
        }

        echo "✅ Styles directory found: $stylesPath\n";
        
        return true;
    }

    /**
     * Determine which paths to lint based on arguments.
     *
     * @param list<string> $arguments
     *
     * @return list<string>
     */
    private function determinePaths(array $arguments): array
    {
        // Remove script name from arguments
        array_shift($arguments);

        if ([] === $arguments) {
            return self::DEFAULT_PATHS;
        }

        // Validate provided paths exist
        $validPaths = [];
        foreach ($arguments as $path) {
            if (file_exists($path) || $this->isGlobPattern($path)) {
                $validPaths[] = $path;
            } else {
                fwrite(STDOUT, "⚠️  Warning: Path not found, skipping: $path\n");
            }
        }

        return [] === $validPaths ? self::DEFAULT_PATHS : $validPaths;
    }

    /**
     * Check if a path is a glob pattern.
     */
    private function isGlobPattern(string $path): bool
    {
        return str_contains($path, '*') || str_contains($path, '?') || str_contains($path, '[');
    }

    /**
     * Execute Vale on the specified paths.
     *
     * @param array<int, string> $paths
     */
    private function executeVale(array $paths): int
    {
        $pathsString = implode(' ', array_map(escapeshellarg(...), $paths));
        $command = "vale --config=" . escapeshellarg(self::VALE_CONFIG) . " --output=line $pathsString";
        
        fwrite(STDOUT, "Executing: $command\n\n");
        
        $output = [];
        $returnCode = 0;
        
        exec($command . ' 2>&1', $output, $returnCode);
        
        if ([] === $output) {
            echo "✅ No documentation style issues found!\n";
            return 0;
        }

        // Filter out false positives before displaying
        $filteredOutput = $this->filterFalsePositives($output);
        $filteredCount = count($output) - count($filteredOutput);
        
        if ($filteredCount > 0) {
            echo "ℹ️  Filtered out $filteredCount false positive(s)\n\n";
        }
        
        if ([] === $filteredOutput) {
            echo "✅ No documentation style issues found (after filtering false positives)!\n";
            return 0;
        }

        $this->displayResults($filteredOutput);

        return max($returnCode, 1);
    }

    /**
     * Filter paths to exclude auto-generated documentation.
     *
     * @param list<string> $paths
     *
     * @return array<int, string>
     */
    private function filterPaths(array $paths): array
    {
        $filteredPaths = [];
        
        foreach ($paths as $path) {
            // If the path is specifically the docs directory, replace it with individual subdirectories
            if ($path === 'docs/' || $path === 'docs') {
                // Add specific docs subdirectories, excluding API
                if (is_dir('docs')) {
                    $docsDirs = glob('docs/*', GLOB_ONLYDIR);
                    foreach (false === $docsDirs ? [] : $docsDirs as $dir) {
                        // Skip the API directory as it contains auto-generated content
                        if (basename($dir) !== 'API') {
                            $filteredPaths[] = $dir . '/';
                        }
                    }
                    // Also include markdown files directly in docs/
                    $docsFiles = glob('docs/*.md');
                    $filteredPaths = array_merge($filteredPaths, false === $docsFiles ? [] : $docsFiles);
                }
            } else {
                // Keep other paths as-is
                $filteredPaths[] = $path;
            }
        }
        
        return array_unique($filteredPaths);
    }

    /**
     * Filter out common false positives that are not relevant for code documentation.
     *
     * @param list<string> $output
     *
     * @return list<string>
     */
    private function filterFalsePositives(array $output): array
    {
        $filteredOutput = [];
        
        foreach ($output as $line) {
            // Skip if it's a false positive pattern
            if ($this->isFalsePositive($line)) {
                continue;
            }
            
            $filteredOutput[] = $line;
        }
        
        return $filteredOutput;
    }

    /**
     * Check if a Vale output line represents a false positive.
     *
     * Each pattern names the rule and the text Vale quotes, and matches case-sensitively,
     * so any other finding of the same rule is still reported.
     */
    private function isFalsePositive(string $line): bool
    {
        $falsePositivePatterns = [
            // Product names keep their capitals in headings
            "~:Google\\.Headings:'OpenFGA PHP SDK' ~",
            "~:Google\\.Headings:'1\\. Start OpenFGA' ~",
            "~:Google\\.Headings:'How OpenFGA reads an AuthZEN question' ~",
            "~:Google\\.Headings:'Installing OpenTelemetry' ~",
            "~:Google\\.Headings:'GitHub Actions example' ~",
            "~:Google\\.Headings:'PHPUnit integration' ~",

            // File and class names used as headings
            "~^CLAUDE\\.md:\\d+:\\d+:Google\\.Headings:'CLAUDE\\.md' ~",
            "~:Google\\.Headings:'(?:[A-Z][a-z]+){2,}' ~",

            // Release headings in the changelog carry the month name
            "~^CHANGELOG\\.md:\\d+:\\d+:Google\\.Headings:'\\[\\d+\\.\\d+\\.\\d+\\] - [A-Z][a-z]+ \\d{1,2}, \\d{4}' ~",

            // CLAUDE.md lists the documentation sections by name: "Overview → Concepts → …"
            "~^CLAUDE\\.md:\\d+:\\d+:Google\\.Colons:': O' ~",
        ];

        foreach ($falsePositivePatterns as $pattern) {
            if (preg_match($pattern, $line) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * Display Vale results in a formatted way.
     *
     * @param list<string> $output
     */
    private function displayResults(array $output): void
    {
        foreach ($output as $line) {
            echo $line . "\n";
        }

        echo "\n❌ Findings: " . count($output) . "\n";

        echo "\n💡 Tip: Run 'vale --help' for more options and configuration details.\n";
    }
}

// Execute the linter if run directly
if (isset($argv[0]) && basename($argv[0]) === 'docs-lint.php') {
    $linter = new ValeLinter();
    exit($linter->run($argv));
}