<div align="center">
  <p><a href="https://openfga.dev"><img src="https://raw.githubusercontent.com/evansims/openfga-php/main/.github/openfga.png" width="100" /></a></p>

  <h1>OpenFGA PHP SDK</h1>

  <p>Stop writing authorization logic. Start asking questions.</p>

  <p><code>composer require evansims/openfga-php guzzlehttp/guzzle</code></p>
</div>

<p><br /></p>

## Getting started

Build your authorization integration

- [Introduction](Getting%20Started/Introduction.md)<br />
  Start here to get your first authorization check working.
- [Installation](Getting%20Started/Installation.md)<br />
  Install the SDK with an HTTP client, and configure the client for your environment.
- [Authentication](Getting%20Started/Authentication.md)<br />
  Connect with a pre-shared key or client credentials, and keep your credentials out of logs.

## Essentials

Learn the core concepts and patterns

- [Stores](Essentials/Stores.md)<br />
  Manage authorization stores for multi-tenant applications and environment separation.
- [Authorization Models](Essentials/Models.md)<br />
  Learn how to define your permission rules using OpenFGA's intuitive DSL.
- [Relationship Tuples](Essentials/Tuples.md)<br />
  Understand how to grant and revoke specific permissions between users and resources.
- [Permission Queries](Essentials/Queries.md)<br />
  Check one permission or many at once, list the objects a user can access, find the users with access, and expand relationships.
- [Assertions](Essentials/Assertions.md)<br />
  Define test cases to verify your authorization model.

## Features

Explore advanced features and patterns

- [Helper Functions](Features/Helpers.md)<br />
  Simplify your code with convenient helper functions for common authorization operations.
- [AuthZEN](Features/AuthZEN.md)<br />
  Answer AuthZEN evaluation and search requests from gateways and services with OpenFGA's experimental AuthZEN endpoints.
- [Concurrency](Features/Concurrency.md)<br />
  Write thousands of tuples quickly by splitting them into chunks, sending chunks concurrently, and handling chunks that fail.
- [Exceptions](Features/Exceptions.md)<br />
  Handling errors and exceptions in your authorization system.
- [Integration](Features/Integration.md)<br />
  Integrating OpenFGA with your existing systems and frameworks.
- [Observability](Features/Observability.md)<br />
  Trace and measure every call you make and every request the SDK sends with OpenTelemetry, or listen to its events in plain PHP.
- [Results](Features/Results.md)<br />
  Building robust applications with proper response handling using the SDK's Result pattern.
- [Retries and limits](Features/Retries.md)<br />
  Know which failures the client retries, bound how long it waits, and limit how much it reads.
