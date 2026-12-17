**Stores can be thought of as your authorization database.** They contain your permission rules, user relationships, and everything needed to answer "can this user do that?" Every OpenFGA operation happens within a store, making them the foundation of your authorization system.

## Prerequisites

The examples in this guide assume you have the following setup:

[Snippet](../../examples/snippets/stores-setup.php)

## Single application setup

For a typical application, create one store per environment. `createStore()` returns a `Success` holding the new store, or a `Failure` when it can't create one:

[Snippet](../../examples/snippets/stores-basic.php#usage)

Save the store ID in your environment configuration. You'll need it for future API calls.

## Multi-tenant patterns

For SaaS applications, create a store per customer to ensure complete data isolation.

OpenFGA doesn't require store names to be unique, so calling `createStore()` twice with one name gives you two stores. Look the store up by name first, and create it only when it's missing:

[Snippet](../../examples/snippets/stores-multi-tenant.php#usage)

The `store()` [helper](../Features/Helpers.md#creating-stores) creates a store and returns its ID, and throws when it can't create one. The manager's cache lasts only as long as the PHP process, so keep each tenant's store ID with the tenant's own record once you have it.

## Environment separation

Give each environment its own store, so a test in staging can never change who has access in production. Looking each one up by name makes this safe to run again: a second run finds the stores the first one created.

[Snippet](../../examples/snippets/stores-management.php#separation)

If several stores share an environment's name, `storeForEnvironment()` uses the first one `listStores()` returns.

## Store management

### List stores

`listStores()` returns one page of stores:

[Snippet](../../examples/snippets/stores-management.php#management)

### Find a store by name

Pass `name` to get only the stores with exactly that name. Because names can repeat, you can get more than one:

[Snippet](../../examples/snippets/stores-management.php#find)

### Delete a store

`deleteStore()` fails with a `NetworkException` when the store doesn't exist. A deleted store no longer appears in `listStores()`, and `getStore()` fails for it:

[Snippet](../../examples/snippets/stores-management.php#delete)

This deletes every store with that name. It reads every page of them before it deletes any, because deleting while you page through them can change the pages still to come. Names can repeat, so in production delete by the store ID you saved instead.

The server can still answer checks and reads for a deleted store's ID, so don't rely on deleting a store to revoke access. Remove the ID from your configuration as well.

### Page through every store

To walk through every store, pass each page's continuation token to the next call. On the last page, `getContinuationToken()` returns `null`:

[Snippet](../../examples/snippets/stores-management.php#pagination)

## Best practices

**When to use multiple stores:**

- Different environments (dev/staging/production)
- Different customers in SaaS apps
- Different applications with no shared permissions
- Compliance requirements

**When to use a single store:**

- Different user roles (model them as relations)
- Different features in the same app (use object types)
- A new version of your model (write it to the same store; the store keeps every version)

**Pro tips:**

- Start with one store per environment
- Save store IDs in your configuration
- Look a store up by name before you create it
- Document which team owns each store
