<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Models\Enums;

use OpenFGA\Models\Enums\OnDuplicateWrites;

describe('OnDuplicateWrites enum', function (): void {
    test('sends the wire values the API takes', function (): void {
        expect(OnDuplicateWrites::ERROR->value)->toBe('error');
        expect(OnDuplicateWrites::IGNORE->value)->toBe('ignore');
    });

    test('has exactly the error and ignore cases', function (): void {
        expect(OnDuplicateWrites::cases())->toBe([OnDuplicateWrites::ERROR, OnDuplicateWrites::IGNORE]);
    });

    test('reads a wire value back into its case', function (): void {
        expect(OnDuplicateWrites::from('error'))->toBe(OnDuplicateWrites::ERROR);
        expect(OnDuplicateWrites::from('ignore'))->toBe(OnDuplicateWrites::IGNORE);
        expect(OnDuplicateWrites::tryFrom('IGNORE'))->toBeNull();
    });
});
