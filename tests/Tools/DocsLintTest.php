<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools;

use function json_decode;

describe('docs-lint.php', function (): void {
    it('lints every guide and leaves out docs/API', function (string ...$arguments): void {
        $output = DocsProject::run('docs-lint.php', array_values($arguments), [
            'docs/API/Client.md' => '',
            'docs/Features/Retries.md' => '',
        ])->result['output'];

        expect($output)->toContain('docs/Features/, docs/Guide.md')
            ->and($output)->not->toContain('docs/API');
    })->with([
        'by default' => [],
        'docs' => ['docs'],
        './docs/' => ['./docs/'],
    ]);

    it('fails instead of linting something else', function (DocsProject $project, string $message): void {
        expect($project->result['output'])->toContain($message)
            ->and($project->result['output'])->not->toContain('No documentation style issues found')
            ->and($project->result['exitCode'])->toBe(2);
    })->with([
        'a path that does not exist' => [
            fn (): DocsProject => DocsProject::run('docs-lint.php', ['README.md', 'gone.md']),
            'gone.md does not exist',
        ],
        'an unknown option' => [
            fn (): DocsProject => DocsProject::run('docs-lint.php', ['--fix']),
            '--fix is not an option of this tool',
        ],
        'another format' => [
            fn (): DocsProject => DocsProject::run('docs-lint.php', ['--format=xml']),
            '--format accepts only json',
        ],
        'no configuration' => [
            fn (): DocsProject => DocsProject::run('docs-lint.php', files: ['.vale.ini' => null]),
            '.vale.ini not found',
        ],
        'no styles' => [
            fn (): DocsProject => DocsProject::run('docs-lint.php', files: ['styles/README' => null]),
            'The styles directory styles, which .vale.ini names',
        ],
        'Vale failing with a message' => [
            fn (): DocsProject => DocsProject::run('docs-lint.php', valeOutput: "E100: bad style\n", valeExitCode: 2),
            'Vale failed (exit code 2): E100: bad style',
        ],
        'Vale failing without one' => [
            fn (): DocsProject => DocsProject::run('docs-lint.php', valeExitCode: 2),
            'Vale failed (exit code 2)',
        ],
        'a line that is no finding' => [
            fn (): DocsProject => DocsProject::run('docs-lint.php', valeOutput: "E100: bad style\n"),
            'Vale failed (exit code 0): E100: bad style',
        ],
    ]);

    it('counts pages and findings as JSON, without the known false positives', function (): void {
        $finding = "README.md:3:1:Google.Colons:': A' should be in lowercase.";
        $result = DocsProject::run(
            'docs-lint.php',
            ['--format=json', 'README.md', 'docs/'],
            valeOutput: "{$finding}\nREADME.md:1:3:Google.Headings:'OpenFGA PHP SDK' should use sentence-style capitalization.\n",
        )->result;

        expect($result['exitCode'])->toBe(1)
            ->and(json_decode($result['output'], true))->toBe([
                'stats' => ['files' => 2, 'files_with_findings' => 1, 'findings' => 1],
                'findings' => [$finding],
            ]);
    });

    it('prints its usage with --help and lints nothing', function (): void {
        $result = DocsProject::run('docs-lint.php', ['--help'], valeExitCode: 2)->result;

        expect($result['exitCode'])->toBe(0)
            ->and($result['output'])->toStartWith('Usage: php tools/docs-lint.php');
    });
});
