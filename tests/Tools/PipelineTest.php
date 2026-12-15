<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools;

use FilesystemIterator;
use OpenFGA\Tools\Release\TagRelease;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

use function array_filter;
use function array_merge;
use function basename;
use function dirname;
use function file_get_contents;
use function glob;
use function preg_match;
use function sort;
use function str_ends_with;
use function strlen;
use function substr;
use function substr_count;

require_once __DIR__ . '/../../tools/release/load.php';

/**
 * Reads a file of the repository and fails the test when it is missing.
 *
 * @param  string $path The path relative to the repository root, such as 'psalm.xml.dist'
 * @return string The content of the file
 */
function pipelineFile(string $path): string
{
    $fullPath = dirname(__DIR__, 2) . '/' . $path;

    expect($fullPath)->toBeFile();

    return (string) file_get_contents($fullPath);
}

describe('Pipeline', function (): void {
    it('runs Psalm with taint analysis', function (): void {
        $workflows = array_merge(
            glob(dirname(__DIR__, 2) . '/.github/workflows/*.yml') ?: [],
            glob(dirname(__DIR__, 2) . '/.github/workflows/*.yaml') ?: [],
        );
        sort($workflows);

        expect($workflows)->not->toBeEmpty();

        $files = ['composer.json'];

        foreach ($workflows as $workflow) {
            $files[] = '.github/workflows/' . basename($workflow);
        }

        $disabling = array_filter(
            $files,
            static fn (string $file): bool => 1 === preg_match('/--no-taint-analysis|--shepherd/', pipelineFile($file)),
        );

        expect($disabling)->toBe([]);
        expect(pipelineFile('psalm.xml.dist'))->toContain('runTaintAnalysis="true"');
    });

    it('declares one taint escape', function (): void {
        $root = dirname(__DIR__, 2) . '/';
        $entries = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root . 'src', FilesystemIterator::SKIP_DOTS),
        );
        $escapes = [];
        $suppressed = [];

        foreach ($entries as $entry) {
            if (! str_ends_with($entry->getPathname(), '.php')) {
                continue;
            }

            $path = substr($entry->getPathname(), strlen($root));
            $source = pipelineFile($path);
            $count = substr_count($source, '@psalm-taint-escape');

            if (0 < $count) {
                $escapes[$path] = $count;
            }

            if (1 === preg_match('/psalm-suppress[^\n]*Tainted/', $source)) {
                $suppressed[] = $path;
            }
        }

        expect($escapes)->toBe(['src/Network/AbstractRetryHandler.php' => 1]);
        expect($suppressed)->toBe([]);
    });

    it('builds the SBOM with the locked plugin', function (): void {
        expect(pipelineFile('.github/workflows/security-sbom.yml'))->not->toContain('composer global');
        expect(pipelineFile('tools/sbom/composer.lock'))->toContain('"name": "cyclonedx/cyclonedx-php-composer"');
    });

    it('uploads the artifact the release tool downloads', function (): void {
        $workflow = pipelineFile('.github/workflows/' . TagRelease::SBOM_WORKFLOW);

        expect($workflow)
            ->toContain('name: ' . TagRelease::SBOM_ARTIFACT . "\n")
            ->toContain('path: ' . TagRelease::SBOM_ARTIFACT_FILE . "\n")
            ->toContain('--output-file=../../' . TagRelease::SBOM_ARTIFACT_FILE);
    });

    it('has Dependabot watch the plugin', function (): void {
        expect(pipelineFile('.github/dependabot.yml'))->toContain('directory: "/tools/sbom"');
    });
});
