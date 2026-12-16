<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Support\Responses;

use OpenFGA\Models\AuthorizationModelInterface;
use OpenFGA\Models\Collections\ConditionGenericTypes;
use OpenFGA\Models\Enums\TypeName;

use function array_keys;
use function json_decode;
use function json_encode;

/**
 * The models the authorization model response tests read, and what each test expects of a read model.
 *
 * GetAuthorizationModelResponse and ListAuthorizationModelsResponse read a model the same way, so their
 * tests share these fixtures and expectations, and each wraps a fixture in its own response body.
 */
final class AuthorizationModelReads
{
    /**
     * A model whose `document` type has a conditional restriction, a tuple-to-userset and a difference.
     *
     * @return string The model as JSON
     */
    public static function conditionalRestrictionModel(): string
    {
        return '{"id":"01JRESTRICTIONS00000000000","schema_version":"1.1","type_definitions":['
            . '{"type":"user"},{"type":"folder","relations":{"viewer":{"this":{}}},'
            . '"metadata":{"relations":{"viewer":{"directly_related_user_types":[{"type":"user"}]}}}},'
            . '{"type":"document","relations":{"parent":{"this":{}},"blocked":{"this":{}},"viewer":{"this":{}},'
            . '"inherited":{"tupleToUserset":{"tupleset":{"object":"","relation":"parent"},'
            . '"computedUserset":{"object":"","relation":"viewer"}}},'
            . '"can_view":{"difference":{"base":{"computedUserset":{"object":"","relation":"viewer"}},'
            . '"subtract":{"computedUserset":{"object":"","relation":"blocked"}}}}},'
            . '"metadata":{"relations":{"parent":{"directly_related_user_types":[{"type":"folder"}]},'
            . '"blocked":{"directly_related_user_types":[{"type":"user"}]},'
            . '"viewer":{"directly_related_user_types":[{"type":"user","condition":"in_region"}]}}}}],'
            . '"conditions":{"in_region":{"name":"in_region","expression":"region == \\"us\\"",'
            . '"parameters":{"region":{"type_name":"TYPE_NAME_STRING","generic_types":[]}}}}}';
    }

    /**
     * A model with an `in_region` condition whose metadata is the given JSON.
     *
     * @param  string $metadata The condition's metadata as JSON (for example 'null')
     * @return string The model as JSON
     */
    public static function conditionModel(string $metadata): string
    {
        return '{"id":"01JCONDITIONS0000000000000",'
            . '"schema_version":"1.1","type_definitions":[{"type":"user"}],'
            . '"conditions":{"in_region":{"name":"in_region","expression":"region in allowed",'
            . '"metadata":' . $metadata . ',"parameters":{'
            . '"allowed":{"type_name":"TYPE_NAME_LIST",'
            . '"generic_types":[{"type_name":"TYPE_NAME_STRING","generic_types":[]}]},'
            . '"region":{"type_name":"TYPE_NAME_STRING","generic_types":[]}}}}}';
    }

    /**
     * A model with a condition named `conditions` and one named `in_region`.
     *
     * @return string The model as JSON
     */
    public static function conditionNamedConditionsModel(): string
    {
        return '{"id":"01JCONDITIONS0000000000000","schema_version":"1.1",'
            . '"type_definitions":[{"type":"user"}],"conditions":{'
            . '"conditions":{"name":"conditions","expression":"flag","metadata":null,'
            . '"parameters":{"flag":{"type_name":"TYPE_NAME_BOOL","generic_types":[]}}},'
            . '"in_region":{"name":"in_region","expression":"region == \\"us\\"","metadata":null,'
            . '"parameters":{"region":{"type_name":"TYPE_NAME_STRING","generic_types":[]}}}}}';
    }

