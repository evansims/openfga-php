<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools;

use InvalidArgumentException;
use OpenFGA\Tools\CommandLine;

require_once __DIR__ . '/../../tools/CommandLine.php';

describe('CommandLine', function (): void {
    it('separates options from paths', function (): void {
        expect(CommandLine::parse(['--format=json', 'docs/', '--external', 'src=a/'], ['format' => 'json', 'external' => null]))
            ->toBe(['options' => ['format' => 'json', 'external' => ''], 'paths' => ['docs/', 'src=a/']]);
    });

    it('refuses what the tool would ignore', function (string $argument, string $message): void {
        expect(static fn (): array => CommandLine::parse([$argument], ['format' => 'json', 'external' => null]))
            ->toThrow(InvalidArgumentException::class, $message);
    })->with([
        'an unknown option' => ['--fromat=json', '--fromat is not an option of this tool. Run it with --help to list them'],
        'a short option' => ['-f', '-f is not an option of this tool'],
        'an option without its value' => ['--format', '--format needs a value, as in --format=json'],
        'an option with an empty value' => ['--format=', '--format needs a value, as in --format=json'],
        'a flag with a value' => ['--external=no', '--external takes no value'],
    ]);

    it('refuses a path only when there is one', function (): void {
        CommandLine::refusePaths([]);

        expect(static function (): void {
            CommandLine::refusePaths(['docs/']);
        })->toThrow(InvalidArgumentException::class, 'This tool takes no path, but was given docs/');
    });
});
