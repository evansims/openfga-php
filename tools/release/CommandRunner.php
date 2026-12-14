<?php

declare(strict_types=1);

namespace OpenFGA\Tools\Release;

use function fclose;
use function is_resource;
use function proc_close;
use function proc_open;
use function stream_get_contents;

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
     * Tell whether the command exited with code 0.
     */
    public function succeeded(): bool
    {
        return 0 === $this->exitCode;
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
    public function run(array $command, ?string $workingDirectory = null): CommandResult
    {
        $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['redirect', 1]], $pipes, $workingDirectory);

        if (! is_resource($process)) {
            return new CommandResult(1, "Could not start {$command[0]}.");
        }

        $output = (string) stream_get_contents($pipes[1]);
        fclose($pipes[1]);

        return new CommandResult(proc_close($process), $output);
    }
}
