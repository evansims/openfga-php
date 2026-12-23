<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools;

use PHPUnit\Framework\{Exception, ExpectationFailedException};

use function chmod;
use function dirname;
use function escapeshellarg;
use function file_get_contents;
use function getenv;
use function is_file;

/**
 * Runs a documentation tool in a throwaway project, with a stand-in for Vale.
 *
 * The project documents the SDK's Language enum in full and holds one guide with one link and one PHP example, so every
 * documentation check passes until a test replaces a file or makes Vale report something.
 */
final readonly class DocsProject
{
    /**
     * @param array{exitCode: int, output: string} $result    What the tool did
     * @param string                               $dashboard The docs-metrics.html it wrote, or '' when it wrote none
     */
    private function __construct(public array $result, public string $dashboard)
    {
    }

    /**
     * Run a tool from the root of a new project.
     *
     * @param string                 $tool         The file name of the tool, such as docs-metrics.php
     * @param list<string>           $arguments    The arguments of the tool
     * @param array<string, ?string> $files        The contents of files to add or replace, or null for a file to leave out
     * @param string                 $valeOutput   What the stand-in Vale prints, one finding per line
     * @param int                    $valeExitCode The exit code of the stand-in Vale
     *
     * @throws Exception                  When PHPUnit cannot run the assertion
     * @throws ExpectationFailedException When the process cannot start
     */
    public static function run(
        string $tool,
        array $arguments = [],
        array $files = [],
        string $valeOutput = '',
        int $valeExitCode = 0,
    ): self {
        $root = TemporaryDirectories::withFiles(array_filter([
            '.vale.ini' => "StylesPath = styles\n",
            'styles/README' => '',
            'src/Language.php' => "<?php\n\nnamespace OpenFGA;\n\nenum Language\n{\n}\n",
            'README.md' => "# Project\n\n[Guide](docs/Guide.md)\n",
            'CHANGELOG.md' => "# Changelog\n",
            'CLAUDE.md' => "# CLAUDE.md\n",
            'docs/Guide.md' => "# Guide\n\n```php\necho 'Hello';\n```\n",
            'bin/vale' => "#!/bin/sh\nprintf '%s' " . escapeshellarg($valeOutput) . "\nexit {$valeExitCode}\n",
            ...$files,
        ], static fn (?string $contents): bool => null !== $contents));

        try {
            chmod($root . '/bin/vale', 0o755);
            $result = ToolProcess::run(
                [PHP_BINARY, dirname(__DIR__, 2) . '/tools/' . $tool, ...$arguments],
                $root,
                ['PATH' => $root . '/bin:' . (string) getenv('PATH')],
            );
            $dashboard = $root . '/docs-metrics.html';

            return new self($result, is_file($dashboard) ? (string) file_get_contents($dashboard) : '');
        } finally {
            TemporaryDirectories::remove($root);
        }
    }
}
