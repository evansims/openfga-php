<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools;

use OpenFGA\Tests\Support\DocsCoverage\{Gauge, GaugeColor, Gauges};
use OpenFGA\Tools\DocumentationCoverageAnalyzer;
use PHPUnit\Framework\{Exception, ExpectationFailedException};
use ReflectionClass;

use function array_values;
use function dirname;
use function file_get_contents;

require_once __DIR__ . '/../../tools/docs-coverage.php';

/**
 * Runs tools/docs-coverage.php on the classes in tests/Support/DocsCoverage.
 *
 * @param string ...$arguments The arguments after --src
 *
 * @throws Exception                  When PHPUnit cannot run the assertion
 * @throws ExpectationFailedException When the process cannot start
 *
 * @return array{exitCode: int, output: string} The exit code and the output
 */
function gaugeCoverage(string ...$arguments): array
{
    return ToolProcess::run(
        [
            PHP_BINARY,
            dirname(__DIR__, 2) . '/tools/docs-coverage.php',
            '--src=tests/Support/DocsCoverage',
            ...array_values($arguments),
        ],
        dirname(__DIR__, 2),
    );
}

describe('docs-coverage.php', function (): void {
    it('refuses an option that needs a value but has none', function (string $message, string ...$arguments): void {
        $result = ToolProcess::run(
            [PHP_BINARY, dirname(__DIR__, 2) . '/tools/docs-coverage.php', ...array_values($arguments)],
            dirname(__DIR__, 2),
        );

        expect($result['exitCode'])->toBe(2)
            ->and($result['output'])->toContain($message);
    })->with([
        'a value after a space' => ['--format needs a value, as in --format=json', '--format', 'json'],
        'no value at all' => ['--output needs a value, as in --output=coverage.json', '--output'],
        'an unknown option' => ['--min-converage is not an option of this tool', '--min-converage=95'],
        'a path' => ['This tool takes no path, but was given src/', 'src/'],
        'a minimum that is no number' => ['--min-coverage needs a number from 0 to 100, but was given abc', '--min-coverage=abc'],
        'a minimum above 100' => ['Minimum coverage must be between 0 and 100', '--min-coverage=101'],
    ]);

    it('prints its usage with --help and checks nothing', function (): void {
        $result = gaugeCoverage('--help');

        expect($result['exitCode'])->toBe(0)
            ->and($result['output'])->toStartWith('Usage: php tools/docs-coverage.php')
            ->and($result['output'])->not->toContain('Overall');
    });

    it('fails when it finds no class, instead of reporting full coverage', function (): void {
        $result = gaugeCoverage('--exclude=*');

        expect($result['exitCode'])->toBe(2)
            ->and($result['output'])->toContain('Found no class to check in tests/Support/DocsCoverage');
    });

    it('fails on a class it cannot load, instead of leaving it out', function (): void {
        $source = "<?php\n\nnamespace OpenFGA\\Nowhere;\n\nfinal class Gone\n{\n}\n";
        $result = DocsProject::run('docs-coverage.php', files: ['src/Gone.php' => $source])->result;

        expect($result['exitCode'])->toBe(2)
            ->and($result['output'])->toContain('OpenFGA\Nowhere\Gone in src/Gone.php cannot be loaded');
    });

    it('writes its report to a file as valid JSON, and fails when it cannot', function (): void {
        $directory = TemporaryDirectories::create();

        try {
            $written = gaugeCoverage('--format=json', '--min-coverage=0', "--output={$directory}/coverage.json");
            $failed = gaugeCoverage('--min-coverage=0', "--output={$directory}/missing/coverage.json");

            expect($written['exitCode'])->toBe(0)
                ->and($written['output'])->toBe('')
                ->and(file_get_contents($directory . '/coverage.json'))->toBeJson()
                ->and($failed['exitCode'])->toBe(2)
                ->and($failed['output'])->toContain("Could not write the report to {$directory}/missing/coverage.json");
        } finally {
            TemporaryDirectories::remove($directory);
        }
    });

    it('lists a missing tag only where something is returned or thrown', function (): void {
        $output = gaugeCoverage()['output'];

        expect($output)->toContain('Missing @return documentation for ' . Gauge::class . '::read()')
            ->and($output)->toContain('Missing @return documentation for ' . GaugeColor::class . '::label()')
            ->and($output)->toContain('Missing @throws documentation for ' . Gauge::class . '::stop()')
            ->and($output)->not->toContain('::__construct()')
            ->and($output)->not->toContain('::__destruct()')
            ->and($output)->not->toContain('::reset()')
            ->and($output)->not->toContain('@return documentation for ' . Gauge::class . '::stop()');
    });

    it('lowers the coverage with every item it lists', function (string $format): void {
        $output = gaugeCoverage('--format=' . $format)['output'];

        expect($output)->toMatch('/Classes\W+3\W+3\W+100\.0%/')
            ->and($output)->toMatch('/Methods\W+7\W+7\W+100\.0%/')
            ->and($output)->toMatch('/Returns\W+1\W+3\W+33\.3%/')
            ->and($output)->toMatch('/Throws\W+0\W+1\W+0\.0%/')
            ->and($output)->toMatch('/Overall\W+(?:Coverage: )?66\.6%/');
    })->with(['table', 'markdown']);

    it('fails when what it lists takes the coverage below the threshold', function (): void {
        expect(gaugeCoverage('--min-coverage=67')['exitCode'])->toBe(1)
            ->and(gaugeCoverage('--min-coverage=66')['exitCode'])->toBe(0);
    });

    it('does not take a docblock that holds only tags for a class description', function (
        string $class,
        array $issues,
    ): void {
        $reflection = new ReflectionClass(DocumentationCoverageAnalyzer::class);
        $analyzer = new DocumentationCoverageAnalyzer;
        $reflection->getMethod('analyzeClass')->invoke($analyzer, $class, 'src/Gauges.php');

        expect($reflection->getProperty('issues')->getValue($analyzer))->toBe($issues);
    })->with([
        'only tags' => [Gauges::class, ['Missing class documentation: ' . Gauges::class . ' in src/Gauges.php']],
        'a description' => [TemporaryDirectories::class, []],
    ]);

    it('reports a constructor without a docblock, even when its class and types say much', function (): void {
        /**
         * Reads a gauge again and again, and keeps what it read for the dashboard that shows it.
         */
        final readonly class DocsCoverageTest
        {
            public function __construct(public Gauge $gauge)
            {
            }
        }

        $reflection = new ReflectionClass(DocumentationCoverageAnalyzer::class);
        $analyzer = new DocumentationCoverageAnalyzer;
        $reflection->getMethod('analyzeClass')->invoke($analyzer, DocsCoverageTest::class, 'src/DocsCoverageTest.php');

        expect($reflection->getProperty('issues')->getValue($analyzer))->toBe([
            'Missing method documentation: ' . DocsCoverageTest::class . '::__construct() in src/DocsCoverageTest.php',
        ]);
    });

    it('never rounds an incomplete figure up to 100%', function (float | int $percentage, string $formatted): void {
        $format = (new ReflectionClass(DocumentationCoverageAnalyzer::class))->getMethod('formatPercentage');

        expect($format->invoke(null, $percentage))->toBe($formatted);
    })->with([
        'complete' => [100, '100.0'],
        'one of thousands missing' => [99.99, '99.9'],
        'none' => [0, '0.0'],
    ]);
});
