# Models

[API Documentation](../README.md) > Models

Domain models representing OpenFGA entities like stores, tuples, and authorization models.

**Total Components:** 77

## Subdirectories

| Directory | Description |
|-----------|-------------|
| [`Collections`](./Collections/README.md) | Type-safe collections for managing groups of domain objects. |
| [`Enums`](./Enums/README.md) | Enumeration types for consistent value constraints across the SDK. |

## Interfaces

| Name | Description |
|------|-------------|
| [`AssertionInterface`](./AssertionInterface.md) | Represents an assertion used to test authorization model correctness. |
| [`AssertionTupleKeyInterface`](./AssertionTupleKeyInterface.md) | Defines the contract for assertion tuple keys used in authorization model testing. |
| [`AuthorizationModelInterface`](./AuthorizationModelInterface.md) | Represents an OpenFGA authorization model that defines permission structures. |
| [`BatchCheckItemInterface`](./BatchCheckItemInterface.md) | Represents a single item in a batch check request. |
| [`BatchCheckSingleResultInterface`](./BatchCheckSingleResultInterface.md) | Represents the result of a single check within a batch check response. |
| [`BatchTupleOperationInterface`](./BatchTupleOperationInterface.md) | Interface for batch tuple operations. |
| [`BatchTupleResultInterface`](./BatchTupleResultInterface.md) | Interface for batch tuple operation results. |
| [`CheckErrorInterface`](./CheckErrorInterface.md) | Represents the error OpenFGA reports for one check of a batch check. |
| [`ComputedInterface`](./ComputedInterface.md) | Represents a computed userset in OpenFGA authorization models. |
| [`ConditionInterface`](./ConditionInterface.md) | Represents a condition that enables dynamic authorization in OpenFGA. |
| [`ConditionMetadataInterface`](./ConditionMetadataInterface.md) | Defines metadata information for conditions in OpenFGA authorization models. |
| [`ConditionParameterInterface`](./ConditionParameterInterface.md) | Defines a parameter type for use in authorization conditions. |
| [`DifferenceV1Interface`](./DifferenceV1Interface.md) | Defines a difference operation between two usersets in authorization models. |
| [`LeafInterface`](./LeafInterface.md) | Represents a leaf node in OpenFGA's userset tree structure. |
| [`MetadataInterface`](./MetadataInterface.md) | Represents metadata associated with OpenFGA authorization model components. |
| [`ModelInterface`](./ModelInterface.md) | Base interface for all OpenFGA model objects. |
| [`NodeInterface`](./NodeInterface.md) | Represents a node in a userset tree structure. |
| [`NodeUnionInterface`](./NodeUnionInterface.md) | Represents a union operation between multiple nodes in a userset tree. |
| [`ObjectRelationInterface`](./ObjectRelationInterface.md) | Represents an object-relation pair in OpenFGA authorization models. |
| [`RelationMetadataInterface`](./RelationMetadataInterface.md) | Represents metadata associated with a relation in OpenFGA authorization models. |
| [`RelationReferenceInterface`](./RelationReferenceInterface.md) | Defines the contract for relation references with optional conditions. |
| [`RelationshipConditionInterface`](./RelationshipConditionInterface.md) | Represents the condition a relationship tuple is written with. |
| [`SourceInfoInterface`](./SourceInfoInterface.md) | Represents source file information for OpenFGA model elements. |
| [`StoreInterface`](./StoreInterface.md) | Represents an OpenFGA store that contains authorization models and relationship tuples. |
| [`TupleChangeInterface`](./TupleChangeInterface.md) | Represents a change event for a relationship tuple in OpenFGA. |
| [`TupleInterface`](./TupleInterface.md) | Represents a relationship tuple in the OpenFGA authorization system. |
| [`TupleKeyInterface`](./TupleKeyInterface.md) | Represents a tuple key that defines the components of a relationship in OpenFGA. |
| [`TupleToUsersetV1Interface`](./TupleToUsersetV1Interface.md) | Defines a tuple-to-userset operation in authorization models. |
| [`TypeDefinitionInterface`](./TypeDefinitionInterface.md) | Represents a type definition in an OpenFGA authorization model. |
| [`TypedWildcardInterface`](./TypedWildcardInterface.md) | Defines the contract for typed wildcard specifications. |
| [`UserInterface`](./UserInterface.md) | Represents a user in an OpenFGA authorization model. |
| [`UserObjectInterface`](./UserObjectInterface.md) | Represents a user object in OpenFGA authorization model. |
| [`UserTypeFilterInterface`](./UserTypeFilterInterface.md) | Represents the type of user a list users request returns. |
| [`UsersListUserInterface`](./UsersListUserInterface.md) | Represents a user in a list context for authorization operations. |
| [`UsersetInterface`](./UsersetInterface.md) | Defines the contract for userset specifications in authorization models. |
| [`UsersetTreeDifferenceInterface`](./UsersetTreeDifferenceInterface.md) | Defines a difference operation node in authorization evaluation trees. |
| [`UsersetTreeInterface`](./UsersetTreeInterface.md) | Defines a tree structure for representing complex userset operations. |
| [`UsersetTreeTupleToUsersetInterface`](./UsersetTreeTupleToUsersetInterface.md) | Defines a tuple-to-userset operation node in authorization evaluation trees. |
| [`UsersetUserInterface`](./UsersetUserInterface.md) | Defines the contract for userset user specifications. |

