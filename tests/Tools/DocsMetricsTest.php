<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools;

describe('docs-metrics.php', function (): void {
    it('reports what the checks measure and passes when every figure reaches its minimum', function (): void {
        $project = DocsProject::run('docs-metrics.php');

        expect($project->result['output'])->toContain('Coverage: 100.0% (minimum 90.0%)')
            ->toContain("Valid links: 100.0% (minimum 100.0%)\n  - Valid: 1\n  - Broken: 0\n")
            ->toContain("Pages without a style finding: 100.0% (minimum 100.0%)\n  - Pages: 4\n")
            ->toContain("PHP examples that parse: 100.0% (minimum 100.0%)\n  - Checked: 1\n  - Valid: 1\n")
            ->toContain('Overall: 100.0%')
            ->and($project->result['exitCode'])->toBe(0)
            ->and($project->dashboard)->toContain('Overall: <strong>100.0%</strong>')
            ->and($project->dashboard)->not->toContain('class="bad"');
    });

    it('fails when a figure is below its minimum, and averages what it measured', function (
        DocsProject $project,
        string $figure,
        string $overall,
    ): void {
        expect($project->result['output'])->toContain($figure)->toContain("Overall: {$overall}")
            ->toContain('Below the minimum: ')
            ->and($project->result['exitCode'])->toBe(1)
            ->and($project->dashboard)->toContain('class="bad"');
    })->with([
        'a broken link among two, with an external one not checked' => [
            fn (): DocsProject => DocsProject::run('docs-metrics.php', files: [
                'README.md' => "[Guide](docs/Guide.md), [gone](docs/Gone.md) and [OpenFGA](https://openfga.dev/docs)\n",
            ]),
            'Valid links: 50.0%',
            '87.5%',
        ],
        'a finding on one page of five' => [
            fn (): DocsProject => DocsProject::run(
                'docs-metrics.php',
                files: ['docs/Other.md' => "# Other\n"],
                valeOutput: "docs/Guide.md:1:3:Google.Headings:'Guide' is wrong.\n"
                    . "docs/Guide.md:2:3:Google.Colons:': A' is wrong.\n",
            ),
            "Pages without a style finding: 80.0% (minimum 100.0%)\n"
                . "  - Pages: 5\n  - Pages with a finding: 1\n  - Findings: 2\n",
            '95.0%',
        ],
        'an example that does not parse' => [
            fn (): DocsProject => DocsProject::run('docs-metrics.php', files: [
                'docs/Guide.md' => "```php\necho 'Hello';\n```\n\n```php\n\n\$a = ;\n```\n",
            ]),
            'docs/Guide.md, block starting at line 5: Parse error: syntax error, unexpected token ";" on line 7',
            '87.5%',
        ],
        'undocumented code' => [
            fn (): DocsProject => DocsProject::run('docs-metrics.php', files: [
                'src/Language.php' => null,
                'src/Gauge.php' => "<?php\n\nnamespace OpenFGA\\Tests\\Support\\DocsCoverage;\n\nfinal class Gauge\n{\n}\n",
            ]),
            'Throws: 0.0%',
            '92.5%',
        ],
    ]);

    it('reports no figure when one of them cannot be measured', function (DocsProject $project, string $message): void {
        expect($project->result['output'])->toContain($message)
            ->and($project->result['output'])->not->toContain('%')
            ->and($project->result['exitCode'])->toBe(2)
            ->and($project->dashboard)->toBe('');
    })->with([
        'Vale fails' => [
            fn (): DocsProject => DocsProject::run('docs-metrics.php', valeExitCode: 2),
            'docs-lint.php gave no result. It printed: ❌ Error: Vale failed (exit code 2)',
        ],
        'no source' => [
            fn (): DocsProject => DocsProject::run('docs-metrics.php', files: ['src/Language.php' => null]),
            'docs-coverage.php gave no result',
        ],
        'no link' => [
            fn (): DocsProject => DocsProject::run('docs-metrics.php', files: ['README.md' => "# Project\n"]),
            'Found no link to measure',
        ],
        'no example' => [
            fn (): DocsProject => DocsProject::run('docs-metrics.php', files: ['docs/Guide.md' => "# Guide\n"]),
            'Found no PHP example to measure',
        ],
    ]);

    it('refuses arguments, and prints its usage with --help', function (): void {
        $refused = DocsProject::run('docs-metrics.php', ['docs/']);
        $help = DocsProject::run('docs-metrics.php', ['--help']);

        expect($refused->result['exitCode'])->toBe(2)
            ->and($refused->result['output'])->toContain('This tool takes no path, but was given docs/')
            ->and($help->result['exitCode'])->toBe(0)
            ->and($help->result['output'])->toStartWith('Usage: php tools/docs-metrics.php')
            ->and($help->dashboard)->toBe('');
    });
});
