# Collections

[API Documentation](../../README.md) > Models > Collections

Type-safe collections for managing groups of domain objects.

**Total Components:** 44

## Interfaces

| Name | Description |
|------|-------------|
| [`AssertionsInterface`](./AssertionsInterface.md) | Collection interface for OpenFGA assertion models. This interface defines a collection that holds... |
| [`AuthorizationModelsInterface`](./AuthorizationModelsInterface.md) | Collection interface for OpenFGA authorization model objects. This interface defines a collection... |
| [`BatchCheckItemsInterface`](./BatchCheckItemsInterface.md) | Collection of batch check items for batch authorization requests. This collection maintains a lis... |
| [`ComputedsInterface`](./ComputedsInterface.md) | A list of computed usersets, each naming the relation that grants the access. |
| [`ConditionGenericTypesInterface`](./ConditionGenericTypesInterface.md) | The generic types of a condition parameter's list or map type, in order. Use this to give the ele... |
| [`ConditionParametersInterface`](./ConditionParametersInterface.md) | The typed parameters of a condition, keyed by parameter name. A condition's expression reads its ... |
| [`ConditionsInterface`](./ConditionsInterface.md) | Collection interface for OpenFGA condition objects. This interface defines a collection that hold... |
| [`IndexedCollectionInterface`](./IndexedCollectionInterface.md) | Represents a type-safe collection indexed by integers, similar to a JSON array. This interface pr... |
| [`KeyedCollectionInterface`](./KeyedCollectionInterface.md) | Represents a collection that is indexed by a string, like a JSON object. |
| [`NodesInterface`](./NodesInterface.md) | A list of nodes of a relationship's userset tree. |
| [`RelationMetadataCollectionInterface`](./RelationMetadataCollectionInterface.md) | Collection interface for OpenFGA relation metadata objects. This interface defines a keyed collec... |
| [`RelationReferencesInterface`](./RelationReferencesInterface.md) | A list of the types of user a relation accepts directly. Get one from `getDirectlyRelatedUserType... |
| [`StoresInterface`](./StoresInterface.md) | Collection interface for OpenFGA store objects. This interface defines a collection that holds st... |
| [`TupleChangesInterface`](./TupleChangesInterface.md) | A list of the changes to a store's relationship tuples. Get one from `getChanges()` on a tuple ch... |
| [`TupleKeysInterface`](./TupleKeysInterface.md) | A collection of relationship tuple keys. This interface represents a type-safe collection of tupl... |
| [`TuplesInterface`](./TuplesInterface.md) | Collection interface for OpenFGA tuple objects. This interface defines a collection that holds tu... |
| [`TypeDefinitionRelationsInterface`](./TypeDefinitionRelationsInterface.md) | A type definition's relations, keyed by relation name. Get one from `getRelations()` on a type de... |
| [`TypeDefinitionsInterface`](./TypeDefinitionsInterface.md) | Collection interface for OpenFGA type definition objects. This interface defines a collection tha... |
| [`UserTypeFiltersInterface`](./UserTypeFiltersInterface.md) | A list of the types of user a list users request returns. Create one with the `filters()` helper,... |
| [`UsersInterface`](./UsersInterface.md) | Represents a collection of users in authorization contexts. This collection manages users who hav... |
| [`UsersListInterface`](./UsersListInterface.md) | A list of the users at a leaf of a relationship's userset tree. Get one from `getUsers()` on a le... |
| [`UsersetUnionInterface`](./UsersetUnionInterface.md) | Represents a specialized collection for userset union operations. This collection is specifically... |
| [`UsersetsInterface`](./UsersetsInterface.md) | Represents a collection of usersets used in authorization model operations. This collection manag... |

## Classes

| Name | Description |
|------|-------------|
| [`Assertions`](./Assertions.md) | Collection implementation for OpenFGA assertion models. |
| [`AuthorizationModels`](./AuthorizationModels.md) | Collection implementation for OpenFGA authorization model objects. This class provides a concrete... |
| [`BatchCheckItems`](./BatchCheckItems.md) | Collection of batch check items for batch authorization requests. This collection maintains a lis... |
| [`Computeds`](./Computeds.md) | A list of computed usersets, each naming the relation that grants the access. |
| [`ConditionGenericTypes`](./ConditionGenericTypes.md) | The generic types of a condition parameter's list or map type, in order. A `list<string>` paramet... |
| [`ConditionParameters`](./ConditionParameters.md) | The typed parameters of a condition, keyed by parameter name. A condition's CEL expression refers... |
| [`Conditions`](./Conditions.md) | Collection implementation for OpenFGA condition objects. This class provides a concrete implement... |
| [`Nodes`](./Nodes.md) | A list of nodes of a relationship's userset tree. |
| [`RelationMetadataCollection`](./RelationMetadataCollection.md) | Collection implementation for OpenFGA relation metadata objects. This class provides a concrete i... |
| [`RelationReferences`](./RelationReferences.md) | A list of the types of user a relation accepts directly. Get one from `getDirectlyRelatedUserType... |
| [`Stores`](./Stores.md) | Collection implementation for OpenFGA store objects. This class provides a concrete implementatio... |
| [`TupleChanges`](./TupleChanges.md) | A list of the changes to a store's relationship tuples. Get one from `getChanges()` on a tuple ch... |
| [`TupleKeys`](./TupleKeys.md) | Collection implementation for OpenFGA tuple key objects. This class provides a concrete implement... |
| [`Tuples`](./Tuples.md) | Collection implementation for OpenFGA tuple objects. This class provides a concrete implementatio... |
| [`TypeDefinitionRelations`](./TypeDefinitionRelations.md) | A type definition's relations, keyed by relation name. Get one from `getRelations()` on a type de... |
| [`TypeDefinitions`](./TypeDefinitions.md) | Collection implementation for OpenFGA type definition objects. This class provides a concrete imp... |
| [`UserTypeFilters`](./UserTypeFilters.md) | A list of the types of user a list users request returns. Create one with the `filters()` helper,... |
| [`Users`](./Users.md) | A list of the users a list users request found. Get one from `getUsers()` on a list users response. |
| [`UsersList`](./UsersList.md) | A list of the users at a leaf of a relationship's userset tree. Get one from `getUsers()` on a le... |
| [`UsersetUnion`](./UsersetUnion.md) | A list of usersets, where being in any one of them grants access. |
| [`Usersets`](./Usersets.md) | A list of the usersets a union or an intersection combines. Get one from `getUnion()` or `getInte... |

---

[← Back to API Documentation](../../README.md)
