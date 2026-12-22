# OpenFGA PHP SDK Tools

This directory contains comprehensive tooling for documentation quality, development, and code maintenance.

## 📊 Documentation Quality Suite

### Complete Documentation Workflow
```bash
# Full documentation quality check
composer docs

# Individual checks
php tools/docs-coverage.php   # API documentation coverage
php tools/link-checker.php    # Link validation
php tools/docs-lint.php       # Style and grammar linting
php tools/docs-metrics.php    # Generate quality dashboard
```

### Documentation Coverage Analysis

`docs-coverage.php` - Analyzes PHP source code for documentation completeness.

**Features:**
- Scans all public methods and classes
- Identifies missing @param, @return, @throws tags
- Checks for example code in complex methods
- Validates @see references
- Generates coverage reports

**Usage:**
```bash
php tools/docs-coverage.php
php tools/docs-coverage.php --format=json --min-coverage=90
```

### Link Validation

`link-checker.php` - Validates all links in documentation files.

**Features:**
- Validates HTTP/HTTPS external links
- Checks internal file references and anchors, API reference pages included
- Reports a link destination with an unencoded space, which Markdown doesn't read as a link; write it as `%20`
- Validates @see references in PHPDoc
- Parallel checking for performance

**Usage:**
```bash
php tools/link-checker.php
php tools/link-checker.php --external --timeout=30
```

### Documentation Metrics Dashboard

`docs-metrics.php` - Generates comprehensive documentation quality metrics.

**Features:**
- Documentation coverage metrics
- Content freshness analysis
- Link validation status  
- Style compliance scores
- Quality trends and insights

**Usage:**
```bash
php tools/docs-metrics.php
php tools/docs-metrics.php --format=html --output=dashboard.html
```

### Vale Documentation Linter

`docs-lint.php` - Lints documentation files for style consistency using Vale with Google and Microsoft style guides.

**Requirements:** Vale must be installed locally for `composer docs` to run. CI pins Vale 3.31.0, so use that version to get the same findings.

**Features:**
- Grammar and style checking
- Technical writing best practices
- Configurable rules for technical documentation
- Integration with popular style guides

**Usage:**
```bash
php tools/docs-lint.php
php tools/docs-lint.php docs/ src/
```

**Configuration:**
- Vale configuration: `.vale.ini`
- Style guides: `styles/` directory (Google, Microsoft)
- Focuses on important style issues while allowing technical terminology
- Minimum alert level: warning

## API Documentation Generation

### Documentation Generator

`docs/generate.php` - Generates API documentation from PHP docblocks.

`composer release <version>` runs this generator and `llms-generator.php` after it sets the version, and commits what they change under `docs/API/` and in `llms.txt` with the release, so the API reference shows the version being released. It stops before it changes anything when the generator's dependencies are missing (`composer install --working-dir=tools/docs`), and stops before the commit when a generator fails or changes any other file.

**Usage:**
```bash
composer docs:update
php tools/docs/generate.php
```

## 🔒 Security Tools

### GitHub Workflow Security Audit

`workflow-security-audit.php` - Checks that the `uses:` references written in the workflow files in `.github/workflows` (any file whose name ends in `.yml` or `.yaml`, whatever its case, dot-prefixed ones included) are pinned, so no action, reusable workflow or step image named there can change without a commit to this repository.

**Usage:**
```bash
composer security
php tools/workflow-security-audit.php --help
```

**Rules:**
- An action or reusable workflow is pinned to a 40-character lower-case commit SHA and followed by a version comment, such as `actions/checkout@<sha> # v7.0.1`
- A `docker://` image is pinned by its `sha256` digest
- A local action (`./...`) passes as it is
- The check reads lines, not YAML: it sees a reference where the word `uses` is followed by a colon on one line, and reports any such line it cannot read, such as a flow mapping. A key spelled another way (an explicit `?` key, an escape in a quoted key, an alias used as a key) is not seen

**Output:** one line per problem, `<file>:<line>: <problem>: <text>`, then `Checked <n> references in <m> workflow files: <k> problems.` The exit code is 0 with no problem, 1 with at least one problem or no workflow file to check, and 2 for any argument other than `--help`.

