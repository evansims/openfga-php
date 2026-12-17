# ContextInterface

Manages ambient context for OpenFGA operations. This interface provides a way to manage and access contextual information (client, store, and model) throughout the execution of OpenFGA operations. It implements a stack-based context system that allows nested contexts. Each Fiber keeps its own stack, so concurrent Fibers never see each other&#039;s contexts; a Fiber that has not entered a context reads the one outside any Fiber.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Related Classes](#related-classes)

</details>

## Namespace

`OpenFGA\Context`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Context/ContextInterface.php)

## Related Classes

- [Context](../Context/Context.md) (implementation)
