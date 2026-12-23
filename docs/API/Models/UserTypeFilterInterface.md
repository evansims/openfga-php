# UserTypeFilterInterface

Represents the type of user a list users request returns. OpenFGA lists the users of one type at a time, so a listUsers() call needs a filter that says which. Without a relation, the filter returns the users of that type, including those who have access through a group. With a relation, it returns the usersets of that type and relation that have access, such as &#039;group:engineering#member&#039;, instead of the people in them. Examples: - Type &quot;user&quot; returns users such as &quot;user:anne&quot; - Type &quot;group&quot; with relation &quot;member&quot; returns usersets such as &quot;group:engineering#member&quot; OpenFGA v1.23.1 accepts exactly one filter per request, so make one call for each type of user.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)

- [`getRelation()`](#getrelation)
  - [`getType()`](#gettype)
  - [`jsonSerialize()`](#jsonserialize)

</details>

## Namespace

`OpenFGA\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/UserTypeFilterInterface.php)

## Implements

- [`ModelInterface`](ModelInterface.md)
- `JsonSerializable`

## Related Classes

- [UserTypeFilter](../Models/UserTypeFilter.md) (implementation)

## Methods

### getRelation

```php
public function getRelation(): ?string

```

Get the relation of the usersets to return. When set, the request returns usersets such as &#039;group:engineering#member&#039;, for the type &#039;group&#039; and the relation &#039;member&#039;, instead of single users.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/UserTypeFilterInterface.php#L35)

#### Returns

`string` &#124; `null`

### getType

```php
public function getType(): string

```

Get the type of user to return. This is the type of the users in the answer, not of the object whose users are listed.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/UserTypeFilterInterface.php#L44)

#### Returns

`string` — The user type (for example &#039;user&#039; or &#039;group&#039;)

### jsonSerialize

```php
public function jsonSerialize(): array<'relation'|'type', string>

```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/UserTypeFilterInterface.php#L50)

#### Returns

`array&lt;'relation'` &#124; `'type', string&gt;`
