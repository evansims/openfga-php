<?php

declare(strict_types=1);

namespace OpenFGA\Tools;

use InvalidArgumentException;

use function array_key_exists;
use function explode;
use function str_starts_with;
use function substr;

/**
 * Reads the arguments of a documentation tool, and refuses what the tool would otherwise ignore.
 */
final class CommandLine
{
    /**
     * Separate a tool's options from its paths.
     *
     * @param list<string>           $arguments The arguments after the script name
     * @param array<string, ?string> $options   What the tool accepts: each option's name without --, with an example of
     *                                          its value, or null for an option that takes none
     *
     * @throws InvalidArgumentException When an option is unknown, lacks its value or has one it does not take
     *
     * @return array{options: array<string, string>, paths: list<string>} The options by name, an option without a value
     *                                                                    as an empty string, and every other argument
     */
    public static function parse(array $arguments, array $options): array
    {
        $given = [];
        $paths = [];

        foreach ($arguments as $argument) {
            if (! str_starts_with($argument, '-')) {
                $paths[] = $argument;

                continue;
            }

            $parts = explode('=', $argument, 2);
            $option = $parts[0];
            $value = $parts[1] ?? null;
            $name = str_starts_with($option, '--') ? substr($option, 2) : '';

            if (! array_key_exists($name, $options)) {
                throw new InvalidArgumentException("{$option} is not an option of this tool. Run it with --help to list them");
            }

            $example = $options[$name];

            if (null === $example && null !== $value) {
                throw new InvalidArgumentException("{$option} takes no value");
            }

            if (null !== $example && (null === $value || '' === $value)) {
                throw new InvalidArgumentException("{$option} needs a value, as in {$option}={$example}");
            }

            $given[$name] = $value ?? '';
        }

        return ['options' => $given, 'paths' => $paths];
    }

    /**
     * Refuse paths, for a tool that takes none.
     *
     * @param list<string> $paths The paths parse() found
     *
     * @throws InvalidArgumentException When there is one
     */
    public static function refusePaths(array $paths): void
    {
        if ([] !== $paths) {
            throw new InvalidArgumentException("This tool takes no path, but was given {$paths[0]}");
        }
    }
}
