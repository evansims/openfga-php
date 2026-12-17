<?php

declare(strict_types=1);

use Rector\CodeQuality\Rector\Assign\{CombinedAssignRector};
use Rector\CodeQuality\Rector\BooleanAnd\SimplifyEmptyArrayCheckRector;
use Rector\CodeQuality\Rector\BooleanNot\{ReplaceMultipleBooleanNotRector,
    SimplifyDeMorganBinaryRector};
use Rector\CodeQuality\Rector\Catch_\ThrowWithPreviousExceptionRector;
use Rector\CodeQuality\Rector\Class_\{InlineConstructorDefaultToPropertyRector};
use Rector\CodeQuality\Rector\ClassMethod\{InlineArrayReturnAssignRector,
    OptionalParametersAfterRequiredRector};
use Rector\CodeQuality\Rector\Empty_\SimplifyEmptyCheckOnEmptyArrayRector;
use Rector\CodeQuality\Rector\Equal\UseIdenticalOverEqualWithSameTypeRector;
use Rector\CodeQuality\Rector\Expression\{InlineIfToExplicitIfRector};
use Rector\CodeQuality\Rector\Foreach_\{ForeachToInArrayRector,
    SimplifyForeachToCoalescingRector};
use Rector\CodeQuality\Rector\FuncCall\{ArrayMergeOfNonArraysToSimpleArrayRector,
    ChangeArrayPushToArrayAssignRector,
    CompactToVariablesRector,
    InlineIsAInstanceOfRector,
    IsAWithStringWithThirdArgumentRector,
    RemoveSoleValueSprintfRector,
    SimplifyFuncGetArgsCountRector,
    SimplifyInArrayValuesRector,
    SingleInArrayToCompareRector,
    UnwrapSprintfOneArgumentRector};
use Rector\CodeQuality\Rector\FunctionLike\{SimplifyUselessVariableRector};
use Rector\CodeQuality\Rector\Identical\{BooleanNotIdenticalToNotIdenticalRector,
    SimplifyArraySearchRector,
    SimplifyBoolIdenticalTrueRector,
    SimplifyConditionsRector,
    StrlenZeroToIdenticalEmptyStringRector};
use Rector\CodeQuality\Rector\If_\{ConsecutiveNullCompareReturnsToNullCoalesceQueueRector,
    SimplifyIfNotNullReturnRector,
    SimplifyIfNullableReturnRector,
    SimplifyIfReturnBoolRector};
use Rector\CodeQuality\Rector\Include_\AbsolutizeRequireAndIncludePathRector;
use Rector\CodeQuality\Rector\Isset_\IssetOnPropertyObjectToPropertyExistsRector;
use Rector\CodeQuality\Rector\LogicalAnd\{AndAssignsToSeparateLinesRector,
    LogicalToBooleanRector};
use Rector\CodeQuality\Rector\New_\NewStaticToNewSelfRector;
use Rector\CodeQuality\Rector\NotEqual\CommonNotEqualRector;
use Rector\CodeQuality\Rector\Switch_\SingularSwitchToIfRector;
use Rector\CodeQuality\Rector\Ternary\{ArrayKeyExistsTernaryThenValueToCoalescingRector,
    SimplifyTautologyTernaryRector,
    TernaryEmptyArrayArrayDimFetchToCoalesceRector,
    UnnecessaryTernaryExpressionRector};
use Rector\CodingStyle\Rector\Assign\SplitDoubleAssignRector;
use Rector\CodingStyle\Rector\Catch_\CatchExceptionNameMatchingTypeRector;
use Rector\CodingStyle\Rector\ClassConst\{RemoveFinalFromConstRector, SplitGroupedClassConstantsRector};
use Rector\CodingStyle\Rector\ClassMethod\{FuncGetArgsToVariadicParamRector, MakeInheritedMethodVisibilitySameAsParentRector};
use Rector\CodingStyle\Rector\FuncCall\{CallUserFuncArrayToVariadicRector, CallUserFuncToMethodCallRector, ConsistentImplodeRector, StrictArraySearchRector, VersionCompareFuncCallToConstantRector};
use Rector\CodingStyle\Rector\Property\{SplitGroupedPropertiesRector};
use Rector\CodingStyle\Rector\String_\{SimplifyQuoteEscapeRector, UseClassKeywordForClassNameResolutionRector};
use Rector\CodingStyle\Rector\Ternary\TernaryConditionVariableAssignmentRector;
use Rector\CodingStyle\Rector\Use_\SeparateMultiUseImportsRector;
use Rector\Config\RectorConfig;
use Rector\DeadCode\Rector\Array_\RemoveDuplicatedArrayKeyRector;
use Rector\DeadCode\Rector\Assign\{RemoveDoubleAssignRector,
    RemoveUnusedVariableAssignRector};
