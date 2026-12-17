<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools;

use Composer\Semver\Semver;

use function dirname;
use function file_get_contents;
use function json_decode;

function requirement(string $package): string
{
    $manifest = json_decode((string) file_get_contents(dirname(__DIR__, 2) . '/composer.json'), true);

    return $manifest['require'][$package];
}

it('accepts PSR-7 implementations of psr/http-message 1 and 2', function (): void {
    $constraint = requirement('psr/http-message-implementation');

    expect(Semver::satisfies('1.0', $constraint))->toBeTrue();
    expect(Semver::satisfies('2.0', $constraint))->toBeTrue();
    expect(Semver::satisfies('3.0', $constraint))->toBeFalse();
});

it('accepts the PSR client and factory versions current implementations provide', function (): void {
    expect(Semver::satisfies('1.0', requirement('psr/http-client-implementation')))->toBeTrue();
    expect(Semver::satisfies('1.1', requirement('psr/http-factory-implementation')))->toBeTrue();
});
