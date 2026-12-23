# Documentation Generator

Generates the API reference from the OpenFGA PHP SDK source code.

## Requirements

- PHP 8.3 or higher
- Composer

## Installation

Install the generator's dependencies from the project root. Without them it fails:

```bash
composer install --working-dir=tools/docs
```

## Usage

From the project root, regenerate the API reference and `llms.txt`, and lint the docs:

```bash
composer docs:update
```

Or run the generator alone:

```bash
php tools/docs/generate.php [--src=path/to/src] [--out=path/to/output] [--clean]
```

**Options:**
- `--src`: Override the default source directory (defaults to `src/` in the project root)  
- `--out`: Override the default output directory (defaults to `docs/API/` in the project root)  
- `--clean`: Remove existing output directory before generating new files, so pages of deleted classes go too

**Example with clean regeneration:**
```bash
php tools/docs/generate.php --clean
```

The run fails when a page cannot be generated or written.

## Customizing the Output

You can customize the output by editing the Twig templates: `documentation.twig` for a class page, and `api-toc.twig` for a namespace page and the index.

## How It Works

The documentation generator:

1. Scans all PHP files in the `src/` directory
2. Uses PHP's Reflection API to extract class and method information
3. Generates Markdown files in a directory structure that matches the namespace structure
4. Links related classes to each other
5. Writes a `README.md` for each namespace and the index, `API-Index.md`

## Output

The generated documentation will be placed in the `docs/API/` directory, with the following structure:

```text
docs/
  API/
    API-Index.md
    Client.md
    README.md
    Models/
      README.md
      Assertion.md
      AuthorizationModel.md
      # ... and so on
```

Each class page contains:

- Class description (from docblock)
- Namespace information
- Link to the source file
- Implemented interfaces and related classes
- Constants, enum cases and message translations
- Public methods with:
  - Method signature
  - Description (from docblock)
  - Examples (from docblock)
  - Parameters with types and descriptions
  - Return type and description

## License

This tool is part of the OpenFGA PHP SDK and is distributed under the same license.
