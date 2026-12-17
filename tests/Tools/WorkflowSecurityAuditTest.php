<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools;

use PHPUnit\Framework\{Exception, ExpectationFailedException};

use function array_values;
use function file_exists;
use function file_get_contents;
use function file_put_contents;
use function is_dir;
use function mkdir;
use function str_repeat;
use function stripos;
use function unlink;

const PINNED_SHA = '11bd71901bbe5b1630ceea73d27597364c9af683';

const AUDIT_TOOL = __DIR__ . '/../../tools/workflow-security-audit.php';

/**
 * Runs the audit tool in a separate PHP process with no network, no process functions and a PATH that reaches nothing.
 *
 * @param string $cwd          The project directory to run the tool in
 * @param string ...$arguments The arguments passed to the tool
 *
 * @throws Exception                  When PHPUnit cannot run the assertion
 * @throws ExpectationFailedException When the process cannot start
 *
 * @return array{0: int, 1: string} The exit code and the combined output
 */
function runAudit(string $cwd, string ...$arguments): array
{
    $result = ToolProcess::run(
        [
            PHP_BINARY,
            '-d', 'display_errors=1',
            '-d', 'error_reporting=E_ALL',
            '-d', 'allow_url_fopen=0',
            '-d', 'disable_functions=shell_exec,exec,system,passthru,popen,proc_open',
            AUDIT_TOOL,
            ...array_values($arguments),
        ],
        $cwd,
        ['PATH' => '/nonexistent'],
    );

    expect($result['output'])->not->toContain('Deprecated:');
    expect($result['output'])->not->toContain('Warning:');

    return [$result['exitCode'], $result['output']];
}

/**
 * Writes a workflow file into the temporary project's workflow directory.
 *
 * @param string $project The temporary project
 * @param string $name    The file name, such as 'test.yml'
 * @param string $content The workflow content
 */
function writeWorkflow(string $project, string $name, string $content): void
{
    $workflowDir = $project . '/.github/workflows';

    if (! is_dir($workflowDir)) {
        mkdir($workflowDir, 0o755, true);
    }

    file_put_contents($workflowDir . '/' . $name, $content);
}

/**
 * Wraps step lines in a minimal workflow so that the first step sits on line 7.
 *
 * @param  string $steps The step lines, already indented by six spaces
 * @return string The workflow content
 */
function workflowWithSteps(string $steps): string
{
    return <<<YAML
        name: Test
        on: [push]
        jobs:
          test:
            runs-on: ubuntu-latest
            steps:
        {$steps}

        YAML;
}

