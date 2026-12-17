# EvaluationsSemantic

How an AuthZEN batch evaluation proceeds after each decision. By default every evaluation in a batch runs. Choose a short-circuit semantic when you only need to know whether any evaluation is denied, or whether any is permitted: the server stops at the first such decision.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Constants](#constants)
- [Cases](#cases)

</details>

## Namespace

`OpenFGA\AuthZen\Models\Enums`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/Enums/EvaluationsSemantic.php)

## Implements

- `UnitEnum`
- `BackedEnum`

## Constants

| Name                     | Value                    | Description                                                   |
| ------------------------ | ------------------------ | ------------------------------------------------------------- |
| `DENY_ON_FIRST_DENY`     | `deny_on_first_deny`     | Stop at the first evaluation that is denied.                  |
| `EXECUTE_ALL`            | `execute_all`            | Run every evaluation in the batch, the server&#039;s default. |
| `PERMIT_ON_FIRST_PERMIT` | `permit_on_first_permit` | Stop at the first evaluation that is permitted.               |

## Cases

| Name                     | Value                    | Description                                                   |
| ------------------------ | ------------------------ | ------------------------------------------------------------- |
| `DENY_ON_FIRST_DENY`     | `deny_on_first_deny`     | Stop at the first evaluation that is denied.                  |
| `EXECUTE_ALL`            | `execute_all`            | Run every evaluation in the batch, the server&#039;s default. |
| `PERMIT_ON_FIRST_PERMIT` | `permit_on_first_permit` | Stop at the first evaluation that is permitted.               |
