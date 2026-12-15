<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

use function fclose;
use function file_exists;
use function file_get_contents;
use function file_put_contents;
use function is_dir;
use function mkdir;
use function proc_close;
use function proc_open;
use function rmdir;
use function str_repeat;
use function stream_get_contents;
use function stripos;
use function sys_get_temp_dir;
use function uniqid;
use function unlink;

const PINNED_SHA = '11bd71901bbe5b1630ceea73d27597364c9af683';

/**
 * Runs the audit tool in a separate PHP process with no network, no process functions and a PATH that reaches nothing.
 *
 * @param  string                   $toolPath     The path of the audit tool
 * @param  string                   $cwd          The project directory to run the tool in
 * @param  string                   ...$arguments The arguments passed to the tool
 * @return array{0: int, 1: string} The exit code and the combined output
 */
function runAudit(string $toolPath, string $cwd, string ...$arguments): array
{
    $process = proc_open(
        [
            PHP_BINARY,
            '-d', 'display_errors=1',
            '-d', 'error_reporting=E_ALL',
            '-d', 'allow_url_fopen=0',
            '-d', 'disable_functions=shell_exec,exec,system,passthru,popen,proc_open',
            $toolPath,
            ...$arguments,
        ],
        [1 => ['pipe', 'w'], 2 => ['redirect', 1]],
        $pipes,
        $cwd,
        ['PATH' => '/nonexistent'],
    );

    expect($process)->toBeResource();

    $output = (string) stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $exitCode = proc_close($process);

    expect($output)->not->toContain('Deprecated:')->not->toContain('Warning:');

    return [$exitCode, $output];
}

/**
 * Writes a workflow file into the temporary project's workflow directory.
 *
 * @param string $workflowDir The workflow directory of the temporary project
 * @param string $name        The file name, such as 'test.yml'
 * @param string $content     The workflow content
 */
