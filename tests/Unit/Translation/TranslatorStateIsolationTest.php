<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Translation;

use OpenFGA\{Language, Messages};
use OpenFGA\Translation\Translator;

describe('Translator state in the next test', function (): void {
    test('every test starts with the default locale and the bundled messages', function (): void {
        expect(Translator::getDefaultLanguage())->toBe(Language::English)
            ->and(Translator::trans(Messages::CLIENT_URL_REQUIRED, [], Language::English))
            ->not->toBe(Translator::trans(Messages::CLIENT_URL_REQUIRED, [], Language::Spanish));
    });
});
