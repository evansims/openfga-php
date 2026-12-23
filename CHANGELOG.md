# Changelog

## [Unreleased]

## [1.9.0] - 2026-12-23

### Upgrading from 1.8.0

- **Streams you stop reading early:** when you stop iterating `streamedListObjects()` before its end and drop the generator, the SDK now closes the response's body, so you can't read the rest of it from `getLastResponse()`. A stream read to its end, or one that failed, is left as it was.
- **Assertion errors:** the `error` of an `executeAssertions()` result is now at most 8 KiB, and its control characters are percent-encoded, so a line break reads `%0A` and a tab `%09`. Code that splits it into lines needs to split on `%0A`, and an error reported as JSON is no longer valid JSON when it is cut. Ordinary messages are unchanged.
- **Identifiers with whitespace:** the error for a tuple whose user or object holds whitespace now quotes at most 8 KiB of the identifier, with its control characters percent-encoded, so a line break reads `%0A` and a tab `%09`. Spaces are shown as before.
- **Limits on listing stores:** `StoreService::listAllStores()` with a `maxItems` below 1 returns an empty collection without a request, so it no longer reports a server it can't reach. With a limit, its requests now carry a page size.
- **Model calls with bad input:** `listAuthorizationModels()`, `getAuthorizationModel()`, and `createAuthorizationModel()` return a `Failure` for an empty store ID, where they threw a `ClientException`. If you catch that exception around the call, check the result or call `unwrap()` instead. `listAuthorizationModels()` with a page size below 1 now asks for 1 and succeeds, where it threw.
- **Listing models through the model service:** `ModelServiceInterface::listAllModels()` is now `listModels()`, because it returns one page, as `StoreServiceInterface::listStores()` does. Rename your calls, and the method in any class of yours that implements the interface. `Client::listAuthorizationModels()` and the `models()` helper are unchanged.
- **The SPI service provider is gone:** `OpenFGA\Integration\ServiceProvider` and the `extra.spi` entries in `composer.json` are removed. They registered the class for interfaces it doesn't implement, two of which don't exist, so `tbachert/spi` could not load anything through them. Create the `Transformer`, the `SchemaValidator`, or the client yourself, or bind them in your own container. See [Integration](docs/Features/Integration.md).

### Added

- `read()`, `changes()`, `models()`, and `objects()` take an optional `maxItems`, so you can bound how much of a large store, or of what a broken or hostile server sends, they gather in memory. The helper stops as soon as it has that many items, never returns more, and asks the server only for what it still needs. A limit below 1 returns an empty array and sends nothing. Without it, the helpers gather everything, as before.

### Changed

- Dropping a `streamedListObjects()` generator before its end closes the response's body right away. The client keeps its last response, so the connection could stay open until the next call.
- `executeAssertions()` cuts the server's text in each result's `error` to 8 KiB and shows its control characters escaped, such as `%0A` or `%1B`, as exceptions already do. A server could forge lines or send escape sequences to the terminal of an assertion runner that prints it. `CheckError::getMessage()` still returns the server's text exactly as sent, and its documentation now says so.
- The error for a tuple whose user or object holds whitespace cuts the identifier it quotes to 8 KiB and shows its control characters escaped. A server could make `readTuples()` or `read()` fail with a message of any length, holding line breaks and escape sequences.
- `ModelServiceInterface::listAllModels()` is renamed to `listModels()`. It returns one page of models, and the old name promised all of them.

### Removed

- `OpenFGA\Integration\ServiceProvider`, its `extra.spi` entries in `composer.json`, and the suggestion to install `tbachert/spi`. The entries named the class as an implementation of three interfaces, none of which it implements and two of which don't exist.

### Fixed

- `StoreService::listAllStores()` with a `maxItems` asks the server only for the stores it still needs, at most 100 a page. A limit of 3 fetched a full page. A limit below 1 returns an empty collection and sends nothing, where it sent one request. Without a limit, the requests are the same as before.
- `getTupleStatistics()` with a `maxItems` stops counting at the limit when the server returns more tuples than it was asked for. It counted all of them. If tuples were left uncounted, `complete` is `false`, even on the last page.
- `listAuthorizationModels()`, `getAuthorizationModel()`, and `createAuthorizationModel()` return a `Failure` when the store ID is empty, as every other client method does. They threw out of the call.
- `listAuthorizationModels()` treats a page size below 1 as `listStores()`, `listTupleChanges()`, and `readTuples()` do, and asks the server for 1. It threw a validation error.
- A batch check item refuses a correlation ID that ends with a line break, such as `"check-1\n"`, which the pattern let through and the server then refused. The error for a refused ID cuts it to 8 KiB and shows its control characters escaped.
- A request is sent with its credentials whatever PSR-7 implementation you use. The SDK redacts a copy of each request for exceptions, events, and telemetry, and when the implementation changes requests in place, or its clones share their headers, it redacted the request it was about to send too. The server then got `Authorization: [redacted]`, and a client credentials token request went out with an empty body.
- An event listener or telemetry provider that changes, reads, or closes the request it is given no longer affects the request the SDK sends. The two shared one body, and were the same object when the request held no credentials.
- The API documentation describes what the code and OpenFGA do: `TupleServiceInterface::read()` and `listChanges()` return one page. `listObjects()`, `listUsers()`, and the `users()` helper return at most 1,000 results by default. `expand()` returns a tree one level deep instead of every user, `writeAssertions()` replaces the stored assertions, and `createStore()` succeeds with the new store. Several examples that couldn't run, or printed the server's correlation IDs unescaped, are corrected.

## [1.8.0] - 2026-12-22

### Upgrading from 1.7.3

- **Retry waits:** `httpMaxRetryAfterWait` now defaults to 90 seconds instead of no limit, and the token requests made for an API request count against the same limit. You can see a difference if you set `httpMaxRetries` above 3, or if your server or token issuer sends long `Retry-After` values: a call that would wait longer than 90 seconds in all now fails with the refused response instead. To get the old behavior back, pass `httpMaxRetryAfterWait: null`. If you set a limit of your own, token requests now use it up too, where each had a limit to itself. A `RequestManager` you build yourself has the same new default for `maxRetryAfterWait`.
- **Response sizes:** `check()`, `writeTuples()`, `writeAssertions()`, `createStore()`, `getStore()`, `deleteStore()`, `createAuthorizationModel()`, and a single AuthZEN evaluation now fail with a `NetworkException` (`NetworkError::Unexpected`) when the response is larger than 1 MiB, even if `httpMaxResponseBytes` is higher. OpenFGA's answers to them are far smaller.
- **Removed classes:** `RequestManagerFactory`, `BatchRequestProcessor`, and `ParallelTaskExecutor` in `OpenFGA\Network` are gone. The client doesn't use them, so you need to change something only if your code names one:
  - Instead of `BatchRequestProcessor`, call the client's `writeTuples()`, with `transactional: false` for a write sent in chunks, or the `writes()` helper, which always sends chunks and returns the response or throws. Both take the chunk size, parallelism, and retry settings that `WriteTuplesRequest` does.
  - Instead of `RequestManagerFactory`, build a `RequestManager` directly, with named arguments, because its parameters are in a different order. `create()` used `maxRetries: 3` unless you set `defaultMaxRetries`, and `createForBatch()` used `maxRetries: 0`.
  - Instead of `ParallelTaskExecutor`, call `executeParallel()` on a `RequestManager`. It takes the same arguments.
- **Refused tokens:** after a `401`, the SDK now renews the token at most once for each API request it sends, where 1.7.3 did it at most once for each SDK call. You can see a difference in a call that sends several requests to a server that keeps refusing new tokens. A non-transactional write in many chunks, sent one at a time, may renew once per chunk, so each refused chunk costs two API requests and a token request. A chunk that `writeTuples(maxRetries:)` sends again after another error may renew again.
- **Your own authentication service:** an `AuthenticationService` with `ClientCredentialAuthentication` that you pass to `Client` or to a `RequestManager` you build now renews a refused token too. In 1.7.3, its `401` reached you at once. Now the request is sent once more with a new token first, and if that token can't be fetched, the call fails with an `AuthenticationException` instead of a `NetworkException`.
- **Client credentials without an audience:** `ClientCredentialAuthentication` now accepts `audience: null` and leaves the audience out of the token request, where 1.7.3 threw a `TypeError`. If your audience comes from configuration that gives `null` when it isn't set, such as Laravel's `env()`, a missing value now shows up as a refused token request or a `401` instead. An empty string still fails before anything is sent.

### Added

