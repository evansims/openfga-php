<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools\Release;

use Closure;
use OpenFGA\Tools\Release\{CommandResult, CommandRunner};
use Override;

use function array_slice;
use function count;
use function implode;
use function min;

/**
 * Scripted command runner that records every command and runs nothing.
 *
 * Answers are registered per command prefix. The longest matching prefix
 * wins; answers registered for the same prefix are used in order, the last
 * one repeating. A command with no matching prefix succeeds with no output.
 */
final class FakeCommandRunner implements CommandRunner
{
    /**
     * @var list<list<string>>
     */
    public array $commands = [];

    /**
     * @var list<?string>
     */
    public array $workingDirectories = [];

    /**
     * @var array<string, list<array{exitCode: int, output: string, effect: (Closure(list<string>): mixed)|null}>>
     */
    private array $answers = [];

    /**
     * @var array<string, list<string>>
     */
    private array $prefixes = [];

    /**
     * @var array<string, int>
     */
    private array $used = [];

    /**
     * Register an answer for the commands that start with the given prefix.
     *
     * @param list<string>                        $prefix   The leading arguments, for example ['git', 'push']
     * @param int                                 $exitCode The exit code to return
     * @param string                              $output   The output to return
     * @param (Closure(list<string>): mixed)|null $effect   Called with the command before the result is returned
     */
    public function on(array $prefix, int $exitCode = 0, string $output = '', ?Closure $effect = null): self
    {
        $key = implode("\0", $prefix);
        $this->prefixes[$key] = $prefix;
        $this->answers[$key][] = ['exitCode' => $exitCode, 'output' => $output, 'effect' => $effect];
        $this->used[$key] ??= 0;

        return $this;
    }

    /**
     * Tell whether any recorded command starts with the given prefix.
     *
     * @param list<string> $prefix The leading arguments, for example ['gh']
     */
    public function ran(array $prefix): bool
    {
        foreach ($this->commands as $command) {
            if (self::startsWith($command, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function run(array $command, ?string $workingDirectory = null): CommandResult
    {
        $this->commands[] = $command;
        $this->workingDirectories[] = $workingDirectory;

        $key = $this->bestMatch($command);

        if (null === $key) {
            return new CommandResult(0, '');
        }

        $answer = $this->answers[$key][min($this->used[$key], count($this->answers[$key]) - 1)];
        ++$this->used[$key];

        if (null !== $answer['effect']) {
            ($answer['effect'])($command);
        }

        return new CommandResult($answer['exitCode'], $answer['output']);
    }

    /**
     * Tell whether a command starts with a prefix.
     *
     * @param list<string> $command The command
     * @param list<string> $prefix  The leading arguments
     */
    private static function startsWith(array $command, array $prefix): bool
    {
        return array_slice($command, 0, count($prefix)) === $prefix;
    }

    /**
     * Find the key of the longest registered prefix the command starts with.
     *
     * @param list<string> $command The command being run
     */
    private function bestMatch(array $command): ?string
    {
        $best = null;

        foreach ($this->prefixes as $key => $prefix) {
            if (self::startsWith(
                $command,
                $prefix,
            ) && (null === $best || count($prefix) > count($this->prefixes[$best]))) {
                $best = $key;
            }
        }

        return $best;
    }
}
