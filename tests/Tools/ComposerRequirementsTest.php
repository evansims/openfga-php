<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools;

use Composer\Semver\Semver;
use PHPUnit\Framework\{Assert, Exception, ExpectationFailedException};

/**
 * Reads the version constraint composer.json requires for a package.
 *
 * @param string $package The package, such as 'psr/http-message-implementation'
 *
 * @throws Exception                  When PHPUnit cannot run the assertion
 * @throws ExpectationFailedException When composer.json does not require the package
 *
 * @return string The constraint, such as '^1 || ^2'
 */
function requirement(string $package): string
{
    $constraint = ComposerManifest::section('require')[$package] ?? null;
    Assert::assertIsString($constraint);

    return $constraint;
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
