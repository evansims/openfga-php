<?php

declare(strict_types=1);

namespace OpenFGA\Tools\Release;

use Override;

use function fgets;
use function fwrite;
use function in_array;
use function strtolower;
use function trim;

/**
 * Where the release commands print progress and ask for confirmation.
 */
interface Console
{
    /**
     * Ask a yes-or-no question.
     *
     * @param  string $question The question, for example 'Tag v1.6.1?'
     * @return bool   True only when the answer is yes
     */
    public function confirm(string $question): bool;

    /**
     * Print one line of text.
     *
     * @param string $text The text, without a trailing newline
     */
    public function line(string $text): void;
}

/**
 * Console over standard streams that declines every question without a terminal, saying so.
 */
final class StdConsole implements Console
{
    /**
     * @param resource $input       The stream answers are read from, usually STDIN
     * @param resource $output      The stream lines and questions are written to, usually STDOUT
     * @param bool     $interactive Whether a person can answer, usually stream_isatty(STDIN)
     */
    public function __construct(private $input, private $output, private readonly bool $interactive)
    {
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function confirm(string $question): bool
    {
        if (! $this->interactive) {
            $this->line($question . ' No terminal is available to answer on, so the answer is no.');

            return false;
        }

        fwrite($this->output, $question . ' [y/N] ');
        $answer = fgets($this->input);

        if (false === $answer) {
            return false;
        }

        return in_array(strtolower(trim($answer)), ['y', 'yes'], true);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function line(string $text): void
    {
        fwrite($this->output, $text . PHP_EOL);
    }
}
