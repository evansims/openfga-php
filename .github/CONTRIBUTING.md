# CONTRIBUTING

Contributions are welcome, and are accepted via pull requests.
Please review these guidelines before submitting any pull requests.

## Process

1. Fork the project
1. Create a new branch
1. Code, test, commit and push
1. Open a pull request detailing your changes

## Development Workflow

Clone your fork, then install the dev dependencies, including the documentation tools the linters load:

```bash
composer install
composer install --working-dir=tools/docs
```

## Running Linters

Lint your code:

```bash
composer lint
```

Lint and fix:

```bash
composer lint:fix
```

## Running Tests

Run all tests:

```bash
composer test
```

Unit tests:

```bash
composer test:unit
```

Integration tests require Docker. The containers start automatically and are removed afterwards:

```bash
composer test:integration
```

Contract tests download the OpenAPI spec and validate the SDK's models against it:

```bash
composer test:contract
```

Tools tests cover the scripts in `tools/`:

```bash
composer test:tools
```

## Documentation

After you change a public class or its docblocks, regenerate the API reference and `llms.txt`. This uses the documentation tools' dependencies, and lints the docs with [Vale](https://vale.sh), so install Vale first:

```bash
composer docs:update
```

Check the documentation's coverage, links, and style:

```bash
composer docs
```

## Releasing

Releases take two steps, because `main` only changes through pull requests.

You need an authenticated `gh` with push access to the repository, a git signing key, because tags are signed, and the documentation tools' dependencies (`composer install --working-dir=tools/docs`).

First, prepare the release. This creates a `release/X.Y.Z` branch, moves the "Unreleased" section of CHANGELOG.md under the new version, updates the version const in `Client.php`, regenerates the API reference and `llms.txt`, and opens a pull request:

```bash
composer release X.Y.Z
```

Once that pull request is merged, tag the release. This tags `origin/main`, drafts a release on GitHub, and attaches the SBOM built in CI:

```bash
composer release:tag X.Y.Z
```

The command shows the commit and asks before it pushes the tag. Where no terminal can answer, add `-- --yes`:

```bash
composer release:tag X.Y.Z -- --yes
```

Composer passes the flag on only after `--`. It answers only when the changelog's Unreleased section on `main` is empty; otherwise the command still asks, because the tag would include what is in it.

Publishing the draft is manual: review it on GitHub and publish it there. Publishing is permanent.
