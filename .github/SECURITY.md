# Security Policy

## Supported Versions

This library follows semantic versioning. Only the latest major version receives security updates.

## Reporting a Vulnerability

The OpenFGA PHP team takes security issues seriously. We appreciate your efforts to responsibly disclose your findings.

If you believe you've found a security vulnerability in the OpenFGA PHP SDK, please follow these steps:

1. **Do not disclose the vulnerability publicly**
2. **Use GitHub's private vulnerability reporting feature** at [https://github.com/evansims/openfga-php/security/advisories/new](https://github.com/evansims/openfga-php/security/advisories/new)
3. **Include details** such as:
   - A description of the vulnerability
   - Steps to reproduce with minimal code examples
   - Potential impact
   - Affected versions
   - Suggested fix (if any)

We will acknowledge receipt of your vulnerability report and send you regular updates about our progress. If you don't get a response within 48 hours, please follow up to ensure we received your report.

## Security Measures

### Dependency Security

This project employs multiple layers of dependency security:

- **Dependabot** alerts us to vulnerable dependencies and opens pull requests for Composer packages, GitHub Actions, and the Docker images our tests use
- **Composer audit** runs every week and whenever `composer.lock` changes
- **Dependency review** fails a pull request that adds a dependency with a known high or critical vulnerability
- **A software bill of materials** in CycloneDX format is attached to every release

### Code Security

We protect our codebase with:

- **Static analysis** with PHPStan and Psalm, including Psalm's taint analysis, on every pull request
- **CodeQL** scans our GitHub Actions workflows
- **Pinned workflows**: every action runs from a full commit SHA, checked on every pull request
- **Tests**: unit, integration, and contract suites run on every pull request

## Process for Handling Reports

1. Your report will be acknowledged within 48 hours
2. We will confirm the vulnerability and determine its impact
3. We will develop and test a fix in a private repository
4. We will release a patch as soon as possible, depending on complexity
5. We will publicly disclose the issue after a patch has been released

Thank you for helping keep OpenFGA PHP and our users secure!
