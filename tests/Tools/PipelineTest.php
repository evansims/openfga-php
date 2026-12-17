<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools;

use const INI_SCANNER_RAW;
use const JSON_THROW_ON_ERROR;
use const PHP_BINARY;

use FilesystemIterator;
use OpenFGA\Client;
use OpenFGA\Tools\Release\TagRelease;
use PHPUnit\Framework\{Assert, Exception, ExpectationFailedException};
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SimpleXMLElement;

use function array_column;
use function array_filter;
use function array_unique;
use function array_values;
use function bin2hex;
use function chmod;
use function count;
use function dirname;
use function escapeshellarg;
use function explode;
use function fclose;
use function file_get_contents;
use function file_put_contents;
use function getenv;
use function implode;
use function json_decode;
use function ltrim;
use function mkdir;
use function parse_ini_file;
use function preg_match;
use function preg_match_all;
use function proc_close;
use function proc_open;
use function random_bytes;
use function realpath;
use function restore_error_handler;
use function rmdir;
use function scandir;
use function set_error_handler;
use function sort;
use function str_ends_with;
use function str_starts_with;
use function stream_get_contents;
use function strlen;
use function strstr;
use function substr;
use function substr_count;
use function sys_get_temp_dir;
use function trim;
use function unlink;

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

/**
 * Lists the workflow files of the repository, whatever the case or prefix of their names.
 *
 * An entry named like a workflow file that is not a file fails the test when pipelineFile() reads it.
 *
 * @return list<string> The paths relative to the repository root, such as '.github/workflows/test-unit.yml'
 */
function pipelineWorkflows(): array
{
    $names = scandir(dirname(__DIR__, 2) . '/.github/workflows');
    $files = [];

    foreach (false === $names ? [] : $names as $name) {
        if (1 === preg_match('/\.ya?ml$/i', $name)) {
            $files[] = '.github/workflows/' . $name;
        }
    }

    sort($files);

    expect($files)->not->toBeEmpty();

    return $files;
}

/**
 * Lists every issue handler of a Psalm configuration, from every issueHandlers block, because Psalm merges them all.
 *
 * An issue named twice, in one block or in two, keeps what each element says, so a guard must read every one.
 *
 * @param  string                                      $config The Psalm configuration, such as psalm.xml.dist
 * @return list<array{0: string, 1: SimpleXMLElement}> Each handler's issue and element, such as TaintedFile
 */
function pipelineIssueHandlers(string $config): array
{
    $handlers = [];

    foreach ((new SimpleXMLElement($config))->issueHandlers ?? [] as $block) {
        foreach ($block->children() ?? [] as $issue => $handler) {
            $handlers[] = [$issue, $handler];
        }
    }

    return $handlers;
}

/**
 * Lists the taint suppressions of a Psalm configuration that reach past tools/.
 *
 * Psalm resolves each name with realpath(), so a name counts as inside tools/ only when it resolves there and has no
 * '..' segment or wildcard that could make it mean something else.
 *
 * @param string $config The Psalm configuration, such as the content of psalm.xml.dist
 *
 * @throws Exception                  When PHPUnit cannot run the assertion
 * @throws ExpectationFailedException When the tools directory cannot be resolved
 *
 * @return list<string> Each problem, such as 'TaintedFile reaches src' or 'TaintedFile is set for the whole project'
 */
function pipelineTaintProblems(string $config): array
{
    $root = dirname(__DIR__, 2);
    $tools = realpath($root . '/tools');
    Assert::assertIsString($tools);
    $problems = [];

    foreach (pipelineIssueHandlers($config) as [$name, $handler]) {
        if (! str_starts_with($name, 'Tainted')) {
            continue;
        }

        if (isset($handler['errorLevel'])) {
            $problems[] = $name . ' is set for the whole project';
        }

        foreach ($handler->errorLevel ?? [] as $level) {
            foreach ($level->children() ?? [] as $scope) {
                $path = (string) $scope['name'];
                $resolved = realpath($root . '/' . $path);

                if (
                    1 === preg_match('#(?:^|/)\.\.(?:/|$)|[*?\[{]#', $path)
                    || false === $resolved
                    || ! str_starts_with($resolved . '/', $tools . '/')
                ) {
                    $problems[] = $name . ' reaches ' . $path;
                }
            }
        }
    }

    return $problems;
}

