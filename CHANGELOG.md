# Changelog

## [Unreleased]

### Security

- Requests returned by `getLastRequest()`, by exceptions, and by `HttpRequestSentEvent` and `HttpResponseReceivedEvent` show `[redacted]` for the `Authorization`, `Proxy-Authorization`, and `Cookie` headers. A retry strategy or telemetry provider you supply receives the same redacted request, gets the client credentials token request without its body, and no longer finds an `endpoint` entry in the retry config. A `Client` that has sent a request can be dumped with `var_dump()` or `print_r()` without printing the credential.
- The `uri` in the `HttpRequestSentEvent` and `HttpResponseReceivedEvent` payloads and the `http.url` and `http.target` telemetry attributes no longer include the query string, which can hold a continuation token, or user info. The request returned by `getRequest()` keeps its query string.
- Store and model IDs are percent-encoded when they are placed in a request path, so an ID containing `/`, `?`, or `#` can no longer change which endpoint is called. A store ID, or a model ID that goes in the path, of `.` or `..` is rejected like an empty one, with a `ClientException` (`ClientError::Validation`).
- A response body larger than `httpMaxResponseBytes` (a new `Client` option, 16 MiB by default) fails the call with a `NetworkException` (`NetworkError::Unexpected`) instead of being read into memory. A `Content-Length` over the limit fails the call before the body is read. An error response over the limit is reported as this size failure, not as the server error it carried. A value below 1 for `httpMaxResponseBytes` is treated as 1. The streamed list of objects is not subject to this limit when the server answers with `200`; an error response to it is.
- A single line of a streamed list of objects longer than 1 MiB fails with a `SerializationException` (`SerializationError::Response`) instead of growing without limit. Through a `Client`, a client credentials token response longer than 1 MiB fails authentication with an `AuthenticationException` (`AuthenticationError::TokenInvalid`). Reading a long stream no longer rescans what it has already read. Server error text kept in an exception's `context()` is cut to 8 KiB.
- The client, store, and model set with `context()` are kept per Fiber, so concurrent Fibers no longer read or overwrite each other's values, and one Fiber can no longer run a helper against another Fiber's store. A Fiber started inside another Fiber's `context()` does not inherit that context: it reads the context set outside any Fiber, and when there is none the helpers throw as they do with no context.
- DSL longer than 256 KiB, or with parentheses nested more than 100 deep, is rejected with a `SerializationException` instead of exhausting memory, and long expressions parse in linear time.
- The SDK no longer reads the `OPENFGA_TEST_HTTP_*` constants. A constant with one of those names, defined anywhere in the process, could replace the HTTP client and the PSR-17 factories of every `Client` built without them.
- A request that creates something is no longer sent again after a transport error. `createStore()`, `createAuthorizationModel()`, and `writeTuples()` report the transport error without resending, and the HTTP retry strategy is not consulted for them, because the server may already have applied the first one; before, a lost answer could create a second store or model. `httpMaxRetries` and a custom `retryStrategy` now apply only to requests that are safe to repeat.
- A chunk of a non-transactional write is retried only when the server answers 409, 429, or 5xx. It is no longer retried after any other answer (a 400, 401, or 403 was sent again up to `maxRetries` times) or after a transport error, where the outcome is unknown. `maxRetries` is limited to 10 and each wait to 30 seconds, and one attempt is one request: with the defaults of 1.6.1, 3 retries could send a chunk 16 times.
- Six service methods that were never implemented reported success. `TupleService::write()`, `delete()`, and `deleteBatch()` returned `Success(true)` without writing anything, `exists()` always answered `false`, `getStatistics()` returned zeros, and `AssertionService::executeAssertions()` reported each assertion's expected result as its outcome without checking anything. All six are now implemented (see Added).
- `RetryHandler`, which the client does not use, slept for as long as a response's `Retry-After` or `X-Rate-Limit-Reset` header said. The value is now parsed strictly and the wait is limited to 30 seconds; a header it cannot read falls back to the handler's own backoff and no longer raises a `TypeError`.
- `BatchRequestProcessor`, which the client does not use, reported a write as a `Success` when no chunk was stored, retried every failure, and kept the request with its credential. It now follows the same contract as `writeTuples()`: a `Failure` when nothing is confirmed, retries only for 409, 429, and 5xx, a redacted `getLastRequest()`, and the response size limit. `process()` now declares `FailureInterface | SuccessInterface`.
- `streamedListObjects()` returned a `Success` for a 401 or 500 and threw only when the caller iterated. It now returns a `Failure`. While iterating, a stream that stops sending without ending fails instead of waiting forever (at once when the stream reports a timeout, otherwise after 100 empty reads in a row), and whatever the stream throws arrives as a `NetworkException`. Results read before the failure are still delivered.
- A dumped `Client` (`var_dump()`, `print_r()`, or an exception trace that holds it) shows its URL, its settings, and the type names of the authentication, HTTP client, retry strategy, and telemetry it was given, not the objects. Before, a dumped SDK exception showed your HTTP client and whatever it kept.
- Every credential the SDK holds (a token, the client secret, an issuer written with user info, a static `Authorization` header) and the HTTP client you give it are kept inside PHP's `SensitiveParameterValue`. `dump()` and `dd()` from `symfony/var-dumper`, `var_export()`, and an `(array)` cast read an object's properties directly and no longer show them; in 1.6.1 they did. `var_dump()` and `print_r()` already hid the token, the client secret, and the issuer's user info in 1.6.1; they showed a static `Authorization` header held by a `RequestManager` or `RequestManagerFactory`, and the HTTP client. `getToken()` and `__toString()` still return a token's value, and an `AuthenticationInterface` of your own is shown as it presents itself. A token object of your own that you give to `TokenAuthentication` is named by its class in every dump, `var_dump()` and `print_r()` included, where 1.6.1 printed the object.
- An `Authorization` header value that your PSR-7 library rejects, such as a token with a line break in it, now fails the call with an `AuthenticationException` (`token_invalid`) that does not hold the value. Before, the library's own exception was the error, and its stack trace held the whole header. A failed `new Client(...)` no longer shows your HTTP client in its stack trace either.

