<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Models\Enums;

use OpenFGA\Models\Enums\OnMissingDeletes;

describe('OnMissingDeletes enum', function (): void {
    test('sends the wire values the API takes', function (): void {
        expect(OnMissingDeletes::Error->value)->toBe('error');
        expect(OnMissingDeletes::Ignore->value)->toBe('ignore');
    });

    test('has exactly the error and ignore cases', function (): void {
        expect(OnMissingDeletes::cases())->toBe([OnMissingDeletes::Error, OnMissingDeletes::Ignore]);
    });

    test('reads a wire value back into its case', function (): void {
        expect(OnMissingDeletes::from('error'))->toBe(OnMissingDeletes::Error);
        expect(OnMissingDeletes::from('ignore'))->toBe(OnMissingDeletes::Ignore);
        expect(OnMissingDeletes::tryFrom('IGNORE'))->toBeNull();
    });
});
