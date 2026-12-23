**Authorization models are your permission blueprint.** They define what types of things exist in your system and how they relate to each other. Think database schema, but for permissions.

## Prerequisites

The examples in this guide assume you have the following setup:

[Snippet](../../examples/snippets/models-setup.php)

## Building your first model

Let's jump right into building a document sharing system. Here's what we want:

- Users can own, edit, or view documents
- Owners can do everything
- Editors can edit and view
- Viewers can only view

We'll define this model using OpenFGA's [DSL](https://openfga.dev/docs/configuration-language) format:

```yaml
model
  schema 1.1

type user

type document
  relations
    define owner: [user]
    define editor: [user] or owner
    define viewer: [user] or editor
```

The `or` keyword creates inheritance - owners automatically become editors, and editors automatically become viewers.

## Creating your model

Use the SDK's `dsl` [helper](../Features/Helpers.md#creating-authorization-models-from-dsl) to turn the DSL into a model, then the `model` [helper](../Features/Helpers.md#creating-models-in-a-store) to create it on the OpenFGA server. Both throw when they fail:

[Snippet](../../examples/snippets/models-dsl.php#dsl)

Save the returned `$modelId` and pass it to your checks and writes, so they keep using this model after you publish a new one. If you leave the model out, the server uses the store's latest model.

## Common patterns

### Direct assignment

The simplest relationship - a user directly has a role:

```yaml
type document
  relations
    define owner: [user]
```

This lets you write tuples like `user:alice owner document:readme`.

### Computed relations

Relations that inherit from other relations:

```yaml
type document
  relations
    define owner: [user]
    define editor: owner  # All owners are editors
    define viewer: editor # All editors are viewers
```

### Union relations

Multiple ways to get the same permission:

```yaml
type document
  relations
    define owner: [user]
    define editor: [user] or owner     # Direct editors OR owners
    define viewer: [user] or editor    # Direct viewers OR editors
```

### Hierarchical permissions

Inherit permissions from parent objects:

```yaml
type folder
  relations
    define owner: [user]
    define viewer: [user] or owner

type document
  relations
    define parent: [folder]
    define owner: [user]
    define viewer: [user] or owner or viewer from parent
```

Now documents inherit viewer permissions from their parent folder.

### Group membership

Users belong to groups, groups have permissions:

```yaml
type user

type group
  relations
    define member: [user]

type document
  relations
    define owner: [user, group#member]
    define viewer: [user, group#member] or owner
```

The `group#member` syntax means "users who are members of the group."

## Working with conditions

Conditions make a permission depend on facts you only know when you check it, such as the time of day or the network a request comes from. Name a condition after `with` in a type restriction, then define it in a `condition` block after your types:

```yaml
model
  schema 1.1

type user

type document
  relations
    define owner: [user]
    define editor: [user with business_hours] or owner
    define viewer: [user with valid_ip] or editor

condition business_hours(current_time: timestamp, timezone: string, start_hour: int, end_hour: int) {
  current_time.getHours(timezone) >= start_hour && current_time.getHours(timezone) < end_hour
}

condition valid_ip(user_ip: ipaddress, office_network: string) {
  user_ip.in_cidr(office_network)
}
```

The `dsl` helper reads the conditions along with your types, and the `model` helper sends both to the server:

[Snippet](../../examples/snippets/models-conditions.php#conditions)

To grant access under a condition, write the tuple with a `RelationshipCondition` that names it, and supply the remaining parameters when you check. The [Tuples guide](Tuples.md) walks through it.

## Conditions in the DSL

The `dsl` helper reads condition blocks as the OpenFGA CLI writes them. Here's what to know when you write one by hand.

### The block

A block is the word `condition`, a name, its parameters in parentheses, and a [CEL](https://openfga.dev/docs/modeling/conditions) expression in braces. Spread it over as many lines as you like:

```yaml
condition in_region(
  region: string,
  allowed_regions: list<string>
) {
  region in allowed_regions
}
```

A condition or parameter name starts with a letter or `_`, continues with letters, digits, `_`, or `-`, and isn't a parameter type such as `int` or `map`.

### Parameter types

Write each parameter as `name: type`. The type is `bool`, `string`, `int`, `uint`, `double`, `duration`, `timestamp`, or `ipaddress`, or a `list` or `map` of one of them, such as `list<string>` or `map<int>`.

### Where blocks go

Condition blocks follow every type definition. Between and after them, only blank lines and comments may appear, so `dsl` refuses a `type` that comes after a block. Any type restriction can name a condition: `[user with in_region]`, `[user:* with in_region]`, or `[group#member with in_region]`.

### Comments

A line that starts with `#` is a comment, unless it falls inside a triple-quoted string, the one kind of string that can span lines. So is a blank followed by `#` at the end of a line, outside a string or a `//` comment. In `group#member`, with no blank before it, `#` joins the type and the relation. Inside an expression, a `#` outside a string or a `//` comment starts a comment that runs to the end of the line, and `dsl` drops it. CEL's own `//` comments stay in the expression and reach the server. A `#`, a brace, or the word `condition` inside a string literal is part of the string:

```yaml
type document
  relations
    define viewer: [user with in_region] # readers in an allowed region

# Regions are compared exactly, so "EU" is not "eu"
condition in_region(region: string, allowed_regions: list<string>) {
  # dsl drops this line
  region != "#unset" && region in allowed_regions // the server keeps this comment
}
```

### What `dsl` refuses

Rather than guess, `dsl` throws a `SerializationException` whose message quotes the line or term it couldn't read. You'll see one for:

- A line that isn't part of a model, such as `typ user`, `module billing`, or a `define` before the first `type`
- A block that isn't written `condition name(parameter: type) { expression }`, leaves a string or brace open, or has anything but a comment or another block after its closing brace
- A parameter type outside the list above, such as `any` or `list<list<string>>`
- A type declared twice, a relation defined twice in one type, a condition defined twice, or a parameter defined twice in one condition
- An operator that isn't written in lower case, such as `OR` or `But Not`, since the OpenFGA CLI reads only `or`, `and`, and `but not`
- A type restriction list with an empty item, such as `[user, ]`
- A keyword of the DSL, such as `and`, `with`, or `in`, as a type or relation name, or as the condition named after `with`

`dsl` doesn't check the CEL itself, or that each condition named after `with` has a block. The server checks both when you create the model, so either mistake comes back as an error from `model`.

### Writing a model back as DSL

A model's `dsl()` method writes it back as DSL, condition blocks and `with` included. `Transformer::toDsl()` does the same. Read that text with the `dsl` helper and you get the same types, relations, and conditions again:

[Snippet](../../examples/snippets/models-conditions.php#round-trip)

The text can differ from what you first wrote. Conditions and their parameters come out sorted by name, and `#` comments are gone, since `dsl` dropped them when it read the model. CEL's `//` comments stay. A model read back from the server lists each type's relations in the order the server returns them.

## Using models in your application

### Check permissions

The `allowed` [helper](../Features/Helpers.md#checking-permissions) provides a convenient shorthand for checking permissions, and returns a boolean. It returns `false` when the user has no access, and also when the check itself fails, for example because the store ID is wrong or the server is down:

[Snippet](../../examples/snippets/models-permissions.php#allowed)

When you need to tell a denial from a failure, use the Client `check` method. It returns a `Failure` you can handle when the check can't be made:

[Snippet](../../examples/snippets/models-permissions.php#client)

### List user's objects

The `objects` [helper](../Features/Helpers.md#finding-accessible-objects) provides a convenient shorthand for listing a user's objects, and returns an array of object identifiers. It throws when the request fails, so an empty array always means the user has access to nothing:

[Snippet](../../examples/snippets/models-list-objects.php#helper)

If you need greater control over the operation, use the Client `streamedListObjects` or `listObjects` methods directly. They return a `Failure` instead of throwing:

[Snippet](../../examples/snippets/models-list-objects.php#client)

## Advanced patterns

### Multi-tenant systems

Each tenant has their own workspace:

```yaml
type user

type tenant
  relations
    define member: [user]
    define admin: [user]

type document
  relations
    define tenant: [tenant]
    define owner: [user] and member from tenant
    define viewer: [user] and member from tenant
```

The `and` keyword requires both conditions - users must be both assigned the role AND be members of the tenant.

### Approval workflows

Documents need approval before publishing:

```yaml
type document
  relations
    define owner: [user]
    define editor: [user] or owner
    define approver: [user]
    define can_publish: approver and owner
    define viewer: [user] or can_publish
```

### Time-based access

```yaml
type document
  relations
    define owner: [user]
    define viewer: [user with during_work_hours] or owner

condition during_work_hours(current_time: timestamp) {
  current_time.getHours("America/New_York") >= 9 && current_time.getHours("America/New_York") < 17
}
```

### Nested resources

Permissions flow down through resource hierarchies:

```yaml
type organization
  relations
    define admin: [user]
    define member: [user] or admin

type project
  relations
    define organization: [organization]
    define admin: [user] or admin from organization
    define member: [user] or member from organization

type document
  relations
    define project: [project]
    define editor: [user] or admin from project
    define viewer: [user] or member from project
```

## Managing models

### List all models

The `models` [helper](../Features/Helpers.md#listing-authorization-models) fetches every page for you and returns all the authorization models in a store, newest first, or only as many as the `maxItems` you pass. It throws when a request fails:

[Snippet](../../examples/snippets/models-list-all.php#helper)

To read one page at a time, call the Client `listAuthorizationModels` method and pass each page's continuation token to the next call. On the last page, `getContinuationToken()` returns `null`. An empty token fails with `ClientError::Validation`, so start with `null`:

[Snippet](../../examples/snippets/models-list-all.php#client)

### Get a specific model

Fetch one model by its ID:

[Snippet](../../examples/snippets/models-list-all.php#specific)

## Troubleshooting common issues

### "Permissions aren't working as expected"

- Use [`expand()`](Queries.md) to see the permission tree
- Check if you're using the correct model ID in your checks. Without one, checks use the store's latest model
- Verify your authorization model DSL syntax

### "Users have too many permissions"

- Check for unintended `or` relationships in your model
- Review inheritance patterns - owners might inherit editor/viewer permissions
- Use [assertions](Assertions.md) to test expected vs actual permissions

### "Users don't have enough permissions"

- Verify relationships are written correctly as [tuples](Tuples.md)
- Check if you're [querying](Queries.md) with the right object/relation names
- Use [`readTuples()`](Tuples.md#reading-existing-permissions) to see what permissions exist

## What's next

Once you've created your authorization model, it's crucial to test it thoroughly. The [Assertions guide](Assertions.md) shows you how to write comprehensive tests for your authorization models, ensuring they behave exactly as expected before deploying to production.
