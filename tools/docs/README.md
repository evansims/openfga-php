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
php tools/docs/generate.php [--src=path/to/src] [--out=path/to/output]
```

**Options:**
- `--src`: Override the default source directory (defaults to `src/` in the project root)  
- `--out`: Override the default output directory (defaults to `docs/API/` in the project root)

After it has written every page, the run removes the generated pages that the source no longer has, so the output directory holds exactly the pages of `--src`. It keeps any file it didn't write, and names a Markdown one.

The run fails, and removes nothing, when a page cannot be generated or written.

## Customizing the Output

You can customize the output by editing the Twig templates: `documentation.twig` for a class page, and `api-toc.twig` for the index, `API-Index.md`. `generateReadmeContent()` in `DocumentationGenerator.php` writes the `README.md` of a namespace.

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
- The public constructor, under a Constructor heading, then the public methods, static ones included, with:
  - Signature, with default values
  - Description (from docblock)
  - Examples (from docblock)
  - Parameters with types and descriptions
  - Return type and description
  - Exceptions, with when each is thrown (from `@throws`)

A type is the documented one, such as `array{name: string}` or `callable(Store): bool`, where the docblock is more precise than the signature. On the page of a class that extends or implements a generic one, a template is replaced with the class it stands for. A class takes from its interface the types and exceptions its own docblock leaves out.

Descriptions are Markdown, and a page keeps the structure a docblock gives them: paragraphs, headings, lists, and fenced or indented code blocks. The lines of one paragraph or list item are joined. A table cell is one line, so its paragraphs and list items are separated with `<br>`. The namespace pages and `API-Index.md` show only the first paragraph of a class description, cut at 100 and 120 characters.

The default value of a `#[SensitiveParameter]` is shown as the source writes it and never evaluated, so a constant appears by its name.

Methods and constructors that are private, protected or marked `@internal`, other magic methods, and the methods PHP itself gives an enum (`cases()`, `from()` and `tryFrom()`), aren't listed.

## License

This tool is part of the OpenFGA PHP SDK and is distributed under the same license.
