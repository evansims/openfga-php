<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools;

use OpenFGA\Tools\LinkChecker;
use PHPUnit\Framework\{Exception, ExpectationFailedException};
use ReflectionClass;

use function array_values;
use function dirname;
use function file_get_contents;

require_once __DIR__ . '/../../tools/link-checker.php';

/**
 * Runs the link checker on a throwaway repository holding the given files.
 *
 * @param array<string, string> $files     The contents of each file, keyed by its relative path
 * @param list<string>          $arguments The arguments passed to the link checker
 *
 * @throws Exception                  When PHPUnit cannot run the assertion
 * @throws ExpectationFailedException When the process cannot start
 *
 * @return array{exitCode: int, output: string} The exit code and the combined output
 */
function runLinkChecker(array $files, array $arguments = ['docs/']): array
{
    $directory = TemporaryDirectories::withFiles($files);

    try {
        return ToolProcess::run(
            [PHP_BINARY, dirname(__DIR__, 2) . '/tools/link-checker.php', ...$arguments],
            $directory,
        );
    } finally {
        TemporaryDirectories::remove($directory);
    }
}

describe('link-checker.php', function (): void {
    it('reports a link destination with an unencoded space as broken', function (): void {
        $result = runLinkChecker([
            'docs/README.md' => "- [Introduction](Getting Started/Introduction.md)\n"
                . "- [Retries](Getting Started/Introduction.md#retries)\n",
            'docs/Getting Started/Introduction.md' => "# Introduction\n\n## Retries\n",
        ]);

        expect($result['exitCode'])->toBe(1);
        $problem = '(Unencoded space in the link destination; write it as %20)';

        expect($result['output'])
            ->toContain("Getting Started/Introduction.md in docs/README.md {$problem}")
            ->toContain("Getting Started/Introduction.md#retries in docs/README.md {$problem}");
    });

    it('reads a link title as a title, not as part of the destination', function (): void {
        $result = runLinkChecker([
            'docs/README.md' => "- [Store](Store.md \"Store\")\n- [Again](Store.md 'Store')\n"
                . "- [Gone](Gone.md \"Gone\")\n",
            'docs/Store.md' => "# Store\n",
        ]);

        expect($result['exitCode'])->toBe(1);
        expect($result['output'])
            ->toContain('Broken: 1')
            ->toContain('Gone.md in docs/README.md (File not found)');
        expect($result['output'])->not->toContain('Unencoded space');
    });

    it('reads a destination or a title that holds parentheses whole', function (): void {
        $result = runLinkChecker([
            'docs/README.md' => "- [Store](Store.md \"Store (old)\")\n- [Again](Store.md 'Store (old)')\n"
                . "- [Titled](Store.md (Store))\n- [Draft](Notes_(draft).md)\n"
                . "- [Section](Store.md#store \"See (store)\")\n- [Gone](Gone_(old).md \"Gone (old)\")\n",
            'docs/Store.md' => "# Store\n",
            'docs/Notes_(draft).md' => "# Notes\n",
        ]);

        expect($result['exitCode'])->toBe(1);
        expect($result['output'])
            ->toContain('Total: 6')
            ->toContain('Broken: 1')
            ->toContain('Gone_(old).md in docs/README.md (File not found)');
        expect($result['output'])->not->toContain('Unencoded space');
    });

    it('accepts the same destination with the space encoded or in angle brackets', function (): void {
        $result = runLinkChecker([
            'docs/README.md' => "- [Introduction](Getting%20Started/Introduction.md)\n"
                . "- [Retries](Getting%20Started/Introduction.md#retries)\n"
                . "- [Again](<Getting Started/Introduction.md>)\n",
            'docs/Getting Started/Introduction.md' => "# Introduction\n\n## Retries\n",
        ]);

        expect($result['output'])->toContain('Broken: 0');
        expect($result['exitCode'])->toBe(0);
    });

    it('reads a destination with parentheses nested at any depth whole', function (): void {
        $result = runLinkChecker([
            'docs/README.md' => "- [Draft](Notes_((draft)).md)\n- [Deeper](Notes_(((v2))).md#notes)\n"
                . "- [Gone](Gone_((old)).md)\n",
            'docs/Notes_((draft)).md' => "# Notes\n",
            'docs/Notes_(((v2))).md' => "# Notes\n",
        ]);

        expect($result['exitCode'])->toBe(1);
        expect($result['output'])
            ->toContain('Total: 3')
            ->toContain('Broken: 1')
            ->toContain('Gone_((old)).md in docs/README.md (File not found)');
    });

    it('reads a backslash-escaped parenthesis as part of the destination', function (): void {
        $result = runLinkChecker([
            'docs/README.md' => "- [Closed](Notes\\)draft.md)\n- [Open](Notes\\(draft.md \"Notes (draft)\")\n"
                . "- [Gone](Gone\\).md)\n",
            'docs/Notes)draft.md' => "# Notes\n",
            'docs/Notes(draft.md' => "# Notes\n",
        ]);

        expect($result['exitCode'])->toBe(1);
        expect($result['output'])
            ->toContain('Total: 3')
            ->toContain('Broken: 1')
            ->toContain('Gone\\).md in docs/README.md (File not found)');
    });

    it('reports an unencoded space as broken when the title holds parentheses', function (): void {
        $result = runLinkChecker([
            'docs/README.md' => "- [Intro](Getting Started/Introduction.md \"Introduction (start here)\")\n"
                . "- [Again](Getting Started/Introduction.md (Introduction))\n",
            'docs/Getting Started/Introduction.md' => "# Introduction\n",
        ]);
        $problem = '(Unencoded space in the link destination; write it as %20)';

        expect($result['exitCode'])->toBe(1);
        expect($result['output'])
            ->toContain('Total: 2')
            ->toContain('Broken: 2')
            ->toContain("Getting Started/Introduction.md in docs/README.md {$problem}");
        expect($result['output'])->not->toContain('start here');
    });

    it('stops with an error on a line too long to read for links', function (string $destination): void {
        $result = runLinkChecker([
            'docs/README.md' => "- [Store](Store.md)\n- [Long]{$destination}\n",
            'docs/Store.md' => "# Store\n",
        ]);

        expect($result['exitCode'])->toBe(2);
        expect($result['output'])->toContain('Could not read the Markdown links of docs/README.md (');
        expect($result['output'])->not->toContain('All links are valid');
    })->with([
        'parentheses nested 100,000 deep' => ['(' . str_repeat('(', 100000) . str_repeat(')', 100000) . ')'],
        '100,000 words' => ['(' . str_repeat('w ', 100000) . ')'],
    ]);

    it('refuses an option that needs a value but has none', function (string $message, string ...$arguments): void {
        $result = runLinkChecker(['docs/README.md' => "# Docs\n"], array_values($arguments));

        expect($result['exitCode'])->toBe(2)
            ->and($result['output'])->toContain($message);
    })->with([
        'a value after a space' => ['--format needs a value, as in --format=json', '--format', 'json', 'docs/'],
        'no value at all' => ['--output needs a value, as in --output=report.json', '--output', 'docs/'],
        'an unknown option' => ['--externel is not an option of this tool', '--externel', 'docs/'],
        'a format it does not know' => ['Invalid output format. Use: json, table', '--format=xml', 'docs/'],
        'a timeout that is no number' => ['--timeout needs a number of seconds from 1, but was given abc', '--timeout=abc'],
        'a path that does not exist' => ['guides/ does not exist', 'guides/'],
        'a report it cannot write' => ['Could not write the report to gone/report.md', '--output=gone/report.md', 'docs/'],
    ]);

    it('prints its usage with --help and checks nothing', function (): void {
        $result = runLinkChecker(['docs/README.md' => "[Gone](Gone.md)\n"], ['--help']);

        expect($result['exitCode'])->toBe(0)
            ->and($result['output'])->toStartWith('Usage: php tools/link-checker.php');
    });

    it('writes the JSON report to the file it is given', function (): void {
        $directory = TemporaryDirectories::withFiles(['docs/README.md' => "[Gone](Gone.md)\n"]);

        try {
            $result = ToolProcess::run(
                [PHP_BINARY, dirname(__DIR__, 2) . '/tools/link-checker.php', '--format=json', '--output=report.json', 'docs/'],
                $directory,
            );

            expect($result['exitCode'])->toBe(1)
                ->and($result['output'])->toBe('')
                ->and(file_get_contents($directory . '/report.json'))->toBeJson()->toContain('"broken_links": 1');
        } finally {
            TemporaryDirectories::remove($directory);
        }
    });

    it('checks every relative link of a page, whatever it is named', function (): void {
        $result = runLinkChecker([
            'docs/README.md' => "- [License](LICENSE)\n- [Request](RequestInterface.md)\n- [Throwable](API/Throwable.md)\n",
        ]);

        expect($result['exitCode'])->toBe(1)
            ->and($result['output'])->toContain('Total: 3')->toContain('Broken: 3');
    });

    it('reads a path that starts with a slash from the project root', function (): void {
        $result = runLinkChecker([
            'docs/README.md' => "- [Store](/docs/Store.md)\n- [Tuples](/docs/Store.md#tuples)\n- [Gone](/Store.md)\n",
            'docs/Store.md' => "# Store\n\n## Tuples\n",
        ]);

        expect($result['output'])->toContain('Valid: 2')->toContain('Broken: 1')
            ->toContain('/Store.md in docs/README.md (File not found)');
    });

    it('leaves out the links in code', function (): void {
        $result = runLinkChecker([
            'docs/README.md' => "`[a](a.md)`\n\n```md\n[b](b.md)\nhttps://openfga.dev/docs\n```\n\n[Again](README.md)\n",
        ]);

        expect($result['output'])->toContain('Total: 1')->toContain('Valid: 1');
    });

    it('counts each link once', function (): void {
        $result = runLinkChecker([
            'docs/README.md' => "[OpenFGA](https://openfga.dev/docs) <a href=\"https://openfga.dev/blog\">Blog</a>\n",
            'src/Store.php' => "<?php\n\n/**\n * @see https://openfga.dev/api Reference\n */\n\$link = \$text[1](\$response);\n",
        ], ['docs/', 'src/']);

        expect($result['output'])->toContain('Total: 3')->toContain('Skipped: 3');
    });

    it('accepts only the anchors GitHub gives a page, and the regions of a snippet', function (): void {
        $result = runLinkChecker([
            'docs/README.md' => "- [What](Store.md#whats-a-store)\n- [Second](Store.md#notes-1)\n- [Old](Store.md#what-s-a-store)\n"
                . "- [Region](../snippet.php#write)\n- [Comment](../snippet.php#later)\n",
            'docs/Store.md' => "# What's a store\n\n## Notes\n\n## Notes\n",
            'snippet.php' => "<?php\n\n// example: write\n// later\n// end-example: write\n",
        ]);

        expect($result['output'])->toContain('Valid: 3')->toContain('Broken: 2')
            ->toContain('Store.md#what-s-a-store in docs/README.md (Anchor not found)')
            ->toContain('../snippet.php#later in docs/README.md (Anchor not found)');
    });

    it('judges an external link by the response after its redirects', function (array $headers, int $statusCode): void {
        $checker = new LinkChecker([], [__FILE__]);
        $method = (new ReflectionClass($checker))->getMethod('finalStatusCode');

        expect($method->invoke($checker, $headers))->toBe($statusCode);
    })->with([
        'a redirect to a missing page' => [['HTTP/1.1 301 Moved Permanently', 'Location: /gone', 'HTTP/1.1 404 Not Found'], 404],
        'a page' => [['HTTP/1.1 200 OK', 'Content-Type: text/html'], 200],
        'HTTP/2' => [['HTTP/2 204'], 204],
        'no status line' => [[], 0],
    ]);
});