- `ClientCredentialAuthentication` takes an optional `scope`, such as `openfga.read openfga.write`, and its `audience` can be `null`, so issuers that want a scope instead of an audience, or neither, work without a strategy of your own. `null` leaves the field out of the token request. An empty string fails before anything is sent, and the error says that `null` sends none.
- `RequestContext` takes an optional `maxResponseBytes`, so a request class of your own can set a lower size limit for its response than the client's `httpMaxResponseBytes`. Without it, the client's limit applies as before.
- An authentication strategy of your own can recover from a revoked token. Implement the new `RenewableAuthenticationInterface`, which is `AuthenticationInterface` plus `clearToken()`, and after a `401` the SDK discards the token, gets a new one from your strategy, and sends the request once more. The authentication guide has an example. `ClientCredentialAuthentication` implements it.
- An authentication service of your own can do the same by implementing the new `RenewingAuthenticationServiceInterface`, which is `AuthenticationServiceInterface` plus `renew()`. The SDK's `AuthenticationService` implements it. Strategies and services that implement only the existing interfaces work as before, and their `401` still isn't sent again.

### Changed

- The SDK reads at most 1 MiB of the response to an operation whose answers are always small, such as a check or a write, or `httpMaxResponseBytes` when that's lower. JSON can decode to more than 50 times its size, so a broken or hostile server could exhaust your memory by answering a check with 16 MiB. The error says which limit applied. Listings, reads, `expand()`, batch checks, and every other operation keep `httpMaxResponseBytes` alone.
- One API request and the token requests made for it wait at most 90 seconds in all before resending refused requests, unless you set `httpMaxRetryAfterWait`. A server and an issuer that both kept answering `429` could hold one call for several minutes.
- A `401` renews the token at most once for each API request instead of once for each SDK call, so a later chunk of a long write recovers too when the token is revoked again. Chunks sent concurrently through an HTTPlug async client still aren't sent again after a `401`.
- The installation and authentication guides say to use `https` for the API URL and the issuer outside local development, because the SDK sends your credentials unencrypted over `http`.

### Removed

- `OpenFGA\Network\RequestManagerFactory`, `OpenFGA\Network\BatchRequestProcessor`, and `OpenFGA\Network\ParallelTaskExecutor`. The client didn't use them and no guide described them.

### Fixed

- Splitting a large write into chunks takes time in proportion to the number of tuples instead of the square of it. That applies to a non-transactional `writeTuples()`, the `writes()` helper, and `BatchTupleOperation::chunk()`. The chunks are the same as before.

## [1.7.3] - 2026-12-22

### Upgrading from 1.7.2

- **Listings:** `read()`, `models()`, `getTupleStatistics()`, and the `StoreService` methods that page through stores (`listAllStores()`, `findStoresByName()`, and `getOrCreateStore()`) now fail with a `NetworkException` (`NetworkError::Unexpected`) once the server has returned 100 pages in a row that carry a continuation token but no results.
- **Batch checks:** `checks()` and `BatchCheckResponse::getResult()` now include results whose correlation ID is a decimal integer, such as `'42'`. PHP makes those array keys integers, so cast the key to a string when you loop over the results. The documented type of both arrays is now `array<array-key, …>` instead of `array<string, …>`, which a static analyzer may point out.
- **Errors:** these now arrive as the SDK's own exceptions, so code that caught the PHP ones needs to change:
  - A value from the server that a model does not accept is a `SerializationException` (`SerializationError::InvalidItemType`), where 1.7.2 gave a `ValueError` or an `InvalidArgumentException`. The original's message is in `context()['error']`.
  - A request with a string that is not valid UTF-8 is a `ClientException` (`ClientError::Validation`), where 1.7.2 gave a `JsonException`.
- **Error text:** control characters in text from the server or your HTTP client are now percent-encoded in exception messages and `context()`, so a line break reads `%0A` and a tab `%09`. Code that splits `context()['error']` into lines needs to split on `%0A`.
- **URLs in errors:** when your HTTP client's error quotes the request's URL, the message shows it without user info, query string, or fragment. The `url` attribute of the `auth_http_request` telemetry event and the issuer of a dumped `ClientCredentialAuthentication` leave out the query string and fragment too.
- **Client credentials:** a token response whose `token_type` is anything but `Bearer`, in any case, now fails with an `AuthenticationException` (`AuthenticationError::TokenInvalid`), where 1.7.2 sent the token as a bearer token anyway. A response without a `token_type` still works. A token is reused for at most 24 hours, so `getExpires()` is never later than that, even when the issuer's `expires_in` is longer.
- **Refused tokens:** with `ClientCredentialAuthentication`, a `401` from the API now makes the SDK fetch a new token and send the request once more. That includes writes, and it happens with `httpMaxRetries: 0` too. A call that ends in `401` therefore sends two API requests and one more token request than before, and telemetry records a retry. If the new token can't be fetched, the call fails with an `AuthenticationException` instead of a `NetworkException`.
- **Serialization:** `serialize()` and `unserialize()` of a `Client` now always throw a `LogicException`. In 1.7.2 a client that was given no HTTP client could be serialized before its first call. Build the client where you use it, for example inside the queued job. The authentication strategies can still be serialized on their own.
- **Redirects:** when you pass no HTTP client and the SDK discovers Symfony's (`symfony/http-client` 6.2 or later), it no longer follows redirects, so a `3xx` answer from the API or the token issuer fails the call. If your server or issuer redirects, set `url` or `issuer` to the final address. A client you pass keeps its own settings.

### Fixed

- Listings that follow continuation tokens for you no longer run for ever when the server returns a new token on every page and no results. They stop after 100 such pages in a row, and a page with a result starts the count again. They also keep a 32-byte digest of each token instead of the token, so large tokens no longer add up in memory.
- `checks()`, `BatchCheckResponse::getResult()`, and `getResultForCorrelationId()` no longer lose the result of a check whose correlation ID is a decimal integer, such as `'42'` or `'0'`. `checks()` left it out even when the server allowed the check.
- An unknown tuple change operation, an unknown schema version, or an empty relation from the server, and a tuple, context, or other request field that is not valid UTF-8, now fail with an exception that `catch (ClientThrowable)` catches. The message for invalid UTF-8 says what to fix without repeating the value, and nothing is sent.
- Looping over a collection takes time in proportion to its size instead of the square of it, and so does building a `Conditions` collection, so large results and models load faster.
- A server can no longer forge log lines or send escape sequences to a terminal through its error text. Line breaks, tabs, and every other control character are shown escaped, such as `%0A` or `%1B`, in error responses, streamed error frames, refused values, and keys or condition names that an error quotes. The text is still at most 8 KiB, now also when a model refuses a long value.
- An issuer whose query string holds a secret, such as `https://issuer.example/token?key=…`, no longer shows it in the exception, the operation's span and event, or a dump of the authentication object when the token request fails. URLs of API requests in such errors lose their query string too.
- A token response with an `expires_in` close to PHP's largest integer no longer fails the call.
- A long-running worker whose client credentials token was revoked recovers on its next call instead of failing every call until the token expires. After a `401`, the SDK discards the token, fetches a new one, and sends the request again, at most once per call. Chunks of a write sent concurrently through an HTTPlug async client are the exception: they aren't sent again after a `401`.
- Serializing a `Client` can no longer write its client secret or API token in plain text into a queue, a cache, or a session. It did when the client was given no HTTP client and had made no call yet.
- With a discovered Symfony HTTP client, a redirect can no longer carry the client secret of a token request, or the tuples of an API request, to another host or to plain `http`. The retries guide explains how to turn redirects off on a client you pass.
- The retries guide no longer says that the response size limit keeps a response from exhausting your memory. JSON can decode to about 50 times its size, and the guide now shows how to choose `httpMaxResponseBytes` for your `memory_limit`.

## [1.7.2] - 2026-12-17

### Upgrading from 1.7.1

- **Translations:** `Translator::addResource()` now merges a file into the messages already loaded for its locale and domain instead of replacing them, and the file added last wins key by key. `Translator::reset()` now also restores English as the default language, so call `setDefaultLanguage()` after it if you want another. `reset()` no longer re-reads the bundled translation files, so a long-running worker picks up changes to them only after a restart.

### Fixed

- `Translator::addResource()` merges a translation file over the messages already loaded, so a file that rewords a few messages keeps every other message in that language instead of leaving them to fall back to their raw keys. A file added before the first translation is no longer overwritten when the SDK loads its bundled translations, so your messages always win.
- `Translator::reset()` restores English as the default language, as its documentation promised, instead of keeping the language set before it.

## [1.7.1] - 2026-12-17

### Upgrading from 1.7.0

- **Telemetry:** HTTP request events and the `http.request.sent` and `http.response.received` spans read the operation, store ID, and model ID only from the request path under the client's base URL. Dashboards and alerts that filter on them may see different values:
  - `openfga.operation`, under a base URL whose path holds `/authorization-models`, `/assertions/`, or an AuthZEN path such as `/access/v1/evaluation`.
  - `openfga.store_id` and `openfga.model_id`, under a base URL whose path holds `/stores/` or `/authorization-models/`.
  - `openfga.model_id` now appears on assertions requests, and `openfga.store_id` on the AuthZEN configuration request.
  - A path that isn't an OpenFGA endpoint is named `unknown`.
