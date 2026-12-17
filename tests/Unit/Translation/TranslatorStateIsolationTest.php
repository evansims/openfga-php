<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Translation;

use OpenFGA\{Language, Messages};
use OpenFGA\Translation\Translator;

use function dirname;

describe('Translator state between tests', function (): void {
    test('a test can switch the default locale and replace the English messages', function (): void {
        $english = Translator::trans(Messages::CLIENT_URL_REQUIRED, [], Language::English);

        Translator::setDefaultLanguage(Language::Spanish);
        Translator::addResource('yaml', dirname(__DIR__, 3) . '/translations/messages.es.yaml', Language::English->locale());

        expect(Translator::getDefaultLanguage())->toBe(Language::Spanish)
            ->and(Translator::trans(Messages::CLIENT_URL_REQUIRED, [], Language::English))
            ->not->toBe($english)
            ->toBe(Translator::trans(Messages::CLIENT_URL_REQUIRED, [], Language::Spanish));
    });

    test('the next test starts with the default locale and the bundled messages', function (): void {
        expect(Translator::getDefaultLanguage())->toBe(Language::English)
            ->and(Translator::trans(Messages::CLIENT_URL_REQUIRED, [], Language::English))
            ->not->toBe(Translator::trans(Messages::CLIENT_URL_REQUIRED, [], Language::Spanish));
    });
});
