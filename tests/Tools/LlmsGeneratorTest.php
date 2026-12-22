<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools;

use function file_get_contents;

describe('llms.txt generator', function (): void {
    afterEach(function (): void {
        TemporaryDirectories::removeAll();
    });

    it('fails when the project dependencies are not installed, so a release stops', function (): void {
        $root = TemporaryDirectories::withFiles([
            'tools/llms-generator.php' => (string) file_get_contents(__DIR__ . '/../../tools/llms-generator.php'),
        ]);

        $result = ToolProcess::run([PHP_BINARY, $root . '/tools/llms-generator.php'], $root);

        expect($result['exitCode'])->toBe(1);
        expect($result['output'])->toContain("Run 'composer install' in the project root first.");
        expect($root . '/llms.txt')->not->toBeFile();
    });
});
