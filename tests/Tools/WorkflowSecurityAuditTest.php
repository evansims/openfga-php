<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools;

use ReflectionClass;

use function escapeshellarg;
use function fclose;
use function file_put_contents;
use function implode;
use function proc_close;
use function proc_open;
use function stream_get_contents;
use function sys_get_temp_dir;
use function unlink;

function runAudit(string $toolPath, string $cwd, string $arguments = ''): string
{
    $command = implode(' ', [
        escapeshellarg(PHP_BINARY),
        '-d display_errors=1',
        '-d error_reporting=E_ALL',
        '-d allow_url_fopen=0',
        escapeshellarg($toolPath),
        $arguments,
        '2>&1',
    ]);

    $process = proc_open($command, [1 => ['pipe', 'w']], $pipes, $cwd, ['PATH' => __DIR__ . '/Fixtures:/usr/bin:/bin']);

    expect($process)->toBeResource();

    $output = (string) stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    proc_close($process);

    expect($output)->not->toContain('Deprecated:');

    return $output;
}

describe('WorkflowSecurityAudit', function (): void {
    beforeEach(function (): void {
        $this->tempProjectDir = sys_get_temp_dir() . '/test-project-' . uniqid();
        $this->tempDir = $this->tempProjectDir . '/.github/workflows';
        $this->toolPath = __DIR__ . '/../../tools/workflow-security-audit.php';

        // Create temp directory structure
        if (! is_dir($this->tempDir)) {
            mkdir($this->tempDir, 0o755, true);
        }
    });

    afterEach(function (): void {
        // Clean up temp files
        if (is_dir($this->tempProjectDir)) {
            $removeDirectory = function (string $dir) use (&$removeDirectory): void {
                if (is_dir($dir)) {
                    $objects = scandir($dir);

                    foreach ($objects as $object) {
                        if ('.' !== $object && '..' !== $object) {
                            if (is_dir($dir . '/' . $object) && ! is_link($dir . '/' . $object)) {
                                $removeDirectory($dir . '/' . $object);
                            } else {
                                unlink($dir . '/' . $object);
                            }
                        }
                    }
                    rmdir($dir);
                }
            };
            $removeDirectory($this->tempProjectDir);
        }
    });

    it('detects unpinned actions', function (): void {
        $workflowContent = <<<'YAML'
            name: Test Workflow
            on: [push]
            jobs:
              test:
                runs-on: ubuntu-latest
                steps:
                  - name: Checkout
                    uses: actions/checkout@v4
                  - name: Setup PHP
                    uses: shivammathur/setup-php@v2
            YAML;

        file_put_contents($this->tempDir . '/test.yml', $workflowContent);

        $output = runAudit($this->toolPath, $this->tempProjectDir);

        expect($output)->toContain('Not pinned to commit hash');
        expect($output)->toContain('actions/checkout@v4');
        expect($output)->toContain('shivammathur/setup-php@v2');
    });

    it('validates properly pinned actions', function (): void {
        $workflowContent = <<<'YAML'
            name: Test Workflow
            on: [push]
            jobs:
              test:
                runs-on: ubuntu-latest
                steps:
                  - name: Checkout
                    uses: actions/checkout@11bd71901bbe5b1630ceea73d27597364c9af683 # v4.2.2
                  - name: Setup PHP
                    uses: shivammathur/setup-php@cf4cade2721270509d5b1c766ab3549210a39a2a # v2.3.3
            YAML;

        file_put_contents($this->tempDir . '/test.yml', $workflowContent);

        $output = runAudit($this->toolPath, $this->tempProjectDir);

        expect($output)->not->toContain('Not pinned to commit hash');
        expect($output)->toContain('is up to date');
    });

    it('detects missing version comments', function (): void {
        $workflowContent = <<<'YAML'
            name: Test Workflow
            on: [push]
            jobs:
              test:
                runs-on: ubuntu-latest
                steps:
                  - name: Checkout
                    uses: actions/checkout@11bd71901bbe5b1630ceea73d27597364c9af683
            YAML;

        file_put_contents($this->tempDir . '/test.yml', $workflowContent);

        $output = runAudit($this->toolPath, $this->tempProjectDir);

        expect($output)->toContain('Missing version comment');
    });

    it('shows help when requested', function (): void {
        $output = runAudit($this->toolPath, $this->tempProjectDir, '--help');

        expect($output)->toContain('GitHub Workflow Security Audit Tool');
        expect($output)->toContain('Usage:');
        expect($output)->toContain('--fix');
        expect($output)->toContain('--token');
        expect($output)->toContain('--help');
    });

    it('handles empty workflow directory gracefully', function (): void {
        $emptyProjectDir = sys_get_temp_dir() . '/empty-project-' . uniqid();
        $emptyWorkflowDir = $emptyProjectDir . '/.github/workflows';
        mkdir($emptyWorkflowDir, 0o755, true);

        $output = runAudit($this->toolPath, $emptyProjectDir);

        // Clean up
        rmdir($emptyWorkflowDir);
        rmdir($emptyProjectDir . '/.github');
        rmdir($emptyProjectDir);

        expect($output)->toContain('No workflow files found');
    });

    it('validates workflow file patterns', function (): void {
        // Test both .yml and .yaml extensions
        $workflowContent = <<<'YAML'
            name: Test Workflow
            on: [push]
            jobs:
              test:
                runs-on: ubuntu-latest
                steps:
                  - name: Test
                    uses: actions/checkout@11bd71901bbe5b1630ceea73d27597364c9af683 # v4.2.2
            YAML;

        file_put_contents($this->tempDir . '/test.yml', $workflowContent);
        file_put_contents($this->tempDir . '/test2.yaml', $workflowContent);

        $output = runAudit($this->toolPath, $this->tempProjectDir);

        expect($output)->toContain('Found 2 workflow files');
        expect($output)->toContain('test.yml');
        expect($output)->toContain('test2.yaml');
    });

    it('handles invalid workflow content gracefully', function (): void {
        $invalidContent = <<<'YAML'
            name: Test Workflow
            on: [push]
            jobs:
              test:
                runs-on: ubuntu-latest
                steps:
                  - name: Invalid uses
                    uses: not-a-valid-action-format
            YAML;

        file_put_contents($this->tempDir . '/invalid.yml', $invalidContent);

        $output = runAudit($this->toolPath, $this->tempProjectDir);

        expect($output)->toContain('Invalid uses statement format');
    });

    it('detects and uses gh CLI when available', function (): void {
        $workflowContent = <<<'YAML'
            name: Test Workflow
            on: [push]
            jobs:
              test:
                runs-on: ubuntu-latest
                steps:
                  - name: Checkout
                    uses: actions/checkout@11bd71901bbe5b1630ceea73d27597364c9af683 # v4.2.2
            YAML;

        file_put_contents($this->tempDir . '/test.yml', $workflowContent);

        $output = runAudit($this->toolPath, $this->tempProjectDir);

        expect($output)->toContain('Using GitHub CLI (gh) for authentication');
    });

    it('reports an available update for an outdated pin', function (): void {
        file_put_contents($this->tempDir . '/test.yml', <<<'YAML'
            name: Test Workflow
            on: [push]
            jobs:
              test:
                runs-on: ubuntu-latest
                steps:
                  - name: Checkout
                    uses: actions/checkout@0000000000000000000000000000000000000000 # v4.0.0
            YAML);

        $output = runAudit($this->toolPath, $this->tempProjectDir);

        expect($output)->toContain('Update available for actions/checkout');
        expect($output)->toContain('11bd71901bbe5b1630ceea73d27597364c9af683 # v4.2.2');
    });

    it('preserves proper line formatting when updating', function (): void {
        // Include the tool file to access the class
        require_once __DIR__ . '/../../tools/workflow-security-audit.php';

        // Test that buildUpdatedLine preserves indentation and structure
        $audit = new ReflectionClass('WorkflowSecurityAudit');
        $method = $audit->getMethod('buildUpdatedLine');
        $instance = $audit->newInstanceWithoutConstructor();

        $testCases = [
            [
                'original' => '      - uses: actions/checkout@v4',
                'action' => 'actions/checkout',
                'hash' => '11bd71901bbe5b1630ceea73d27597364c9af683',
                'version' => 'v4.2.2',
                'expected' => '      - uses: actions/checkout@11bd71901bbe5b1630ceea73d27597364c9af683 # v4.2.2',
            ],
            [
                'original' => '        uses: shivammathur/setup-php@v2',
                'action' => 'shivammathur/setup-php',
                'hash' => 'cf4cade2721270509d5b1c766ab3549210a39a2a',
                'version' => 'v2.3.3',
                'expected' => '        uses: shivammathur/setup-php@cf4cade2721270509d5b1c766ab3549210a39a2a # v2.3.3',
            ],
            [
                'original' => '      - uses: actions/checkout@11bd71901bbe5b1630ceea73d27597364c9af683 # v4.2.1',
                'action' => 'actions/checkout',
                'hash' => '11bd71901bbe5b1630ceea73d27597364c9af683',
                'version' => 'v4.2.2',
                'expected' => '      - uses: actions/checkout@11bd71901bbe5b1630ceea73d27597364c9af683 # v4.2.2',
            ],
        ];

        foreach ($testCases as $test) {
            $result = $method->invoke($instance, $test['original'], $test['action'], $test['hash'], $test['version']);
            expect($result)->toBe($test['expected']);
        }
    });
});
