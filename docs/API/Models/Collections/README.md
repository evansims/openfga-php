# Collections

[API Documentation](../../README.md) > Models > Collections

Type-safe collections for managing groups of domain objects.

**Total Components:** 44

## Interfaces

| Name | Description |
|------|-------------|
| [`AssertionsInterface`](./AssertionsInterface.md) | Collection interface for OpenFGA assertion models. |
| [`AuthorizationModelsInterface`](./AuthorizationModelsInterface.md) | Collection interface for OpenFGA authorization model objects. |
| [`BatchCheckItemsInterface`](./BatchCheckItemsInterface.md) | Collection of batch check items for batch authorization requests. |
| [`ComputedsInterface`](./ComputedsInterface.md) | A list of computed usersets, each naming the relation that grants the access. |
| [`ConditionGenericTypesInterface`](./ConditionGenericTypesInterface.md) | The generic types of a condition parameter's list or map type, in order. |
| [`ConditionParametersInterface`](./ConditionParametersInterface.md) | The typed parameters of a condition, keyed by parameter name. |
| [`ConditionsInterface`](./ConditionsInterface.md) | Collection interface for OpenFGA condition objects. |
| [`IndexedCollectionInterface`](./IndexedCollectionInterface.md) | Represents a type-safe collection indexed by integers, similar to a JSON array. |
| [`KeyedCollectionInterface`](./KeyedCollectionInterface.md) | Represents a collection that is indexed by a string, like a JSON object. |
| [`NodesInterface`](./NodesInterface.md) | A list of nodes of a relationship's userset tree. |
| [`RelationMetadataCollectionInterface`](./RelationMetadataCollectionInterface.md) | Collection interface for OpenFGA relation metadata objects. |
| [`RelationReferencesInterface`](./RelationReferencesInterface.md) | A list of the types of user a relation accepts directly. |
| [`StoresInterface`](./StoresInterface.md) | Collection interface for OpenFGA store objects. |
| [`TupleChangesInterface`](./TupleChangesInterface.md) | A list of the changes to a store's relationship tuples. |
| [`TupleKeysInterface`](./TupleKeysInterface.md) | A collection of relationship tuple keys. |
| [`TuplesInterface`](./TuplesInterface.md) | Collection interface for OpenFGA tuple objects. |
| [`TypeDefinitionRelationsInterface`](./TypeDefinitionRelationsInterface.md) | A type definition's relations, keyed by relation name. |
| [`TypeDefinitionsInterface`](./TypeDefinitionsInterface.md) | Collection interface for OpenFGA type definition objects. |
| [`UserTypeFiltersInterface`](./UserTypeFiltersInterface.md) | A list of the types of user a list users request returns. |
| [`UsersInterface`](./UsersInterface.md) | Represents a collection of users in authorization contexts. |
| [`UsersListInterface`](./UsersListInterface.md) | A list of the users at a leaf of a relationship's userset tree. |
| [`UsersetUnionInterface`](./UsersetUnionInterface.md) | Represents a specialized collection for userset union operations. |
| [`UsersetsInterface`](./UsersetsInterface.md) | Represents a collection of usersets used in authorization model operations. |

## Classes

| Name | Description |
|------|-------------|
| [`Assertions`](./Assertions.md) | Collection implementation for OpenFGA assertion models. |
| [`AuthorizationModels`](./AuthorizationModels.md) | Collection implementation for OpenFGA authorization model objects. |
| [`BatchCheckItems`](./BatchCheckItems.md) | Collection of batch check items for batch authorization requests. |
| [`Computeds`](./Computeds.md) | A list of computed usersets, each naming the relation that grants the access. |
| [`ConditionGenericTypes`](./ConditionGenericTypes.md) | The generic types of a condition parameter's list or map type, in order. |
| [`ConditionParameters`](./ConditionParameters.md) | The typed parameters of a condition, keyed by parameter name. |
| [`Conditions`](./Conditions.md) | Collection implementation for OpenFGA condition objects. |
| [`Nodes`](./Nodes.md) | A list of nodes of a relationship's userset tree. |
| [`RelationMetadataCollection`](./RelationMetadataCollection.md) | Collection implementation for OpenFGA relation metadata objects. |
| [`RelationReferences`](./RelationReferences.md) | A list of the types of user a relation accepts directly. |
| [`Stores`](./Stores.md) | Collection implementation for OpenFGA store objects. |
| [`TupleChanges`](./TupleChanges.md) | A list of the changes to a store's relationship tuples. |
| [`TupleKeys`](./TupleKeys.md) | Collection implementation for OpenFGA tuple key objects. |
| [`Tuples`](./Tuples.md) | Collection implementation for OpenFGA tuple objects. |
| [`TypeDefinitionRelations`](./TypeDefinitionRelations.md) | A type definition's relations, keyed by relation name. |
| [`TypeDefinitions`](./TypeDefinitions.md) | Collection implementation for OpenFGA type definition objects. |
| [`UserTypeFilters`](./UserTypeFilters.md) | A list of the types of user a list users request returns. |
| [`Users`](./Users.md) | A list of the users a list users request found. |
| [`UsersList`](./UsersList.md) | A list of the users at a leaf of a relationship's userset tree. |
| [`UsersetUnion`](./UsersetUnion.md) | A list of usersets, where being in any one of them grants access. |
| [`Usersets`](./Usersets.md) | A list of the usersets a union or an intersection combines. |

---

[← Back to API Documentation](../../README.md)
