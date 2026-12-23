<?php

declare(strict_types=1);

namespace OpenFGA\Tools;

use Exception;

use function array_slice;

$autoloader = __DIR__ . '/vendor/autoload.php';

if (! file_exists($autoloader)) {
    fwrite(STDERR, "Error: Run 'composer install --working-dir=tools/docs' in the project root first.\n");

    exit(1);
}

require_once $autoloader;

require_once __DIR__ . '/../CommandLine.php';

require_once __DIR__ . '/DocblockText.php';

require_once __DIR__ . '/DocumentationGenerator.php';

if (PHP_SAPI === 'cli' && isset($argv[0]) && __FILE__ === realpath($argv[0])) {
    try {
        ['options' => $options, 'paths' => $paths] = CommandLine::parse(
            array_slice($argv, 1),
            ['src' => 'src', 'out' => 'docs/API', 'help' => null],
        );
        CommandLine::refusePaths($paths);

        if (isset($options['help'])) {
            echo <<<'USAGE'
                Usage: php tools/docs/generate.php [--src=directory] [--out=directory]

                Writes the API reference from the docblocks in src/ to docs/API/, and removes the generated pages of
                classes and namespaces that src/ no longer has. Any other file in docs/API/ stays.

                Options:
                  --src=directory  Read this directory instead of src/
                  --out=directory  Write to this directory instead of docs/API/; it then holds the pages of --src only

                Exit codes: 0 when every page is written, 1 when one can't be, or an argument is wrong.

                USAGE;

            exit(0);
        }

        $srcDir = $options['src'] ?? __DIR__ . '/../../src';
        $outputDir = $options['out'] ?? __DIR__ . '/../../docs/API';

        (new DocumentationGenerator($srcDir, $outputDir))->generate();
    } catch (Exception $e) {
        fwrite(STDERR, 'Documentation was not generated: ' . $e->getMessage() . "\n");

        exit(1);
    }

    echo "Documentation generated successfully!\n";
}