- **Errors:** for an error body with a `message` or `code` key but no usable message, `context()['error']` now holds the server's code, or else the HTTP reason phrase, where 1.7.0 held `''` or the raw JSON.

### Fixed

- HTTP request events and spans read the operation and the store and model IDs only from the request path under the base URL, matched exactly against OpenFGA's endpoints, so a base path that holds `/stores/`, `/authorization-models/`, `/assertions/`, or an AuthZEN path can't rename the operation or supply an ID. With a request manager of your own, whose base URL the SDK doesn't know, the longest end of the path that is an OpenFGA endpoint names the operation. A request class of your own whose path has an empty store ID is named after its endpoint, such as `check`, with no store ID.
- When the server answers an error with no usable `message` (missing, blank, or not a string), `context()['error']` on the `NetworkException` holds the server's `code`, or else the HTTP reason phrase, such as `Bad Request`, instead of `''` or the raw JSON. A JSON body with neither key is still shown as it is.
- The observability guide explains why the span of a `streamedListObjects()` stream kept until the script ends can be lost, and how to avoid it.
- The GitHub wiki's links work: links between API reference pages, from the home page and between guides, and in the sidebar now open their pages, links to repository files open them on GitHub, and the API section pages keep their endings. In `docs/API`, links between pages in different folders now work on GitHub too.

## [1.7.0] - 2026-12-17

### Upgrading from 1.6.1

Most code needs no change. Check this list first; the sections below give the details.

- **Conditions:** key `ConditionParameters` by parameter name, add with `add($name, $parameter)`, and give a `list` or `map` parameter its element type as a `ConditionGenericTypes`. `Conditions::jsonSerialize()` returns a map. Write a tuple's condition as a `RelationshipCondition`, and key condition and assertion contexts by name, because a PHP list is sent as a JSON object.
- **`dsl()`** follows the OpenFGA CLI grammar. It refuses lines, names, upper-case operators, and repeated types or relations that 1.6.1 read or skipped.
- **Writes:** `writeTuples()` refuses a request that writes and deletes one tuple with different conditions, or writes one tuple twice with different conditions. `createStore()`, `createAuthorizationModel()`, and `writeTuples()` are not resent after a transport error.
- **Throttling:** in 1.6.1, a 429 to any request, or a 408, 422, 502, 503, or 504 to a request that is safe to repeat, failed at once. It is now retried, so a call can wait up to `httpMaxRetries` × 30 seconds (90 by default) before it fails. A chunk of a non-transactional write is the exception: only `writeTuples(maxRetries:)` retries it. To bound the wait, set `httpMaxRetryAfterWait`, or set `httpMaxRetries: 0`, which also turns off transport retries. A retry strategy is now given the retries left as `max_retries`, so a strategy built with `new ExponentialBackoffRetryStrategy(maxRetries: 8)` retries at most `httpMaxRetries` times.
- **Concurrent writes:** with an HTTPlug async client, such as Guzzle 7 through `php-http/guzzle7-adapter`, `maxParallelRequests` above 1 now sends that many chunks at once, up to 20. That can bring more 429 responses, and `writeTuples(maxRetries:)` still defaults to 0, so raise it if a refused chunk should be retried.
- **Continuation tokens:** `listStores()`, `readTuples()`, and `listAuthorizationModels()` return `null` on the last page, where 1.6.1 returned `''`. Stop a paging loop on `null`: one that stops only on `''` now never ends. `listAuthorizationModels(continuationToken: '')` now fails with `ClientError::Validation`, where 1.6.1 sent it and got the first page again. Stop a `listTupleChanges()` loop when a page has no changes.
- **Errors:**
  - A `NetworkException` for an error response holds the server's message in `context()['error']` and its error code in `context()['code']`. The `'%error%'` key is gone, with no alias. For a status the SDK doesn't map, such as 429 or 503, `error` now holds the server's message instead of the unexpected-status text.
  - What the HTTP client throws arrives as a `NetworkException` without `getPrevious()`; its class and message are in `context()`.
  - Validation stops at the first missing property, and its `context()` keys changed: the type found is `actual_type`, and `errors`, `type`, `format`, and `value` are gone (see Changed, Errors).
  - `new Client()` throws `ConfigurationException` (`ConfigurationError::InvalidUrl`) for an empty or invalid URL. 1.6.1 threw `InvalidArgumentException` for an empty URL and accepted the rest. Catch `ConfigurationException`.
  - With no PSR-18 client given or discovered, calls fail with `ConfigurationException` (`ConfigurationError::HttpClientMissing`) instead of `NetworkException`. With client credentials authentication, the token request fails first, as `AuthenticationException` (`TokenRequestFailed`).
  - `read()`, `changes()`, and `models()` throw, and the `StoreService` methods that page through stores return a `Failure`, when the server repeats a continuation token.
- **No model:** helpers called without a model, and with none set by `context()`, act on the store's latest model, where 1.6.1's `allowed()` returned `false` and the others failed.
- **Stub methods:** `TupleService::write()`, `delete()`, `deleteBatch()`, `exists()`, and `getStatistics()`, and `AssertionService::executeAssertions()`, reported success without doing anything in 1.6.1. They now act, so a write or delete reaches the server, also when called without `model`, and a server error comes back as a `Failure` instead of a success.
- **Batch checks:** `check()` derives its automatic correlation ID from the context and contextual tuples too, so an item with either gets a different ID than in 1.6.1. `checks()` sends identical items once, and throws `ClientException` before sending when one correlation ID is given to two different checks. `check()` without a correlation ID throws `JsonException` when its context or contextual tuples cannot be encoded as JSON.
- **Nested `context()`:** an inner `context()` that sets a different store and no model no longer inherits the outer model, so the server uses that store's latest model.
- **`users()`** also returns wildcards as `type:*` and usersets as `type:id#relation`. Code that splits each entry on `:` sees `*` or `id#relation` for those.
- **`getLastRequest()` and `getLastResponse()`** return `null` when the most recent call sent nothing or got no response, where 1.6.1 returned an earlier call's.
- **Telemetry:** every call now records an operation. A telemetry provider gets an `openfga.{operation}` span that parents the HTTP spans, plus operation and retry metrics, and your dispatcher gets `OperationStartedEvent` and `OperationCompletedEvent` with or without a provider. Span status reads `Ok` or `Error` and span kinds changed, so check dashboards and alerts that filter on either. The client no longer adds listeners to the dispatcher you pass.
- **Helpers:** if your code requires `src/Helpers.php` itself (a workaround for the helpers not loading), remove that line or use `require_once`; a plain `require` now redeclares the functions and fails.
- **Serialization:** a `Client` given an HTTP client, a `RequestManager`, and a `PsrHttpClient` can no longer be serialized.
- **Test constants:** the SDK no longer reads the `OPENFGA_TEST_HTTP_*` constants. Pass the HTTP client and factories to `Client` instead.
- **Fibers:** the client, store, and model set with `context()` are kept per Fiber, and a Fiber started inside another Fiber's `context()` does not inherit it. Call `context()` inside the Fiber, or pass them explicitly.
- **Your own implementations** of `ClientInterface`, `TupleServiceInterface`, `AuthorizationServiceInterface`, `StoreServiceInterface`, `AssertionServiceInterface`, `BatchCheckSingleResultInterface`, `TelemetryInterface`, `RetryStrategyInterface`, the condition collections, the request interfaces (`BatchCheckRequestInterface`, `CheckRequestInterface`, `ListStoresRequestInterface`, `ListUsersRequestInterface`, `WriteTuplesRequestInterface`), or the repository interfaces need the changes under Changed, Extending the SDK. A token request from your own `AuthenticationInterface` is no longer resent after a transport error unless its `RequestContext` sets `resendable: true`.

### Security

#### Credentials

