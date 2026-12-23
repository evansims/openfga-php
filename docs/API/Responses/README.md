# Responses

[API Documentation](../README.md) > Responses

Response objects containing API results and metadata.

**Total Components:** 37

## Interfaces

| Name | Description |
|------|-------------|
| [`BatchCheckResponseInterface`](./BatchCheckResponseInterface.md) | Response containing the results of a batch authorization check. |
| [`CheckResponseInterface`](./CheckResponseInterface.md) | Interface for permission check response objects. |
| [`CreateAuthorizationModelResponseInterface`](./CreateAuthorizationModelResponseInterface.md) | Interface for authorization model creation response objects. |
| [`CreateStoreResponseInterface`](./CreateStoreResponseInterface.md) | Interface for store creation response objects. |
| [`DeleteStoreResponseInterface`](./DeleteStoreResponseInterface.md) | Interface for store deletion response objects. |
| [`ExpandResponseInterface`](./ExpandResponseInterface.md) | Interface for relationship expansion response objects. |
| [`GetAuthorizationModelResponseInterface`](./GetAuthorizationModelResponseInterface.md) | Interface for authorization model retrieval response objects. |
| [`GetStoreResponseInterface`](./GetStoreResponseInterface.md) | Interface for store retrieval response objects. |
| [`ListAuthorizationModelsResponseInterface`](./ListAuthorizationModelsResponseInterface.md) | Interface for authorization models listing response objects. |
| [`ListObjectsResponseInterface`](./ListObjectsResponseInterface.md) | Interface for object listing response objects. |
| [`ListStoresResponseInterface`](./ListStoresResponseInterface.md) | Interface for stores listing response objects. |
| [`ListTupleChangesResponseInterface`](./ListTupleChangesResponseInterface.md) | Interface for tuple changes listing response objects. |
| [`ListUsersResponseInterface`](./ListUsersResponseInterface.md) | Interface for user listing response objects. |
| [`ReadAssertionsResponseInterface`](./ReadAssertionsResponseInterface.md) | Interface for assertions reading response objects. |
| [`ReadTuplesResponseInterface`](./ReadTuplesResponseInterface.md) | Interface for tuple reading response objects. |
| [`ResponseInterface`](./ResponseInterface.md) | Base interface for all OpenFGA API response objects. |
| [`StreamedListObjectsResponseInterface`](./StreamedListObjectsResponseInterface.md) | Response interface for streaming objects that a user has a specific relationship with. |
| [`WriteAssertionsResponseInterface`](./WriteAssertionsResponseInterface.md) | Interface for assertions writing response objects. |
| [`WriteTuplesResponseInterface`](./WriteTuplesResponseInterface.md) | Interface for tuple writing response objects. |

## Classes

| Name | Description |
|------|-------------|
| [`BatchCheckResponse`](./BatchCheckResponse.md) | Response containing the results of a batch authorization check. |
| [`CheckResponse`](./CheckResponse.md) | Response containing the result of an authorization check. |
| [`CreateAuthorizationModelResponse`](./CreateAuthorizationModelResponse.md) | Response confirming successful creation of a new authorization model. |
| [`CreateStoreResponse`](./CreateStoreResponse.md) | Response confirming successful creation of a new store. |
| [`DeleteStoreResponse`](./DeleteStoreResponse.md) | Response confirming successful deletion of a store. |
| [`ExpandResponse`](./ExpandResponse.md) | Response containing the expanded userset tree for a relationship query. |
| [`GetAuthorizationModelResponse`](./GetAuthorizationModelResponse.md) | Response containing a specific authorization model from the store. |
| [`GetStoreResponse`](./GetStoreResponse.md) | Response containing detailed information about a specific store. |
| [`ListAuthorizationModelsResponse`](./ListAuthorizationModelsResponse.md) | Response containing a paginated list of authorization models. |
| [`ListObjectsResponse`](./ListObjectsResponse.md) | Response containing a list of objects that a user has a specific relationship with. |
| [`ListStoresResponse`](./ListStoresResponse.md) | Response containing a paginated list of available stores. |
| [`ListTupleChangesResponse`](./ListTupleChangesResponse.md) | Response containing a paginated list of tuple changes from the store. |
| [`ListUsersResponse`](./ListUsersResponse.md) | Response containing a list of users that have a specific relationship with an object. |
| [`ReadAssertionsResponse`](./ReadAssertionsResponse.md) | Response containing test assertions associated with an authorization model. |
| [`ReadTuplesResponse`](./ReadTuplesResponse.md) | Response containing a paginated list of relationship tuples. |
| [`StreamedListObjectsResponse`](./StreamedListObjectsResponse.md) | Response containing streaming objects that a user has a specific relationship with. |
| [`WriteAssertionsResponse`](./WriteAssertionsResponse.md) | Response confirming successful writing of test assertions. |
| [`WriteTuplesResponse`](./WriteTuplesResponse.md) | Response for tuple writing operations supporting both transactional and non-transactional modes. |

---

[← Back to API Documentation](../README.md)