/**
 * Lists the InternalMethod suppressions of a Psalm configuration that reach past Pest's own methods.
 *
 * Pest marks the matchers and dataset calls every test uses as internal, so Psalm may ignore InternalMethod only for
 * methods of a named Pest class: one method, as in Pest\Mixins\Expectation::toBe, or all of them, as in
 * /^Pest\\Mixins\\Expectation::/. A suppression for a directory, a file or the whole project, or for any other
 * method, is a problem.
 *
 * @param  string       $config The Psalm configuration, such as the content of psalm.xml.dist
 * @return list<string> Each problem, such as 'InternalMethod reaches directory tests/Tools'
 */
function pipelineInternalMethodProblems(string $config): array
{
    $problems = [];

    foreach (pipelineIssueHandlers($config) as [$issue, $handler]) {
        if ('InternalMethod' !== $issue) {
            continue;
        }

        if (isset($handler['errorLevel'])) {
            $problems[] = 'InternalMethod is set for the whole project';
        }

        foreach ($handler->errorLevel ?? [] as $level) {
            foreach ($level->children() ?? [] as $kind => $scope) {
                $name = (string) $scope['name'];
                $pestMethods = 1 === preg_match('/^Pest(?:\\\\\w+)+::\w+$/', $name)
                    || 1 === preg_match('#^/\^Pest(?:\\\\\\\\\w+)+::/$#', $name);

                if ('referencedMethod' !== $kind || ! $pestMethods) {
                    $problems[] = "InternalMethod reaches {$kind} {$name}";
                }
            }
        }
    }

    return $problems;
}

/**
 * Splits a workflow file into its list items, each with the job it belongs to.
 *
 * An item runs from a line starting with '-' and a space or the line end to the next line that is not indented deeper.
 *
 * @param  string                                 $path The workflow path relative to the repository root
 * @return list<array{job: string, step: string}> The items, such as ['job' => 'tests', 'step' => '- name: Checkout']
 */
function pipelineSteps(string $path): array
{
    $lines = explode("\n", pipelineFile($path));
    $steps = [];
    $job = '';

    foreach ($lines as $index => $line) {
        if (1 === preg_match('/^  ([\w-]+):\s*$/', $line, $match)) {
            $job = $match[1];
        }

        if (1 !== preg_match('/^(\s*)-(?:\s|$)/', $line, $match)) {
            continue;
        }

        $indent = strlen($match[1]);
        $step = [$line];

        for ($next = $index + 1; $next < count($lines); ++$next) {
            $text = $lines[$next];

            if ('' !== trim($text) && strlen($text) - strlen(ltrim($text)) <= $indent) {
                break;
            }

            $step[] = $text;
        }

        $steps[] = ['job' => $job, 'step' => implode("\n", $step)];
    }

    return $steps;
}

/**
 * Runs tools/docs-lint.php on README.md with a stand-in Vale that prints the given findings.
 *
 * @param string $valeOutput What the stand-in Vale prints, one finding per line
 *
 * @throws Exception                  When PHPUnit cannot run the assertion
 * @throws ExpectationFailedException When the output file cannot be created or the process cannot start
 *
 * @return array{0: int, 1: string} The exit code and the standard output of docs-lint.php
 */
