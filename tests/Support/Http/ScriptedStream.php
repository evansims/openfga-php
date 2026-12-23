<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Support\Http;

use Psr\Http\Message\StreamInterface;
use RuntimeException;
use Throwable;

use function array_shift;

/**
 * Readable PSR-7 stream for tests whose every read is scripted.
 *
 * Each read returns, or throws, the next step of the script. Once the script is used up,
 * the stream ends, or, when it stalls, keeps returning '' without ever reaching its end.
 * It counts the reads, and the empty ones among them, so a test can tell how much a reader
 * read and how long it waited, and it records whether it was closed.
 */
final class ScriptedStream implements StreamInterface
{
    /**
     * Whether close() was called.
     */
    public bool $closed = false;

    /**
     * The number of reads that returned ''.
     */
    public int $emptyReads = 0;

    /**
     * The number of reads, whatever they returned or threw.
     */
    public int $reads = 0;

    /**
     * @param list<string|Throwable> $steps      What each read returns or throws, in order
     * @param bool                   $stalls     Whether the stream returns '' for ever after the last step, never ending
     * @param bool                   $timedOut   What getMetadata('timed_out') reports
     * @param ?Throwable             $eofFails   What eof() throws once the last step has been read
     * @param ?Throwable             $closeFails What close() throws, after recording the call
     */
    public function __construct(
        private array $steps,
        private readonly bool $stalls = false,
        private readonly bool $timedOut = false,
        private readonly ?Throwable $eofFails = null,
        private readonly ?Throwable $closeFails = null,
    ) {
    }

    public function __toString(): string
    {
        return '';
    }

    public function close(): void
    {
        $this->closed = true;

        if ($this->closeFails instanceof Throwable) {
            throw $this->closeFails;
        }
    }

    public function detach()
    {
        return null;
    }

    public function eof(): bool
    {
        if ([] !== $this->steps) {
            return false;
        }

        if ($this->eofFails instanceof Throwable) {
            throw $this->eofFails;
        }

        return ! $this->stalls;
    }

    public function getContents(): string
    {
        throw new RuntimeException('A scripted stream is only read in steps');
    }

    public function getMetadata(?string $key = null)
    {
        if (null === $key) {
            return ['timed_out' => $this->timedOut];
        }

        return 'timed_out' === $key ? $this->timedOut : null;
    }

    public function getSize(): ?int
    {
        return null;
    }

    public function isReadable(): bool
    {
        return true;
    }

    public function isSeekable(): bool
    {
        return false;
    }

    public function isWritable(): bool
    {
        return false;
    }

    public function read(int $length): string
    {
        ++$this->reads;
        $step = array_shift($this->steps) ?? '';

        if ($step instanceof Throwable) {
            throw $step;
        }

        if ('' === $step) {
            ++$this->emptyReads;
        }

        return $step;
    }

    public function rewind(): void
    {
        throw new RuntimeException('A scripted stream cannot be rewound');
    }

    public function seek(int $offset, int $whence = SEEK_SET): void
    {
        throw new RuntimeException('A scripted stream cannot be rewound');
    }

    public function tell(): int
    {
        return 0;
    }

    public function write(string $string): int
    {
        throw new RuntimeException('A scripted stream is not writable');
    }
}
