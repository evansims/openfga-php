# Requests

[API Documentation](../README.md) > Requests

Request objects for all OpenFGA API operations.

**Total Components:** 37

## Interfaces

| Name | Description |
|------|-------------|
| [`BatchCheckRequestInterface`](./BatchCheckRequestInterface.md) | Request for performing multiple authorization checks in a single batch. |
| [`CheckRequestInterface`](./CheckRequestInterface.md) | Interface for authorization check request specifications. |
| [`CreateAuthorizationModelRequestInterface`](./CreateAuthorizationModelRequestInterface.md) | Interface for creating new authorization models in OpenFGA. |
| [`CreateStoreRequestInterface`](./CreateStoreRequestInterface.md) | Interface for creating a new OpenFGA store. |
| [`DeleteStoreRequestInterface`](./DeleteStoreRequestInterface.md) | Interface for deleting an OpenFGA store. |
| [`ExpandRequestInterface`](./ExpandRequestInterface.md) | Interface for expanding relationship graphs in OpenFGA. |
| [`GetAuthorizationModelRequestInterface`](./GetAuthorizationModelRequestInterface.md) | Interface for retrieving a specific authorization model. |
| [`GetStoreRequestInterface`](./GetStoreRequestInterface.md) | Interface for retrieving information about an OpenFGA store. |
| [`ListAuthorizationModelsRequestInterface`](./ListAuthorizationModelsRequestInterface.md) | Interface for listing authorization models in a store. |
| [`ListObjectsRequestInterface`](./ListObjectsRequestInterface.md) | Interface for listing objects that a user has access to. |
| [`ListStoresRequestInterface`](./ListStoresRequestInterface.md) | Interface for listing available OpenFGA stores. |
| [`ListTupleChangesRequestInterface`](./ListTupleChangesRequestInterface.md) | Interface for listing historical changes to relationship tuples. |
| [`ListUsersRequestInterface`](./ListUsersRequestInterface.md) | Interface for listing users who have a specific relation to an object. |
| [`ReadAssertionsRequestInterface`](./ReadAssertionsRequestInterface.md) | Interface for reading test assertions from an authorization model. |
| [`ReadTuplesRequestInterface`](./ReadTuplesRequestInterface.md) | Interface for reading relationship tuples from an OpenFGA store. |
| [`RequestInterface`](./RequestInterface.md) | Base interface for all OpenFGA API request objects. |
| [`StreamedListObjectsRequestInterface`](./StreamedListObjectsRequestInterface.md) | Request interface for streaming objects that a user has a specific relationship with. |
| [`WriteAssertionsRequestInterface`](./WriteAssertionsRequestInterface.md) | Interface for writing test assertions to an authorization model. |
| [`WriteTuplesRequestInterface`](./WriteTuplesRequestInterface.md) | Interface for writing relationship tuples to an OpenFGA store. |

## Classes

| Name | Description |
|------|-------------|
| [`BatchCheckRequest`](./BatchCheckRequest.md) | Request for performing multiple authorization checks in a single batch. |
| [`CheckRequest`](./CheckRequest.md) | Request for performing authorization checks in OpenFGA. |
| [`CreateAuthorizationModelRequest`](./CreateAuthorizationModelRequest.md) | Request for creating a new authorization model in OpenFGA. |
| [`CreateStoreRequest`](./CreateStoreRequest.md) | Request for creating a new OpenFGA store. |
| [`DeleteStoreRequest`](./DeleteStoreRequest.md) | Request for permanently deleting a store and all its data. |
| [`ExpandRequest`](./ExpandRequest.md) | Request for expanding a relationship to show all users who have that relationship. |
| [`GetAuthorizationModelRequest`](./GetAuthorizationModelRequest.md) | Request for retrieving a specific authorization model by its ID. |
| [`GetStoreRequest`](./GetStoreRequest.md) | Request for retrieving store information by its ID. |
| [`ListAuthorizationModelsRequest`](./ListAuthorizationModelsRequest.md) | Request for listing all authorization models in a store. |
| [`ListObjectsRequest`](./ListObjectsRequest.md) | Request for listing objects that a user has a specific relationship with. |
| [`ListStoresRequest`](./ListStoresRequest.md) | Request for listing all available stores with pagination support. |
| [`ListTupleChangesRequest`](./ListTupleChangesRequest.md) | Request for listing changes to relationship tuples over time. |
| [`ListUsersRequest`](./ListUsersRequest.md) | Request for listing users who have a specific relationship with an object. |
| [`ReadAssertionsRequest`](./ReadAssertionsRequest.md) | Request for reading test assertions associated with an authorization model. |
| [`ReadTuplesRequest`](./ReadTuplesRequest.md) | Request for reading relationship tuples that match specified criteria. |
| [`StreamedListObjectsRequest`](./StreamedListObjectsRequest.md) | Request for streaming objects that a user has a specific relationship with. |
| [`WriteAssertionsRequest`](./WriteAssertionsRequest.md) | Request for writing test assertions to validate authorization model behavior. |
| [`WriteTuplesRequest`](./WriteTuplesRequest.md) | Request for writing and deleting relationship tuples in OpenFGA. |

---

[← Back to API Documentation](../README.md)
