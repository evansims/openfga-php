<?php

declare(strict_types=1);

/**
 * Prints four documentation figures and their average, and writes them to docs-metrics.html in the current directory.
 *
 * Each figure is measured by the check that owns it: docs-coverage.php, link-checker.php, docs-lint.php and PhpBlocks.
 * Run it with --help for its usage and exit codes.
 */

namespace OpenFGA\Tools;

use InvalidArgumentException;
use RuntimeException;

use function array_column;
use function array_filter;
use function array_map;
use function array_slice;
use function array_sum;
use function basename;
use function count;
use function escapeshellarg;
use function exec;
use function file_put_contents;
use function floor;
use function fwrite;
use function htmlspecialchars;
use function implode;
use function is_array;
use function is_float;
use function is_int;
use function is_string;
use function json_decode;
use function number_format;

require_once __DIR__ . '/CommandLine.php';

require_once __DIR__ . '/PhpBlocks.php';

/**
 * Collects the documentation figures and checks each against its minimum.
 *
 * @psalm-type Figure = array{
 *     title: string,
 *     score: float,
 *     minimum: float,
 *     details: array<string, string>,
 *     problems: list<string>
 * }
 */
final class DocumentationMetrics
{
    private const string DASHBOARD = 'docs-metrics.html';

    /**
     * The lowest coverage that passes, which is also the default of docs-coverage.php.
     */
    private const float MINIMUM_COVERAGE = 90.0;

    /**
     * The lowest share of valid links, clean pages and valid examples: their own checks accept no problem.
     */
    private const float NO_PROBLEM = 100.0;

    /**
     * Measure, print and write every figure.
     *
     * @throws RuntimeException When a figure cannot be measured or the dashboard cannot be written
     *
     * @return int 0 when every figure reaches its minimum, 1 otherwise
     */
    public function generate(): int
    {
        echo "📊 Documentation metrics\n========================\n\n";

        $figures = [$this->coverage(), $this->links(), $this->style(), $this->examples()];
        $overall = self::percent(array_sum(array_column($figures, 'score')) / (float) count($figures));

        foreach ($figures as $figure) {
            fwrite(STDOUT, "{$figure['title']}: " . self::percent($figure['score']) . ' (minimum ' . self::percent($figure['minimum']) . ")\n");

            foreach ([...$figure['details'], ...array_map(static fn (string $problem): string => "❌ {$problem}", $figure['problems'])] as $label => $value) {
                fwrite(STDOUT, '  - ' . (is_string($label) ? "{$label}: " : '') . "{$value}\n");
            }

            echo "\n";
        }

        fwrite(STDOUT, "🎯 Overall: {$overall}, the average of the figures above\n\n");

        if (false === file_put_contents(self::DASHBOARD, $this->html($figures, $overall))) {
            throw new RuntimeException('Could not write ' . self::DASHBOARD);
        }

        echo '📄 Dashboard saved: ' . self::DASHBOARD . "\n\n";

        $failed = array_filter($figures, static fn (array $figure): bool => $figure['score'] < $figure['minimum']);

        if ([] === $failed) {
            echo "✅ Every figure reaches its minimum.\n";

            return 0;
        }

        fwrite(STDOUT, '❌ Below the minimum: ' . implode(', ', array_column($failed, 'title')) . "\n");

        return 1;
    }

    /**
     * Read a count from a check's result.
     *
     * @param array<mixed> $data
     * @param string       $key
     *
     * @throws RuntimeException When the result has no such count
     */
    private static function integer(array $data, string $key): int
    {
        return isset($data[$key]) && is_int($data[$key])
            ? $data[$key]
            : throw new RuntimeException("A documentation check gave no {$key} count");
    }

    /**
     * Read a percentage from a check's result.
     *
     * @param array<mixed> $data
     * @param string       $key
     *
     * @throws RuntimeException When the result has no such percentage
     */
    private static function number(array $data, string $key): float
    {
        return isset($data[$key]) && (is_int($data[$key]) || is_float($data[$key]))
            ? (float) $data[$key]
            : throw new RuntimeException("A documentation check gave no {$key} figure");
    }

    /**
     * Write a percentage with one decimal, rounded down so that only a full score reads 100.0%.
     *
     * @param float $score
     */
    private static function percent(float $score): string
    {
        return number_format(floor($score * 10.0) / 10.0, 1) . '%';
    }

    /**
     * Run another documentation check and read one part of its JSON result.
     *
     * @param string $tool The file name of the check
     * @param string $key  The part of the result to read
     *
     * @throws RuntimeException When the check gives no such result, because it failed to run
     *
     * @return array<mixed>
     */
    private static function result(string $tool, string $key): array
    {
        exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/' . $tool) . ' --format=json 2>/dev/null', $output);
        $text = implode("\n", $output);
        $result = json_decode($text, true);

        if (! is_array($result) || ! is_array($result[$key] ?? null)) {
            throw new RuntimeException("{$tool} gave no result. It printed: {$text}");
        }

        return $result[$key];
    }

    /**
     * Give the share of items without a problem as a percentage.
     *
     * @param int    $valid
     * @param int    $total
     * @param string $items What is counted, for the message when there is none
     *
     * @throws RuntimeException When there is nothing to measure
     */
    private static function share(int $valid, int $total, string $items): float
    {
        return 0 < $total
            ? (float) $valid / (float) $total * 100.0
            : throw new RuntimeException("Found no {$items} to measure. Run this from the project root");
    }