**Scope:** the check runs offline. It reads the workflow files and nothing else: no network access, no process, no write. It proves that a reference is pinned, not that the SHA is the version its comment names. Dependabot updates the pins and their version comments.

**Security Rationale:**
Using commit hashes instead of version tags prevents:
- Supply chain attacks where malicious code is introduced
- Tag moving attacks where attackers change what a tag points to

### SBOM

`sbom/` holds the Composer manifest and lock of the CycloneDX plugin that builds the SDK's software bill of materials. CI builds the SBOM with the locked plugin in the `Security: SBOM` workflow, and the release tool attaches that build to the GitHub release. The SBOM lists only the packages `composer require evansims/openfga-php` installs.

**Usage:**
```bash
composer install --working-dir=tools/sbom --no-interaction --no-progress
composer --working-dir=tools/sbom CycloneDX:make-sbom --omit=dev --output-format=JSON --output-file=../../sbom.cyclonedx.json ../../composer.json
```

Dependabot updates the plugin and its lock.

## Wiki Synchronization

### Wiki Sync Script

`sync-wiki.sh` - Publishes `docs/` to the GitHub wiki. It force-pushes, so run it after a release, not as part of `composer docs:update`.

`wiki.php` builds the flat wiki pages with the classes in `wiki/`: it expands the guides' snippets, rewrites each relative link against the folder of the page that holds it, and copies `wiki/navigation/_Sidebar.md` and `_Footer.md`. A link to a `docs/` page becomes that wiki page (`docs/API/Models/Store.md` becomes `API-Models-Store`), and a link to any other repository file becomes a GitHub URL at the release tag. A link to a file that doesn't exist stops the build. Then every relative link of every page, sidebar and footer included, must name a built page, and its anchor, such as `#methods` in `API-Models-Store#methods` or a link to `#methods` alone, must name a heading or an `<a id>` or `<a name>` anchor on that page, with the IDs GitHub gives headings. When one doesn't, the script prints it and stops before it clones the wiki.

The real run publishes only committed content. It stops before it builds when a file the build reads has uncommitted changes or is untracked or ignored, and lists the files: Markdown under `docs/`, `examples/snippets/`, `src/Client.php`, `tools/wiki.php`, `tools/wiki/` and `tools/release/ReleaseFiles.php`. It also stops when `wiki-repo/` exists but isn't a clone of the wiki with its own `.git` and the wiki's URL as its origin; move that directory away and the script clones a fresh one. `--dry-run` skips both checks, so you can preview uncommitted changes.

**Usage:**
```bash
composer docs:wiki                          # Build, check and force-push the wiki
./tools/sync-wiki.sh --dry-run              # Build and check in a temporary directory, then remove it
./tools/sync-wiki.sh --dry-run wiki-build   # Build and check, and keep the pages in wiki-build/
php tools/wiki.php check wiki-build         # Check pages built earlier
```

## Development Workflow

The tools integrate into the standard development workflow:

1. **Development**: Write code with proper documentation
2. **Security Check**: Run `composer security` to check that GitHub Actions workflow references are pinned
3. **Quality Check**: Run `composer lint` (PHPStan, Psalm, Rector and PHP-CS-Fixer)
4. **Documentation**: Run `composer docs` to check the documentation
5. **Regeneration**: Run `composer docs:update` to regenerate the API docs and llms.txt, then lint the docs; `composer release` regenerates them again for the release
6. **Publication**: After a release, run `composer docs:wiki` to publish `docs/` to the GitHub wiki

## Configuration Files

- `.vale.ini` - Vale documentation linter configuration
- `tools/docs/composer.json` - Documentation generator dependencies
- `tools/docs/documentation.twig` - Documentation template

## Adding New Tools

When adding new tools:

1. Create the tool in the `tools/` directory
2. Make it executable with `chmod +x`
3. Add appropriate Composer scripts
4. Document usage in this README
5. Include in relevant workflow scripts (lint, test, etc.)