<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools;

use OpenFGA\Tests\Support\DocsCoverage\{Gauge, GaugeColor, Gauges};
use OpenFGA\Tools\DocumentationCoverageAnalyzer;
use PHPUnit\Framework\{Exception, ExpectationFailedException};
use ReflectionClass;

use function array_values;
use function dirname;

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
    ]);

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

    it('never rounds an incomplete figure up to 100%', function (float | int $percentage, string $formatted): void {
        $format = (new ReflectionClass(DocumentationCoverageAnalyzer::class))->getMethod('formatPercentage');

        expect($format->invoke(null, $percentage))->toBe($formatted);
    })->with([
        'complete' => [100, '100.0'],
        'one of thousands missing' => [99.99, '99.9'],
        'none' => [0, '0.0'],
    ]);
});