describe('WorkflowSecurityAudit', function (): void {
    afterEach(function (): void {
        TemporaryDirectories::removeAll();
    });

    it('passes actions pinned to a commit with a version comment', function (): void {
        $project = TemporaryDirectories::create();
        writeWorkflow($project, 'test.yml', workflowWithSteps(
            '      - uses: actions/checkout@' . PINNED_SHA . " # v4.2.2\n"
            . "      - name: Setup PHP\n"
            . '        uses: shivammathur/setup-php@cf4cade2721270509d5b1c766ab3549210a39a2a # 2.40.0',
        ));

        [$exitCode, $output] = runAudit($project);

        expect($exitCode)->toBe(0);
        expect($output)->toEndWith("0 problems.\n");
        expect($output)->toContain('Checked 2 references in 1 workflow files: 0 problems.');
    });

    it('fails a reference that is not a full lower-case commit SHA', function (): void {
        $project = TemporaryDirectories::create();
        writeWorkflow($project, 'test.yml', workflowWithSteps(
            "      - uses: actions/checkout@v4\n"
            . "      - uses: actions/setup-node@main\n"
            . "      - uses: actions/cache@11bd719 # v4\n"
            . '      - uses: actions/upload-artifact@11BD71901BBE5B1630CEEA73D27597364C9AF683 # v4.2.2',
        ));

        [$exitCode, $output] = runAudit($project);

        expect($exitCode)->toBe(1);
        expect($output)
            ->toContain('test.yml:7: not pinned to a commit SHA: ')
            ->toContain('test.yml:8: not pinned to a commit SHA: ')
            ->toContain('test.yml:9: not pinned to a commit SHA: ')
            ->toContain('test.yml:10: not pinned to a commit SHA: ')
            ->toContain('actions/checkout@v4')
            ->toContain('actions/setup-node@main')
            ->toContain('actions/cache@11bd719')
            ->toContain('actions/upload-artifact@11BD71901BBE5B1630CEEA73D27597364C9AF683')
            ->toContain('Checked 4 references in 1 workflow files: 4 problems.');
    });

    it('fails a pinned action with no version comment', function (): void {
        $project = TemporaryDirectories::create();
        writeWorkflow($project, 'test.yml', workflowWithSteps(
            '      - uses: actions/checkout@' . PINNED_SHA . "\n"
            . '      - uses: actions/cache@' . PINNED_SHA . ' # main',
        ));

        [$exitCode, $output] = runAudit($project);

        expect($exitCode)->toBe(1);
        expect($output)
            ->toContain('test.yml:7: no version comment: - uses: actions/checkout@' . PINNED_SHA)
            ->toContain('test.yml:8: no version comment: - uses: actions/cache@' . PINNED_SHA . ' # main')
            ->toContain('2 problems.');
    });

    it('reads the list form', function (): void {
        $project = TemporaryDirectories::create();
        writeWorkflow($project, 'test.yml', workflowWithSteps(
            "      - uses: actions/checkout@v4\n"
            . '      - uses: actions/cache@' . PINNED_SHA . ' # v4.2.2',
        ));

        [$exitCode, $output] = runAudit($project);

        expect($exitCode)->toBe(1);
        expect($output)
            ->toContain('test.yml:7: not pinned to a commit SHA: - uses: actions/checkout@v4')
            ->toContain('Checked 2 references in 1 workflow files: 1 problems.');
        expect($output)->not->toContain('test.yml:8:');
    });

    it('passes a local action', function (): void {
        $project = TemporaryDirectories::create();
        writeWorkflow($project, 'test.yml', workflowWithSteps('      - uses: ./.github/actions/setup'));

        [$exitCode, $output] = runAudit($project);

        expect($exitCode)->toBe(0);
        expect($output)->toContain('Checked 1 references in 1 workflow files: 0 problems.');
    });

    it('requires a digest on a docker reference', function (): void {
        $project = TemporaryDirectories::create();
        writeWorkflow($project, 'test.yml', workflowWithSteps(
            '      - uses: docker://ghcr.io/acme/tool@sha256:' . str_repeat('a1', 32) . "\n"
            . '      - uses: docker://ghcr.io/acme/tool:1.2.3',
        ));

        [$exitCode, $output] = runAudit($project);

        expect($exitCode)->toBe(1);
        expect($output)
            ->not->toContain('test.yml:7:')
            ->toContain('test.yml:8: image not pinned by digest: - uses: docker://ghcr.io/acme/tool:1.2.3')
            ->toContain('Checked 2 references in 1 workflow files: 1 problems.');
    });

    it('checks a reusable workflow like an action', function (): void {
        $project = TemporaryDirectories::create();
        writeWorkflow($project, 'floating.yml', <<<'YAML'
            name: Test
            on: [push]
            jobs:
              call:
                uses: acme/ci/.github/workflows/test.yml@main

            YAML);

        [$exitCode, $output] = runAudit($project);

        expect($exitCode)->toBe(1);
        expect($output)->toContain(
            'floating.yml:5: not pinned to a commit SHA: uses: acme/ci/.github/workflows/test.yml@main',
        );

        unlink($project . '/.github/workflows/floating.yml');
        writeWorkflow($project, 'pinned.yml', <<<'YAML'
            name: Test
            on: [push]
            jobs:
              call:
                uses: acme/ci/.github/workflows/test.yml@11bd71901bbe5b1630ceea73d27597364c9af683 # v1.0.0

            YAML);

        [$exitCode, $output] = runAudit($project);

        expect($exitCode)->toBe(0);
        expect($output)->toContain('Checked 1 references in 1 workflow files: 0 problems.');
    });

    it('reads a quoted reference', function (): void {
        $project = TemporaryDirectories::create();
        writeWorkflow($project, 'test.yml', workflowWithSteps(
            "      - uses: 'actions/checkout@" . PINNED_SHA . "' # v4.2.2\n"
            . '        uses: "actions/cache@' . PINNED_SHA . "\" # v4.2.2\n"
            . "      - uses: 'actions/setup-node@v4'",
        ));

        [$exitCode, $output] = runAudit($project);

        expect($exitCode)->toBe(1);
        expect($output)
            ->toContain("test.yml:9: not pinned to a commit SHA: - uses: 'actions/setup-node@v4'")
            ->toContain('Checked 3 references in 1 workflow files: 1 problems.');
    });

    it('fails a uses line it cannot read', function (): void {
        $project = TemporaryDirectories::create();
        writeWorkflow($project, 'test.yml', workflowWithSteps(
            "      - { uses: actions/checkout@v4 }\n"
            . '      - "uses": actions/checkout@' . PINNED_SHA . ' # v4.2.2',
        ));

        [$exitCode, $output] = runAudit($project);

        expect($exitCode)->toBe(1);
        expect($output)
            ->toContain('test.yml:7: cannot read this uses line: - { uses: actions/checkout@v4 }')
            ->toContain('test.yml:8: cannot read this uses line: - "uses": actions/checkout@' . PINNED_SHA)
            ->toContain('Checked 2 references in 1 workflow files: 2 problems.');
    });

    it('ignores a commented line', function (): void {
        $project = TemporaryDirectories::create();
        writeWorkflow($project, 'test.yml', workflowWithSteps(
            '      - uses: actions/checkout@' . PINNED_SHA . " # v4.2.2\n"
            . '      # uses: actions/checkout@v4',
        ));

        [$exitCode, $output] = runAudit($project);

        expect($exitCode)->toBe(0);
        expect($output)->toContain('Checked 1 references in 1 workflow files: 0 problems.');
    });

    it('reads .yml and .yaml files', function (): void {
        $project = TemporaryDirectories::create();
        $workflow = workflowWithSteps('      - uses: actions/checkout@' . PINNED_SHA . ' # v4.2.2');
        writeWorkflow($project, 'test.yml', $workflow);
        writeWorkflow($project, 'other.yaml', $workflow);

        [$exitCode, $output] = runAudit($project);

        expect($exitCode)->toBe(0);
        expect($output)->toContain('Checked 2 references in 2 workflow files: 0 problems.');
    });

    it('reads dot-prefixed and upper-case workflow files', function (): void {
        $project = TemporaryDirectories::create();
        writeWorkflow($project, 'good.yml', workflowWithSteps(
            '      - uses: actions/checkout@' . PINNED_SHA . ' # v4.2.2',
        ));
        writeWorkflow($project, '.hidden.yml', workflowWithSteps('      - uses: actions/checkout@v4'));
        writeWorkflow($project, 'UPPER.YML', workflowWithSteps('      - uses: actions/checkout@v4'));

        [$exitCode, $output] = runAudit($project);

        expect($exitCode)->toBe(1);
        expect($output)
            ->toContain('.hidden.yml:7: not pinned to a commit SHA: - uses: actions/checkout@v4')
            ->toContain('UPPER.YML:7: not pinned to a commit SHA: - uses: actions/checkout@v4')
            ->toContain('3 workflow files');
    });

    it('fails a workflow file it cannot read', function (): void {
        $project = TemporaryDirectories::create();
        writeWorkflow($project, 'good.yml', workflowWithSteps(
            '      - uses: actions/checkout@' . PINNED_SHA . ' # v4.2.2',
        ));
        mkdir($project . '/.github/workflows/sub.yml');

        [$exitCode, $output] = runAudit($project);

        expect($exitCode)->toBe(1);
        expect($output)->toContain('sub.yml: cannot read this file');
    });

    it('fails when there is nothing to check', function (): void {
        $project = TemporaryDirectories::create();
        [$exitCode, $output] = runAudit($project);

        expect($exitCode)->toBe(1);
        expect($output)->toContain('No workflow directory');

        mkdir($project . '/.github/workflows', 0o755, true);

        [$exitCode, $output] = runAudit($project);

        expect($exitCode)->toBe(1);
        expect($output)->toContain('No workflow files');
    });

    it('rejects every argument but --help', function (): void {
        $project = TemporaryDirectories::create();
        $workflow = workflowWithSteps("      - uses: actions/checkout@v4\n");
        writeWorkflow($project, 'test.yml', $workflow);

        foreach (['--fix', '--token=x', 'extra'] as $argument) {
            [$exitCode, $output] = runAudit($project, $argument);

            expect($exitCode)->toBe(2);
            expect($output)->toContain('Usage:');
            expect($output)->not->toContain('Checked');
            expect(file_get_contents($project . '/.github/workflows/test.yml'))->toBe($workflow);
        }

        [$exitCode] = runAudit($project, '--help', '--fix');

        expect($exitCode)->toBe(2);
    });

    it('prints usage for --help', function (): void {
        $project = TemporaryDirectories::create();
        [$exitCode, $output] = runAudit($project, '--help');

        expect($exitCode)->toBe(0);
        expect($output)->toContain('Usage:')->toContain('--help');
        expect($output)->not->toContain('--fix');
        expect($output)->not->toContain('--token');
    });

    it('treats shell metacharacters as text', function (): void {
        $project = TemporaryDirectories::create();
        writeWorkflow($project, 'test.yml', workflowWithSteps(
            "      - uses: actions/checkout@v4; touch pwned\n"
            . '      - uses: $(touch pwned)',
        ));

        [$exitCode, $output] = runAudit($project);

        expect($exitCode)->toBe(1);
        expect($output)
            ->toContain('test.yml:7: ')
            ->toContain('actions/checkout@v4; touch pwned')
            ->toContain('test.yml:8: ')
            ->toContain('$(touch pwned)')
            ->toContain('2 problems.');
        expect(file_exists($project . '/pwned'))->toBeFalse();
        expect(file_exists($project . '/.github/workflows/pwned'))->toBeFalse();
    });

    it('contains no network or process call', function (): void {
        $source = (string) file_get_contents(AUDIT_TOOL);

        $needles = [
            'shell_exec', 'proc_open', 'popen', 'passthru', 'exec(', 'system(', 'curl_', 'fsockopen', 'http', '`',
        ];

        foreach ($needles as $needle) {
            expect(stripos($source, $needle))->toBeFalse("The tool's source contains {$needle}");
        }
    });
});
