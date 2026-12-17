<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools;

use PHPUnit\Framework\{Assert, Exception, ExpectationFailedException};

use function dirname;
use function file_get_contents;
use function json_decode;

/**
 * Reads the repository's composer.json for the tools' tests.
 */
final class ComposerManifest
{
    /**
     * Read a top-level section of composer.json.
     *
     * @param string $name The section, such as 'require', 'autoload' or 'scripts'
     *
     * @throws Exception                  When PHPUnit cannot run the assertion
     * @throws ExpectationFailedException When composer.json is not a JSON object or the section is not one
     *
     * @return array<mixed> The section, or an empty array when composer.json has none
     */
    public static function section(string $name): array
    {
        $manifest = json_decode((string) file_get_contents(dirname(__DIR__, 2) . '/composer.json'), true);
        Assert::assertIsArray($manifest);

        $section = $manifest[$name] ?? [];
        Assert::assertIsArray($section);

        return $section;
    }
}
