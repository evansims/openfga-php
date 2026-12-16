<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Models\Enums;

use OpenFGA\Models\Enums\OnDuplicateWrites;

describe('OnDuplicateWrites enum', function (): void {
    test('sends the wire values the API takes', function (): void {
        expect(OnDuplicateWrites::Error->value)->toBe('error');
        expect(OnDuplicateWrites::Ignore->value)->toBe('ignore');
    });

    test('has exactly the error and ignore cases', function (): void {
        expect(OnDuplicateWrites::cases())->toBe([OnDuplicateWrites::Error, OnDuplicateWrites::Ignore]);
    });

    test('reads a wire value back into its case', function (): void {
        expect(OnDuplicateWrites::from('error'))->toBe(OnDuplicateWrites::Error);
        expect(OnDuplicateWrites::from('ignore'))->toBe(OnDuplicateWrites::Ignore);
        expect(OnDuplicateWrites::tryFrom('IGNORE'))->toBeNull();
    });
});
