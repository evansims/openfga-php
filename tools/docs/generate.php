<?php

declare(strict_types=1);

namespace OpenFGA\Tools;

use Exception;

use function is_string;

// Load Composer autoloader
$autoloader = __DIR__ . '/vendor/autoload.php';

if (! file_exists($autoloader)) {
    fwrite(STDERR, "Error: Run 'composer install --working-dir=tools/docs' in the project root first.\n");

    exit(1);
}

require_once $autoloader;

require_once __DIR__ . '/DocumentationGenerator.php';

if (PHP_SAPI === 'cli' && isset($argv[0]) && __FILE__ === realpath($argv[0])) {
    $options = getopt('', ['src:', 'out:', 'clean']);
    $src = false === $options ? null : $options['src'] ?? null;
    $out = false === $options ? null : $options['out'] ?? null;

    $srcDir = is_string($src) ? $src : __DIR__ . '/../../src';
    $outputDir = is_string($out) ? $out : __DIR__ . '/../../docs/API';

    if (isset($options['clean']) && is_dir($outputDir)) {
        DocumentationGenerator::deleteDir($outputDir);
    }

    if (! is_dir($outputDir)) {
        mkdir($outputDir, 0o755, true);
    }

    try {
        (new DocumentationGenerator($srcDir, $outputDir))->generate();
    } catch (Exception $e) {
        fwrite(STDERR, 'Documentation was not generated: ' . $e->getMessage() . "\n");

        exit(1);
    }

    echo "Documentation generated successfully!\n";
}
