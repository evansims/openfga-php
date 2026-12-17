# StreamedListObjectsResponse

Response containing streaming objects that a user has a specific relationship with. This response processes a streaming HTTP response and yields object identifiers as they are received from the server. This allows for memory-efficient processing of large result sets without loading the entire dataset into memory.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)

- [`fromResponse()`](#fromresponse)
  - [`getObject()`](#getobject)

</details>

## Namespace

`OpenFGA\Responses`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Responses/StreamedListObjectsResponse.php)

## Implements

- [`StreamedListObjectsResponseInterface`](StreamedListObjectsResponseInterface.md)

## Related Classes

- [StreamedListObjectsResponseInterface](../Responses/StreamedListObjectsResponseInterface.md) (interface)
- [StreamedListObjectsRequest](../Requests/StreamedListObjectsRequest.md) (request)

## Methods

### fromResponse

*<small>Implements Responses\StreamedListObjectsResponseInterface</small>*

```php
public function fromResponse(
    HttpResponseInterface $response,
    HttpRequestInterface $request,
    SchemaValidatorInterface $validator,
): Generator<int, StreamedListObjectsResponseInterface>

```

Create a streaming response from an HTTP response. Processes the streaming HTTP response and returns a Generator that yields individual object identifiers as they are received from the server. A response with any status other than 200 throws a NetworkException from this method itself, before a Generator exists. The body is read only as you iterate the Generator, so a failure while reading it is thrown from the iteration, after the objects already read have been yielded: a NetworkException when the server sends an error frame part-way through the stream, when the stream stops sending without ending (at once when it reports a timeout, otherwise after 100 empty reads in a row), when it sends 100 complete lines in a row without a result (`NetworkError::Unexpected`), or when the body throws while it is read, and a SerializationException when a line is not JSON or is longer than 1 MiB. A stream that fails is never mistaken for a complete list.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/StreamedListObjectsResponseInterface.php#L54)

#### Parameters

| Name         | Type                       | Description                              |
| ------------ | -------------------------- | ---------------------------------------- |
| `$response`  | `HttpResponseInterface`    | The HTTP response from the API           |
| `$request`   | `HttpRequestInterface`     | The original HTTP request                |
| `$validator` | `SchemaValidatorInterface` | Schema validator for response validation |

#### Returns

`Generator`&lt;`int`, [`StreamedListObjectsResponseInterface`](StreamedListObjectsResponseInterface.md)&gt; — Generator yielding response objects

### getObject

```php
public function getObject(): string

```

Get a single object identifier from a streamed response chunk.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Responses/StreamedListObjectsResponse.php#L104)

#### Returns

`string` — The object identifier
