# AssertionService

Service implementation for managing OpenFGA authorization model assertions.

Provides business-focused operations for working with assertions, which are test cases that validate the behavior of authorization models. This service abstracts the underlying repository implementation and adds value through validation, convenience methods, and enhanced error handling.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`clearAssertions()`](#clearassertions)
  - [`executeAssertions()`](#executeassertions)
  - [`getAssertionStatistics()`](#getassertionstatistics)
  - [`readAssertions()`](#readassertions)
  - [`validateAssertions()`](#validateassertions)
  - [`writeAssertions()`](#writeassertions)

</details>

## Namespace

`OpenFGA\Services`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Services/AssertionService.php)

## Implements

- [`AssertionServiceInterface`](AssertionServiceInterface.md)

## Related Classes

- [AssertionServiceInterface](../Services/AssertionServiceInterface.md) (interface)

## Methods

### Constructor

```php
public function __construct(
    AssertionRepositoryInterface $assertionRepository,
    Language $language = OpenFGA\Language::English,
    AuthorizationServiceInterface|null $authorizationService = null,
    string|null $storeId = null,
    ModelRepositoryInterface|null $modelRepository = null,
)
```

Create a new assertion service instance.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/AssertionService.php#L75)

#### Parameters

| Name                    | Type                                                                                    | Description                                                                                   |
| ----------------------- | --------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------- |
| `$assertionRepository`  | [`AssertionRepositoryInterface`](../Repositories/AssertionRepositoryInterface.md)       | Repository for assertion data access                                                          |
| `$language`             | [`Language`](../Language.md)                                                            | Language for error messages                                                                   |
| `$authorizationService` | [`AuthorizationServiceInterface`](AuthorizationServiceInterface.md) &#124; `null`       | Service that runs the checks executeAssertions() sends; without it executeAssertions() fails  |
| `$storeId`              | `string` &#124; `null`                                                                  | The store the assertions are checked against, for example '01HV...'                           |
| `$modelRepository`      | [`ModelRepositoryInterface`](../Repositories/ModelRepositoryInterface.md) &#124; `null` | Repository getAssertionStatistics() reads the model from; without it coverage is not computed |

### clearAssertions

```php
public function clearAssertions(
    string $authorizationModelId,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Clear all assertions from an authorization model.

Removes all test assertions from the specified authorization model. This is useful when completely restructuring test cases or during development iterations.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/AssertionService.php#L88)

#### Parameters

| Name                    | Type     | Description                      |
| ----------------------- | -------- | -------------------------------- |
| `$authorizationModelId` | `string` | The authorization model to clear |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success if cleared, or Failure with error details

### executeAssertions

```php
public function executeAssertions(
    string $authorizationModelId,
    ?OpenFGA\Models\Collections\AssertionsInterface $assertions = null,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Run assertions against an authorization model and report which ones hold.

Use this to test a model before you rely on it: each assertion is checked against the store the service was built for, with the assertion's contextual tuples and context, and its answer is compared with what the assertion expects. Without `$assertions`, the service reads the assertions stored for the model, with one request, and runs those, so one call tests a model. The checks go out as batch checks of at most 50 assertions per request, so a suite of 120 assertions costs three requests.

The Success holds an array with `total`, `passed`, `failed`, `success_rate` (the percentage that passed, rounded to two decimals) and `results`. `results` is keyed `assertion_0`, `assertion_1` and so on, in the order the collection yields the assertions, and each entry holds `assertion`, `expected`, `actual` (the server's answer, or `null` when it gave none), `passed` and `error`. `error` is the server's message for that assertion, the server's error as JSON when it carries no message, or a note that the server returned no result; otherwise it is `null`. Text from the server is cut to 8 KiB and its control characters are escaped, so a line break reads `%0A`. An assertion passes only when it has no error and `actual` equals `expected`. Because `success_rate` is rounded, a large suite can read `100.0` while `failed` is not 0; test `failed === 0` to know that every assertion passed.

These failures send no check, and are found in this order: a service without an authorization service is a ClientError::Configuration failure; a service without a store ID is a ClientError::Validation failure, and neither of these reads the stored assertions; without `$assertions`, a read of the stored assertions that fails is returned as it is, and a repository that answers it with anything but a ReadAssertionsResponseInterface is a ClientError::Serialization failure; then an empty `$assertions` collection and a model with no stored assertions are each a ClientError::Validation failure, each with its own message. A request that fails ends the run, and its Failure is returned as the result of the whole call.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/AssertionService.php#L102)

#### Parameters

| Name                    | Type                                                                                | Description                                                               |
| ----------------------- | ----------------------------------------------------------------------------------- | ------------------------------------------------------------------------- |
| `$authorizationModelId` | `string`                                                                            | The authorization model to test, for example '01HVMMBCMGZNT3SED4Z17ECXCA' |
| `$assertions`           | [`AssertionsInterface`](../Models/Collections/AssertionsInterface.md) &#124; `null` | The assertions to run, or null to run the ones stored for the model       |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with the counts and each assertion's result, or Failure with error details

### getAssertionStatistics

```php
public function getAssertionStatistics(
    OpenFGA\Models\StoreInterface|string $store,
    string $authorizationModelId,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Report which types and relations a model's assertions cover.

Use this to find the parts of an authorization model your assertions never test. It reads the model's assertions and lists the object types and relations they exercise, without running them; use executeAssertions() to see whether they pass.

The Success holds an array with `total_assertions`, `store_id`, `model_id`, `last_updated` and `coverage_metrics`. `coverage_metrics` holds `types_covered` (the assertions' object types, such as `document`), `relations_covered` (each `<type>#<relation>` they check, such as `document#viewer`), both sorted and listed once, and `coverage_percentage`: the share of the relations the model defines that the assertions check, rounded to two decimals, or `0.0` for a model that defines no relation. A relation the assertions check but the model does not define is listed in `relations_covered` and not counted.

`coverage_percentage` costs one more request, to read the model, and is `null` when the service has no model repository. `last_updated` is always `null`, because OpenFGA does not report when assertions were written.

A model with no stored assertions reports `total_assertions` 0 and empty lists. For a service built with a store ID, a store other than that one is a ClientError::Validation failure, and nothing is read; a service built without a store ID does not check the store. A failed read of the assertions or of the model is returned as it is. A repository that answers with anything but a ReadAssertionsResponseInterface or a GetAuthorizationModelResponseInterface, or a model read that holds no model, is a ClientError::Serialization failure.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/AssertionService.php#L203)

#### Parameters

| Name                    | Type                                                            | Description                                                                                   |
| ----------------------- | --------------------------------------------------------------- | --------------------------------------------------------------------------------------------- |
| `$store`                | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string` | The store the model belongs to, for example '01HVMMBCMGZNT3SED4Z17ECXCA'                      |
| `$authorizationModelId` | `string`                                                        | The authorization model whose assertions to analyze, for example '01HVMMBCMGZNT3SED4Z17ECXCA' |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with the coverage statistics, or Failure with error details

### readAssertions

```php
public function readAssertions(
    string $authorizationModelId,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Read assertions from an authorization model.

Retrieves all test assertions defined in the specified authorization model. Assertions validate that the model behaves correctly for specific scenarios.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/AssertionService.php#L285)

#### Parameters

| Name                    | Type     | Description                                      |
| ----------------------- | -------- | ------------------------------------------------ |
| `$authorizationModelId` | `string` | The authorization model ID containing assertions |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with the ReadAssertionsResponseInterface, or Failure with error details

### validateAssertions

```php
public function validateAssertions(
    OpenFGA\Models\Collections\AssertionsInterface $assertions,
    string $authorizationModelId,
): OpenFGA\Results\Failure|OpenFGA\Results\Success|OpenFGA\Results\SuccessInterface
```

Check that assertions are complete, without a request.

Refuses an empty collection, and an assertion with an empty user, relation or object. It does not read the model, so an assertion that names a type or relation the model does not define passes here; the server refuses it when you write it.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/AssertionService.php#L299)

#### Parameters

| Name                    | Type                                                                  | Description                                    |
| ----------------------- | --------------------------------------------------------------------- | ---------------------------------------------- |
| `$assertions`           | [`AssertionsInterface`](../Models/Collections/AssertionsInterface.md) | The assertions to validate                     |
| `$authorizationModelId` | `string`                                                              | The authorization model they are for; not read |

#### Returns

[`Failure`](../Results/Failure.md) &#124; [`Success`](../Results/Success.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with true, or Failure with the first mistake found

### writeAssertions

```php
public function writeAssertions(
    string $authorizationModelId,
    OpenFGA\Models\Collections\AssertionsInterface $assertions,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Write assertions to an authorization model.

Replaces every assertion stored for the specified authorization model with these. To add one, read the stored assertions first and write them all. An empty collection returns a Failure; use clearAssertions() to remove them all.

Assertions help validate that your authorization model works as expected by defining specific test cases and their expected outcomes.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/AssertionService.php#L326)

#### Parameters

| Name                    | Type                                                                  | Description                          |
| ----------------------- | --------------------------------------------------------------------- | ------------------------------------ |
| `$authorizationModelId` | `string`                                                              | The authorization model ID to update |
| `$assertions`           | [`AssertionsInterface`](../Models/Collections/AssertionsInterface.md) | The assertions to write              |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success if written, or Failure with error details