- The `Authorization`, `Proxy-Authorization`, and `Cookie` headers show `[redacted]` in `getLastRequest()`, in exceptions, in the `HttpRequestSentEvent` and `HttpResponseReceivedEvent` payloads, and in the requests your retry strategy or telemetry provider receives. Those also get the client credentials token request without its body.
- Every credential the SDK holds (a token, the client secret, an issuer's user info, a static `Authorization` header) and the HTTP client you give it are kept in `SensitiveParameterValue`, so `var_dump()`, `print_r()`, `var_export()`, `(array)` casts, Symfony's `dump()`, and stack traces no longer show them. A dumped `Client` shows its URL, its settings, and the type names of what it was given. `getToken()` and `__toString()` still return a token.
- An `Authorization` value your PSR-7 library rejects, such as a token with a line break, fails with an `AuthenticationException` (`token_invalid`) that does not hold the value.
- Event payload `uri` values and the `http.url` and `http.target` telemetry attributes leave out the query string, which can hold a continuation token, and user info. `getRequest()` keeps them.
- The SDK no longer reads the `OPENFGA_TEST_HTTP_*` constants, which replaced the HTTP client and factories of every `Client` built without them when defined anywhere in the process.
- The client, store, and model set with `context()` are kept per Fiber. A Fiber started inside another Fiber's `context()` does not inherit it.

#### Requests

- Store and model IDs are percent-encoded in request paths, so `/`, `?`, or `#` in an ID cannot change the endpoint. `.` and `..` are refused like an empty ID (`ClientError::Validation`).
- After a transport error, only requests that are safe to repeat are resent. `createStore()`, `createAuthorizationModel()`, and `writeTuples()` are not, because the server may have applied the first request; 1.6.1 could create a second store or model.
- A chunk of a non-transactional write is retried only after a 409, 429, or 5xx answer, and `maxRetries` is capped at 10. A chunk retry waits as long as the server's `Retry-After` asks, or else backs off exponentially, never more than 30 seconds.

#### Limits

- The new `Client` option `httpMaxResponseBytes` (16 MiB by default) fails a call whose body, or `Content-Length`, is larger with a `NetworkException` (`NetworkError::Unexpected`) before reading it. A streamed list of objects answered with `200` is exempt.
- A streamed line over 1 MiB fails with a `SerializationException` (`SerializationError::Response`), and a client credentials token response over 1 MiB with an `AuthenticationException` (`TokenInvalid`). Server error text kept in `context()` is cut to 8 KiB.
- `dsl()` refuses input over 256 KiB or with parentheses nested more than 100 deep, and parses in linear time.

#### Failures reported as success

- `streamedListObjects()` returns a `Failure` for an error status, where 1.6.1 returned a `Success` that threw once iterated. A stream that stops sending fails instead of waiting forever, and what it throws arrives as a `NetworkException`. Results read before a failure are still delivered.
- `TupleService::write()`, `delete()`, `deleteBatch()`, `exists()`, and `getStatistics()`, and `AssertionService::executeAssertions()`, reported success without doing anything. They are now implemented (see Added).
- `RetryHandler` and `BatchRequestProcessor`, which the client does not use, follow the client's rules. `RetryHandler` reads `Retry-After` and `X-Rate-Limit-Reset` strictly and waits at most 30 seconds. `BatchRequestProcessor` returns a `Failure` when no chunk is confirmed, retries only 409, 429, and 5xx, redacts `getLastRequest()`, applies the response size limit, and declares `FailureInterface | SuccessInterface`.

### Added

- Conditions in the DSL. `dsl()` reads `with <condition>` on a type restriction and `condition name(parameter: type) { expression }` blocks after the types, and `AuthorizationModel::dsl()` writes them. See [Conditions in the DSL](docs/Essentials/Models.md#conditions-in-the-dsl).
- `RelationshipCondition`, a tuple's condition as the API reads and writes it: a name and a context. `tuple('user:anne', 'viewer', 'document:1', new RelationshipCondition('in_region', ['allowed' => ['us']]))`.
- `ConditionGenericTypes`, the element type of a `list` or `map` condition parameter.
- `Client::tupleExists()` and `Client::getTupleStatistics()`. Statistics count tuples by object type, relation, and user type, reading 100 per request, up to the new `maxItems` argument when given.
- `Client::executeAssertions()` checks a model's stored assertions, or the ones you pass, 50 per request, and reports what passed, what failed, and each error the server gave. `Client::getAssertionStatistics()` reports which types and relations the stored assertions cover.
- `TupleService::write()`, `delete()`, and `deleteBatch()` write and delete tuples and return a `WriteTuplesResponse`. With `confirmExists: true`, a delete reads each tuple first and deletes nothing when one is missing.
- `AssertionService` takes an authorization service, a store ID, and a model repository as optional constructor arguments. `executeAssertions()` needs the first two, and the coverage figures of `getAssertionStatistics()` need the third.
- `CheckError`, the error for one check of a batch, with `getMessage()`, `getInputError()`, and `getInternalError()`.
- `batchCheck()` takes `consistency`, applied to every check in the batch. The `checks()` helper keeps the server's default.
- `listStores()` takes `name` and returns only the stores with exactly that name.
- The model is optional on the query methods (`check()`, `batchCheck()`, `listObjects()`, `streamedListObjects()`, `listUsers()`), on `writeTuples()` and `TupleService`'s `write()`, `delete()`, `deleteBatch()`, and `writeBatch()`, and on the helpers that call them. Pass `null`, or set no model in `context()`, and the server uses the store's latest model. An empty model ID still fails with `ClientError::Validation`.
- The `OnDuplicateWrites` and `OnMissingDeletes` enums. Pass `onDuplicateWrites: OnDuplicateWrites::IGNORE` to skip a tuple already stored with the same condition (one with a different condition still fails), and `onMissingDeletes: OnMissingDeletes::IGNORE` to skip a tuple that is already gone. `writeTuples()`, `writes()`, and `TupleService::writeBatch()` take both, `TupleService::write()` and the `write()` and `grant()` helpers take the first, and `TupleService::delete()`, `deleteBatch()`, and the `delete()` and `revoke()` helpers take the second. Every chunk of a non-transactional write carries the setting.
- Concurrent chunk writes. `maxParallelRequests` had no effect in 1.6.1. A non-transactional `writeTuples()`, `writes()`, or `TupleService::writeBatch()` now sends up to that many chunks at once (at most 20) when the PSR-18 client also implements HTTPlug's `HttpAsyncClient`, such as Guzzle 7 with `php-http/guzzle7-adapter`, or Symfony's `HttplugClient` with `guzzlehttp/promises`. A chunk refused with 409, 429, or 5xx goes out again in a later group, and chunks that succeeded are not resent. Results stay in chunk order. `stopOnFirstError` is checked between groups, so the other chunks of a group still go out after one fails. With any other client, chunks go one after another. See [Sending chunks concurrently](docs/Features/Concurrency.md#sending-chunks-concurrently).
- `$client->authZen()`, an experimental client for OpenFGA's AuthZEN endpoints in the new `OpenFGA\AuthZen` namespace: `evaluate()`, `evaluations()`, `searchSubjects()`, `searchResources()`, `searchActions()`, and `configuration()`. The server must run with `--experimentals=authzen`; one without fails each call with `NetworkError::UndefinedEndpoint`. The namespace may change in a minor release. See [AuthZEN](docs/Features/AuthZEN.md).
- `httpMaxRetryAfterWait` on the `Client` constructor: the most seconds one request may spend waiting before it resends refused responses, so a call made during a web request can fail fast. A wait that would go past it returns the refused response's failure, and `0` turns response retries off. The default, `null`, keeps the limits of `httpMaxRetries` and 30 seconds per wait. Transport and chunk retries are not affected.

### Changed

#### Conditions and contexts

- `ConditionParameters` is a keyed collection, keyed by parameter name: `new ConditionParameters(['region' => new ConditionParameter(TypeName::STRING)])` and `add('region', $parameter)`. A list, an empty name, the variadic constructor, and `add($parameter)` throw. `first()`, `filter()`, `every()`, `some()`, `reduce()`, `withItems()`, and `clear()` are gone; read with `get('region')` or by iterating.
- `ConditionParameter` takes its element type as a `ConditionGenericTypes`, where 1.6.1 took a `ConditionParameters`, and `getGenericTypes()` returns a `ConditionGenericTypesInterface`.
- `TupleKey`, `TupleKeyInterface::getCondition()`, and `tuple()` use `RelationshipConditionInterface`, and a tuple read from the server holds a `RelationshipCondition`. A `Condition` is still accepted, since `ConditionInterface` now extends that interface, and any condition is sent as `{name, context}`.
- `Conditions` is keyed by name. `jsonSerialize()` returns a map where 1.6.1 returned a list, and a second condition with a name it already holds is refused with a `ClientException` (`ClientError::Validation`).
- A context that is a PHP list, `[]` included, is sent as a JSON object. For such a context, `Assertion::jsonSerialize()` and `TupleKey::jsonSerialize()` hold a `stdClass`; read `getContext()` for the array.
- Tuple keys carry only the fields each request defines. The deletes of `writeTuples()`, the filter of `readTuples()`, and the tuples of `check()` and `batchCheck()` are sent without a condition, and `expand()` sends only `relation` and `object`. Pass the values a condition needs as the check's `context`.

#### DSL

`dsl()` reads the DSL as the OpenFGA CLI does, and refuses what the CLI refuses with a `SerializationException` that quotes it. Control bytes in a quote are shown as Unicode control pictures, such as `␀`.

- Names are a letter or `_`, then letters, digits, `_`, or `-`, or segments of those joined by single `.`, `/`, or `-`: `can-view`, `org.team`. 1.6.1 read `type my-group` as `my` and skipped `define can-view`. Keywords such as `and`, `or`, `from`, `with`, and `define` are refused as names.
- Each line is blank, a comment, `model`, `schema 1.1` or `schema 1.0`, `type`, `relations`, `define`, or part of a condition block after the types. 1.6.1 skipped any other line. `model` and `schema` come once each, in that order, before the first type.
- A type restriction is `type`, `type:*`, or `type#relation`, optionally followed by `with <condition>`. `[my-group#member]` is the type `my-group` and the relation `member`. An empty item, as in `[user, ]`, is refused.
- Operators are lower case only, so `viewer OR editor` is refused. A type declared twice, or a relation defined twice in one type, is refused; 1.6.1 kept both types and the last definition.
- A blank then `#` starts a comment on any line; `group#member` is not a comment. A leading byte order mark is ignored, a carriage return, a line feed, or both end a line, and only spaces, tabs, and form feeds separate words.
- `()` and `(a) (b)` are refused as `Unrecognized DSL term`, and unbalanced parentheses errors quote the expression.

#### Errors

- What the HTTP client throws when sending, or a response body throws while being read, becomes a `NetworkException` (`NetworkError::Request`) without `getPrevious()`. The original class and message, cut to 8 KiB, are in `context()` under `exception` and `message`. A `NetworkException` thrown by your retry strategy is returned as it is.
- A `NetworkException` for an error response holds the server's message in `context()['error']` and its error code, such as `validation_error`, in `context()['code']`, where 1.6.1 held the whole JSON body under `'%error%'`. Without a string `message`, `error` holds the body as it is (a JSON string body is decoded); `code` is there only when the body has a string `code`. For a status the SDK doesn't map, such as 429 or 503, `error` holds the server's message instead of the unexpected-status text.
- `new Client()` throws `ConfigurationException` (`ConfigurationError::InvalidUrl`) with a translated message for an empty URL, and for a URL that is not `http` or `https`, has no host, or carries user info, a query, a fragment, whitespace, or a control character, a trailing newline from an environment variable included.
- When no PSR-18 client is given and none can be discovered, calls fail with `ConfigurationException` (`ConfigurationError::HttpClientMissing`) and open no `HTTP {METHOD}` request span. With client credentials authentication the token request fails first, as `AuthenticationException` (`TokenRequestFailed`) naming the missing client.
- `SchemaValidator::validateAndTransform()` and `ValidationService::validate()` throw at the first missing property, naming it, where 1.6.1 listed them under `context()['errors']`. `ValidationService` passes a property's exception through unwrapped and accepts a list for a `map` property. In `context()`, the type found is `actual_type` in both; `ValidationService` called it `actual`, and `SchemaValidator` no longer sets `type`, `format`, or `value`.
- `read()`, `changes()`, and `models()` throw, and `StoreService::listAllStores()`, `findStoresByName()`, and `getOrCreateStore()` return a `Failure`, when the server repeats a continuation token. 1.6.1 stopped early, repeated a page, or looped.
- `getLastRequest()` and `getLastResponse()` describe the most recent call, and return `null` when it sent nothing or got no response.
- The `auth_failure` telemetry event is also recorded when authentication fails before a token request, and an anonymous strategy is named by its debug type instead of a file path.

#### Requests

- A request refused with 429 is sent again, whatever it is, and one that is safe to repeat also after 408, 422, 502, 503, or 504. A chunk of a non-transactional write is the exception: it is retried only by `writeTuples(maxRetries:)`. Transport and response retries share one budget of `httpMaxRetries`. Before a response retry, the SDK waits as long as `Retry-After` asks, or else as the retry strategy's `getRetryDelay()` says, never more than 30 seconds; transport retries wait as the strategy's `execute()` decides. A request the SDK built is resent with the token current at that moment.
- A retry strategy of your own is given the retries left as `max_retries`, so `new ExponentialBackoffRetryStrategy(maxRetries: 8)` now retries at most `httpMaxRetries` times.
- `check()` without a correlation ID derives one from the tuple, the contextual tuples, and the context, so checks of one tuple under different context or contextual tuples no longer collide; the server refused such a `checks()` batch in 1.6.1. Checks without context or contextual tuples keep their 1.6.1 IDs. `check()` throws `JsonException` when the context or contextual tuples cannot be encoded as JSON, such as a `NAN` or a string that is not UTF-8; 1.6.1 failed on such a context when the batch was sent.
- `checks()` sends identical items once, under one result key, and throws `ClientException` (`ClientError::Validation`) before sending when one correlation ID is given to two different checks. Items are identical when they send the same JSON, so two that differ only in the checked tuple's condition, which is not sent, are sent once.

#### Extending the SDK

- Interfaces you may implement:
  - `ClientInterface` adds `tupleExists()`, `getTupleStatistics()`, `executeAssertions()`, `getAssertionStatistics()`, and the experimental `authZen()`.
  - `ClientInterface` and `AuthorizationServiceInterface` take a nullable `model` on `check()`, `batchCheck()`, `listObjects()`, `streamedListObjects()`, and `listUsers()`, and an optional `consistency` on `batchCheck()`. `CheckRequestInterface::getAuthorizationModel()` and `ListUsersRequestInterface::getModel()` return `?string`, and `BatchCheckRequestInterface` adds `getModel(): ?string` and `getConsistency()`.
  - `ClientInterface::listStores()`, `StoreServiceInterface::listStores()`, and `StoreRepositoryInterface::list()` add an optional `name`, and `ListStoresRequestInterface` adds `getName()`.
  - `ClientInterface::writeTuples()` and `TupleServiceInterface::writeBatch()` default `model` to `null` and add `onDuplicateWrites` and `onMissingDeletes`. `TupleServiceInterface` adds an optional `model` to `write()`, `delete()`, and `deleteBatch()`, `onDuplicateWrites` to `write()`, `onMissingDeletes` to `delete()` and `deleteBatch()`, and an optional `maxItems` to `getStatistics()`. `WriteTuplesRequestInterface::getModel()` returns `?string`, and the interface adds `getOnDuplicateWrites()` and `getOnMissingDeletes()`.
  - `TupleRepositoryInterface::write()`, `delete()`, and `writeAndDelete()` take `?AuthorizationModelInterface`, `write()` and `writeAndDelete()` add `onDuplicateWrites`, `delete()` and `writeAndDelete()` add `onMissingDeletes`, and `read()` adds an optional `consistency`.
  - `AssertionServiceInterface::executeAssertions()` makes `assertions` optional.
  - `BatchCheckSingleResultInterface::getError()` returns `?CheckErrorInterface` where 1.6.1 declared `?object`, and the `BatchCheckSingleResult` constructor takes one.
  - `ConditionParametersInterface` extends `KeyedCollectionInterface`, and `ConditionParameterInterface::getGenericTypes()` returns a `ConditionGenericTypesInterface`.
- `ModelRepositoryInterface::list()` and `get()` and `AssertionRepositoryInterface::read()` are documented as returning the response objects the SDK's repositories have always returned. A repository of your own that returns a collection or a model gets a `Failure` from `ModelService` and `AssertionService`.
- `TupleFilterService::filterDuplicates()` throws a `ClientException` (`ClientError::Validation`) for the conflicting writes that `writeTuples()` refuses.
- `RequestContext` takes `resendable` (`false` by default): only a request built by `RequestManager::request()` from a context that sets it is resent after a transport error. A PSR-7 request you pass to `RequestManager::send()` yourself, and a token request from your own `AuthenticationInterface` that does not set it, are sent once.
- `RequestContext` takes `retryResponses` (`true` by default). Pass `false` for a request your own code retries after a 429, so `RequestManager` returns the first refused response.
- `RetryStrategyInterface::execute()` documents what the SDK passes in `config`: `request`, the redacted PSR-7 request, and `max_retries`, the retries left of `httpMaxRetries`. A strategy must call the operation at most `max_retries` + 1 times. 1.6.1 also passed `endpoint`, which is gone.
- `TelemetryInterface` implementations now have `startOperation()`, `endOperation()`, `recordOperationMetrics()`, and `recordRetryAttempt()` called (see Fixed, Telemetry).
- Docblocks now match what is returned: `AssertionInterface::getContext()` is `array<array-key, mixed>|null`, and each type definition's `relations` in `AuthorizationModelInterface::jsonSerialize()` and `AuthorizationModelsInterface::jsonSerialize()` is required and `array<string, mixed>|stdClass`.

#### Other

- `AccessToken`, `TokenAuthentication`, and `ClientCredentialAuthentication` define `__serialize()` and `__unserialize()`, read what 1.6.1 serialized, and reject malformed payloads with an `UnexpectedValueException`. A `RequestManager`, a `PsrHttpClient`, and a `Client`, `RequestManagerFactory`, `BatchRequestProcessor`, or `ParallelTaskExecutor` holding an HTTP client or a static header can no longer be serialized.
- `Client` no longer keeps a service object for every store ID it has seen, so a long-running process that touches many stores does not grow.
- The SBOM attached to a release lists only the packages `composer require evansims/openfga-php` installs.

### Fixed

- The helper functions (`store()`, `allowed()`, `write()`, and the rest) are autoloaded again for installed packages. Since 1.5.0 they were only loaded in development, so `use function OpenFGA\...` failed with a "Call to undefined function" error.
- The SDK installs alongside PSR-7 implementations of `psr/http-message` 2, such as `guzzlehttp/psr7` 3, which Laravel 13 ships.
- French and Italian messages with an apostrophe, such as `L'ID`, show one apostrophe instead of two, and so do translation files you load with `Translator::addResource()`: `YamlParser` reads `''` inside a single-quoted value as one `'`, as YAML does.

#### Conditions

1.6.1 could not round-trip a model, tuple, or assertion with conditions.

- `createAuthorizationModel()` sends conditions and their parameters as maps; the server refused 1.6.1's lists.
- `getAuthorizationModel()`, `listAuthorizationModels()`, `readTuples()`, `listTupleChanges()`, and `readAssertions()` read conditions instead of throwing a `SerializationException`.
- `dsl()` read `[user with in_region]` as a type named `user with in_region` and dropped `condition` blocks, and `AuthorizationModel::dsl()` dropped the model's conditions.
- `Assertion::fromArray()` and `BatchCheckItem::fromArray()` keep a condition given as an array, and `BatchCheckItem::fromArray()` reads back what `toArray()` writes, a `context` array included.
- `AuthorizationModel::jsonSerialize()` leaves out `conditions` when there are none, instead of writing a list where the API takes an object.

#### Models and the DSL

- `[user, user:*]` produced a type named `user:*`, which the server refused. It is now a wildcard, and `Transformer::toDsl()` writes it as `user:*`.
- `AuthorizationModel::dsl()` and `Transformer::toDsl()` put every nested union, intersection, or difference in parentheses, so `dsl()` reads the same model back. 1.6.1 wrote `a but not (b but not c)` as `a but not b but not c`, and `a or (b but not c)` in a form the CLI refuses.
- A relation named `relations`, or a condition named `conditions`, no longer replaces the type's relations or the model's conditions.
- A type named `user` keeps its metadata. The server refused a model whose `user` type had a relation with directly related types, such as `define manager: [user]`.
- The model responses and `Transformer::fromDsl()` register the schemas a model needs, so a validator of your own, even a bare `new SchemaValidator`, reads any model.
- `SerializationException` messages from the validators fill in the property, class, and types, where 1.6.1 left placeholders such as `%property%`.

#### Requests and results

- `writeTuples()` sends one delete for each user, relation, and object, whatever conditions the copies carry; the server refused a request that named one tuple twice. A write whose tuple is also deleted with a different condition, and two writes of one tuple with different conditions, now return a `Failure` (`ClientError::Validation`) without sending anything, and the write helpers throw it. The server refused both with a 400.
- A transactional `writeTuples()` batch that fits within 100 operations after duplicates are removed was refused.
- `readTuples()` given only a store sends `{}` and returns every tuple, where the server refused 1.6.1's `[]`, and it sends its `consistency`, which 1.6.1 dropped.
- `readAssertions()` returned `['raw' => '']` for every context, so writing its assertions back erased them. An empty context is sent as `{}`, and a context with numeric keys is read.
- `BatchCheckSingleResult::getError()` always returned `null`. It returns the server's error for that check as a `CheckError`.
- `streamedListObjects()` stops after 100 lines in a row without a result instead of reading forever.
- `ModelService::getLatestModel()` and `cloneModel()` threw an `Error`, and `AssertionService::getAssertionStatistics()` returned a `Failure` with placeholder figures, against the SDK's own repositories. They work now, and `getLatestModel()` and `getAssertionStatistics()` return a `Failure` for a store other than their repository's.
- `getContinuationToken()` returned `''` on the last page of `listStores()`, `readTuples()`, and `listAuthorizationModels()`, and `listAuthorizationModels()` sent an empty token and got the first page again, so a loop waiting for `null` never ended. They return `null` there now, and `listAuthorizationModels(continuationToken: '')` fails with `ClientError::Validation`. `listTupleChanges()` also returns `null` for an empty token, but the server gives a store with changes a cursor on every page, so you can resume from the last one later.
- A helper called without a client, outside `context()`, threw a `ClientException` whose only message was `Configuration error detected`. It now says to pass `$client` to the helper or call it inside `context()` with a client; `kind()` is still `ClientError::Configuration`.
- An inner `context()` that set a different store and no model sent the outer store's model to that store, which the server refused.
- `users()` dropped wildcards and usersets, so `filter('team', 'member')` always returned `[]`.
- `getStore()` and `deleteStore()` answered a missing store with a `NetworkException` that had no request, no response, and no server error. The `NetworkError::UndefinedEndpoint` failure now carries them, with the original exception as `getPrevious()`, and its message names the store ID in every language. Only a 404 with the server's `store_id_not_found` code counts as a missing store; any other failure, such as a 404 from a wrong base URL, arrives unchanged.

#### Telemetry

- Every API call is recorded as an operation, named after the client method, such as `check` or `writeTuples`. AuthZEN operations are `authZen` plus the endpoint name, so `evaluate()` records `authZenEvaluation`. 1.6.1 never started one, so the `openfga.{operation}` span, the `openfga.operations.total` and `openfga.operations.duration` metrics, and `OperationStartedEvent` and `OperationCompletedEvent` never happened. `dsl()` is not recorded. `TelemetryEventListener::onOperationStarted()` and `onOperationCompleted()` record nothing; the `openfga.{operation}` span replaces the `openfga.operation.started` and `openfga.operation.completed` spans they recorded.
- The operation span is the active span until the operation ends, so each HTTP attempt is its child. A `streamedListObjects()` operation ends when its stream is read to the end, throws, or is dropped, and is recorded once; its span is active only while `streamedListObjects()` runs, so calls you make while reading the stream are not its children.
- `recordRetryAttempt()` runs before each resend, after a refused response or a transport failure, so `openfga.retries.total`, `openfga.retries.delay`, and the `openfga.retry_attempt` span get data. 1.6.1 never called it.
- Spans end with the OpenTelemetry status values `Ok` and `Error`. 1.6.1 set `OK` and `ERROR`, which exporters reported as unset, and an error span lost its description, such as `HTTP 400`. HTTP and operation spans are Client spans, and event, authentication, and retry spans are Internal, where 1.6.1 exported HTTP and operation spans as Producer spans and the rest as Client spans.
- `OpenTelemetryProvider` leaves out `openfga.store_id` and `openfga.model_id` on spans, and `store_id` and `model_id` on the operation metrics, when the store or model is empty.
- A client records only its own HTTP events and no longer adds listeners to the dispatcher you pass. 1.6.1 did, so clients sharing one dispatcher recorded every event once per client.
- The `http.request.sent` and `http.response.received` spans are recorded when you inject `authenticationService` or `telemetryService`; 1.6.1 recorded them only when the client built its own authentication service. An `httpService` you inject keeps the event dispatcher it was built with, so these spans are not recorded for its requests.
- HTTP events name a streamed list of objects `streamedListObjects`, a tuple changes read `listTupleChanges`, and an assertions read or write `assertions`, where 1.6.1 named all three `stores`. They are named from the request path, so a host or base path that holds an endpoint's name, such as `https://changes.example.com`, no longer renames them.
- An exception from a telemetry provider, the telemetry service, the SDK's telemetry listener, or your `OperationStartedEvent` and `OperationCompletedEvent` listeners is dropped, so it does not change the call's result, and the operation is still recorded. An exception from your `HttpRequestSentEvent` or `HttpResponseReceivedEvent` listener still fails the call, as in 1.6.1.
- The client has no circuit breaker, so it never calls `recordCircuitBreakerState()` and `openfga.circuit_breaker.state_changes.total` is not emitted. `TelemetryInterface` and `OpenTelemetryProvider` now say so.

## [1.6.1] - 2026-12-14

### Security

- Failed tuple writes were reported as success. A write the server rejected, or that never reached it, came back as a `Success`, so `write()`, `grant()`, and their siblings returned normally while nothing was stored.
- Client credentials authentication never fetched a token, so every request went out without an `Authorization` header.
- A `TokenAuthentication` holding an expired `AccessToken` sent no `Authorization` header instead of failing.
- `changes()` never returned on a store with any history: it kept asking the server for more pages.
- A streamed list of objects that failed part-way looked complete. `streamedListObjects()` and `objects()` ignored the error the server sent mid-stream and returned the objects received so far.
- The `Authorization` header appeared in the `HttpRequestSentEvent` payload. `getPayload()` now shows `[redacted]` for the `Authorization`, `Proxy-Authorization`, and `Cookie` headers, `var_dump()` and `print_r()` of `TokenAuthentication`, `ClientCredentialAuthentication`, and `AccessToken` hide their secrets, and secrets passed to their constructors are left out of stack traces. A username and password in the client credentials issuer URL are shown as `[redacted]` in dumps and left out of the trace of the exception that rejects the issuer. The request itself still carries the header: `HttpRequestSentEvent::getRequest()`, `getLastRequest()`, a `Client` dumped after it has sent a request, and exceptions that carry the request all still hold it.

### Changed

- Tested on PHP 8.3, 8.4, 8.5, and 8.6, and against OpenFGA v1.23.1.
- `writeTuples()` returns a `Failure` when the server confirmed no chunk of the write. A non-transactional write that confirmed at least one chunk is still a `Success` that lists the failed chunks, unless authentication failed part-way: that is a `Failure` even though earlier chunks may have been written.
- `write()`, `delete()`, `grant()`, and `revoke()` throw when any chunk fails. `writes()` throws when every chunk fails.
- `OpenFGA\Network\BatchRequestProcessor`, which the client does not use, still reports failed chunks inside a `Success`.
- Writing a tuple that already exists, or deleting one that does not, is an error, as the server has always said. The server's explanation (for example `cannot write a tuple which already exists`) is in the exception's `context()`; `getMessage()` is the generic status line.
- `TupleOperation::isIdempotent()` returns `false`. The server rejects a repeated write or delete, so neither can be retried blindly.
- `objects()` and `users()` throw when the request fails instead of returning `[]`. `objects()` also throws when the stream breaks part-way.
- A call that cannot be authenticated returns a `Failure` holding an `AuthenticationException` and sends nothing to the OpenFGA API. A token request that cannot be built or sent, or that the issuer rejects, fails with the new `AuthenticationError::TokenRequestFailed` case. Because nothing is sent, no `HttpRequestSentEvent` or `HttpResponseReceivedEvent` fires for the call.
- The `auth_failure` telemetry event is recorded when the token request, or the handling of the issuer's answer, fails. Its `error` attribute is now the failure kind (`token_request_failed` or `token_invalid`), not the exception message. A failure found before any token request (a blank or expired static token, an invalid issuer, or a blank credential) raises the exception without an event.
- If you call them directly, `ClientCredentialAuthentication::getAuthenticationRequest()` and `AuthenticationService::getAuthorizationHeader()` now throw `AuthenticationException` where they returned `null`.
- `TokenAuthentication` always sends `Authorization: Bearer <credential>`, for a string token and a token object alike. A value that already starts with the scheme is not prefixed twice. Any other value, including one written with another scheme such as `Basic …`, is treated as the bearer credential. Surrounding whitespace, and whitespace between the scheme and the credential, is stripped. A blank value, a value that is only the scheme, or a control character inside the credential fails the call before anything is sent. Watch for `new TokenAuthentication($_ENV['FGA_API_TOKEN'] ?? '')`: it used to send a request with an empty header, and now it fails every call.
- The client credentials issuer is turned into a token URL: a bare host gets `https://`, an issuer with no path (or just `/`) gets `/oauth/token`, and any other URL is used exactly as given. Surrounding whitespace is trimmed from the issuer. It is rejected when it is not `http` or `https`, has whitespace or a control character inside it, or carries credentials (`user:pass@`). See the [Authentication guide](docs/Getting%20Started/Authentication.md).
- `AccessToken::fromResponse()` no longer decodes or inspects the token; the OpenFGA server verifies it. Its `$expectedIssuer` and `$expectedAudience` parameters are accepted and ignored. It rejects a blank `access_token`, and the client credentials flow rejects a non-positive `expires_in`.
- Client credentials tokens are refreshed 10 seconds before they expire. The token lives on the authentication object, so under PHP-FPM each web request that makes an API call makes one token request. A long-running worker that keeps the `Client` reuses the token until shortly before it expires.

### Fixed

- Pre-shared key authentication works as documented.
- The client credentials token request is form-encoded, as OAuth 2.0 issuers expect.
- `StoreService::listAllStores()` no longer fails when the server returns an empty continuation token.
- `read()`, `models()`, and `listAllStores()` also stop when the server repeats a continuation token.
- A translation file that cannot be loaded no longer crashes message lookups. The SDK skips the file and falls back to the default language, then to the message key.
- Release archives now include the translation files. Installed copies previously showed message keys instead of messages.

## [1.6.0] - 2025-07-07

### Added

- **New Helper Functions**<br />
  - **`grant` - Grant permissions between users and objects**<br />
    A more intuitive alias for `write()` that clearly expresses the intent of granting permissions.
    
    ```php
    use function OpenFGA\{grant, tuple};
    
    grant(tuple('user:anne', 'viewer', 'document:budget'));
    ```
    
  - **`revoke` - Revoke permissions between users and objects**<br />
    A more intuitive alias for `delete()` that clearly expresses the intent of revoking permissions.
    
    ```php
    use function OpenFGA\{revoke, tuple};
    
    revoke(tuple('user:anne', 'editor', 'document:budget'));
    ```

## [1.5.0] - 2025-06-22

### Added

- **Context Management**<br />
  This release introduces a new `context` helper function that provides a way to manage ambient context.
  This allows you to set a client, store, and model once and use them implicitly by helper functions.

  ```php
  use function OpenFGA\{context, objects};

  $userId = 'user:alice';

  context(function() use ($userId) {
    // Uses ambient context
    $editable = objects(
      user: "user:{$userId}",
      relation: 'editor',
      type: 'document',
    );

    print_r($editable);
  }, client: $client, store: 'my-store', model: 'my-model');
  ```

- **New Helper Functions**<br />

  - **`users` - Identify who has a particular permission with a resource**<br />
    There's also new `filters` and `filter` helpers that provide a more concise way to create `UserTypeFilters` collections and `UserTypeFilter` objects for `listUsers` requests.

    ```php
    use function OpenFGA\{users, filter, filters};

    $result = users(
      object: 'document:roadmap',
      relation: 'viewer',
      filters: filters(
        filter('user'),
        filter('group', 'member'),
      ),
    );
    ```

  - **`objects` - Retrieve a list of objects a particular user has access to.**<br />

    ```php
    use function OpenFGA\objects;

    $result = objects(
      type: 'document',
      relation: 'viewer',
      user: 'user:anne',
    );
    ```

  - **`checks` - Check multiple permissions at once**<br />
    There's also a new `check` helper that provides a more concise way to create `BatchCheckItem` objects for `batchCheck` requests.

    ```php
    use function OpenFGA\{check, checks};

    $result = checks(
      checks: check(
        user: 'user:anne',
        relation: 'viewer',
        object: 'document:roadmap',
      ),
    );
    ```

  - **`read` - Retrieves all tuples for a particular object.**<br />

    ```php
    use function OpenFGA\read;

    $result = read(
      object: 'document:roadmap',
      relation: 'viewer',
    );
    ```

  - **`changes` - Retrieves all tuple changes.**<br />

    ```php
    use function OpenFGA\changes;

    $result = changes(
      store: 'my-store',
      startTime: new DateTimeImmutable('-1 hour'),
    );
    ```

### Changed

- All helper functions now support omitting `client`, `store`, and `model` parameters when using the `context()` helper.
- The `batch` helper has been renamed to `writes`.
- The `allowed` helper now supports omitting `tuple` parameter.
  It now directly accepts user, relation, object, and condition as optional parameters.
  When no tuple is provided, it will create a tuple for you based on the parameters.
  It will throw an exception if no tuple is provided and no parameters are provided.

## [1.4.0] - June 14, 2025

> _New languages spread love, twelve brand new,<br />
> From Chinese to Swedish, German too!<br />
> Pride month brings colors, code brings inclusion,<br />
> Language enum ends all confusion.<br />
> Fixed loops and docs with care so bright,<br />
> OpenFGA shines in rainbow light. 🏳️‍🌈✨_

### Added

- **Expanded Internationalization**<br />
  This release adds i18n support for Chinese (Simplified), Dutch, French, German, Italian, Japanese,
  Korean, Portuguese (Brazilian), Russian, Swedish, Turkish, and Ukrainian, alongside our existing
  Spanish and English support. We'd eagerly welcome contributions to improve the accuracy of these
  translations.

  We've also introduced a new Language enum to simplify working with i18n:

  ```php
  use OpenFGA\{Client, Language};

  $client = new Client(
      url: 'http://127.0.0.1:8080',
      language: Language::English,
  );
  ```

  You can use the new `lang()` helper to quickly return a Language enum based on a language code string:

  ```php
  use OpenFGA\Client;
  use function OpenFGA\lang;

  $client = new Client(
      url: 'http://127.0.0.1:8080',
      language: lang('en'),
  );
  ```

### Fixed

- Resolved an issue with operator precedence in the DSL transformer.
- Resolved a potential infinite loop issue in fiber concurrency.

### Documentation

- Various improvements to our written guides, particularly around Observability.
- Improvements to source code comment blocks to improve generated API documentation and IDE hinting.

## [1.3.0] - June 10, 2025

> _Threads and fibers dance,<br />
> Concurrent requests take their chance,<br />
> Speed finds new romance._

### Added

- **Support for concurrency using Fibers**<br />
  The SDK now internally uses PHP's [Fibers](https://www.php.net/manual/en/language.fibers.php) language feature,
  providing support for concurrent HTTP requests and improved performance.

- **Support for non-transactional tuple writes**<br />
  `writeTuples` now supports both transactional and non-transactional modes.

  - In **transactional** mode, all changes must succeed or the entire operation fails (atomic).
    Use when consistency matters - like granting a user multiple permissions at once.

  - In **non-transactional** mode, each batch succeeds or fails independently.
    If one batch fails, others may still succeed.
    Use for bulk syncs where you can retry failed batches.

  See [the docs](docs/Concurrency.md) for more information.

- A new `batch` helper function has been added to simplify batch tuple operations. This new helper
  supports the full range of parameters available in `writeTuples` and provides a more concise API
  for common use cases.

### Changed

- **Tuple Operations**

  - New parameters have been added to `writeTuples` to support configurable parallelism, chunking,
    retries, retry delay, and stop-on-first-error behavior.

  - The `writeTuples` method now filters out duplicate tuples before issuing requests.

  - A new `transactional` parameter has been added to the `write` and `delete` helper functions to support
    the `writeTuples` changes.

  - The `WriteTuplesResponse` class returned by `writeTuples` now includes detailed results about the operations.

- Enhanced API documentation generator with translation tables for Messages class
- Added OPENAPI_MODEL constants to BatchCheckItem and BatchCheckSingleResult classes

### Documentation

- Added [a new example](examples/non-transactional-writes/example.php) of non-transactional tuple writes
- Added [a new example](examples/duplicate-filtering/example.php) demonstrating duplicate tuple filtering
- Added [a new guide](docs/Concurrency.md) on concurrency and parallelism
- Added [a new guide](docs/Exceptions.md) on exception handling

## [1.2.0] - June 2, 2025

> _Streaming objects flow,<br />
> Batched checks in one swift go,<br />
> Watch your limits grow._

### Added

- **Larger result sets with `StreamedListObjects`**<br />
  While `ListObjects` has a limit of 1000 results, the `StreamedListObjects` endpoint has no specific
  result limits. When using this API, a network connection will remain open until the server has no
  more results to return, or after a timeout of 3 seconds, whichever occurs first.

- **Batched authorization checks with `BatchCheck`**<br />
  This endpoint allows you to perform up to 50 authorization checks at once in a single request.

- **Automatic retry with smart backoff**<br />
  Network hiccups happen. The SDK now automatically retries failed requests using exponential
  backoff with jitter, preventing thundering herd problems while ensuring your requests
  eventually succeed.

  - Configure retry attempts with the `httpMaxRetries` parameter (default: 3, max: 15)
  - Set to 0 if you prefer to handle retries yourself
  - The backoff algorithm spaces out retries intelligently to avoid overwhelming your FGA instance

- **Observability support**<br />
  Understanding what's happening in production just got easier. The SDK now supports OpenTelemetry
  for metrics, tracing, and logging out of the box.

  - Track authorization latencies, error rates, and throughput
  - Trace requests across your entire stack
  - Debug issues faster with correlated logs
  - Configure with the `telemetry` Client constructor parameter
  - See [the observability example](examples/observability/example.php) for a complete setup guide

- **Internationalization**<br />
  Error messages can now be displayed in your users' languages, making debugging easier for
  global teams.

  - Configure with the language parameter (defaults to English)
  - Currently supports Spanish and English

### Changed

- **Cleaner imports for helper functions**<br />
  We've streamlined how you import helper functions. Instead of multiple import statements, you can
  now grab everything you need in one line:

  ```php
  use function OpenFGA\{allowed, dsl, model, store, tuple, write, ...};
  ```

  _To avoid confusion, previous release notes have been updated to reflect this change._

- **Centralized exception handling**<br />
  All exception messages now come from a single source, making them more consistent and easier to
  maintain. This sets the foundation for better error messages in future releases.

## [1.1.0] - May 30, 2025

> _Tokens and configs bright,<br />
> Type safety brings such delight,<br />
> Code shines clear and right._

### Added

- **Streamlined model management with helper functions**<br />
  Managing FGA stores and models just got a lot simpler. We've introduced a suite of helper functions
  that reduce boilerplate and make your authorization code more readable.

  - **`store` - Find or create stores effortlessly**<br />
    No more manual store lookups. This helper finds your store by name or creates it if it doesn't exist:

    ```php
    use function OpenFGA\store;

    $store = store(
        client: $client,
        name: 'my-php-store',
    );
    ```

  - **`dsl` - Write models in plain text**<br />
    Define your authorization models using FGA's intuitive DSL syntax instead of verbose JSON:

    ```php
    use function OpenFGA\dsl;

    $dsl = dsl(<<<'DSL'
        model
        schema 1.1

        type user

        type document
          relations
            define viewer: [user]
            define editor: [user] and viewer
    DSL);
    ```

  - **`model` - Deploy models with one call**<br />
    Transform your DSL into a live authorization model with automatic version management:

    ```php
    use function OpenFGA\model;

    $model = model(
        client: $client,
        store: $store,
        typeDefinitions: $dsl->getTypeDefinitions(),
    );
    ```

- **Simplified permission management**<br />
  Three new helper functions make it dead simple to manage permissions in your application:

  - **`write` - Grant permissions**

    ```php
    use function OpenFGA\write;

    $tuple = tuple('user:anne', 'viewer', 'document:roadmap');

    // "Anne has viewer access to roadmap"
    write(
        client: $client,
        store: $store,
        model: $model,
        tuples: $tuple,
    );
    ```

  - **`delete` - Revoke permissions**

    ```php
    use function OpenFGA\delete;

    $tuple = tuple('user:anne', 'viewer', 'document:roadmap');

    // "Anne no longer has viewer access to roadmap"
    delete(
        client: $client,
        store: $store,
        model: $model,
        tuples: $tuple,
    );
    ```

  - **`allowed` - Check permissions**

    ```php
    use function OpenFGA\allowed;

    $tuple = tuple('user:anne', 'viewer', 'document:roadmap');

    // "Can Anne view the roadmap?"
    allowed(
        client: $client,
        store: $store,
        model: $model,
        tupleKey: $tuple,
    );
    ```

These helpers eliminate the need to manually construct request objects,
making your authorization code cleaner and less error-prone.

### Fixed

- **More robust schema validation**<br />
  We've strengthened the DSL validator to handle edge cases that previously slipped through.
  Your models will now be validated more thoroughly before deployment, catching potential issues early.

## [1.0.0] - May 29, 2025

> _First release takes flight,<br />
> OpenFGA PHP shines bright,<br />
> Auth made clean and light._

### Introducing the OpenFGA PHP SDK

We're excited to release the first stable version of the OpenFGA PHP SDK - a modern, type-safe way
to add fine-grained authorization to your PHP applications.

### Core features

- **Complete OpenFGA API coverage**<br />
  Every OpenFGA endpoint is supported, fully typed, and ready to use.
  Whether you're checking permissions, managing stores, or writing tuples,
  we've got you covered with a clean, intuitive API.

- **Works with any HTTP client**<br />
  Built on PSR-7/17/18 standards, the SDK works with whatever HTTP client you're already using -
  Guzzle, Symfony HttpClient, or any PSR-18 compatible client. No forced dependencies.

- **Human-readable authorization models**<br />
  Write your authorization models in OpenFGA's DSL syntax.
  Our transformer handles the conversion and validates your models before deployment.

- **Comprehensive validation with helpful errors**<br />
  Every request and response is validated against OpenFGA's schemas.
  When something goes wrong, you get clear, actionable error messages that tell you exactly what to fix.

- **Built for modern PHP**<br />
  Takes full advantage of modern language features like named arguments, union types, and enums.
  Your IDE will love the strict typing and interface-first design.

- **Battle-tested reliability**<br />
  Over 95% test coverage including integration tests against real OpenFGA instances
  and contract tests to ensure compatibility. We test against multiple PHP versions
  and OpenFGA releases to ensure stability.

- **Authentication flexibility**<br />
  Support for multiple authentication methods including pre-shared keys and client credentials.

- **Rich documentation**<br />
  Comprehensive guides, API documentation, and real-world examples.
  Start with our quickstart guide to get up and running in minutes.