function writeWorkflow(string $workflowDir, string $name, string $content): void
{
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
    beforeEach(function (): void {
        $this->projectDir = sys_get_temp_dir() . '/workflow-audit-' . uniqid();
        $this->workflowDir = $this->projectDir . '/.github/workflows';
        $this->toolPath = __DIR__ . '/../../tools/workflow-security-audit.php';

        mkdir($this->projectDir, 0o755, true);
    });

    afterEach(function (): void {
        if (! is_dir($this->projectDir)) {
            return;
        }

        $entries = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->projectDir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($entries as $entry) {
            $entry->isDir() && ! $entry->isLink() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
        }

        rmdir($this->projectDir);
    });

    it('passes actions pinned to a commit with a version comment', function (): void {
        writeWorkflow($this->workflowDir, 'test.yml', workflowWithSteps(
            '      - uses: actions/checkout@' . PINNED_SHA . " # v4.2.2\n"
            . "      - name: Setup PHP\n"
            . '        uses: shivammathur/setup-php@cf4cade2721270509d5b1c766ab3549210a39a2a # 2.40.0',
        ));

        [$exitCode, $output] = runAudit($this->toolPath, $this->projectDir);

        expect($exitCode)->toBe(0);
        expect($output)->toEndWith("0 problems.\n");
        expect($output)->toContain('Checked 2 references in 1 workflow files: 0 problems.');
    });

    it('fails a reference that is not a full lower-case commit SHA', function (): void {
        writeWorkflow($this->workflowDir, 'test.yml', workflowWithSteps(
            "      - uses: actions/checkout@v4\n"
            . "      - uses: actions/setup-node@main\n"
            . "      - uses: actions/cache@11bd719 # v4\n"
            . '      - uses: actions/upload-artifact@11BD71901BBE5B1630CEEA73D27597364C9AF683 # v4.2.2',
        ));

        [$exitCode, $output] = runAudit($this->toolPath, $this->projectDir);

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
        writeWorkflow($this->workflowDir, 'test.yml', workflowWithSteps(
            '      - uses: actions/checkout@' . PINNED_SHA . "\n"
            . '      - uses: actions/cache@' . PINNED_SHA . ' # main',
        ));

        [$exitCode, $output] = runAudit($this->toolPath, $this->projectDir);

        expect($exitCode)->toBe(1);
        expect($output)
            ->toContain('test.yml:7: no version comment: - uses: actions/checkout@' . PINNED_SHA)
            ->toContain('test.yml:8: no version comment: - uses: actions/cache@' . PINNED_SHA . ' # main')
            ->toContain('2 problems.');
    });

    it('reads the list form', function (): void {
        writeWorkflow($this->workflowDir, 'test.yml', workflowWithSteps(
            "      - uses: actions/checkout@v4\n"
            . '      - uses: actions/cache@' . PINNED_SHA . ' # v4.2.2',
        ));

        [$exitCode, $output] = runAudit($this->toolPath, $this->projectDir);

        expect($exitCode)->toBe(1);
        expect($output)
            ->toContain('test.yml:7: not pinned to a commit SHA: - uses: actions/checkout@v4')
            ->not->toContain('test.yml:8:')
            ->toContain('Checked 2 references in 1 workflow files: 1 problems.');
    });

    it('passes a local action', function (): void {
        writeWorkflow($this->workflowDir, 'test.yml', workflowWithSteps('      - uses: ./.github/actions/setup'));

        [$exitCode, $output] = runAudit($this->toolPath, $this->projectDir);

        expect($exitCode)->toBe(0);
        expect($output)->toContain('Checked 1 references in 1 workflow files: 0 problems.');
    });

    it('requires a digest on a docker reference', function (): void {
        writeWorkflow($this->workflowDir, 'test.yml', workflowWithSteps(
            '      - uses: docker://ghcr.io/acme/tool@sha256:' . str_repeat('a1', 32) . "\n"
            . '      - uses: docker://ghcr.io/acme/tool:1.2.3',
        ));

        [$exitCode, $output] = runAudit($this->toolPath, $this->projectDir);

        expect($exitCode)->toBe(1);
        expect($output)
            ->not->toContain('test.yml:7:')
            ->toContain('test.yml:8: image not pinned by digest: - uses: docker://ghcr.io/acme/tool:1.2.3')
            ->toContain('Checked 2 references in 1 workflow files: 1 problems.');
    });

    it('checks a reusable workflow like an action', function (): void {
        writeWorkflow($this->workflowDir, 'floating.yml', <<<'YAML'
            name: Test
            on: [push]
            jobs:
              call:
                uses: acme/ci/.github/workflows/test.yml@main

            YAML);

        [$exitCode, $output] = runAudit($this->toolPath, $this->projectDir);

        expect($exitCode)->toBe(1);
        expect($output)->toContain(
            'floating.yml:5: not pinned to a commit SHA: uses: acme/ci/.github/workflows/test.yml@main',
        );

        unlink($this->workflowDir . '/floating.yml');
        writeWorkflow($this->workflowDir, 'pinned.yml', <<<'YAML'
            name: Test
            on: [push]
            jobs:
              call:
                uses: acme/ci/.github/workflows/test.yml@11bd71901bbe5b1630ceea73d27597364c9af683 # v1.0.0

            YAML);

        [$exitCode, $output] = runAudit($this->toolPath, $this->projectDir);

        expect($exitCode)->toBe(0);
        expect($output)->toContain('Checked 1 references in 1 workflow files: 0 problems.');
    });

    it('reads a quoted reference', function (): void {
        writeWorkflow($this->workflowDir, 'test.yml', workflowWithSteps(
            "      - uses: 'actions/checkout@" . PINNED_SHA . "' # v4.2.2\n"
            . '        uses: "actions/cache@' . PINNED_SHA . "\" # v4.2.2\n"
            . "      - uses: 'actions/setup-node@v4'",
        ));

        [$exitCode, $output] = runAudit($this->toolPath, $this->projectDir);

        expect($exitCode)->toBe(1);
        expect($output)
            ->toContain("test.yml:9: not pinned to a commit SHA: - uses: 'actions/setup-node@v4'")
            ->toContain('Checked 3 references in 1 workflow files: 1 problems.');
    });

    it('fails a uses line it cannot read', function (): void {
        writeWorkflow($this->workflowDir, 'test.yml', workflowWithSteps(
            "      - { uses: actions/checkout@v4 }\n"
            . '      - "uses": actions/checkout@' . PINNED_SHA . ' # v4.2.2',
        ));

        [$exitCode, $output] = runAudit($this->toolPath, $this->projectDir);

        expect($exitCode)->toBe(1);
        expect($output)
            ->toContain('test.yml:7: cannot read this uses line: - { uses: actions/checkout@v4 }')
            ->toContain('test.yml:8: cannot read this uses line: - "uses": actions/checkout@' . PINNED_SHA)
            ->toContain('Checked 2 references in 1 workflow files: 2 problems.');
    });

    it('ignores a commented line', function (): void {
        writeWorkflow($this->workflowDir, 'test.yml', workflowWithSteps(
            '      - uses: actions/checkout@' . PINNED_SHA . " # v4.2.2\n"
            . '      # uses: actions/checkout@v4',
        ));

        [$exitCode, $output] = runAudit($this->toolPath, $this->projectDir);

        expect($exitCode)->toBe(0);
        expect($output)->toContain('Checked 1 references in 1 workflow files: 0 problems.');
    });

    it('reads .yml and .yaml files', function (): void {
        $workflow = workflowWithSteps('      - uses: actions/checkout@' . PINNED_SHA . ' # v4.2.2');
        writeWorkflow($this->workflowDir, 'test.yml', $workflow);
        writeWorkflow($this->workflowDir, 'other.yaml', $workflow);

        [$exitCode, $output] = runAudit($this->toolPath, $this->projectDir);

        expect($exitCode)->toBe(0);
        expect($output)->toContain('Checked 2 references in 2 workflow files: 0 problems.');
    });

    it('reads dot-prefixed and upper-case workflow files', function (): void {
        writeWorkflow($this->workflowDir, 'good.yml', workflowWithSteps(
            '      - uses: actions/checkout@' . PINNED_SHA . ' # v4.2.2',
        ));
        writeWorkflow($this->workflowDir, '.hidden.yml', workflowWithSteps('      - uses: actions/checkout@v4'));
        writeWorkflow($this->workflowDir, 'UPPER.YML', workflowWithSteps('      - uses: actions/checkout@v4'));

        [$exitCode, $output] = runAudit($this->toolPath, $this->projectDir);

        expect($exitCode)->toBe(1);
        expect($output)
            ->toContain('.hidden.yml:7: not pinned to a commit SHA: - uses: actions/checkout@v4')
            ->toContain('UPPER.YML:7: not pinned to a commit SHA: - uses: actions/checkout@v4')
            ->toContain('3 workflow files');
    });

    it('fails a workflow file it cannot read', function (): void {
        writeWorkflow($this->workflowDir, 'good.yml', workflowWithSteps(
            '      - uses: actions/checkout@' . PINNED_SHA . ' # v4.2.2',
        ));
        mkdir($this->workflowDir . '/sub.yml');

        [$exitCode, $output] = runAudit($this->toolPath, $this->projectDir);

        expect($exitCode)->toBe(1);
        expect($output)->toContain('sub.yml: cannot read this file');
    });

    it('fails when there is nothing to check', function (): void {
        [$exitCode, $output] = runAudit($this->toolPath, $this->projectDir);

        expect($exitCode)->toBe(1);
        expect($output)->toContain('No workflow directory');

        mkdir($this->workflowDir, 0o755, true);

        [$exitCode, $output] = runAudit($this->toolPath, $this->projectDir);

        expect($exitCode)->toBe(1);
        expect($output)->toContain('No workflow files');
    });

    it('rejects every argument but --help', function (): void {
        $workflow = workflowWithSteps("      - uses: actions/checkout@v4\n");
        writeWorkflow($this->workflowDir, 'test.yml', $workflow);

        foreach (['--fix', '--token=x', 'extra'] as $argument) {
            [$exitCode, $output] = runAudit($this->toolPath, $this->projectDir, $argument);

            expect($exitCode)->toBe(2);
            expect($output)->toContain('Usage:')->not->toContain('Checked');
            expect(file_get_contents($this->workflowDir . '/test.yml'))->toBe($workflow);
        }

        [$exitCode] = runAudit($this->toolPath, $this->projectDir, '--help', '--fix');

        expect($exitCode)->toBe(2);
    });

    it('prints usage for --help', function (): void {
        [$exitCode, $output] = runAudit($this->toolPath, $this->projectDir, '--help');

        expect($exitCode)->toBe(0);
        expect($output)->toContain('Usage:')->toContain('--help')->not->toContain('--fix')->not->toContain('--token');
    });

    it('treats shell metacharacters as text', function (): void {
        writeWorkflow($this->workflowDir, 'test.yml', workflowWithSteps(
            "      - uses: actions/checkout@v4; touch pwned\n"
            . '      - uses: $(touch pwned)',
        ));

        [$exitCode, $output] = runAudit($this->toolPath, $this->projectDir);

        expect($exitCode)->toBe(1);
        expect($output)
            ->toContain('test.yml:7: ')
            ->toContain('actions/checkout@v4; touch pwned')
            ->toContain('test.yml:8: ')
            ->toContain('$(touch pwned)')
            ->toContain('2 problems.');
        expect(file_exists($this->projectDir . '/pwned'))->toBeFalse();
        expect(file_exists($this->workflowDir . '/pwned'))->toBeFalse();
    });

    it('contains no network or process call', function (): void {
        $source = (string) file_get_contents($this->toolPath);

        $needles = [
            'shell_exec', 'proc_open', 'popen', 'passthru', 'exec(', 'system(', 'curl_', 'fsockopen', 'http', '`',
        ];

        foreach ($needles as $needle) {
            expect(stripos($source, $needle))->toBeFalse("The tool's source contains {$needle}");
        }
    });
});
