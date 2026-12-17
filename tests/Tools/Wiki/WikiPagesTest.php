<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools\Wiki;

use OpenFGA\Tools\Wiki\WikiPages;
use RuntimeException;

require_once __DIR__ . '/../../../tools/wiki/load.php';

describe('WikiPages', function (): void {
    it('names the docs home page Home', function (): void {
        expect(WikiPages::name('README.md'))->toBe('Home');
    });

    it('names a guide after its file, whatever its section', function (): void {
        expect(WikiPages::name('Getting Started/Introduction.md'))->toBe('Introduction');
        expect(WikiPages::name('Features/Retries.md'))->toBe('Retries');
    });

    it('names an API page after its whole path under API', function (): void {
        expect(WikiPages::name('API/README.md'))->toBe('API-README');
        expect(WikiPages::name('API/Client.md'))->toBe('API-Client');
        expect(WikiPages::name('API/Models/Store.md'))->toBe('API-Models-Store');
        expect(WikiPages::name('API/AuthZen/Models/Collections/README.md'))
            ->toBe('API-AuthZen-Models-Collections-README');
    });

    it('maps every docs path to its page', function (): void {
        expect(WikiPages::names(['README.md', 'Features/Retries.md', 'API/Models/Store.md']))->toBe([
            'README.md' => 'Home',
            'Features/Retries.md' => 'Retries',
            'API/Models/Store.md' => 'API-Models-Store',
        ]);
    });

    it('refuses two docs files that become the same page', function (): void {
        expect(fn (): array => WikiPages::names(['Essentials/Models.md', 'Features/Models.md']))
            ->toThrow(
                RuntimeException::class,
                'docs/Essentials/Models.md and docs/Features/Models.md both become the wiki page Models',
            );
    });

    it('refuses pages whose names differ only in case', function (): void {
        expect(fn (): array => WikiPages::names(['Essentials/Models.md', 'Features/models.md']))
            ->toThrow(RuntimeException::class, 'both become the wiki page');
    });
});
