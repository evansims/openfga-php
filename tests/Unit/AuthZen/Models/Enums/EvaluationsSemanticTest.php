<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\AuthZen\Models\Enums;

use OpenFGA\AuthZen\Models\Enums\EvaluationsSemantic;

describe('EvaluationsSemantic enum', function (): void {
    test('sends the wire values the API takes', function (): void {
        expect(EvaluationsSemantic::EXECUTE_ALL->value)->toBe('execute_all');
        expect(EvaluationsSemantic::DENY_ON_FIRST_DENY->value)->toBe('deny_on_first_deny');
        expect(EvaluationsSemantic::PERMIT_ON_FIRST_PERMIT->value)->toBe('permit_on_first_permit');
    });

    test('has exactly the three semantics the API defines', function (): void {
        expect(EvaluationsSemantic::cases())->toBe([
            EvaluationsSemantic::DENY_ON_FIRST_DENY,
            EvaluationsSemantic::EXECUTE_ALL,
            EvaluationsSemantic::PERMIT_ON_FIRST_PERMIT,
        ]);
    });

    test('reads a wire value back into its case', function (): void {
        expect(EvaluationsSemantic::from('execute_all'))->toBe(EvaluationsSemantic::EXECUTE_ALL);
        expect(EvaluationsSemantic::from('deny_on_first_deny'))->toBe(EvaluationsSemantic::DENY_ON_FIRST_DENY);
        expect(EvaluationsSemantic::from('permit_on_first_permit'))->toBe(EvaluationsSemantic::PERMIT_ON_FIRST_PERMIT);
        expect(EvaluationsSemantic::tryFrom('EXECUTE_ALL'))->toBeNull();
    });
});
