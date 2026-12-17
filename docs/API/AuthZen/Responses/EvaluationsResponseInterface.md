# EvaluationsResponseInterface

The answers to a batch of AuthZEN access evaluations. The results are in the order of the evaluations you sent. When you chose a semantic that stops at the first denial or the first permit, there may be fewer results than evaluations.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)

- [`getEvaluations()`](#getevaluations)

</details>

## Namespace

`OpenFGA\AuthZen\Responses`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/EvaluationsResponseInterface.php)

## Implements

- [`ResponseInterface`](../../Responses/ResponseInterface.md)

## Related Classes

- [EvaluationsResponse](../../AuthZen/Responses/EvaluationsResponse.md) (implementation)
- [EvaluationsRequestInterface](../../AuthZen/Requests/EvaluationsRequestInterface.md) (request)

## Methods

### getEvaluations

```php
public function getEvaluations(): EvaluationResultsInterface

```

Get the answer to each evaluation.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/EvaluationsResponseInterface.php#L41)

#### Returns

`EvaluationResultsInterface`

```php
The results, in the order the server returned them, which is the order of
the evaluations

```