### Added

- `TupleService::exists()` reports whether a tuple is stored, with one read. It answers `true` only for that exact tuple.
- `TupleService::write()`, `delete()`, and `deleteBatch()` write and delete tuples and return the same `WriteTuplesResponse` as `writeBatch()`. They take the authorization model as a new last argument, `model`; without one they return a `Failure` and send nothing. With `confirmExists: true`, `delete()` and `deleteBatch()` read each tuple first and fail, deleting nothing, when one is missing.
- `TupleService::getStatistics()` counts a store's tuples by object type, by relation, and by user type. It reads every tuple, one request per 100, unless you pass the new `maxItems` argument.
- `AssertionService::executeAssertions()` checks each assertion against the server, 50 per request, and reports what passed, what failed, and any error the server gave for an assertion. It needs an authorization service and a store ID, which `AssertionService` takes as new optional constructor arguments; a service built without them returns a `Failure` from this method.
- `CheckError`, the error OpenFGA reports for one check of a batch, with `getMessage()`, `getInputError()`, and `getInternalError()`.
- `Client::tupleExists()` reports whether a tuple is stored, and `Client::getTupleStatistics()` counts a store's tuples by object type, relation, and user type. They run `TupleService::exists()` and `getStatistics()`, so you no longer build the service yourself.
- `Client::executeAssertions()` runs assertions against a model and reports what passed, what failed, and any error the server gave. Without an `assertions` argument it runs the ones stored for the model, so one call tests a model. A model with no stored assertions is a `Failure` that says so. `Client::getAssertionStatistics()` reports which types and relations the stored assertions cover. `AssertionService::executeAssertions()` takes the same optional argument.
- `RelationshipCondition` and `RelationshipConditionInterface`, the condition a tuple is written with: the name of a condition in the model and the context stored with the tuple, which is the shape the API takes when you write a tuple and returns when you read one. Write a conditional tuple with `tuple('user:anne', 'viewer', 'document:1', new RelationshipCondition('in_region', ['allowed' => ['us']]))`.
- `ConditionGenericTypes` and `ConditionGenericTypesInterface`, the element type of a `list` or `map` condition parameter, such as `string` for a `list<string>`.
- Conditions in the DSL. `dsl()` reads `with <condition>` on a type restriction, such as `[user with in_region]`, `[user:* with in_region]`, or `[group#member with in_region]`, and `condition` blocks written `condition name(parameter: type, ...) { expression }` after the type definitions, on one line or across several. A parameter's type is `bool`, `string`, `int`, `uint`, `double`, `duration`, `timestamp`, or `ipaddress`, or a `list<type>` or `map<type>` of one of them. The blocks start at the first line that begins with the word `condition` followed by a blank, `(`, or the end of the line, and only blank lines and `#` comments may sit between and after them. The expression runs to the `}` that closes its `{`, counting braces outside CEL string literals and `//` comments, so a brace, a `#`, or the word `condition` inside a string stays part of it. Outside a string or a `//` comment, `#` starts a comment to the end of the line, which is dropped, while CEL's `//` comments are sent to the server. In the parameter list, a comment line and a trailing comment, a blank then `#`, are dropped. `dsl()` refuses a block it cannot read, such as one with an unterminated string, brace, or parameter list, text after its closing `}`, or a type definition after it, with a `SerializationException` that quotes the line, and it refuses a condition defined twice and a parameter defined twice in one condition. `AuthorizationModel::dsl()` writes both, with the conditions and their parameters ordered by name. It also writes conditions that `dsl()` does not read back as they were: `dsl()` refuses a parameter of a type the DSL cannot express (`any`, a `list` or `map` without an element type, or a list or map of lists or maps), a parameter or condition whose name is not an identifier, such as `my.cond`, or is a parameter type word, such as `int`, and a keyword, such as `with` or `model`, as the condition named after `with`, and it trims the whitespace around an expression.