function runDocsLintWithVale(string $valeOutput): array
{
    $bin = sys_get_temp_dir() . '/docs-lint-vale-' . bin2hex(random_bytes(4));
    mkdir($bin);
    file_put_contents(
        $bin . '/vale',
        "#!/bin/sh\nif [ \"$1\" = \"--version\" ]; then echo 'vale version 3.31.0'; exit 0; fi\nprintf '%s' "
        . escapeshellarg($valeOutput) . "\nexit 0\n",
    );
    chmod($bin . '/vale', 0o755);

    try {
        $stdout = tmpfile();
        Assert::assertIsResource($stdout);

        $process = proc_open(
            [PHP_BINARY, 'tools/docs-lint.php', 'README.md'],
            [1 => $stdout, 2 => ['file', '/dev/null', 'w']],
            $pipes,
            dirname(__DIR__, 2),
            ['PATH' => $bin . ':' . (string) getenv('PATH')],
        );
        Assert::assertIsResource($process);

        $exitCode = proc_close($process);
        rewind($stdout);
        $output = (string) stream_get_contents($stdout);
        fclose($stdout);

        return [$exitCode, $output];
    } finally {
        unlink($bin . '/vale');
        rmdir($bin);
    }
}

describe('Pipeline', function (): void {
    it('runs Psalm with taint analysis', function (): void {
        $files = ['composer.json', ...pipelineWorkflows()];

        $disabling = array_filter(
            $files,
            static fn (string $file): bool => 1 === preg_match('/--no-taint-analysis|--shepherd/', pipelineFile($file)),
        );

        expect($disabling)->toBe([]);
        expect(pipelineFile('composer.json'))->toContain('"@php ./vendor/bin/psalm"');
        expect(pipelineFile('.github/workflows/quality-static-analysis.yml'))
            ->toContain("run: vendor/bin/psalm --output-format=github\n");
        $psalm = pipelineFile('psalm.xml.dist');

        expect($psalm)->toContain('runTaintAnalysis="true"');
        expect($psalm)->not->toContain('errorBaseline');
        expect($psalm)->not->toContain('<ignoreFiles');
        expect(pipelineTaintProblems($psalm))->toBe([]);
        expect(pipelineInternalMethodProblems($psalm))->toBe([]);
    });

    it('accepts an InternalMethod suppression for the methods of a named Pest class', function (): void {
        $config = <<<'XML'
            <?xml version="1.0"?>
            <psalm xmlns="https://getpsalm.org/schema/config">
                <issueHandlers>
                    <InternalMethod>
                        <errorLevel type="suppress">
                            <referencedMethod name="/^Pest\\Mixins\\Expectation::/" />
                            <referencedMethod name="Pest\PendingCalls\TestCall::with" />
                        </errorLevel>
                    </InternalMethod>
                </issueHandlers>
            </psalm>
            XML;

        expect(pipelineInternalMethodProblems($config))->toBe([]);
    });

    it('refuses an InternalMethod suppression that reaches past Pest', function (string $scope, string $problem): void {
        $config = <<<XML
            <?xml version="1.0"?>
            <psalm xmlns="https://getpsalm.org/schema/config">
                <issueHandlers>
                    {$scope}
                </issueHandlers>
            </psalm>
            XML;

        expect(pipelineInternalMethodProblems($config))->toBe([$problem]);
    })->with([
        'the whole project' => [
            '<InternalMethod errorLevel="suppress" />',
            'InternalMethod is set for the whole project',
        ],
        'a directory' => [
            '<InternalMethod><errorLevel type="suppress"><directory name="tests/Tools" /></errorLevel>'
                . '</InternalMethod>',
            'InternalMethod reaches directory tests/Tools',
        ],
        'a file' => [
            '<InternalMethod><errorLevel type="suppress"><file name="tests/Tools/PipelineTest.php" /></errorLevel>'
                . '</InternalMethod>',
            'InternalMethod reaches file tests/Tools/PipelineTest.php',
        ],
        'a Pest class rather than its methods' => [
            '<InternalMethod><errorLevel type="suppress"><referencedClass name="Pest\Mixins\Expectation" />'
                . '</errorLevel></InternalMethod>',
            'InternalMethod reaches referencedClass Pest\Mixins\Expectation',
        ],
        'a method outside Pest' => [
            '<InternalMethod><errorLevel type="suppress"><referencedMethod name="' . Client::class . '::check" />'
                . '</errorLevel></InternalMethod>',
            'InternalMethod reaches referencedMethod ' . Client::class . '::check',
        ],
        'a method of any class' => [
            '<InternalMethod><errorLevel type="suppress"><referencedMethod name="*::toBe" /></errorLevel>'
                . '</InternalMethod>',
            'InternalMethod reaches referencedMethod *::toBe',
        ],
        'a pattern that is not anchored to a Pest class' => [
            '<InternalMethod><errorLevel type="suppress"><referencedMethod name="/Pest\\\\Mixins/" />'
                . '</errorLevel></InternalMethod>',
            'InternalMethod reaches referencedMethod /Pest\\\\Mixins/',
        ],
        'a pattern that matches any method' => [
            '<InternalMethod><errorLevel type="suppress"><referencedMethod name="/^Pest\\\\Mixins|.*::/" />'
                . '</errorLevel></InternalMethod>',
            'InternalMethod reaches referencedMethod /^Pest\\\\Mixins|.*::/',
        ],
        'a second handler after a clean one' => [
            '<InternalMethod><errorLevel type="suppress"><referencedMethod name="/^Pest\\\\Mixins\\\\Expectation::/" />'
                . '</errorLevel></InternalMethod>'
                . '<InternalMethod><errorLevel type="suppress"><directory name="src" /></errorLevel></InternalMethod>',
            'InternalMethod reaches directory src',
        ],
        'a second issueHandlers block after a clean one' => [
            '<InternalMethod><errorLevel type="suppress"><referencedMethod name="/^Pest\\\\Mixins\\\\Expectation::/" />'
                . '</errorLevel></InternalMethod>'
                . '</issueHandlers><issueHandlers>'
                . '<InternalMethod><errorLevel type="suppress"><directory name="src" /></errorLevel></InternalMethod>',
            'InternalMethod reaches directory src',
        ],
    ]);

    it('refuses a taint suppression that reaches past the tools', function (string $scope, string $problem): void {
        $config = <<<XML
            <?xml version="1.0"?>
            <psalm xmlns="https://getpsalm.org/schema/config">
                <issueHandlers>
                    {$scope}
                </issueHandlers>
            </psalm>
            XML;

        expect(pipelineTaintProblems($config))->toBe([$problem]);
    })->with([
        'the source' => [
            '<TaintedFile><errorLevel type="suppress"><directory name="src" /></errorLevel></TaintedFile>',
            'TaintedFile reaches src',
        ],
        'the parent of the tools' => [
            '<TaintedFile><errorLevel type="suppress"><directory name="tools/.." /></errorLevel></TaintedFile>',
            'TaintedFile reaches tools/..',
        ],
        'a source file through the tools' => [
            '<TaintedSSRF><errorLevel type="suppress"><file name="tools/../src/Client.php" /></errorLevel></TaintedSSRF>',
            'TaintedSSRF reaches tools/../src/Client.php',
        ],
        'a wildcard' => [
            '<TaintedHtml><errorLevel type="suppress"><directory name="tools/*" /></errorLevel></TaintedHtml>',
            'TaintedHtml reaches tools/*',
        ],
        'the whole project' => [
            '<TaintedFile errorLevel="suppress" />',
            'TaintedFile is set for the whole project',
        ],
        'a second handler after a clean one' => [
            '<TaintedFile><errorLevel type="suppress"><directory name="tools/wiki" /></errorLevel></TaintedFile>'
                . '<TaintedFile><errorLevel type="suppress"><directory name="src" /></errorLevel></TaintedFile>',
            'TaintedFile reaches src',
        ],
        'a second issueHandlers block after a clean one' => [
            '<TaintedSSRF><errorLevel type="suppress"><file name="tools/link-checker.php" /></errorLevel></TaintedSSRF>'
                . '</issueHandlers><issueHandlers>'
                . '<TaintedSSRF><errorLevel type="suppress"><directory name="src" /></errorLevel></TaintedSSRF>',
            'TaintedSSRF reaches src',
        ],
    ]);

    it('checks workflow pins on every pull request', function (): void {
        expect(pipelineFile('.github/workflows/test-unit.yml'))->toContain("run: composer security\n");
        expect(pipelineFile('composer.json'))->toContain("\"@php tools/workflow-security-audit.php\"\n");
    });

    it('declares one taint escape', function (): void {
        $root = dirname(__DIR__, 2) . '/';
        $entries = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root . 'src', FilesystemIterator::SKIP_DOTS),
        );
        $escapes = [];
        $suppressed = [];

        foreach ($entries as $_) {
            if (! str_ends_with($entries->getPathname(), '.php')) {
                continue;
            }

            $path = substr($entries->getPathname(), strlen($root));
            $source = pipelineFile($path);
            $count = substr_count($source, '@psalm-taint-escape');

            if (0 < $count) {
                $escapes[$path] = $count;
            }

            if (1 === preg_match('/psalm-suppress[^\n]*Tainted/', $source)) {
                $suppressed[] = $path;
            }
        }

        expect($escapes)->toBe(['src/Network/RetryAfter.php' => 1]);
        expect($suppressed)->toBe([]);
    });

    it('builds the SBOM with the locked plugin', function (): void {
        expect(pipelineFile('.github/workflows/security-sbom.yml'))
            ->not->toContain('composer global')
            ->toContain('run: composer install --working-dir=tools/sbom ')
            ->toContain(' --omit=dev ');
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

    it('keeps no credential after checkout', function (): void {
        $optOut = '/^(\s+)with:\s*\n(?:\1\s+\S.*\n)*?\1\s+persist-credentials: false\s*$/m';
        $keeping = [];
        $seen = [];
        $present = [];

        foreach (pipelineWorkflows() as $workflow) {
            $examined = 0;

            foreach (pipelineSteps($workflow) as ['step' => $step]) {
                if (1 !== preg_match('/\buses\b[\'"]?\s*:\s*[\'"]?actions\/checkout@/i', $step)) {
                    continue;
                }

                ++$examined;

                if (1 === preg_match($optOut, $step)) {
                    continue;
                }

                $keeping[] = $workflow;
            }

            $seen[$workflow] = $examined;
            $present[$workflow] = preg_match_all('/actions\/checkout@/i', pipelineFile($workflow));
        }

        expect($seen)->toBe($present);
        expect($keeping)->toBe([]);
    });

    it('publishes coverage from a workflow that runs no code from the tested commit', function (): void {
        $publish = pipelineFile('.github/workflows/coverage-publish.yml');

        expect($publish)
            ->toContain("on:\n  workflow_run:\n    workflows: [\"Test: Unit\"]\n")
            ->toContain("\npermissions: {}\n");
        expect($publish)->not->toContain('actions/checkout@');
        expect($publish)->not->toMatch('/^\s+(?:- )?run:/m');
        $tests = pipelineFile('.github/workflows/test-unit.yml');
        preg_match_all('/uses: evansims\/coverlint(?:\/publish)?@([0-9a-f]{40})/', $tests . $publish, $pins);

        expect($tests)
            ->toStartWith("name: \"Test: Unit\"\n")
            ->toContain("min-line: 90\n          record: true\n")
            ->toContain('cancel-in-progress: ${{ github.event_name == ' . "'pull_request' }}\n");
        expect($tests)->not->toContain('contents: write');
        expect($pins[1] ?? [])->toHaveCount(2);
        expect(array_unique($pins[1] ?? []))->toHaveCount(1);
    });

    it('pins every integration image by digest', function (): void {
        preg_match_all('/^\s*image:\s*(.*)$/m', pipelineFile('docker-compose.integration.yml'), $matches);

        expect($matches[1] ?? [])->not->toBeEmpty();

        $floating = array_filter(
            $matches[1] ?? [],
            static fn (string $image): bool => 1 !== preg_match('/:[^@\s]+@sha256:[0-9a-f]{64}$/', $image),
        );

        expect($floating)->toBe([]);
    });

    it('fails a pull request on a high severity dependency', function (): void {
        $workflow = pipelineFile('.github/workflows/security-dependency-review.yml');

        expect($workflow)->toContain('fail-on-severity: high');
        expect($workflow)->not->toContain('comment-summary-in-pr');
    });

    it('reads no repository variable in the contract workflow', function (): void {
        expect(pipelineFile('.github/workflows/test-contract.yml'))->not->toContain('vars.');
    });

    it('records the API spec source of the pinned OpenFGA server', function (): void {
        $source = json_decode(
            pipelineFile('tests/Support/openfga.openapi.source.json'),
            true,
            flags: JSON_THROW_ON_ERROR,
        );
        preg_match_all(
            '/^\s*image:\s*openfga\/openfga:([^@\s]+)@sha256:/m',
            pipelineFile('docker-compose.integration.yml'),
            $tags,
        );

        Assert::assertIsArray($source);
        expect($source)->toHaveKeys(['repository', 'commit', 'path', 'openfga']);
        expect($tags[1] ?? [])->not->toBeEmpty();
        expect(array_values(array_unique($tags[1] ?? [])))->toBe([$source['openfga'] ?? null]);
        expect($source['commit'] ?? null)->toBeString()->toMatch('/^[0-9a-f]{40}$/');
    });

    it('checks spec drift weekly, on demand and on pull requests that change the spec or server', function (): void {
        $workflow = pipelineFile('.github/workflows/spec-drift.yml');
        $steps = array_values(array_filter(
            pipelineSteps('.github/workflows/spec-drift.yml'),
            static fn (array $item): bool => 'drift' === $item['job'],
        ));
        preg_match(
            '/uses: step-security\/harden-runner@[0-9a-f]{40}/',
            pipelineFile('.github/workflows/test-unit.yml'),
            $pin,
        );
        preg_match_all('/^\s+- cron: /m', $workflow, $crons);

        expect($workflow)
            ->toContain(
                "on:\n  pull_request:\n    paths:\n      - docker-compose.integration.yml\n"
                . "      - tests/Support/openfga.openapi.swagger.json\n"
                . "      - tests/Support/openfga.openapi.source.json\n  schedule:\n    - cron: ",
            )
            ->toContain('group: ${{ github.workflow }}-${{ github.event.pull_request.number || github.ref }}' . "\n")
            ->toContain("\n  workflow_dispatch:\n")
            ->toContain("\npermissions:\n  contents: read\n\njobs:\n  drift:\n")
            ->toContain("    timeout-minutes: 10\n");
        expect($workflow)->not->toContain('pull_request_target');
        expect($workflow)->not->toMatch('/^[ \t]+permissions:/m');
        expect($crons[0] ?? [])->toHaveCount(1);
        expect($pin)->toHaveCount(1);
        expect($steps)->not->toBeEmpty();
        expect($steps[0]['step'] ?? '')->toContain(($pin[0] ?? '') . ' # ');

        foreach ($steps as ['step' => $step]) {
            expect((string) strstr($step, 'run:'))->not->toContain('${{');
        }
    });

    it('keeps docs:update away from the wiki and publishes only through docs:wiki', function (): void {
        $scripts = ComposerManifest::section('scripts');

        expect($scripts['docs:update'] ?? null)->toBe([
            '@php tools/docs/generate.php',
            '@php tools/llms-generator.php',
            '@php tools/docs-lint.php',
        ]);
        expect($scripts['docs:wiki'] ?? null)->toBe(['./tools/sync-wiki.sh']);
    });

    it('reads the Vale configuration without a PHP warning', function (): void {
        $warnings = [];
        set_error_handler(static function (int $level, string $message) use (&$warnings): bool {
            $warnings[] = $message;

            return true;
        });

        try {
            $config = parse_ini_file(dirname(__DIR__, 2) . '/.vale.ini', true, INI_SCANNER_RAW);
        } finally {
            restore_error_handler();
        }

        expect($warnings)->toBe([]);
        expect($config)->toBeArray()->toHaveKey('StylesPath');
        expect(pipelineFile('tools/docs-lint.php'))->toContain(
            'parse_ini_file(self::VALE_CONFIG, true, INI_SCANNER_RAW)',
        );
    });

    it('leaves the Contributor Covenant out of the default lint paths', function (): void {
        preg_match('/DEFAULT_PATHS = \[(.*?)\];/s', pipelineFile('tools/docs-lint.php'), $match);

        expect($match[1] ?? '')->toContain("'README.md'");
        expect($match[1] ?? '')->not->toContain('CODE_OF_CONDUCT');
    });

    it('runs the documentation checks in CI with the pinned Vale release', function (): void {
        $path = '.github/workflows/quality-static-analysis.yml';
        $docs = array_values(array_filter(
            pipelineSteps($path),
            static fn (array $item): bool => 'documentation' === $item['job'],
        ));
        $workflow = implode("\n", array_column($docs, 'step'));
        $release = 'https://github.com/errata-ai/vale/releases/download/v3.31.0/vale_3.31.0_Linux_64-bit.tar.gz';

        expect(pipelineFile($path))->toContain("  documentation:\n    name: \"Documentation\"\n");
        expect($workflow)
            ->toContain($release)
            ->toContain(
                '78a1eb4c3ba135e90867cad31d4c3833aa14fb996a1ac1c8c15b1bdadf95c407  vale_3.31.0_Linux_64-bit.tar.gz',
            )
            ->toContain('sha256sum -c')
            ->toContain("run: composer docs\n");
        expect($workflow)->not->toContain('--external');
    });

    it('fails the documentation check when Vale reports a warning', function (): void {
        [$exitCode, $output] = runDocsLintWithVale(
            "README.md:1:3:Google.Headings:'A Heading In Title Case' should use sentence-style capitalization.\n",
        );

        expect($exitCode)->toBe(1);
        expect($output)->toContain("'A Heading In Title Case'")->toContain('Findings: 1');
    });

    it('passes the documentation check when every Vale finding is a known false positive', function (): void {
        [$exitCode] = runDocsLintWithVale(
            "README.md:1:3:Google.Headings:'OpenFGA PHP SDK' should use sentence-style capitalization.\n",
        );

        expect($exitCode)->toBe(0);
    });

    it('filters the CLAUDE.md and CHANGELOG.md false positives in any directory', function (string $path): void {
        [$exitCode] = runDocsLintWithVale(
            "{$path}CLAUDE.md:1:3:Google.Headings:'CLAUDE.md' should use sentence-style capitalization.\n"
            . "{$path}CLAUDE.md:9:1:Google.Colons:': O' should be in lowercase.\n"
            . "{$path}CHANGELOG.md:5:4:Google.Headings:'[1.7.0] - December 15, 2026' "
            . "should use sentence-style capitalization.\n",
        );

        expect($exitCode)->toBe(0);
    })->with(['at the root' => [''], 'relative' => ['./'], 'absolute' => ['/srv/openfga-php/']]);

    it('still reports those findings in a file whose name only ends the same way', function (): void {
        [$exitCode, $output] = runDocsLintWithVale(
            "docs/NOTCLAUDE.md:1:3:Google.Headings:'CLAUDE.md' should use sentence-style capitalization.\n"
            . "docs/MYCHANGELOG.md:5:4:Google.Headings:'[1.7.0] - December 15, 2026' "
            . "should use sentence-style capitalization.\n",
        );

        expect($exitCode)->toBe(1);
        expect($output)->toContain('Findings: 2');
    });

    it('passes the documentation check when Vale reports nothing', function (): void {
        [$exitCode, $output] = runDocsLintWithVale('');

        expect($exitCode)->toBe(0);
        expect($output)->toContain('No documentation style issues found');
    });

    it('names the integration Compose project so any checkout can stop the containers', function (): void {
        expect(pipelineFile('docker-compose.integration.yml'))->toStartWith("name: openfga-php-integration\n");
    });
});