use Rector\DeadCode\Rector\BooleanAnd\RemoveAndTrueRector;
use Rector\DeadCode\Rector\ClassConst\RemoveUnusedPrivateClassConstantRector;
use Rector\DeadCode\Rector\ClassMethod\{RemoveEmptyClassMethodRector,
    RemoveUnusedConstructorParamRector,
    RemoveUnusedPrivateMethodParameterRector,
    RemoveUselessReturnTagRector};
use Rector\DeadCode\Rector\Expression\{RemoveDeadStmtRector,
    SimplifyMirrorAssignRector};
use Rector\DeadCode\Rector\For_\{RemoveDeadContinueRector,
    RemoveDeadIfForeachForRector,
    RemoveDeadLoopRector};
use Rector\DeadCode\Rector\Foreach_\RemoveUnusedForeachKeyRector;
use Rector\DeadCode\Rector\If_\{RemoveUnusedNonEmptyArrayBeforeForeachRector,
    SimplifyIfElseWithSameContentRector,
    UnwrapFutureCompatibleIfPhpVersionRector};
use Rector\DeadCode\Rector\Node\RemoveNonExistingVarAnnotationRector;
use Rector\DeadCode\Rector\Plus\RemoveDeadZeroAndOneOperationRector;
use Rector\DeadCode\Rector\Property\{RemoveUnusedPrivatePropertyRector};
use Rector\DeadCode\Rector\PropertyProperty\RemoveNullPropertyInitializationRector;
use Rector\DeadCode\Rector\Return_\RemoveDeadConditionAboveReturnRector;
use Rector\DeadCode\Rector\StaticCall\RemoveParentCallWithoutParentRector;
use Rector\DeadCode\Rector\Stmt\RemoveUnreachableStatementRector;
use Rector\DeadCode\Rector\Switch_\RemoveDuplicatedCaseInSwitchRector;
use Rector\DeadCode\Rector\Ternary\TernaryToBooleanOrFalseToBooleanAndRector;
use Rector\DeadCode\Rector\TryCatch\RemoveDeadTryCatchRector;
use Rector\EarlyReturn\Rector\If_\{ChangeIfElseValueAssignToEarlyReturnRector,
    RemoveAlwaysElseRector};
use Rector\Php52\Rector\Property\VarToPublicPropertyRector;
use Rector\Php71\Rector\FuncCall\RemoveExtraParametersRector;
use Rector\Php80\Rector\Catch_\RemoveUnusedVariableInCatchRector;
use Rector\Php80\Rector\Class_\{ClassPropertyAssignToConstructorPromotionRector,
    StringableForToStringRector};
use Rector\Php80\Rector\ClassConstFetch\ClassOnThisVariableObjectRector;
use Rector\Php80\Rector\ClassMethod\{AddParamBasedOnParentClassMethodRector,
    FinalPrivateToPrivateVisibilityRector,
    SetStateToStaticRector};
use Rector\Php80\Rector\FuncCall\{ClassOnObjectRector};
use Rector\Php80\Rector\Identical\{StrEndsWithRector,
    StrStartsWithRector};
use Rector\Php80\Rector\NotIdentical\StrContainsRector;
use Rector\Php80\Rector\Switch_\ChangeSwitchToMatchRector;
use Rector\Php80\Rector\Ternary\GetDebugTypeRector;
use Rector\Php81\Rector\Array_\ArrayToFirstClassCallableRector;
use Rector\Php81\Rector\Property\ReadOnlyPropertyRector;
use Rector\Php82\Rector\Class_\ReadOnlyClassRector;
use Rector\Privatization\Rector\ClassMethod\PrivatizeFinalClassMethodRector;
use Rector\Privatization\Rector\Property\{PrivatizeFinalClassPropertyRector};
use Rector\TypeDeclaration\Rector\ArrowFunction\AddArrowFunctionReturnTypeRector;
use Rector\TypeDeclaration\Rector\Class_\{PropertyTypeFromStrictSetterGetterRector,
    ReturnTypeFromStrictTernaryRector};
