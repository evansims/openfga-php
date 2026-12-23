**Assertions can be thought of as unit tests for your permission system.** They let you define what should and shouldn't be allowed, then verify your authorization model works correctly before deploying it to production.

## Prerequisites

Before working with assertions, ensure you have the following setup:

[Snippet](../../examples/snippets/assertions-setup.php)

## What are assertions

Assertions are test cases that specify expected outcomes for permission checks. Each assertion says "user X should (or shouldn't) have permission Y on resource Z." You store them with a model and run them against it.

An assertion can carry contextual tuples: the relationships that exist for that one check. Give each assertion the tuples it needs, so it tests your model rather than whatever happens to be stored.

## Writing your first test

Let's say you're building a document management system. You want to test that owners can edit documents but viewers can't. Write the assertions with `writeAssertions()`, which stores them with the model:

[Snippet](../../examples/snippets/assertions-basic.php#quickstart)

`writeAssertions()` replaces every assertion stored for the model, so always pass the complete set.

## Running your assertions

`executeAssertions()` runs a model's stored assertions and reports what passed:

[Snippet](../../examples/snippets/assertions-basic.php#run)

It checks each assertion against the tuples in the store plus the assertion's contextual tuples, 50 assertions per request. The report holds `total`, `passed`, `failed`, `success_rate` and `results`. Each result holds the `assertion`, what was `expected`, the server's `actual` answer, whether it `passed`, and the server's `error` when it couldn't check it, such as for a relation the model doesn't define. The server's text in `error` is cut to 8 KiB and its control characters are escaped, so a line break reads `%0A` and you can print it safely. Test `failed === 0` rather than `success_rate`, which is rounded.

Pass `assertions:` to run a set without storing it, as the next examples do.

## Testing permission inheritance

Complex authorization models often have inherited permissions. Test that access flows through teams and from stronger relations to weaker ones:

[Snippet](../../examples/snippets/assertions-basic.php#inheritance)

## Testing edge cases

Test boundary conditions and special cases in your permission model:

[Snippet](../../examples/snippets/assertions-basic.php#edge-cases)

## Managing test data

As your suite grows, group assertions by role in one class, so each role's expectations sit together:

[Snippet](../../examples/snippets/assertions-test-class.php#class)

Store them and read them back with `readAssertions()`:

[Snippet](../../examples/snippets/assertions-test-class.php#reading-assertions)

## Best practices

**Start with critical paths**: test the most important permission checks first - admin access, user data privacy, billing permissions.

**Test both positive and negative cases**: don't just test what should work, test what should be blocked.

**Use realistic data**: test with actual user IDs, resource names, and permission types from your application.

**Update tests when models change**: assertions should evolve with your authorization model. Treat them like any other test suite.

**Validate before deployment**: run assertions in your CI/CD pipeline to catch permission regressions before they reach production.

**Give each assertion its own tuples**: `executeAssertions()` also sees the tuples in the store. A suite built on contextual tuples, run in a new store as the script below does, gives the same answer every time.

## CI/CD integration

Integrate assertion testing into your deployment pipeline to catch permission regressions before they reach production. These examples keep the model in `authorization-models/main.fga` and its assertions in `authorization-models/document-system.assertions.php`.

### GitHub Actions example

```yaml
# .github/workflows/authorization-tests.yml
name: Authorization Model Tests

on:
  push:
    paths:
      - "authorization-models/**"
      - "tests/authorization/**"
  pull_request:
    paths:
      - "authorization-models/**"
      - "tests/authorization/**"

jobs:
  test-authorization:
    runs-on: ubuntu-latest

    steps:
      - uses: actions/checkout@v4

      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: "8.3"

      - name: Install dependencies
        run: composer install --no-dev --optimize-autoloader

      - name: Start OpenFGA Server
        run: |
          docker run -d --name openfga \
            -p 127.0.0.1:8080:8080 \
            openfga/openfga:v1.23.1 \
            run --playground-enabled

      - name: Wait for OpenFGA
        run: |
          timeout 30 bash -c 'until curl -f http://localhost:8080/healthz; do sleep 1; done'

      - name: Run Authorization Tests
        run: php tests/authorization/run-assertions.php
        env:
          FGA_API_URL: http://localhost:8080
```

### Test runner script

The script creates a store, writes the model, runs the assertions, deletes the store, and exits with `1` when any assertion fails. Set `FGA_MODEL_FILE` and `FGA_ASSERTIONS_FILE` to read other files:

[Snippet](../../examples/snippets/assertions-test-runner.php)

### Model file example

[Snippet](../../examples/snippets/assertions-model.fga)

### Model assertions file example

[Snippet](../../examples/snippets/assertions-model-file.php)

### Integration with testing frameworks

#### PHPUnit integration

[Snippet](../../examples/snippets/assertions-phpunit.php)

### Docker Compose for local testing

[Snippet](../../examples/snippets/assertions-docker-compose.yml)

Run with: `docker compose -f docker-compose.test.yml up --build`
