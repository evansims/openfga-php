<?php

declare(strict_types=1);

/**
 * Lints the documentation with Vale and the style guides in styles/, and leaves out known false positives.
 *
 * docs/API is generated, so linting docs/ leaves it out. Run it with --help for its usage and exit codes.
 */

namespace OpenFGA\Tools;

use FilesystemIterator;
use InvalidArgumentException;
use JsonException;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

use function array_slice;
use function count;
use function in_array;
use function is_array;
use function is_string;

require_once __DIR__ . '/CommandLine.php';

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
     * A finding as Vale's line output writes it: the path, line, column, rule and message.
     */
    private const string FINDING = '/^(.+?):\d+:\d+:[\w.]+:/';

    /**
     * Vale configuration file path.
     */
    private const string VALE_CONFIG = '.vale.ini';

    /**
     * Lint files and directories, or DEFAULT_PATHS when there is none.
     *
     * @param list<string> $paths
     * @param bool         $json  Whether to print only the result, as JSON
     *
     * @throws JsonException When the result cannot be written as JSON
     *
     * @return int 0 without a finding, 1 with one, 2 when the paths could not be linted
     */
    public function run(array $paths, bool $json = false): int
    {
        $paths = [] === $paths ? self::DEFAULT_PATHS : $paths;
        $problem = $this->problemWith($paths);

        if (null !== $problem) {
            fwrite(STDOUT, "❌ Error: {$problem}\n");

            return 2;
        }

        $files = $this->filterPaths($paths);

        if (! $json) {
            fwrite(STDOUT, "🔍 Vale Documentation Linter\n============================\n\nLinting: " . implode(', ', $files) . "\n\n");
        }

        $command = 'vale --config=' . escapeshellarg(self::VALE_CONFIG) . ' --output=line '
            . implode(' ', array_map(escapeshellarg(...), $files));
        exec($command . ' 2>&1', $output, $exitCode);
        $lines = array_filter($output, static fn (string $line): bool => 1 === preg_match(self::FINDING, $line));

        if (1 < $exitCode || count($lines) !== count($output)) {
            fwrite(STDOUT, "❌ Error: Vale failed (exit code {$exitCode}): " . implode("\n", $output) . "\n");

            return 2;
        }

        $findings = array_values(array_filter($lines, fn (string $line): bool => ! $this->isFalsePositive($line)));

        if ($json) {
            fwrite(STDOUT, $this->formatAsJson($files, $findings));
        } else {
            $this->displayResults($findings, count($lines) - count($findings));
        }

        return [] === $findings ? 0 : 1;
    }

    /**
     * Print the findings.
     *
     * @param list<string> $findings
     * @param int          $falsePositives How many more findings were left out
     */
    private function displayResults(array $findings, int $falsePositives): void
    {
        if (0 < $falsePositives) {
            echo "ℹ️  Left out {$falsePositives} known false positive(s)\n\n";
        }

        if ([] === $findings) {
            echo "✅ No documentation style issues found!\n";

            return;
        }

        foreach ($findings as $finding) {
            fwrite(STDOUT, "{$finding}\n");
        }

        echo "\n❌ Findings: " . count($findings) . "\n";
    }

    /**
     * Replace docs/ with what it holds, except the generated docs/API.
     *
     * @param  list<string> $paths
     * @return list<string>
     */
    private function filterPaths(array $paths): array
    {
        $filteredPaths = [];

        foreach ($paths as $path) {
            if (! in_array($path, ['docs', 'docs/', './docs', './docs/'], true)) {
                $filteredPaths[] = $path;

                continue;
            }

            $directories = glob('docs/*', GLOB_ONLYDIR);
            $files = glob('docs/*.md');

            foreach (false === $directories ? [] : $directories as $directory) {
                if ('docs/API' !== $directory) {
                    $filteredPaths[] = $directory . '/';
                }
            }

            $filteredPaths = [...$filteredPaths, ...(false === $files ? [] : $files)];
        }

        return array_values(array_unique($filteredPaths));
    }

    /**
     * Write the counts and the findings as JSON.
     *
     * @param list<string> $paths    The paths that were linted
     * @param list<string> $findings
     *
     * @throws JsonException When a finding cannot be written as JSON
     */
    private function formatAsJson(array $paths, array $findings): string
    {
        $withFindings = array_unique(array_map(
            static fn (string $finding): string => 1 === preg_match(self::FINDING, $finding, $matches) ? $matches[1] : $finding,
            $findings,
        ));

        return json_encode([
            'stats' => [
                'files' => count($this->markdownFiles($paths)),
                'files_with_findings' => count($withFindings),
                'findings' => count($findings),
            ],
            'findings' => $findings,
        ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
    }

    /**
     * Check if a Vale output line represents a false positive.
     *
     * Each pattern names the rule and the text Vale quotes, and matches case-sensitively,
     * so any other finding of the same rule is still reported.
     *
     * @param string $line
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
            "~(?:^|/)CLAUDE\\.md:\\d+:\\d+:Google\\.Headings:'CLAUDE\\.md' ~",
            "~:Google\\.Headings:'(?:[A-Z][a-z]+){2,}' ~",

            // Release headings in the changelog carry the month name
            "~(?:^|/)CHANGELOG\\.md:\\d+:\\d+:Google\\.Headings:'\\[\\d+\\.\\d+\\.\\d+\\] - [A-Z][a-z]+ \\d{1,2}, \\d{4}' ~",

            // CLAUDE.md lists the documentation sections by name: "Overview → Concepts → …"
            "~(?:^|/)CLAUDE\\.md:\\d+:\\d+:Google\\.Colons:': O' ~",
        ];

        foreach ($falsePositivePatterns as $pattern) {
            if (1 === preg_match($pattern, $line)) {
                return true;
            }
        }

        return false;
    }

    /**
     * List the files among some paths, and the Markdown files under the directories among them.
     *
     * @param  list<string> $paths
     * @return list<string>
     */
    private function markdownFiles(array $paths): array
    {
        $files = [];

        foreach ($paths as $path) {
            if (is_file($path)) {
                $files[] = $path;

                continue;
            }

            $entries = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
            );

            foreach ($entries as $_) {
                if (str_ends_with($entries->getPathname(), '.md')) {
                    $files[] = $entries->getPathname();
                }
            }
        }

        return array_values(array_unique($files));
    }

    /**
     * Tell what stops the lint: Vale, its configuration or its styles missing, or a path that does not exist.
     *
     * @param  list<string> $paths
     * @return string|null  The problem and how to fix it, or null when there is none
     */
    private function problemWith(array $paths): ?string
    {
        exec('command -v vale 2>/dev/null', $output, $exitCode);

        if (0 !== $exitCode) {
            return 'Vale is not installed or not in PATH. See https://vale.sh';
        }

        if (! is_file(self::VALE_CONFIG)) {
            return self::VALE_CONFIG . ' not found. Run this from the project root';
        }

        $config = parse_ini_file(self::VALE_CONFIG, true, INI_SCANNER_RAW);
        $styles = is_array($config) && is_string($config['StylesPath'] ?? null) ? $config['StylesPath'] : 'styles';

        if (! is_dir($styles)) {
            return "The styles directory {$styles}, which " . self::VALE_CONFIG . ' names, does not exist';
        }

        foreach ($paths as $path) {
            if (! file_exists($path)) {
                return "{$path} does not exist";
            }
        }

        return null;
    }
}

if (isset($argv[0]) && 'docs-lint.php' === basename($argv[0])) {
    try {
        ['options' => $options, 'paths' => $paths] = CommandLine::parse(
            array_slice($argv, 1),
            ['format' => 'json', 'help' => null],
        );

        if (isset($options['help'])) {
            echo <<<'USAGE'
                Usage: php tools/docs-lint.php [--format=json] [paths...]

                Lints README.md, CHANGELOG.md, CLAUDE.md and docs/ with Vale, or the files and directories you name.
                Linting docs/ leaves out the generated docs/API. Run it from the project root.

                Options:
                  --format=json  Print only the counts and the findings, as JSON

                Exit codes: 0 without a finding, 1 with a warning or an error, 2 when Vale is missing or fails, or a path
                doesn't exist. .vale.ini hides suggestions.

                USAGE;

            exit(0);
        }

        if (($options['format'] ?? 'json') !== 'json') {
            throw new InvalidArgumentException('--format accepts only json');
        }

        exit((new ValeLinter)->run($paths, isset($options['format'])));
    } catch (InvalidArgumentException | JsonException $e) {
        fwrite(STDOUT, '❌ Error: ' . $e->getMessage() . "\n");

        exit(2);
    }
}