use Rector\TypeDeclaration\Rector\ClassMethod\{AddMethodCallBasedStrictParamTypeRector,
    AddParamTypeBasedOnPHPUnitDataProviderRector,
    AddReturnTypeDeclarationBasedOnParentClassMethodRector,
    AddVoidReturnTypeWhereNoReturnRector,
    ReturnNeverTypeRector,
    ReturnTypeFromReturnDirectArrayRector,
    ReturnTypeFromReturnNewRector,
    ReturnTypeFromStrictConstantReturnRector,
    ReturnTypeFromStrictNativeCallRector,
    ReturnTypeFromStrictNewArrayRector,
    ReturnTypeFromStrictTypedCallRector,
    ReturnTypeFromStrictTypedPropertyRector};
use Rector\TypeDeclaration\Rector\FunctionLike\{AddParamTypeSplFixedArrayRector,
    AddReturnTypeDeclarationFromYieldsRector};
use Rector\TypeDeclaration\Rector\Property\{TypedPropertyFromAssignsRector,
    TypedPropertyFromStrictConstructorRector,
    TypedPropertyFromStrictSetUpRector,};

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/src',
        __DIR__ . '/tests',
        __DIR__ . '/examples',
        __DIR__ . '/tools',
    ])
    ->withSkip([
        __DIR__ . '/tools/docs/vendor',
        __DIR__ . '/tools/sbom/vendor',
        RemoveEmptyClassMethodRector::class => [
            __DIR__ . '/src/Observability/OpenTelemetryProvider.php',
            __DIR__ . '/tests/Tools/DocumentationGeneratorTest.php',
        ],
    ])
    ->withRules([
        // PHP 8.1+ Features
        ArrayToFirstClassCallableRector::class,
        ReadOnlyPropertyRector::class,

        // PHP 8.2+ Features
        ReadOnlyClassRector::class,

        // Existing rules
        AbsolutizeRequireAndIncludePathRector::class,
        AddArrowFunctionReturnTypeRector::class,
        AddMethodCallBasedStrictParamTypeRector::class,
        AddParamBasedOnParentClassMethodRector::class,
        AddParamTypeBasedOnPHPUnitDataProviderRector::class,
        AddParamTypeSplFixedArrayRector::class,
        AddReturnTypeDeclarationBasedOnParentClassMethodRector::class,
        AddReturnTypeDeclarationFromYieldsRector::class,
        AddVoidReturnTypeWhereNoReturnRector::class,
        AndAssignsToSeparateLinesRector::class,
        ArrayKeyExistsTernaryThenValueToCoalescingRector::class,
        ArrayMergeOfNonArraysToSimpleArrayRector::class,
        BooleanNotIdenticalToNotIdenticalRector::class,
        CallUserFuncArrayToVariadicRector::class,
        CallUserFuncToMethodCallRector::class,
        CatchExceptionNameMatchingTypeRector::class,
        ChangeArrayPushToArrayAssignRector::class,
        ChangeIfElseValueAssignToEarlyReturnRector::class,
        ChangeSwitchToMatchRector::class,
        ClassOnObjectRector::class,
        ClassOnThisVariableObjectRector::class,
        ClassPropertyAssignToConstructorPromotionRector::class,
        CombinedAssignRector::class,
        CommonNotEqualRector::class,
        CompactToVariablesRector::class,
        ConsecutiveNullCompareReturnsToNullCoalesceQueueRector::class,
        ConsistentImplodeRector::class,
        FinalPrivateToPrivateVisibilityRector::class,
        ForeachToInArrayRector::class,
        FuncGetArgsToVariadicParamRector::class,
        GetDebugTypeRector::class,
        InlineArrayReturnAssignRector::class,
        InlineConstructorDefaultToPropertyRector::class,
        InlineIfToExplicitIfRector::class,
        InlineIsAInstanceOfRector::class,
        IsAWithStringWithThirdArgumentRector::class,
        IssetOnPropertyObjectToPropertyExistsRector::class,
        LogicalToBooleanRector::class,
        MakeInheritedMethodVisibilitySameAsParentRector::class,
        NewStaticToNewSelfRector::class,
        OptionalParametersAfterRequiredRector::class,
        PrivatizeFinalClassMethodRector::class,
        PrivatizeFinalClassPropertyRector::class,
        PropertyTypeFromStrictSetterGetterRector::class,
        RemoveAlwaysElseRector::class,
        RemoveAndTrueRector::class,
        RemoveDeadConditionAboveReturnRector::class,
        RemoveDeadContinueRector::class,
        RemoveDeadIfForeachForRector::class,
        RemoveDeadLoopRector::class,
        RemoveDeadStmtRector::class,
        RemoveDeadTryCatchRector::class,
        RemoveDeadZeroAndOneOperationRector::class,
        RemoveDoubleAssignRector::class,
        RemoveDuplicatedArrayKeyRector::class,
        RemoveDuplicatedCaseInSwitchRector::class,
        RemoveEmptyClassMethodRector::class,
        RemoveExtraParametersRector::class,
        RemoveFinalFromConstRector::class,
        RemoveNonExistingVarAnnotationRector::class,
        RemoveNullPropertyInitializationRector::class,
        RemoveParentCallWithoutParentRector::class,
        RemoveSoleValueSprintfRector::class,
        RemoveUnreachableStatementRector::class,
        RemoveUnusedConstructorParamRector::class,
        RemoveUnusedForeachKeyRector::class,
        RemoveUnusedNonEmptyArrayBeforeForeachRector::class,
        RemoveUnusedPrivateClassConstantRector::class,
        RemoveUnusedPrivateMethodParameterRector::class,
        RemoveUnusedPrivatePropertyRector::class,
        RemoveUnusedVariableAssignRector::class,
        RemoveUnusedVariableInCatchRector::class,
        RemoveUselessReturnTagRector::class,
        ReplaceMultipleBooleanNotRector::class,
        ReturnNeverTypeRector::class,
        ReturnTypeFromReturnDirectArrayRector::class,
        ReturnTypeFromReturnNewRector::class,
        ReturnTypeFromStrictConstantReturnRector::class,
        ReturnTypeFromStrictNativeCallRector::class,
        ReturnTypeFromStrictNewArrayRector::class,
        ReturnTypeFromStrictTernaryRector::class,
        ReturnTypeFromStrictTypedCallRector::class,
        ReturnTypeFromStrictTypedPropertyRector::class,
        SeparateMultiUseImportsRector::class,
        SetStateToStaticRector::class,
        SimplifyArraySearchRector::class,
        SimplifyBoolIdenticalTrueRector::class,
        SimplifyConditionsRector::class,
        SimplifyDeMorganBinaryRector::class,
        SimplifyEmptyArrayCheckRector::class,
        SimplifyEmptyCheckOnEmptyArrayRector::class,
        SimplifyForeachToCoalescingRector::class,
        SimplifyFuncGetArgsCountRector::class,
        SimplifyIfElseWithSameContentRector::class,
        SimplifyIfNotNullReturnRector::class,
        SimplifyIfNullableReturnRector::class,
        SimplifyIfReturnBoolRector::class,
        SimplifyInArrayValuesRector::class,
        SimplifyMirrorAssignRector::class,
        SimplifyTautologyTernaryRector::class,
        SimplifyUselessVariableRector::class,
        SingleInArrayToCompareRector::class,
        SingularSwitchToIfRector::class,
        SplitDoubleAssignRector::class,
        SplitGroupedClassConstantsRector::class,
        SplitGroupedPropertiesRector::class,
        StrContainsRector::class,
        StrEndsWithRector::class,
        StrictArraySearchRector::class,
        StringableForToStringRector::class,
        StrlenZeroToIdenticalEmptyStringRector::class,
        StrStartsWithRector::class,
        SimplifyQuoteEscapeRector::class,
        TernaryConditionVariableAssignmentRector::class,
        TernaryEmptyArrayArrayDimFetchToCoalesceRector::class,
        TernaryToBooleanOrFalseToBooleanAndRector::class,
        ThrowWithPreviousExceptionRector::class,
        TypedPropertyFromAssignsRector::class,
        TypedPropertyFromStrictConstructorRector::class,
        TypedPropertyFromStrictSetUpRector::class,
        UnnecessaryTernaryExpressionRector::class,
        UnwrapFutureCompatibleIfPhpVersionRector::class,
        UnwrapSprintfOneArgumentRector::class,
        UseClassKeywordForClassNameResolutionRector::class,
        UseIdenticalOverEqualWithSameTypeRector::class,
        VarToPublicPropertyRector::class,
        VersionCompareFuncCallToConstantRector::class,
    ]);