### Changed

- Whatever the HTTP client throws when it cannot send a request, whether a PSR-18 exception, any other exception, or an error, becomes a `NetworkException` (`NetworkError::Request`) that does not have the client's exception as `getPrevious()`. The class name of what the client threw and its message, cut to 8 KiB, are in `context()`, under `exception` and `message`. A retry strategy or telemetry provider you supply receives that `NetworkException` in place of what the client threw. The default retry strategy still retries a PSR-18 network or request exception, and nothing else the client throws.
- A `NetworkException` thrown by a retry strategy you supply is returned as it is. 1.6.1 wrapped it in a `NetworkError::Request` failure.
- A response body that throws while it is being read fails the call with a `NetworkException` (`NetworkError::Request`) that carries the response, with the class name and message of what the body threw in `context()`, under `exception` and `message`. 1.6.1 reported a `SerializationException` for it, or a `NetworkException` for an error status. The streamed list of objects answered with `200` is read as you iterate it, so what its body throws while you iterate is thrown from the iteration as a `NetworkException` (`NetworkError::Request`) with the same `context()` entries.
- `new Client()` throws `ConfigurationException` (`ConfigurationError::InvalidUrl`) for a URL that is not `http` or `https`, has no host, or carries user info, a query, a fragment, whitespace, or a control character. A trailing newline read from an environment variable is rejected too. Plain `http://` is still accepted. The message says which URLs are accepted and shows the URL up to its first `?` or `#`, with whitespace and control characters percent-encoded and any user info as `[redacted]`. When an `@` follows the first `?` or `#`, it shows only the scheme and `[redacted]`.
- `Client` no longer keeps a service object for every store ID it has seen, so a long-running process that touches many stores does not grow.
- A PSR-7 request passed straight to `RequestManager::send()` is sent once. `RequestContext` takes a `resendable` argument (default `false`) for request classes of your own. A token request built by your own `AuthenticationInterface` is sent once unless its `RequestContext` passes `resendable: true`.
- `ModelRepositoryInterface::list()` is documented as returning a `ListAuthorizationModelsResponseInterface`, which is what the SDK's own repository has always returned. Its docblock used to describe a collection; a repository of your own that returns one now gets a `Failure` from `ModelService::getLatestModel()`.
- `AssertionRepositoryInterface::read()` and `ModelRepositoryInterface::get()` are documented as returning a `ReadAssertionsResponseInterface` and a `GetAuthorizationModelResponseInterface`, which is what the SDK's own repositories have always returned. Their docblocks used to describe a collection and a model; a repository of your own that returns those now gets a `Failure` from `AssertionService::getAssertionStatistics()` and `ModelService::cloneModel()`.
- `read()`, `changes()`, and `models()` throw, and `StoreService::listAllStores()` returns a `Failure` (as do `findStoresByName()` and `getOrCreateStore()`, which list through it), when the server returns a continuation token it already returned in the same listing. 1.6.1 stopped quietly on an immediate repeat, returned the repeated page twice, and looped on a longer cycle. `changes()` still stops on an empty page.
- A streamed line over 1 MiB reports its own message instead of the response size message.
- `getLastRequest()` and `getLastResponse()` describe the most recent call on the client: the last request that call sent, and the response to it. After a call that sent nothing, such as one with rejected arguments, one whose authentication failed, or `dsl()`, both return `null`. After a request that got no response, `getLastResponse()` returns `null` and the response event carries no response. In 1.6.1, after a call that sent nothing both went on showing the earlier call, and after a request that got no response `getLastResponse()` and the response event still held the earlier call's response.
- The `auth_failure` telemetry event is also recorded when authentication fails before a token is requested: a blank credential, an invalid issuer, or an expired token. Authentication telemetry names an anonymous strategy by its debug type, such as `OpenFGA\Authentication\AuthenticationInterface@anonymous`, instead of a name that held a file path.
- For contributors: `composer security` checks workflow pins without network access, and `composer security:fix` is removed. `composer lint` runs Psalm's taint analysis.
- The SBOM attached to a release is built with a locked version of the CycloneDX plugin and lists only the packages `composer require evansims/openfga-php` installs. 1.6.1's also listed three `psr-mock` packages that are used only by this repository's tests.
- A class of your own that implements `TupleServiceInterface` must add the new optional parameters: `model` on `write()`, `delete()`, and `deleteBatch()`, and `maxItems` on `getStatistics()`.
- `BatchCheckSingleResultInterface::getError()` is declared as `?CheckErrorInterface`, where 1.6.1 declared `?object`, and the `BatchCheckSingleResult` constructor takes a `CheckErrorInterface`. A class of your own that implements the interface, or code that builds a `BatchCheckSingleResult` with a plain object, must change. Nothing that reads `getError()` can break, because 1.6.1 never returned an error.
- A class of your own that implements `ClientInterface` must add `tupleExists()`, `getTupleStatistics()`, `executeAssertions()`, and `getAssertionStatistics()`. One that implements `AssertionServiceInterface` must make the `assertions` parameter of `executeAssertions()` optional.
- `AccessToken`, `TokenAuthentication`, and `ClientCredentialAuthentication` define `__serialize()` and `__unserialize()`. They serialize as before, credential included, and read what 1.6.1 serialized; a payload with a missing or mistyped field is rejected with an `UnexpectedValueException`. A `RequestManager` and a `PsrHttpClient` can no longer be serialized. Neither can a `Client` that was given an HTTP client, or a `RequestManagerFactory` that was given an HTTP client, a wrapper, or an `Authorization` header, nor a `BatchRequestProcessor` or `ParallelTaskExecutor` built on one. As in 1.6.1, a `Client` that has sent a request cannot be serialized either.
- `ConditionParameters` is keyed by parameter name, the way the API sends it: `new ConditionParameters(['region' => new ConditionParameter(TypeName::STRING)])`. A list, such as `new ConditionParameters([$parameter])`, throws a `ClientException` that says a parameter needs a name, and so does an empty name, `''`, given to the constructor, `add()`, or an index. Key your parameters by name.
- `new ConditionParameters()` needs its array argument, and `ConditionParameters` is now a keyed collection: `first()`, `filter()`, `every()`, `some()`, `reduce()`, `withItems()`, and `clear()` are gone, and `add()` takes the parameter's name first: write `add('region', $parameter)` where 1.6.1 took `add($parameter)`, which now throws a `TypeError`. 1.6.1's variadic `new ConditionParameters($region, $allowed)` throws a `TypeError` too. Read a parameter with `get('region')` or iterate the collection. A class of your own that implements `ConditionParametersInterface`, which now extends `KeyedCollectionInterface`, or `ConditionParameterInterface`, whose `getGenericTypes()` now returns a `ConditionGenericTypesInterface`, must change to match.
- `ConditionParameter` takes its generic types as a `ConditionGenericTypes`, a list of element types, where 1.6.1 took a `ConditionParameters`, and `getGenericTypes()` returns a `ConditionGenericTypesInterface`. Write `new ConditionParameter(TypeName::LIST, new ConditionGenericTypes([new ConditionParameter(TypeName::STRING)]))`.
- `TupleKeyInterface::getCondition()`, the `TupleKey` constructor, and `tuple()` are typed on `RelationshipConditionInterface`, where 1.6.1 used `ConditionInterface`, and a tuple read from the server holds a `RelationshipCondition`. A `Condition` is still accepted, because `ConditionInterface` now extends `RelationshipConditionInterface`, and it is sent as `{name, context}` without its expression. Write new tuples with a `RelationshipCondition`, and read only `getName()` and `getContext()` from a tuple's condition.
- `Conditions::jsonSerialize()` returns a map keyed by condition name, the way the API takes it, where 1.6.1 returned a list. Read its output by name, not by position. Since a name keys the map, `Conditions` refuses a condition whose name it already holds, from the constructor, `add()`, `withItems()`, or an index, with a `ClientException` (`ClientError::Validation`) that names it, where 1.6.1 kept both. Replacing a condition at its own index with one of the same name is allowed.
- The context of a tuple's condition and the context of an assertion serialize as a JSON object when they are a list in PHP, the empty array included: `[]` is written `{}` and `['a', 'b']` is written `{"0": "a", "1": "b"}`. Key a context by name, such as `['region' => 'us']`. For such a context, `Assertion::jsonSerialize()` holds a `stdClass` under `context`, and `TupleKey::jsonSerialize()` holds one under `condition` and then `context`, where 1.6.1 held the array, so code that reads `jsonSerialize()['context']` as an array must cast it or read `getContext()`. `Condition::jsonSerialize()` still holds the array.
- `TupleKey::jsonSerialize()` builds the condition from its `getName()` and `getContext()` and no longer calls the condition's own `jsonSerialize()`, so a condition class of your own is sent as `{name, context}` whatever its `jsonSerialize()` returns.
- Tuple keys are sent with the fields the API defines for each request. The deletes of `writeTuples()`, the filter of `readTuples()`, and the tuple of `check()` and of each `batchCheck()` item are sent as `user`, `relation`, and `object`, without a condition, and `expand()` sends only `relation` and `object`. 1.6.1 sent the tuple's condition, expression included, and `expand()` sent the user too. Pass the values a condition needs as the `context` of the check; contextual tuples and the tuples you write keep their conditions. `BatchTupleOperation::jsonSerialize()` writes its deletes the same way, without a condition, where 1.6.1 wrote each delete's condition, expression included.
- `dsl()` refuses a type restriction that is not `type`, `type:*`, or `type#relation`, each optionally followed by `with <condition>`, with a `SerializationException` that names it. 1.6.1 read anything else, such as `user:**`, `organization#member:*`, or `user group`, as a type name. A userset restriction is split at its `#`, so `[my-group#member]` is the type `my-group` and the relation `member`, where 1.6.1 read a type named `my-group#member`. A restriction list with an empty item, such as `[user, ]` or `[, user]`, is refused with the whole list quoted, where 1.6.1 read a type with an empty name.
- `dsl()` reads type and relation names as the OpenFGA CLI does, on every line: a letter or `_`, then letters, digits, `_`, or `-` (`can-view`), or then runs of letters, digits, and `_` joined by single `.`, `/`, or `-` (`org.team`, `a/b`). 1.6.1 read the name on a `type` line only up to the first character that is not a letter, digit, or underscore, so `type my-group` declared `my`; it skipped a `define` line whose name had any other character, so `define can-view: [user]` defined nothing; and it refused such a name in a rewrite, such as `can-view` or `member from parent-org`. A keyword of the DSL (`and`, `condition`, `define`, `false`, `from`, `in`, `null`, `or`, `relations`, `true`, or `with`) is refused as a type or relation name, where 1.6.1 read `define and: [user]` as a relation named `and`. `model`, `schema`, `type`, `relation`, `module`, and `extend` are still names.
- `dsl()` refuses a line it does not recognize with a `SerializationException` that quotes it, where 1.6.1 skipped it. Each line before the condition blocks must be blank, a comment, `model`, `schema 1.1` or `schema 1.0`, `type name`, or, after a `type` line, `relations` or `define name: expression`. So `typ user`, `module billing`, and `extend type user` are refused, and so is a `define` or `relations` line before the first `type`, where 1.6.1 gave such a `define` to the next type. The header is at most one `model` line and one `schema` line, in that order, before the first `type`: a second `model` or `schema` line, `schema` before `model`, or either after a `type` is refused, where 1.6.1 took the version from the last `schema` line it saw. `schema 1.3` gets the same error, where 1.6.1 threw a `ValueError`, and so does `schema` with no version, which 1.6.1 read as 1.1.
- `dsl()` drops a comment at the end of any line, a blank then `#` and the rest of the line, as the OpenFGA CLI does; a `#` with no blank before it, as in `group#member`, is not a comment. 1.6.1 refused such a comment on a `define` line, threw a `ValueError` for one on the `schema` line, and read `[group #member]` as a type named `group #member`, which is now refused.
- `dsl()` ignores a leading UTF-8 byte order mark and ends a line at a carriage return, a line feed, or both, where 1.6.1 read a document with carriage returns alone as a model with no types. The blanks between words are spaces, tabs, and form feeds on every PHP version. Any other control byte in a name, or between the words of an expression, is refused: 1.6.1 read `type a` followed by a NUL as the type `a`, and a vertical tab as a blank between operators. An error that quotes a line, a term, an expression, or a condition block writes each byte below 0x20, and 0x7F, as its Unicode control picture, such as `␀` for a NUL or `␋` for a vertical tab, so the byte that was refused can be seen, and shows every other byte, a backslash included, as it was written.
- `dsl()` refuses `()` with `Unrecognized DSL term` and the term, whether it stands alone or in an expression such as `a or ()`. It refuses a term such as `(a) (b)`, whose first parenthesis closes before its end, the same way. 1.6.1 refused them with `Input string cannot be empty` and with a message about too many closing parentheses. The errors for unbalanced parentheses quote the expression, as in `Unbalanced parentheses: 1 unclosed opening parenthesis in "(viewer or editor"`; 1.6.1's quoted nothing.
- `SchemaValidator::validateAndTransform()` and `ValidationService::validate()` throw at the first missing required property, naming it. 1.6.1 collected every missing property under an `errors` key of the exception's `context()`, which its message did not show. `ValidationService::validate()` no longer folds a property's exception into an `InvalidItemType` of its own, so the property's exception reaches you as it was thrown, an `UndefinedItemType` for a class with no registered schema included. `ValidationService` accepts a list for an object property with the `map` format, as `SchemaValidator` does, where 1.6.1 refused it.
- `dsl()` reads the operators `or`, `and`, and `but not` only in lower case, as the OpenFGA CLI does, and refuses `OR`, `And`, `BUT NOT`, or any other mix of case with `Unrecognized DSL term` and the term. 1.6.1 read them in any case, so `viewer OR editor` was a union.
- `dsl()` refuses a relation defined twice in one type, as the OpenFGA CLI does, and a type declared twice, with a `SerializationException` that names it: `Type user is defined more than once.` or `Relation viewer is defined more than once in type document.` 1.6.1 read a relation defined twice as its last definition, and a type declared twice as two type definitions.
- `TupleFilterService::filterDuplicates()` throws a `ClientException` (`ClientError::Validation`) that names the tuple, as `TupleFilterServiceInterface` now documents, for a write whose tuple is also deleted when no delete of it carries the write's condition, and for two writes of one tuple whose conditions differ. 1.6.1 returned both. This is the check behind the `Failure` that `writeTuples()` returns for those requests (see Fixed); a class of your own that calls `filterDuplicates()` must catch it.
- `AssertionInterface::getContext()` is documented as returning `array<array-key, mixed>|null`, and in the `type_definitions` shapes of `AuthorizationModelInterface::jsonSerialize()` and `AuthorizationModelsInterface::jsonSerialize()` each type definition's `relations` is documented as required and `array<string, mixed>|stdClass`, which is what they have always returned; 1.6.1 documented `array<string, mixed>|null` and an optional `array<string, mixed>`.