    /**
     * Expect the model read from conditionalRestrictionModel() to hold its restriction, tuple-to-userset and
     * difference.
     *
     * @param AuthorizationModelInterface $model The model that was read
     */
    public static function expectConditionalRestrictionRead(AuthorizationModelInterface $model): void
    {
        $document = $model->getTypeDefinitions()->get(2);
        $restriction = $document->getMetadata()->getRelations()->get('viewer')->getDirectlyRelatedUserTypes()->first();

        expect($restriction->getType())->toBe('user');
        expect($restriction->getCondition())->toBe('in_region');
        expect($document->getRelations()->get('inherited')->getTupleToUserset()->getTupleset()->getRelation())
            ->toBe('parent');
        expect($document->getRelations()->get('can_view')->getDifference()->getSubtract()->getComputedUserset()
            ->getRelation())->toBe('blocked');
    }

    /**
     * Expect the condition of a model read with `{"module":"core",...}` metadata to hold that module.
     *
     * @param AuthorizationModelInterface $model The model that was read
     */
    public static function expectConditionMetadataRead(AuthorizationModelInterface $model): void
    {
        expect($model->getConditions()->first()->getMetadata()->getModule())->toBe('core');
    }

    /**
     * Expect the model read from conditionNamedConditionsModel() to hold both conditions in order.
     *
     * @param AuthorizationModelInterface $model The model that was read
     */
    public static function expectConditionNamedConditionsRead(AuthorizationModelInterface $model): void
    {
        $conditions = $model->getConditions();

        $names = [];

        foreach ($conditions as $condition) {
            $names[] = $condition->getName();
        }

        expect($names)->toBe(['conditions', 'in_region']);
        expect($conditions->first()->getExpression())->toBe('flag');
        expect($conditions->first()->getParameters()->get('flag')->getTypeName())->toBe(TypeName::BOOL);
    }

    /**
     * Expect the model read from conditionModel('null') to hold its condition and parameters.
     *
     * @param AuthorizationModelInterface $model The model that was read
     */
    public static function expectConditionRead(AuthorizationModelInterface $model): void
    {
        $conditions = $model->getConditions();

        expect($conditions)->toHaveCount(1);

        $condition = $conditions->first();
        $allowed = $condition->getParameters()->get('allowed');
        $region = $condition->getParameters()->get('region');

        expect($condition->getName())->toBe('in_region');
        expect($allowed->getTypeName())->toBe(TypeName::LIST);
        expect($allowed->getGenericTypes()->first()->getTypeName())->toBe(TypeName::STRING);
        expect($region->getGenericTypes())->toBeInstanceOf(ConditionGenericTypes::class);
        expect($region->getGenericTypes()->isEmpty())->toBeTrue();
        expect($condition->getMetadata())->toBeNull();
    }

    /**
     * Expect the conditions of the model read from conditionModel('null') to serialize to what the API takes.
     *
     * @param AuthorizationModelInterface $model The model that was read
     */
    public static function expectConditionsSerializeForTheApi(AuthorizationModelInterface $model): void
    {
        $decoded = json_decode(json_encode($model->getConditions()), true);

        expect(array_keys($decoded))->toBe(['in_region']);
        expect(array_keys($decoded['in_region']['parameters']))->toBe(['allowed', 'region']);
    }

    /**
     * Expect the model read from relationNamedRelationsModel() to hold both relations and their metadata.
     *
     * @param AuthorizationModelInterface $model The model that was read
     */
    public static function expectRelationNamedRelationsRead(AuthorizationModelInterface $model): void
    {
        $document = $model->getTypeDefinitions()->get(1);

        expect($document->getType())->toBe('document');
        expect(array_keys($document->getRelations()->toArray()))->toBe(['relations', 'viewer']);
        expect(array_keys($document->getMetadata()->getRelations()->toArray()))->toBe(['relations', 'viewer']);
    }

    /**
     * A model whose `document` type has a relation named `relations`.
     *
     * @return string The model as JSON
     */
    public static function relationNamedRelationsModel(): string
    {
        return '{"id":"01JRELATIONS000000000000000","schema_version":"1.1","type_definitions":['
            . '{"type":"user"},{"type":"document","relations":{"relations":{"this":{}},"viewer":{"this":{}}},'
            . '"metadata":{"relations":{"relations":{"module":""},"viewer":{"module":""}}}}]}';
    }
}