    /**
     * Measure the documentation of the source.
     *
     * @throws RuntimeException When docs-coverage.php gives no result
     *
     * @return Figure
     */
    private function coverage(): array
    {
        $coverage = self::result('docs-coverage.php', 'coverage');
        $details = [];

        foreach (['class' => 'Classes', 'method' => 'Methods', 'parameter' => 'Parameters', 'return' => 'Returns', 'throws' => 'Throws'] as $key => $label) {
            $details[$label] = self::percent(self::number($coverage, $key . '_coverage'));
        }

        return [
            'title' => '📚 Coverage',
            'score' => self::number($coverage, 'overall'),
            'minimum' => self::MINIMUM_COVERAGE,
            'details' => $details,
            'problems' => [],
        ];
    }

    /**
     * Measure the share of PHP blocks in README.md and the guides that parse.
     *
     * @throws RuntimeException When a page cannot be read, or none has a PHP block
     *
     * @return Figure
     */
    private function examples(): array
    {
        ['blocks' => $blocks, 'fragments' => $fragments, 'errors' => $errors] = PhpBlocks::check('.');
        $valid = $blocks - count($errors);

        return [
            'title' => '🐘 PHP examples that parse',
            'score' => self::share($valid, $blocks, 'PHP example'),
            'minimum' => self::NO_PROBLEM,
            'details' => ['Checked' => "{$blocks}", 'Valid' => "{$valid}", 'Fragments, not checked' => "{$fragments}"],
            'problems' => $errors,
        ];
    }

    /**
     * Write the figures as an HTML page.
     *
     * @param list<Figure> $figures
     * @param string       $overall
     */
    private function html(array $figures, string $overall): string
    {
        $cards = '';

        foreach ($figures as $figure) {
            $class = $figure['score'] < $figure['minimum'] ? 'bad' : 'good';
            $rows = '';

            foreach ($figure['details'] as $label => $value) {
                $rows .= '<tr><th>' . htmlspecialchars($label) . '</th><td>' . htmlspecialchars($value) . "</td></tr>\n";
            }

            $cards .= '<section><h2>' . htmlspecialchars($figure['title']) . "</h2>\n<p class=\"{$class}\">" . self::percent($figure['score'])
                . ' <small>minimum ' . self::percent($figure['minimum']) . "</small></p>\n<table>\n{$rows}</table>\n"
                . implode('', array_map(static fn (string $problem): string => '<p>' . htmlspecialchars($problem) . "</p>\n", $figure['problems']))
                . "</section>\n";
        }

        $date = date('Y-m-d H:i:s');

        return <<<HTML
            <!DOCTYPE html>
            <html lang="en">
            <head>
            <meta charset="utf-8">
            <title>OpenFGA PHP SDK - Documentation metrics</title>
            <style>
            body { font-family: Arial, sans-serif; max-width: 1000px; margin: 20px auto; background: #f5f5f5; color: #333; }
            main { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; }
            section { background: white; border: 1px solid #ddd; border-radius: 8px; padding: 20px; }
            p { font-size: 1.1em; }
            .good, .bad { font-size: 2em; font-weight: bold; }
            .good { color: #1e7e34; }
            .bad { color: #dc3545; }
            small { font-size: 0.5em; color: #666; }
            table { width: 100%; }
            th { text-align: left; font-weight: normal; }
            td { text-align: right; font-weight: bold; }
            </style>
            </head>
            <body>
            <h1>Documentation metrics</h1>
            <p>Overall: <strong>{$overall}</strong>, the average of the figures below. Generated: {$date}</p>
            <main>
            {$cards}</main>
            </body>
            </html>

            HTML;
    }

    /**
     * Measure the share of checked links that are valid; external links are not checked.
     *
     * @throws RuntimeException When link-checker.php gives no result or checks no link
     *
     * @return Figure
     */
    private function links(): array
    {
        $stats = self::result('link-checker.php', 'stats');
        $valid = self::integer($stats, 'valid_links');
        $broken = self::integer($stats, 'broken_links');
        $skipped = self::integer($stats, 'skipped_links');

        return [
            'title' => '🔗 Valid links',
            'score' => self::share($valid, $valid + $broken, 'link'),
            'minimum' => self::NO_PROBLEM,
            'details' => ['Valid' => "{$valid}", 'Broken' => "{$broken}", 'External, not checked' => "{$skipped}"],
            'problems' => [],
        ];
    }

    /**
     * Measure the share of pages in which Vale finds nothing.
     *
     * @throws RuntimeException When docs-lint.php gives no result, because Vale is missing or failed
     *
     * @return Figure
     */
    private function style(): array
    {
        $stats = self::result('docs-lint.php', 'stats');
        $files = self::integer($stats, 'files');
        $withFindings = self::integer($stats, 'files_with_findings');

        return [
            'title' => '✍️ Pages without a style finding',
            'score' => self::share($files - $withFindings, $files, 'page'),
            'minimum' => self::NO_PROBLEM,
            'details' => [
                'Pages' => "{$files}",
                'Pages with a finding' => "{$withFindings}",
                'Findings' => (string) self::integer($stats, 'findings'),
            ],
            'problems' => [],
        ];
    }
}

if (isset($argv[0]) && 'docs-metrics.php' === basename($argv[0])) {
    try {
        ['options' => $options, 'paths' => $paths] = CommandLine::parse(array_slice($argv, 1), ['help' => null]);
        CommandLine::refusePaths($paths);

        if (isset($options['help'])) {
            echo <<<'USAGE'
                Usage: php tools/docs-metrics.php

                Prints the share of documented code, valid links, pages without a style finding and PHP examples that
                parse, with their average, and writes them to docs-metrics.html. Run it from the project root.

                Exit codes: 0 when every figure reaches its minimum, 1 when one doesn't, 2 when one can't be measured.

                USAGE;

            exit(0);
        }

        exit((new DocumentationMetrics)->generate());
    } catch (InvalidArgumentException | RuntimeException $e) {
        fwrite(STDOUT, '❌ Error: ' . $e->getMessage() . "\n");

        exit(2);
    }
}