### Fixed

- `ModelService::getLatestModel()` threw an `Error` against the SDK's own repository. It now returns the store's newest model, and a `Failure` when asked about a store other than the one its repository serves.
- `BatchCheckSingleResult::getError()` always returned `null`, so a check that failed inside `batchCheck()`, for example one naming a relation the model does not define, looked like a check with no answer. It now returns the server's error as a `CheckError`: read the text with `getMessage()` and the code with `getInputError()` or `getInternalError()`.
- `AssertionService::getAssertionStatistics()` returned a `Failure` with the SDK's own assertion repository, because it read that repository's response as a collection, and its coverage figures were placeholders. It now lists the object types and relations the assertions cover and, when the service has a model repository (a new optional constructor argument), the share of the model's relations they cover. A store other than the one the service was built for is a `Failure`.
- `ModelService::cloneModel()` threw an `Error` with the SDK's own model repository, because it read that repository's response as a model. It now reads the response, and returns a `Failure` when the response holds no model.
- `dsl()` and `Transformer::fromDsl()` read public access, such as `[user, user:*]`, as a type named `user:*`, which the server rejects. They now produce a wildcard reference (`{"type": "user", "wildcard": {}}`). `Transformer::toDsl()` wrote a wildcard reference as the bare type and now writes `user:*`.
- `readAssertions()` returned `['raw' => '']` in place of each stored assertion's context, so writing back the assertions it returned replaced every context. It now returns the context as stored.
- `createAuthorizationModel()` with conditions sends the conditions, and each condition's parameters, as maps keyed by name. 1.6.1 sent them as lists, and the server refused the model.
- `getAuthorizationModel()` and `listAuthorizationModels()` read a model that has conditions. In 1.6.1 they failed with a `SerializationException`.
- `readTuples()`, `listTupleChanges()`, and `readAssertions()` read tuples that carry a condition, and so do the methods built on them: `tupleExists()`, `getTupleStatistics()`, `executeAssertions()`, and `getAssertionStatistics()`. In 1.6.1 the first three failed with a `SerializationException`.
- `readTuples()` given only a store sends `{}` and returns every tuple. 1.6.1 sent `[]`, and the server refused it.
- An empty context is sent as `{}`, so an assertion read with an empty context can be written back, and a context whose keys are all numeric is read. Only the top level of a context keeps its shape: an empty object nested inside a context, or a nested object whose keys are the integers from `0` up in order, is still written back as a list.
- 1.6.1's `dsl()` read `[user with in_region]` as a type named `user with in_region` and left the `condition` blocks out of the model, and its `AuthorizationModel::dsl()` left out the model's conditions. Both now handle conditions (see Added).
- A model with a relation named `relations`, or a condition named `conditions`, is read whole. 1.6.1 read the definition of a relation named `relations` in place of the type's relations, so a type whose `relations` relation was `[user]` came back with a single relation, named `this`. It read a condition named `conditions` in place of the model's conditions, and failed with a `SerializationException`.
- `GetAuthorizationModelResponse::fromResponse()` and `ListAuthorizationModelsResponse::fromResponse()`, given a schema validator of your own, read computed, tuple-to-userset, and difference relations and `directly_related_user_types`, because they now register those schemas themselves. 1.6.1 threw a `SerializationException` unless the validator already held them, as the `Client`'s does. `Transformer::fromDsl()` registers them on the validator you give it too, so a bare `new SchemaValidator` reads a model, where 1.6.1 threw `Item type is not defined for OpenFGA\Models\AuthorizationModel`.
- `Assertion::fromArray()` and `BatchCheckItem::fromArray()` keep a condition given as an array (`{name, context}`), so each reads back the conditions of the contextual tuples in its own `jsonSerialize()` output. 1.6.1's `Assertion::fromArray()` skipped a contextual tuple whose condition was an array, and dropped the condition of one whose condition was an object. Its `BatchCheckItem::fromArray()` kept a condition only when it was a `ConditionInterface` object, on the checked tuple and on contextual tuples alike, and dropped any other. A condition that `BatchCheckItem::fromArray()` cannot read, such as one without a name, is ignored on the checked tuple, which is read without it, as 1.6.1 did, since that condition is never sent. A contextual tuple with such a condition is skipped, where 1.6.1 kept the tuple without it. `BatchCheckItem::toArray()` writes contextual tuples as arrays, conditions included, so `fromArray()` reads back what `toArray()` writes; 1.6.1 wrote `TupleKey` objects there, which its `fromArray()` skipped. `BatchCheckItem::fromArray()` also reads a `context` given as an array, as `json_decode($json, true)` gives it, where 1.6.1 dropped it.
- `writeTuples()` sends a delete once when you give it more than once for the same user, relation, and object, whatever conditions the copies carry, since a delete is sent without one; the first is kept. 1.6.1 kept copies with different conditions and sent each, and OpenFGA refuses a request that names one tuple twice in its deletes. A write is still dropped when a delete of its tuple carries the same condition, and a write given twice with the same condition is sent once. `writeTuples()` refuses a write whose tuple is also deleted when no delete of it carries the write's condition, and two writes of one tuple whose conditions differ. In transactional and non-transactional mode alike, it returns a `Failure` with a `ClientException` (`ClientError::Validation`) that names the tuple and sends nothing, and the write helpers throw that exception. 1.6.1 sent both, which the server refuses in one request with a 400.
- `AuthorizationModel::dsl()` and `Transformer::toDsl()` write every operand that is itself a union, intersection, or difference in parentheses, so each level holds one kind of operator, as the OpenFGA CLI requires, and `dsl()` reads the text back as the same model: `a but not (b but not c)`, `a or (b but not c)`, `a or (b or c)`. 1.6.1 left a difference, and an operator nested in the same operator, without parentheses: it wrote `a but not b but not c`, which reads back as `(a but not b) but not c`; `a or b but not c`, which the CLI refuses; and `a or b or c`, which reads back as a single union.
- A `SerializationException` (`SerializationError::InvalidItemType`) from `SchemaValidator` or `ValidationService` names the property, the class, the type expected, and the type found, such as `Invalid item type for user in OpenFGA\Models\TupleKey: expected string, got null`. 1.6.1 filled these in only for a property of the wrong type in `SchemaValidator`, and left placeholders such as `%property%` unfilled in the rest. The type found is named as `get_debug_type()` names it (`int`, `null`, or a class name), where 1.6.1 used `gettype()` (`integer`, `NULL`). The exception's `context()` changed with the message: `SchemaValidator` no longer sets `type`, `format`, or `value`, and `ValidationService` sets `actual_type` where 1.6.1 set `actual`, no longer sets `format`, and always sets `property`, `className`, and `path`. Read the type found from `actual_type` in both.
- `AuthorizationModel::jsonSerialize()` leaves out `conditions` when the model has none, so `json_encode()` of a model that `dsl()` built from DSL without conditions no longer writes `"conditions":[]`, a list where the API takes an object. 1.6.1 wrote `"conditions":[]` for an empty conditions collection, and `dsl()` gave every model one.
- `TypeDefinition::jsonSerialize()` keeps the metadata of a type named `user`, so `createAuthorizationModel()` accepts a model whose `user` type has a relation with directly related types, such as `define manager: [user]`, built with `dsl()` or with SDK objects. 1.6.1 left out the metadata of every type named `user`, and the server refused such a model with a 400.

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
