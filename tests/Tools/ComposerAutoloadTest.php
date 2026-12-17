<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools;

use function dirname;
use function escapeshellarg;
use function exec;
use function file_exists;
use function file_get_contents;
use function file_put_contents;
use function json_decode;
use function mkdir;
use function realpath;
use function sys_get_temp_dir;
use function uniqid;

it('autoloads the helper functions for installed packages', function (): void {
    $manifest = json_decode((string) file_get_contents(dirname(__DIR__, 2) . '/composer.json'), true);

    expect($manifest['autoload']['files'])->toContain('src/Helpers.php');
    expect($manifest['autoload-dev']['files'] ?? [])->not->toContain('src/Helpers.php');
});

it('registers the helper functions in the autoloader Composer builds without dev dependencies', function (): void {
    $root = (string) realpath(dirname(__DIR__, 2));
    $work = sys_get_temp_dir() . '/openfga-autoload-' . uniqid();

    mkdir($work . '/vendor/composer', 0o777, true);
    exec('cp -R ' . escapeshellarg($root . '/src') . ' ' . escapeshellarg($work . '/src'));
    file_put_contents($work . '/composer.json', (string) file_get_contents($root . '/composer.json'));
    file_put_contents($work . '/vendor/composer/installed.json', '{"packages":[],"dev":false,"dev-package-names":[]}');

    try {
        exec('cd ' . escapeshellarg($work) . ' && composer --no-plugins --no-interaction dump-autoload --no-dev 2>&1');

        $filesPath = $work . '/vendor/composer/autoload_files.php';
        $files = file_exists($filesPath) ? (string) file_get_contents($filesPath) : '';
    } finally {
        exec('rm -rf ' . escapeshellarg($work));
    }

    expect($files)->toContain('/src/Helpers.php');
});
