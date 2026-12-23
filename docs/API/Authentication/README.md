# Authentication

[API Documentation](../README.md) > Authentication

Authentication providers and token management for OpenFGA API access.

**Total Components:** 6

## Interfaces

| Name | Description |
|------|-------------|
| [`AccessTokenInterface`](./AccessTokenInterface.md) | Represents an access token for OpenFGA API authentication. |
| [`AuthenticationInterface`](./AuthenticationInterface.md) | Interface for OpenFGA authentication strategies. |
| [`RenewableAuthenticationInterface`](./RenewableAuthenticationInterface.md) | Authentication strategy whose token can be replaced when the API refuses it. |

## Classes

| Name | Description |
|------|-------------|
| [`AccessToken`](./AccessToken.md) | Immutable access token implementation for OpenFGA API authentication. |
| [`ClientCredentialAuthentication`](./ClientCredentialAuthentication.md) | OAuth 2.0 Client Credentials authentication strategy for OpenFGA client. |
| [`TokenAuthentication`](./TokenAuthentication.md) | Token-based authentication strategy for OpenFGA client. |

---

[← Back to API Documentation](../README.md)
