<?php

declare(strict_types=1);

namespace OpenFGA\Schemas;

use InvalidArgumentException;
use OpenFGA\Exceptions\ClientThrowable;
use OpenFGA\Models\{
    AuthorizationModel,
    Condition,
    ConditionMetadata,
    ConditionParameter,
    DifferenceV1,
    Metadata,
    Node,
    ObjectRelation,
    RelationMetadata,
    RelationReference,
    SourceInfo,
    TupleToUsersetV1,
    TypeDefinition,
    Userset,
};
use OpenFGA\Models\Collections\{
    AuthorizationModels,
    ConditionGenericTypes,
    ConditionParameters,
    Conditions,
    Nodes,
    RelationMetadataCollection,
    RelationReferences,
    TypeDefinitionRelations,
    TypeDefinitions,
    Usersets,
};
use ReflectionException;

/**
 * The one list of schemas a validator needs to read an authorization model.
 *
 * The client, the model responses and the DSL transformer each read authorization models, with
 * type definitions, relations, metadata and conditions. Registering this list keeps every one of
 * them able to read every part of a model, so a validator you build yourself reads the same models
 * as the one the client builds. Registering it again is harmless: a schema replaces the one
 * registered for its class.
 *
 * @internal
 *
 * @see https://openfga.dev/docs/configuration-language OpenFGA authorization models
 */
final class AuthorizationModelSchemas
{
    /**
     * Register every schema an authorization model needs on a validator.
     *
     * Call it before you read a model with a validator of your own, such as
     * `AuthorizationModelSchemas::register(new SchemaValidator)`.
     *
     * @param SchemaValidatorInterface $validator The validator to register the schemas on
     *
     * @throws ClientThrowable          If a collection schema names a class that does not exist
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return SchemaValidatorInterface The same validator, with the schemas registered
     */
    public static function register(SchemaValidatorInterface $validator): SchemaValidatorInterface
    {
        return $validator
            ->registerSchema(AuthorizationModel::schema())
            ->registerSchema(AuthorizationModels::schema())
            ->registerSchema(TypeDefinitions::schema())
            ->registerSchema(TypeDefinition::schema())
            ->registerSchema(TypeDefinitionRelations::schema())
            ->registerSchema(Userset::schema())
            ->registerSchema(Usersets::schema())
            ->registerSchema(ObjectRelation::schema())
            ->registerSchema(TupleToUsersetV1::schema())
            ->registerSchema(DifferenceV1::schema())
            ->registerSchema(Metadata::schema())
            ->registerSchema(RelationMetadata::schema())
            ->registerSchema(RelationMetadataCollection::schema())
            ->registerSchema(RelationReferences::schema())
            ->registerSchema(RelationReference::schema())
            ->registerSchema(SourceInfo::schema())
            ->registerSchema(ConditionMetadata::schema())
            ->registerSchema(ConditionParameter::schema())
            ->registerSchema(ConditionGenericTypes::schema())
            ->registerSchema(ConditionParameters::schema())
            ->registerSchema(Condition::schema())
            ->registerSchema(Conditions::schema())
            ->registerSchema(Node::schema())
            ->registerSchema(Nodes::schema());
    }
}
