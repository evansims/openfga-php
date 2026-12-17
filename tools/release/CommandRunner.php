<?php

declare(strict_types=1);

namespace OpenFGA\Tools\Release;

use Override;

use function array_slice;
use function fclose;
use function implode;
use function is_resource;
use function proc_close;
use function proc_open;
use function rewind;
use function str_starts_with;
use function stream_get_contents;
use function tmpfile;
use function trim;

/**
 * Runs one external command given as an argument list, never through a shell.
 */
interface CommandRunner
{
    /**
     * Run a command and wait for it to finish.
     *
     * @param list<string> $command          The program followed by its arguments, for example ['git', 'fetch', 'origin']
     * @param string|null  $workingDirectory The directory to run in, or null for the current one
     */
    public function run(array $command, ?string $workingDirectory = null): CommandResult;
}

/**
 * The exit code and the combined output of a finished command.
 */
final readonly class CommandResult
{
    /**
     * @param int    $exitCode The exit code, 0 on success
     * @param string $output   Standard output and standard error together
     */
    public function __construct(public int $exitCode, public string $output)
    {
    }

    /**
     * Describe the failure of the command that produced this result.
     *
     * The command is named by its leading words only, so long arguments such
     * as release notes are never printed.
     *
     * @param  list<string> $command The command that ran, for example ['gh', 'pr', 'create', '--body', '- A']
     * @return string       For example gh pr create failed: HTTP 422
     */
    public function failure(array $command): string
    {
        $output = trim($this->output);

        return self::commandName($command) . ' failed' . ('' === $output ? '' : ": {$output}");
    }

    /**
     * Tell whether the command exited with code 0.
     */
    public function succeeded(): bool
    {
        return 0 === $this->exitCode;
    }

    /**
     * Name a command by its leading words, stopping at the first option.
     *
     * @param  list<string> $command The command, for example ['gh', 'pr', 'create', '--body', '- A']
     * @return string       At most three leading words, for example gh pr create
     */
    private static function commandName(array $command): string
    {
        $words = [];

        foreach (array_slice($command, 0, 3) as $argument) {
            if (str_starts_with($argument, '-')) {
                break;
            }

            $words[] = $argument;
        }

        return implode(' ', $words);
    }
}

/**
 * Runs commands with proc_open in its argument-list form, so no shell parses them.
 */
final class ProcessCommandRunner implements CommandRunner
{
    /**
     * @inheritDoc
     */
    #[Override]
    public function run(array $command, ?string $workingDirectory = null): CommandResult
    {
        $output = tmpfile();

        if (false === $output) {
            return new CommandResult(1, 'Could not create a file for the output of ' . ($command[0] ?? '') . '.');
        }

        $process = proc_open($command, [1 => $output, 2 => $output], $pipes, $workingDirectory);

        if (! is_resource($process)) {
            fclose($output);
            $program = $command[0] ?? '';

            return new CommandResult(1, "Could not start {$program}.");
        }

        $exitCode = proc_close($process);
        rewind($output);
        $text = (string) stream_get_contents($output);
        fclose($output);

        return new CommandResult($exitCode, $text);
    }
}