## Classes

| Name | Description |
|------|-------------|
| [`Assertion`](./Assertion.md) | Tests whether your authorization model behaves correctly for specific scenarios. |
| [`AssertionTupleKey`](./AssertionTupleKey.md) | Represents a tuple key used for testing authorization model assertions. |
| [`AuthorizationModel`](./AuthorizationModel.md) | Defines the authorization rules and relationships for your application. |
| [`BatchCheckItem`](./BatchCheckItem.md) | Represents a single item in a batch check request. |
| [`BatchCheckSingleResult`](./BatchCheckSingleResult.md) | Represents the result of a single check within a batch check response. |
| [`BatchTupleOperation`](./BatchTupleOperation.md) | Represents a batch tuple operation containing both writes and deletes. |
| [`BatchTupleResult`](./BatchTupleResult.md) | Represents the result of a batch tuple operation. |
| [`CheckError`](./CheckError.md) | The error OpenFGA reports for one check of a batch check. |
| [`Computed`](./Computed.md) | Represents a computed userset reference in authorization evaluation trees. |
| [`Condition`](./Condition.md) | Represents an ABAC (Attribute-Based Access Control) condition in your authorization model. |
| [`ConditionMetadata`](./ConditionMetadata.md) | Contains metadata information about conditions in your authorization model. |
| [`ConditionParameter`](./ConditionParameter.md) | Represents a parameter type definition for ABAC conditions. |
| [`DifferenceV1`](./DifferenceV1.md) | Represents a set difference operation between two usersets. |
| [`Leaf`](./Leaf.md) | Represents a leaf node in authorization evaluation trees containing specific users. |
| [`Metadata`](./Metadata.md) | Contains metadata information about type definitions in your authorization model. |
| [`Node`](./Node.md) | Represents a node in the authorization evaluation tree structure. |
| [`NodeUnion`](./NodeUnion.md) | Represents a union of multiple nodes in an authorization model tree. |
| [`ObjectRelation`](./ObjectRelation.md) | Represents a reference to a specific relation on an object. |
| [`RelationMetadata`](./RelationMetadata.md) | Contains metadata information about a relation in your authorization model. |
| [`RelationReference`](./RelationReference.md) | Represents a reference to a specific relation with optional conditions. |
| [`RelationshipCondition`](./RelationshipCondition.md) | The condition a relationship tuple is written with: a condition's name and the context stored... |
| [`SourceInfo`](./SourceInfo.md) | Represents source file information for debugging and development tools. |
| [`Store`](./Store.md) | Represents an OpenFGA authorization store that contains your permission data. |
| [`Tuple`](./Tuple.md) | Represents a stored relationship tuple in your authorization system. |
| [`TupleChange`](./TupleChange.md) | Represents a change to a relationship tuple in your authorization store. |
| [`TupleKey`](./TupleKey.md) | Represents a relationship tuple key defining a connection between user, relation, and object. |
| [`TupleToUsersetV1`](./TupleToUsersetV1.md) | Represents a tuple-to-userset relationship that derives permissions from related objects. |
| [`TypeDefinition`](./TypeDefinition.md) | Represents a type definition in your authorization model. |
| [`TypedWildcard`](./TypedWildcard.md) | Represents a wildcard that matches all users of a specific type. |
| [`User`](./User.md) | Represents a user or user specification in authorization contexts. |
| [`UserObject`](./UserObject.md) | Represents a specific user object with type and identifier. |
| [`UserTypeFilter`](./UserTypeFilter.md) | Represents a filter for limiting users by type and optional relation. |
| [`UsersListUser`](./UsersListUser.md) | Represents a user entry in a users list response. |
| [`Userset`](./Userset.md) | Represents a userset specification for computing groups of users. |
| [`UsersetTree`](./UsersetTree.md) | Represents the evaluation tree for determining user access. |
| [`UsersetTreeDifference`](./UsersetTreeDifference.md) | Represents a difference operation node in authorization evaluation trees. |
| [`UsersetTreeTupleToUserset`](./UsersetTreeTupleToUserset.md) | Represents a tuple-to-userset operation node in authorization evaluation trees. |
| [`UsersetUser`](./UsersetUser.md) | Represents a user reference through a userset relationship. |

---

[← Back to API Documentation](../README.md)
