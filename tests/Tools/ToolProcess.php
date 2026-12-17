<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools;

use PHPUnit\Framework\{Assert, Exception, ExpectationFailedException};

use function fclose;
use function proc_close;
use function proc_open;
use function rewind;
use function stream_get_contents;
use function tmpfile;

/**
 * Runs a tool as a separate process, the way a developer or CI would, and collects what it prints.
 */
final class ToolProcess
{
    /**
     * Run a command with no shell, an empty standard input and its error output merged into its output.
     *
     * Both output streams write to one file, so the collected text keeps the order the tool printed it in.
     *
     * @param list<string>           $command          The program and its arguments, such as [PHP_BINARY, 'tools/a.php']
     * @param ?string                $workingDirectory The directory to run in, or null for the current one
     * @param ?array<string, string> $environment      The whole environment of the process, or null to inherit it
     *
     * @throws Exception                  When PHPUnit cannot run the assertion
     * @throws ExpectationFailedException When the output file cannot be created or the process cannot start
     *
     * @return array{exitCode: int, output: string} The exit code and the combined output
     */
    public static function run(array $command, ?string $workingDirectory = null, ?array $environment = null): array
    {
        $output = tmpfile();
        Assert::assertIsResource($output);

        $process = proc_open(
            $command,
            [0 => ['pipe', 'r'], 1 => $output, 2 => $output],
            $pipes,
            $workingDirectory,
            $environment,
        );
        Assert::assertIsResource($process);

        foreach ($pipes as $pipe) {
            fclose($pipe);
        }

        $exitCode = proc_close($process);
        rewind($output);
        $text = (string) stream_get_contents($output);
        fclose($output);

        return ['exitCode' => $exitCode, 'output' => $text];
    }
}
