<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools\Release;

use OpenFGA\Tools\Release\Console;
use Override;

/**
 * Console that records what is printed and asked, and gives a fixed answer.
 */
final class FakeConsole implements Console
{
    /**
     * @var list<string>
     */
    public array $lines = [];

    /**
     * @var list<string>
     */
    public array $questions = [];

    /**
     * @param bool $answer The answer every confirmation receives
     */
    public function __construct(private readonly bool $answer = true)
    {
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function confirm(string $question): bool
    {
        $this->questions[] = $question;

        return $this->answer;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function line(string $text): void
    {
        $this->lines[] = $text;
    }
}
