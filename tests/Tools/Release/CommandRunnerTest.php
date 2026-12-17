<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools\Release;

use OpenFGA\Tools\Release\{ProcessCommandRunner, StdConsole};

use function fopen;
use function ftell;
use function fwrite;
use function realpath;
use function rewind;
use function stream_get_contents;
use function sys_get_temp_dir;

require_once __DIR__ . '/../../../tools/release/load.php';

describe('ProcessCommandRunner', function (): void {
    it('returns the exit code and the output of both streams', function (): void {
        $result = (new ProcessCommandRunner)->run([PHP_BINARY, '-r', 'echo "a b"; fwrite(STDERR, "c"); exit(3);']);

        expect($result->exitCode)->toBe(3);
        expect($result->output)->toContain('a b')->toContain('c');
        expect($result->succeeded())->toBeFalse();
    });

    it('passes every argument to the program without a shell', function (): void {
        $argument = '$(id); `x` && y';

        $result = (new ProcessCommandRunner)->run([PHP_BINARY, '-r', 'echo $argv[1];', '--', $argument]);

        expect($result->output)->toBe($argument);
        expect($result->succeeded())->toBeTrue();
    });

    it('runs the command in the given working directory', function (): void {
        $result = (new ProcessCommandRunner)->run([PHP_BINARY, '-r', 'echo getcwd();'], sys_get_temp_dir());

        expect($result->output)->toBe(realpath(sys_get_temp_dir()));
    });
});

describe('StdConsole', function (): void {
    beforeEach(function (): void {
        $this->ask = function (string $answer, bool $interactive = true): array {
            $input = fopen('php://memory', 'w+');
            $output = fopen('php://memory', 'w+');
            fwrite($input, $answer);
            rewind($input);

            $confirmed = (new StdConsole($input, $output, $interactive))->confirm('Tag v1.6.1?');
            $read = ftell($input);
            rewind($output);

            return ['confirmed' => $confirmed, 'read' => $read, 'written' => stream_get_contents($output)];
        };
    });

    it('declines without reading when there is no terminal and says why', function (): void {
        expect(($this->ask)("y\n", false))->toBe(
            [
                'confirmed' => false,
                'read' => 0,
                'written' => 'Tag v1.6.1? No terminal is available to answer on, so the answer is no.' . PHP_EOL,
            ],
        );
    });

    it('accepts y and yes in any case', function (): void {
        foreach (["y\n", "YES\n"] as $answer) {
            $asked = ($this->ask)($answer);

            expect($asked['confirmed'])->toBeTrue();
            expect($asked['written'])->toBe('Tag v1.6.1? [y/N] ');
        }
    });

    it('declines every other answer and an empty input', function (): void {
        foreach (["n\n", "\n", "yep\n", ''] as $answer) {
            expect(($this->ask)($answer)['confirmed'])->toBeFalse();
        }
    });

    it('prints a line to the output stream', function (): void {
        $output = fopen('php://memory', 'w+');

        (new StdConsole(fopen('php://memory', 'r'), $output, false))->line('Done');
        rewind($output);

        expect(stream_get_contents($output))->toBe('Done' . PHP_EOL);
    });
});

describe('FakeCommandRunner', function (): void {
    it('answers with the longest matching prefix and replays answers in order', function (): void {
        $effects = [];
        $runner = (new FakeCommandRunner)
            ->on(['git'], 5, 'any git')
            ->on(['git', 'tag'], 0, 'first', function (array $command) use (&$effects): void {
                $effects[] = $command;
            })
            ->on(['git', 'tag'], 1, 'last');

        expect($runner->run(['git', 'tag', 'v1'])->output)->toBe('first');
        expect($runner->run(['git', 'tag', 'v1'])->exitCode)->toBe(1);
        expect($runner->run(['git', 'tag', 'v1'])->output)->toBe('last');
        expect($runner->run(['git', 'push'])->exitCode)->toBe(5);
        expect($runner->run(['gh', 'pr'])->exitCode)->toBe(0);
        expect($effects)->toBe([['git', 'tag', 'v1']]);
        expect($runner->ran(['git', 'push']))->toBeTrue();
        expect($runner->ran(['git', 'fetch']))->toBeFalse();
        expect($runner->commands)->toHaveCount(5);
    });
});
