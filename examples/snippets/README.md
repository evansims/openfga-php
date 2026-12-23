# Snippets

The code in the guides under `docs/` lives in these files, so the integration suite can run every block you read.

## Embedding a snippet

Link to the file from a guide, on a line of its own:

```markdown
[Snippet](../../examples/snippets/tuples-basic.php)
```

To embed one part of a file, put it between `// example: name` and `// end-example: name` comments:

```php
// example: write
write(
    tuples: tuple('user:anne', 'viewer', 'document:planning-doc'),
    client: $client,
    store: $storeId,
    model: $modelId,
);
// end-example: write
```

Then add the name to the link:

```markdown
[Snippet](../../examples/snippets/tuples-basic.php#write)
```

`tools/llms-generator.php` copies snippets into `llms.txt` with the same links, so run `composer --no-plugins docs:update` after you change one it uses.

`#intro` embeds everything before the file's first region, such as its `use` statements. Mark a file that has one with an `// intro` comment, so the link check finds it.

`composer --no-plugins docs:wiki` replaces each link with the code when it publishes the guides to the wiki, and `composer --no-plugins docs` checks that every link and region resolves.

## Testing a snippet

`tests/Integration/SnippetsTest.php` runs each snippet against the integration services, with `FGA_API_URL`, `FGA_STORE_ID`, and `FGA_MODEL_ID` set, and fails on a PHP error or a non-zero exit. For some snippets it also checks what they print. Add a new snippet to the testing strategy in `tests/Integration/SnippetCoverageReportTest.php` too.
