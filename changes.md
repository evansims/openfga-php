[evansims/openfga-php](README.md) / Pull requests

# What each pull request did to coverage

One row per recorded push to `main`, newest first. Change is against the push before it, in percentage points.

| Date (UTC) | Pull request | Coverage after | Change | Files moved |
| :--- | :--- | ---: | ---: | :--- |
| 2026-12-23 03:54 | [#204 fix\(release\): wait for new GitHub runs and reuse SBOM builds](https://github.com/evansims/openfga-php/pull/204) | 98.0% | no change |  |
| 2026-12-23 03:35 | [#203 chore: release 1.9.0](https://github.com/evansims/openfga-php/pull/203) | 98.0% | no change |  |
| 2026-12-23 03:27 | [#202 chore: complete the API reference and llms.txt; make the docs checks able to fail](https://github.com/evansims/openfga-php/pull/202) | 98.0% | no change |  |
| 2026-12-23 03:19 | [#201 fix: model calls return a Failure; never redact the live request; correct docblocks](https://github.com/evansims/openfga-php/pull/201) | 98.0% | no change | 1 removed: [src/Client.php](tree/src/Client.php.md) no change, `src/Integration/ServiceProvider.php` removed, [src/Network/RequestRedactor.php](tree/src/Network/RequestRedactor.php.md) no change and 1 more |
| 2026-12-23 01:38 | [#200 docs: take llms.txt examples from tested snippets; correct filter and page-size docblocks](https://github.com/evansims/openfga-php/pull/200) | 98.0% | no change |  |
| 2026-12-23 01:19 | [#199 feat: item limits on listings; escape server text; correct examples](https://github.com/evansims/openfga-php/pull/199) | 98.0% | no change | [src/Helpers.php](tree/src/Helpers.php.md) no change, [src/Responses/StreamedListObjectsResponse.php](tree/src/Responses/StreamedListObjectsResponse.php.md) no change, [src/Services/StoreService.php](tree/src/Services/StoreService.php.md) no change and 1 more |
| 2026-12-23 01:16 | [#198 chore: bind example servers to localhost; steady the token leak test](https://github.com/evansims/openfga-php/pull/198) | 98.0% | no change |  |
| 2026-12-22 23:45 | [#197 chore: release 1.8.0](https://github.com/evansims/openfga-php/pull/197) | 98.0% | no change |  |
| 2026-12-22 23:40 | [#195 chore: regenerate the API reference in composer release](https://github.com/evansims/openfga-php/pull/195) | 98.0% | no change |  |
| 2026-12-22 23:35 | [#196 feat: opt-in token renewal interfaces and a client credentials scope](https://github.com/evansims/openfga-php/pull/196) | 98.0% | no change | 1 removed: [src/Authentication/ClientCredentialAuthentication.php](tree/src/Authentication/ClientCredentialAuthentication.php.md) no change, [src/Client.php](tree/src/Client.php.md) no change, [src/Network/RequestManager.php](tree/src/Network/RequestManager.php.md) no change and 2 more |
| 2026-12-22 23:32 | [#194 feat: bound responses and retry waits; drop unused network classes](https://github.com/evansims/openfga-php/pull/194) | 98.0% | no change | 3 added, 4 removed: [src/AuthZen/Requests/EvaluationRequest.php](tree/src/AuthZen/Requests/EvaluationRequest.php.md) no change, [src/Exceptions/ErrorText.php](tree/src/Exceptions/ErrorText.php.md) added, [src/Messages.php](tree/src/Messages.php.md) no change and 17 more |
| 2026-12-22 22:21 | [#193 chore: release 1.7.3](https://github.com/evansims/openfga-php/pull/193) | 98.0% | no change |  |
| 2026-12-22 22:08 | [#192 fix: harden the SDK against hostile servers and credential exposure](https://github.com/evansims/openfga-php/pull/192) | 98.0% | ▲ 0.1 | 2 added: [src/Authentication/AccessToken.php](tree/src/Authentication/AccessToken.php.md) no change, [src/Authentication/ClientCredentialAuthentication.php](tree/src/Authentication/ClientCredentialAuthentication.php.md) no change, [src/Helpers.php](tree/src/Helpers.php.md) no change and 17 more |
| 2026-12-22 22:05 | [#191 chore: tighten CI audits, port bindings and wiki sync guards](https://github.com/evansims/openfga-php/pull/191) | 97.9% | no change |  |
| 2026-12-22 21:15 | [#190 chore: drop the deprecated Rector catch-naming rule](https://github.com/evansims/openfga-php/pull/190) | 97.9% | no change |  |
| 2026-12-22 21:00 | [#189 chore\(deps-dev\): bump psalm to 7.47.0](https://github.com/evansims/openfga-php/pull/189) | 97.9% | no change |  |
| 2026-12-22 20:45 | [#187 chore\(deps-dev\): bump psalm to 7.45.0 and rector to 2.9.7](https://github.com/evansims/openfga-php/pull/187) | 97.9% | no change |  |
| 2026-12-22 20:30 | [#185 chore\(deps-dev\): bump the opentelemetry group across 1 directory with 2 updates](https://github.com/evansims/openfga-php/pull/185) | 97.9% | no change |  |
| 2026-12-22 20:24 | [#186 chore\(deps-dev\): bump guzzlehttp/promises from 2.6.2 to 3.2.0](https://github.com/evansims/openfga-php/pull/186) | 97.9% | no change |  |
| 2026-12-17 18:03 | [#183 chore: release 1.7.2](https://github.com/evansims/openfga-php/pull/183) | 97.9% | no change |  |
| 2026-12-17 18:01 | [#182 fix: merge added translation resources, and restore English on reset](https://github.com/evansims/openfga-php/pull/182) | 97.9% | no change | [src/Translation/Translator.php](tree/src/Translation/Translator.php.md) no change |
| 2026-12-17 17:50 | [#181 chore: analyse the tools tests, and read every CommonMark link destination](https://github.com/evansims/openfga-php/pull/181) | 97.9% | no change |  |
| 2026-12-17 17:36 | [#180 test: reset the translator before every test, and quiet the snippet report](https://github.com/evansims/openfga-php/pull/180) | 97.9% | no change | [src/Translation/Translator.php](tree/src/Translation/Translator.php.md) no change |
| 2026-12-17 08:27 | [#179 chore: hold the tools to the same lint standard as src](https://github.com/evansims/openfga-php/pull/179) | 97.9% | no change |  |
| 2026-12-17 08:24 | [#178 chore: silence PHPUnit notices, fit the unit suite in 128M, and pin coverlint v1.8.0](https://github.com/evansims/openfga-php/pull/178) | 97.9% | no change | [src/Observability/OpenTelemetryProvider.php](tree/src/Observability/OpenTelemetryProvider.php.md) no change |
| 2026-12-17 08:16 | [#177 docs: framework cache examples, accurate 429 guidance, and wiki anchor checks](https://github.com/evansims/openfga-php/pull/177) | 97.9% | no change |  |
| 2026-12-17 07:51 | [#176 chore: release 1.7.1](https://github.com/evansims/openfga-php/pull/176) | 97.9% | no change |  |
| 2026-12-17 07:48 | [#175 fix: name HTTP operations from the route, and describe errors with no message](https://github.com/evansims/openfga-php/pull/175) | 97.9% | no change | [src/Network/RequestManager.php](tree/src/Network/RequestManager.php.md) no change, [src/Services/HttpService.php](tree/src/Services/HttpService.php.md) no change |
| 2026-12-17 07:12 | [#174 chore: name the integration Compose project](https://github.com/evansims/openfga-php/pull/174) | 97.9% | no change |  |
| 2026-12-17 06:59 | [#173 fix: repair the wiki's links and check them before publishing](https://github.com/evansims/openfga-php/pull/173) | 97.9% | no change |  |
| 2026-12-17 06:17 | [#172 chore: release 1.7.0](https://github.com/evansims/openfga-php/pull/172) | 97.9% | no change |  |
| 2026-12-17 06:13 | [#171 chore: link the release pull request to its commit](https://github.com/evansims/openfga-php/pull/171) | 97.9% | no change |  |
| 2026-12-17 06:07 | [#170 docs: regenerate the API reference and review the 1.7.0 release notes](https://github.com/evansims/openfga-php/pull/170) | 97.9% | no change |  |
| 2026-12-17 05:47 | [#169 docs: audit every page and example for 1.7.0](https://github.com/evansims/openfga-php/pull/169) | 97.9% | no change |  |
| 2026-12-17 05:34 | [#168 fix: keep the server's details when a store is not found](https://github.com/evansims/openfga-php/pull/168) | 97.9% | no change | [src/Services/StoreService.php](tree/src/Services/StoreService.php.md) no change |
| 2026-12-17 05:07 | [#167 fix: correct nine SDK bugs found by the docs pass](https://github.com/evansims/openfga-php/pull/167) | 97.9% | ▲ 0.1 | 1 added: [src/Context/ClientResolver.php](tree/src/Context/ClientResolver.php.md) added, [src/Context/Context.php](tree/src/Context/Context.php.md) no change, [src/Helpers.php](tree/src/Helpers.php.md) no change and 3 more |
| 2026-12-17 05:00 | [#166 fix: record operation telemetry and export correct span status](https://github.com/evansims/openfga-php/pull/166) | 97.8% | ▲ 0.2 | 2 added: [src/AuthZen/AuthZen.php](tree/src/AuthZen/AuthZen.php.md) no change, [src/Client.php](tree/src/Client.php.md) no change, [src/Events/OperationCompletedEvent.php](tree/src/Events/OperationCompletedEvent.php.md) no change and 7 more |
| 2026-12-17 03:40 | [#165 fix: autoload the helpers and accept psr/http-message 2](https://github.com/evansims/openfga-php/pull/165) | 97.6% | no change |  |
| 2026-12-17 02:01 | [#164 feat: cap maxParallelRequests and add httpMaxRetryAfterWait](https://github.com/evansims/openfga-php/pull/164) | 97.6% | no change | [src/Client.php](tree/src/Client.php.md) no change, [src/Network/RequestManager.php](tree/src/Network/RequestManager.php.md) no change |
| 2026-12-17 01:53 | [#163 chore: check the docs, run the examples and stop docs:update publishing](https://github.com/evansims/openfga-php/pull/163) | 97.6% | no change |  |
| 2026-12-17 00:55 | [#162 feat: add an experimental AuthZEN client](https://github.com/evansims/openfga-php/pull/162) | 97.6% | ▲ 0.2 | 27 added: [src/AuthZen/AuthZen.php](tree/src/AuthZen/AuthZen.php.md) added, [src/AuthZen/Models/Action.php](tree/src/AuthZen/Models/Action.php.md) added, [src/AuthZen/Models/Collections/Actions.php](tree/src/AuthZen/Models/Collections/Actions.php.md) added and 26 more |
| 2026-12-16 23:54 | [#161 feat: write chunks concurrently through an HTTPlug async client](https://github.com/evansims/openfga-php/pull/161) | 97.4% | no change | [src/Network/PsrHttpClient.php](tree/src/Network/PsrHttpClient.php.md) no change, [src/Network/RequestManager.php](tree/src/Network/RequestManager.php.md) no change, [src/Repositories/HttpTupleRepository.php](tree/src/Repositories/HttpTupleRepository.php.md) no change and 1 more |
| 2026-12-16 22:14 | [#160 fix: retry refused responses, honor Retry-After and bound result-less streams](https://github.com/evansims/openfga-php/pull/160) | 97.4% | ▲ 0.1 | 1 added: [src/Messages.php](tree/src/Messages.php.md) no change, [src/Network/AbstractRetryHandler.php](tree/src/Network/AbstractRetryHandler.php.md) no change, `src/Network/BatchRequestProcessor.php` no change and 10 more |
| 2026-12-16 21:40 | [#159 feat: request parity with OpenFGA v1.23.1](https://github.com/evansims/openfga-php/pull/159) | 97.3% | ▲ 0.3 | [src/Client.php](tree/src/Client.php.md) no change, [src/Helpers.php](tree/src/Helpers.php.md) no change, [src/Repositories/HttpStoreRepository.php](tree/src/Repositories/HttpStoreRepository.php.md) no change and 6 more |
| 2026-12-16 19:40 | [#158 docs: condense the unreleased changelog](https://github.com/evansims/openfga-php/pull/158) | 97.0% | no change |  |
| 2026-12-16 18:13 | [#157 chore\(deps\): refresh the lock files, and hold the docs tool to PHP 8.3](https://github.com/evansims/openfga-php/pull/157) | 97.0% | no change |  |
| 2026-12-16 17:34 | [#156 ci: publish coverage with coverlint v1.6.0](https://github.com/evansims/openfga-php/pull/156) | 97.0% | first record |  |

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
