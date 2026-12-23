<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools;

use FilesystemIterator;
use LogicException;
use OpenFGA\Client;
use OpenFGA\Models\Enums\Consistency;
use OpenFGA\Tests\Support\DocumentationGenerator\{Widget, WidgetSize};
use OpenFGA\Tools\{DocblockText, DocumentationGenerator};
use PHPUnit\Framework\{Assert, Exception, ExpectationFailedException};
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use RuntimeException;
use Symfony\Component\Finder\Exception\DirectoryNotFoundException;
use Twig\Error\{LoaderError, RuntimeError, SyntaxError};

use function array_keys;
use function explode;
use function file_exists;
use function file_get_contents;
use function ob_end_clean;
use function ob_start;
use function sort;
use function substr_count;

require_once __DIR__ . '/../../tools/docs/generate.php';

/**
 * Narrows a value a private method returned through reflection to an array.
 *
 * @param mixed $value The value, such as the result of ReflectionMethod::invoke()
 *
 * @throws Exception                  When PHPUnit cannot run the assertion
 * @throws ExpectationFailedException When the value is not an array
 *
 * @return array<mixed> The same value
 */
function arrayResult(mixed $value): array
{
    Assert::assertIsArray($value);

    return $value;
}

/**
 * Narrows a value a private method returned through reflection to a string.
 *
 * @param mixed $value The value, such as the result of ReflectionMethod::invoke()
 *
 * @throws Exception                  When PHPUnit cannot run the assertion
 * @throws ExpectationFailedException When the value is not a string
 *
 * @return string The same value
 */
function stringResult(mixed $value): string
{
    Assert::assertIsString($value);

    return $value;
}

/**
 * Generates the API documentation of the classes in tests/Support/DocumentationGenerator into a new directory.
 *
 * @throws DirectoryNotFoundException When the source directory does not exist
 * @throws LoaderError                When a template cannot be found
 * @throws LogicException             When the source cannot be read
 * @throws RuntimeError               When a template fails to render
 * @throws RuntimeException           When a page cannot be written
 * @throws SyntaxError                When a template does not compile
 *
 * @return string The output directory, which holds API-Index.md and the pages under
 *                Tests/Support/DocumentationGenerator
 */
function widgetDocs(): string
{
    $outputDir = TemporaryDirectories::create();

    ob_start();
    (new DocumentationGenerator(__DIR__ . '/../Support/DocumentationGenerator', $outputDir))->generate();
    ob_end_clean();

    return $outputDir;
}

/**
 * Lists the files under a directory.
 *
 * @param  string       $directory The directory, such as docs/API
 * @return list<string> Their paths relative to the directory, sorted
 */
function pageNames(string $directory): array
{
    $names = [];
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS));

    foreach ($files as $_) {
        $names[] = $files->getSubPathname();
    }

    sort($names);

    return $names;
}

describe('Documentation Generator', function (): void {
    test('method signature prints default values using PHP syntax', function (): void {
        final class DocumentationGeneratorTest
        {
            /**
             * @param string          $bar  A string with a default
             * @param array<int, int> $data A list with a default
             */
            public function foo(string $bar = 'baz', array $data = [1, 2]): void
            {
            }
        }

        $generator = new DocumentationGenerator(__DIR__, __DIR__);
        $method = (new ReflectionClass(DocumentationGeneratorTest::class))->getMethod('foo');

        $signatureMethod = (new ReflectionClass(DocumentationGenerator::class))
            ->getMethod('getMethodSignature');
        expect(stringResult($signatureMethod->invoke($generator, $method)))
            ->toContain("= 'baz'")
            ->toContain('array')
            ->toContain('[1, 2]');
    });

    test('method signature prints associative arrays with key => value syntax', function (): void {
        final class DocumentationGeneratorTestAssoc
        {
            /**
             * @param array<string, bool|string> $config A map with a default
             */
            public function foo(array $config = ['key' => 'value', 'enabled' => true]): void
            {
            }
        }

        $generator = new DocumentationGenerator(__DIR__, __DIR__);
        $method = (new ReflectionClass(DocumentationGeneratorTestAssoc::class))->getMethod('foo');

        $signatureMethod = (new ReflectionClass(DocumentationGenerator::class))
            ->getMethod('getMethodSignature');
        expect(stringResult($signatureMethod->invoke($generator, $method)))
            ->toContain("'key' => 'value'")
            ->toContain("'enabled' => true");
    });
});

describe('Documentation Generator and @internal', function (): void {
    afterEach(function (): void {
        TemporaryDirectories::removeAll();
    });

    test('an @internal class gets no page and no entry in the API index or table of contents', function (): void {
        $outputDir = widgetDocs();
        $pageDir = $outputDir . '/Tests/Support/DocumentationGenerator';
        $index = file_get_contents($outputDir . '/API-Index.md');
        $contents = file_get_contents($pageDir . '/README.md');

        expect(file_exists($pageDir . '/Widget.md'))->toBeTrue()
            ->and(file_exists($pageDir . '/WidgetCache.md'))->toBeFalse()
            ->and($index)->toContain('Widget.md')
            ->and($index)->not->toContain('WidgetCache')
            ->and($contents)->toContain('Widget.md')
            ->and($contents)->not->toContain('WidgetCache');
    });

    test('an @internal method is not listed, whether the class or its interface marks it', function (): void {
        $outputDir = widgetDocs();
        $pageDir = $outputDir . '/Tests/Support/DocumentationGenerator';
        $classPage = file_get_contents($pageDir . '/Widget.md');
        $interfacePage = file_get_contents($pageDir . '/WidgetInterface.md');

        expect($classPage)->toContain('### render')
            ->and($classPage)->not->toContain('renderUnescaped')
            ->and($classPage)->not->toContain('flush')
            ->and($classPage)->not->toContain('reset')
            ->and($interfacePage)->toContain('### render')
            ->and($interfacePage)->toContain('### reset')
            ->and($interfacePage)->not->toContain('flush');
    });

    test('interface method documentation leaves out @internal interface methods', function (): void {
        $generator = new DocumentationGenerator(__DIR__, TemporaryDirectories::create());
        $interfaceMethods = arrayResult(
            (new ReflectionClass(DocumentationGenerator::class))
                ->getMethod('getInterfaceMethodsDocumentation')
                ->invoke($generator, new ReflectionClass(Widget::class)),
        );

        expect(array_keys($interfaceMethods))->toBe(['describe', 'render', 'reset']);
    });

    test('an @internal constant or enum case is not listed', function (): void {
        $outputDir = widgetDocs();
        $pageDir = $outputDir . '/Tests/Support/DocumentationGenerator';
        $classPage = file_get_contents($pageDir . '/Widget.md');
        $enumPage = file_get_contents($pageDir . '/WidgetSize.md');

        expect($classPage)->toContain('`LABEL`')
            ->and($classPage)->not->toContain('LOG_LABEL')
            ->and($enumPage)->toContain('`Large`')
            ->and($enumPage)->toContain('`Small`')
            ->and($enumPage)->not->toContain('Probe');
    });

    test('a type naming an @internal class renders as code text, not a link', function (): void {
        $outputDir = widgetDocs();
        $pageDir = $outputDir . '/Tests/Support/DocumentationGenerator';
        $classPage = file_get_contents($pageDir . '/Widget.md');

        expect($classPage)->toContain('[`WidgetInterface`](WidgetInterface.md)')
            ->and($classPage)->toContain('`WidgetCache`')
            ->and($classPage)->not->toContain('WidgetCache.md');
    });
});

describe('Documentation Generator descriptions', function (): void {
    afterEach(function (): void {
        TemporaryDirectories::removeAll();
    });

    test('keep every line of a tag, on the interface and on the class that inherits it', function (string $page): void {
        $content = (string) file_get_contents(widgetDocs() . '/Tests/Support/DocumentationGenerator/' . $page);

        expect($content)->toContain("The HTML attributes, such as `['id' => 'sales']`, or none for the default |")
            ->and($content)->toMatch('/Escapes a value +\|/')
            ->and($content)->toMatch("/The title, or null for the widget's own +\\|/")
            ->and($content)->toContain(" — The title and the tags, or null when the widget is empty\n");
    })->with(['WidgetInterface.md', 'Widget.md']);

    test('keep every line of a constant and the marks a method opens with', function (): void {
        $content = (string) file_get_contents(widgetDocs() . '/Tests/Support/DocumentationGenerator/Widget.md');

        expect($content)->toContain('| The label shown above the widget, unless the dashboard gives it a title of its own,')
            ->and($content)->toContain('**Important:** Joins this widget with another, keeping');
    });

    test('are escaped outside code spans only, and never end a table cell early', function (): void {
        $content = (string) file_get_contents(widgetDocs() . '/Tests/Support/DocumentationGenerator/Widget.md');

        expect($content)->toContain("keeping R&amp;D's &lt;b&gt;bold&lt;/b&gt; titles.")
            ->and($content)->toContain('as in `$titles[\'sales\'] \| null`. |')
            ->and($content)->toContain('or its `id\|name` |')
            ->and($content)->toContain(' — The widgets by name &#124; or a message');
    });
});

describe('Documentation Generator entry point', function (): void {
    afterEach(function (): void {
        TemporaryDirectories::removeAll();
    });

    test('fails with the command to run when its own dependencies are not installed', function (): void {
        $root = TemporaryDirectories::withFiles([
            'tools/docs/generate.php' => (string) file_get_contents(__DIR__ . '/../../tools/docs/generate.php'),
        ]);

        $result = ToolProcess::run([PHP_BINARY, $root . '/tools/docs/generate.php'], $root);

        expect($result['exitCode'])->toBe(1)
            ->and($result['output'])->toContain("Run 'composer install --working-dir=tools/docs' in the project root first.")
            ->and($root . '/docs/API')->not->toBeDirectory();
    });

    test('refuses an argument it does not know, and prints its usage with --help', function (): void {
        $tool = __DIR__ . '/../../tools/docs/generate.php';
        $outputDir = TemporaryDirectories::create() . '/API';
        $refused = ToolProcess::run([PHP_BINARY, $tool, '--out=' . $outputDir, '--clean']);
        $help = ToolProcess::run([PHP_BINARY, $tool, '--out=' . $outputDir, '--help']);

        expect($refused['exitCode'])->toBe(1)
            ->and($refused['output'])->toContain('--clean is not an option of this tool')
            ->and($help['exitCode'])->toBe(0)
            ->and($help['output'])->toStartWith('Usage: php tools/docs/generate.php')
            ->and($outputDir)->not->toBeDirectory();
    });
});

describe('Documentation Generator pages', function (): void {
    afterEach(function (): void {
        TemporaryDirectories::removeAll();
    });

    test('write types with their unions inside generics whole and valid nullable unions', function (): void {
        $content = (string) file_get_contents(widgetDocs() . '/Tests/Support/DocumentationGenerator/Widget.md');

        expect($content)->toContain(
            '`array`&lt;`string`, `WidgetCache` &#124; [`WidgetInterface`](WidgetInterface.md)&gt; &#124; `string` — ',
        )
            ->and($content)->toContain('public function join(self|string|null $other)')
            ->and($content)->toContain(', callable $escape, ?string $title)');
    });

    test('nest every method in the table of contents and end code blocks without a blank line', function (): void {
        $content = (string) file_get_contents(widgetDocs() . '/Tests/Support/DocumentationGenerator/Widget.md');

        expect($content)->toContain("- [Methods](#methods)\n  - [`cache()`](#cache)\n  - [`describe()`](#describe)\n")
            ->and($content)->not->toContain("\n\n```\n");
    });

    test('fail the run when one cannot be written', function (): void {
        $outputDir = TemporaryDirectories::withFiles([
            'Client.md/file.md' => '',
        ]);

        $result = ToolProcess::run([
            PHP_BINARY,
            '-d',
            'display_errors=0',
            __DIR__ . '/../../tools/docs/generate.php',
            '--out=' . $outputDir,
        ]);

        expect($result['output'])->toContain('Documentation was not generated: ' . Client::class . ': Could not write ')
            ->and($result['exitCode'])->toBe(1);
    });
});

describe('Documentation Generator methods', function (): void {
    afterEach(function (): void {
        TemporaryDirectories::removeAll();
    });

    test('include the public static ones, except those PHP gives an enum', function (): void {
        $pageDir = widgetDocs() . '/Tests/Support/DocumentationGenerator';
        $enumPage = (string) file_get_contents($pageDir . '/WidgetSize.md');

        expect(file_get_contents($pageDir . '/Widget.md'))->toContain('public static function fromArray(array $data): static')
            ->and($enumPage)->toContain('public static function initial(): self')
            ->and($enumPage)->not->toMatch('/### (?:cases|from|tryFrom)$/m')
            ->and($enumPage)->not->toContain('## Constants');
    });

    test('list the exceptions they document, with every line of each description', function (): void {
        $content = (string) file_get_contents(widgetDocs() . '/Tests/Support/DocumentationGenerator/Widget.md');

        expect($content)->toContain("#### Throws\n\n"
            . "- `InvalidArgumentException` — If the name is empty &#124; or the size is &lt;unknown&gt;\n"
            . "- `LogicException`\n\n### join\n")
            ->and($content)->toContain("#### Throws\n\n- `InvalidArgumentException` — If an attribute is not one the widget knows\n")
            ->and(substr_count($content, '#### Throws'))->toBe(2);
    });

    test('take the exceptions and descriptions their own docblock lacks from the interface', function (): void {
        $content = (string) file_get_contents(widgetDocs() . '/Tests/Support/DocumentationGenerator/WidgetList.md');

        expect($content)->toContain("#### Throws\n\n- `InvalidArgumentException` — If an option is unknown\n"
            . "- `LogicException` — If the list is empty\n\n### map\n");
    });

    test('show the documented type, however complex, in tables and returns', function (): void {
        $pageDir = widgetDocs() . '/Tests/Support/DocumentationGenerator';
        $widget = (string) file_get_contents($pageDir . '/Widget.md');
        $list = (string) file_get_contents($pageDir . '/WidgetListInterface.md');

        expect($widget)->toContain("| `\$data` | `array{name: string, size?: 'large'\\|'small'}` | The stored data |")
            ->and($widget)->toContain('`array{title: string, tags: list<string>}` &#124; `null` — The title and the tags')
            ->and($widget)->toContain('| `callable(string): string` ')
            ->and($list)->toContain(
                '| `array`&lt;`string`, `list`&lt;`array{key: string, value: int\|null}`&gt;&gt; ',
            )
            ->and($list)->toContain('| `Consistency` &#124; `null` ')
            ->and($list)->toContain('`list`&lt;`T`&gt; — The results, in order');
    });

    test('show an example that ends the docblock without the end of the comment', function (): void {
        $content = (string) file_get_contents(widgetDocs() . '/Tests/Support/DocumentationGenerator/WidgetFeed.md');

        expect($content)->toContain("**Loading the rows again:**\n\n```php\n\$feed->reload();\n```\n");
    });

    test('name a class their file imports under another name in full in the signature', function (): void {
        $content = (string) file_get_contents(widgetDocs() . '/Tests/Support/DocumentationGenerator/WidgetListInterface.md');

        expect($content)->toContain('?' . Consistency::class . ' $freshness')
            ->and($content)->not->toContain('Freshness');
    });

    test('name a class outside the SDK in full', function (): void {
        $content = (string) file_get_contents(widgetDocs() . '/Tests/Support/DocumentationGenerator/WidgetList.md');

        expect($content)->toContain('| `$response` | `Psr\Http\Message\ResponseInterface` | The response that lists them |');
    });

    test('name the class a template of the page stands for', function (): void {
        $pageDir = widgetDocs() . '/Tests/Support/DocumentationGenerator';
        $list = (string) file_get_contents($pageDir . '/WidgetList.md');
        $interface = (string) file_get_contents($pageDir . '/WidgetListInterface.md');

        expect($list)->toContain('| `callable(Widget): bool` ')
            ->and($list)->toContain('[`Widget`](Widget.md) &#124; `null` — The widget, or null when none matches')
            ->and($interface)->toContain('| `callable(WidgetInterface): bool` ')
            ->and($interface)->toContain('[`WidgetInterface`](WidgetInterface.md) &#124; `null` — The widget');
    });
});

describe('Documentation Generator constructors', function (): void {
    afterEach(function (): void {
        TemporaryDirectories::removeAll();
    });

    test('come first on the page, under a heading the table of contents links to', function (): void {
        $content = (string) file_get_contents(widgetDocs() . '/Tests/Support/DocumentationGenerator/WidgetFeed.md');

        expect($content)->toContain("- [Methods](#methods)\n  - [Constructor](#constructor)\n  - [`reload()`](#reload)\n")
            ->and($content)->toMatch('/## Methods\n\n### Constructor\n\n```php\npublic function __construct\(.+### reload\n/s')
            ->and($content)->not->toContain('### __construct');
    });

    test('show their signature with default values', function (): void {
        $content = (string) file_get_contents(widgetDocs() . '/Tests/Support/DocumentationGenerator/WidgetFeed.md');

        expect($content)->toContain("public function __construct(\n    string \$url,\n    ?array \$options = null,\n")
            ->and($content)->toContain("    int \$limit = 25,\n")
            ->and($content)->toContain('WidgetSize $size = ' . WidgetSize::class . '::Small,')
            ->and($content)->toContain("    string ...\$tags,\n)\n```\n\nConnect a widget to its data.\n");
    });

    test('describe their promoted parameters and exceptions from their own docblock', function (): void {
        $content = (string) file_get_contents(widgetDocs() . '/Tests/Support/DocumentationGenerator/WidgetFeed.md');

        expect($content)->toContain('| `array{size?: WidgetSize, title: string}` &#124; `null` ')
            ->and($content)->toContain('| The options by name, or null for the defaults |')
            ->and($content)->toMatch('/\| `\$url` +\| `string` +\| The address of the data +\|/')
            ->and($content)->toContain("#### Throws\n\n- `InvalidArgumentException` — If the address is empty\n\n### reload\n");
    });

    test('name the constant a sensitive parameter defaults to, never its value', function (): void {
        $content = (string) file_get_contents(widgetDocs() . '/Tests/Support/DocumentationGenerator/WidgetFeed.md');

        expect($content)->toContain("    string \$token = self::TOKEN,\n    ?string \$secret = null,\n")
            ->and($content)->not->toContain('evaluated-token');
    });

    test('are left out when they are private or marked @internal', function (string $page, string $method): void {
        $content = (string) file_get_contents(widgetDocs() . '/Tests/Support/DocumentationGenerator/' . $page);

        expect($content)->toContain("- [Methods](#methods)\n  - [`{$method}()`](#{$method})\n")
            ->and($content)->not->toContain('onstructor');
    })->with([
        'private' => ['WidgetBoard.md', 'blank'],
        '@internal' => ['WidgetSession.md', 'end'],
    ]);
});

describe('Documentation Generator description structure', function (): void {
    afterEach(function (): void {
        TemporaryDirectories::removeAll();
    });

    test('keeps the paragraphs, headings, numbered lists and fenced code of a class', function (): void {
        $content = (string) file_get_contents(widgetDocs() . '/Tests/Support/DocumentationGenerator/WidgetGuide.md');

        expect($content)->toStartWith(<<<'MD'
            # WidgetGuide

            Explains how to place widgets on a dashboard.

            A dashboard holds R&amp;D's widgets, each smaller than &lt;main&gt;.

            ## Placing a widget

            Place the widget:

            1. Pick a slot, as `left|right` or &lt;none&gt;
            2. Call the board

               A slot that is taken stays as it is.

            ```php
            $board = WidgetBoard::blank();


            # The <first> slot
            $board->place($widget)
                ->in('left' | 'right');
            ```

            Any other slot is refused.

            <details>
            MD);
    });

    test('keeps the nested lists and indented code of a method', function (): void {
        $content = (string) file_get_contents(widgetDocs() . '/Tests/Support/DocumentationGenerator/WidgetGuide.md');

        expect($content)->toContain(<<<'MD'
            Place a widget in a slot.

            Note: The board refuses a slot that is taken.

            Slots:

            - Left:
              - top
              - bottom, below the fold
            - Right

            As text:

            ```
            place left
              top

            place right
            ```

            Slots stay in order.
            MD);
    });

    test('keeps the lists and paragraphs of @return and @throws', function (): void {
        $content = (string) file_get_contents(widgetDocs() . '/Tests/Support/DocumentationGenerator/WidgetGuide.md');

        expect($content)->toContain(<<<'MD'
            `bool` — whether the widget was placed:

            - true, in the slot
            - false, nowhere

            A full board places none
            MD)
            ->and($content)->toContain(<<<'MD'
                - `InvalidArgumentException` — if the slot:

                  - is &lt;unknown&gt;
                  - is taken

                  Nothing is placed then
                MD);
    });

    test('becomes line breaks in a table cell, which is one line', function (): void {
        $content = (string) file_get_contents(widgetDocs() . '/Tests/Support/DocumentationGenerator/WidgetGuide.md');

        expect($content)->toContain('| The slot, one of:<br>- left, the default side<br>- right |')
            ->and($content)->toContain(
                '| Shown when no guide fits.<br>Covers:<br>- the left &#124; right slots<br>- the header<br>`left \\| right` |',
            );
    });

    test('is left out of the indexes, which show the first paragraph', function (string $index): void {
        expect(file_get_contents(widgetDocs() . $index))->toMatch('/WidgetGuide\.md\) .*\| Explains how to place widgets on a dashboard\. +\|/');
    })->with([
        'the namespace' => ['/Tests/Support/DocumentationGenerator/README.md'],
        'the whole API' => ['/API-Index.md'],
    ]);

    test('follows the lines of the docblock', function (string $docblock, string $markdown): void {
        expect(DocblockText::format(explode("\n", $docblock)))->toBe($markdown);
    })->with([
        'a paragraph that wraps before a number' => ["Added in version\n2. It stays.", 'Added in version 2. It stays.'],
        'a list right after a paragraph' => ["Slots:\n* left\n* right\nside", "Slots:\n\n* left\n* right side"],
        'a list with blank lines between its items' => ["- left\n\n- right", "- left\n\n- right"],
        'code inside a list item' => ["- left:\n  ~~~\n  a\n  ~~~\n- right", "- left:\n\n  ~~~\n  a\n  ~~~\n\n- right"],
        'indented code at the end' => ["Run:\n\n    a\n\n      b\n\n", "Run:\n\n```\na\n\n  b\n```"],
        'indented code inside a list item' => ["- Run:\n\n      a\n\nDone", "- Run:\n\n  ```\n  a\n  ```\n\nDone"],
        'a fence the docblock never closes' => ["Run:\n```php\na", "Run:\n\n```php\na\n```"],
        'no text' => ["\n\n", ''],
    ]);
});

describe('Documentation Generator translations', function (): void {
    afterEach(function (): void {
        TemporaryDirectories::removeAll();
    });

    test('fail on a file that cannot be parsed, instead of leaving its language out', function (): void {
        $root = TemporaryDirectories::withFiles([
            'composer.json' => '{}',
            'src/README' => '',
            'translations/messages.en.yaml' => "no colon here\n",
        ]);
        $generator = new DocumentationGenerator($root . '/src', $root . '/docs/API');
        $reflection = new ReflectionClass($generator);

        expect(static fn (): mixed => $reflection->getMethod('loadTranslationData')->invoke($generator))
            ->toThrow(RuntimeException::class, 'Could not parse translation file');
    });
});

describe('Documentation Generator indexes', function (): void {
    afterEach(function (): void {
        TemporaryDirectories::removeAll();
    });

    test('cut a long description after a word and outside a code span', function (): void {
        $cut = 'Keeps the widgets of a dashboard in order, so that `first()` finds the oldest one and a call to...';

        expect(file_get_contents(widgetDocs() . '/Tests/Support/DocumentationGenerator/README.md'))->toContain("| {$cut} |");
    });
});

describe('Documentation Generator stale pages', function (): void {
    afterEach(function (): void {
        TemporaryDirectories::removeAll();
    });

    test('are removed with the directories they leave empty, and hand-written files stay', function (): void {
        $root = TemporaryDirectories::withFiles([
            'src/Language.php' => "<?php\n\nnamespace OpenFGA;\n\nenum Language\n{\n}\n",
            'out/Gadget.md' => "# Gadget\n\n## Namespace\n\n`OpenFGA`\n",
            'out/Gadgets/Alarm.md' => "# Alarm\n\n## Namespace\n\n`OpenFGA\\Gadgets`\n",
            'out/Gadgets/README.md' => "# Gadgets\n\n**Total Components:** 1\n",
            'out/Notes/Upgrading.md' => "# Upgrading\n\nWritten by hand.\n",
            'out/diagram.svg' => '<svg/>',
        ]);

        $result = ToolProcess::run([
            PHP_BINARY,
            __DIR__ . '/../../tools/docs/generate.php',
            "--src={$root}/src",
            "--out={$root}/out",
        ]);

        expect($result['exitCode'])->toBe(0)
            ->and($result['output'])->toContain('Removed Gadget.md: ')
            ->and($result['output'])->toContain('Removed Gadgets/Alarm.md: ')
            ->and($result['output'])->toContain('Removed Gadgets/README.md: ')
            ->and($result['output'])->toContain('Kept Notes/Upgrading.md, which this generator did not write.')
            ->and($root . '/out/Gadget.md')->not->toBeFile()
            ->and($root . '/out/Gadgets')->not->toBeDirectory()
            ->and($root . '/out/Notes/Upgrading.md')->toBeFile()
            ->and($root . '/out/diagram.svg')->toBeFile()
            ->and($root . '/out/Language.md')->toBeFile()
            ->and($root . '/out/README.md')->toBeFile()
            ->and($root . '/out/API-Index.md')->toBeFile();
    });

    test('stay when the run fails', function (string $source, string $message): void {
        $root = TemporaryDirectories::withFiles([
            'src/Gadget.php' => $source,
            'out/Gadget.md' => "# Gadget\n\n## Namespace\n\n`OpenFGA`\n",
        ]);

        $result = ToolProcess::run([
            PHP_BINARY,
            __DIR__ . '/../../tools/docs/generate.php',
            "--src={$root}/src",
            "--out={$root}/out",
        ]);

        expect($result['output'])->toContain($message)
            ->and($result['exitCode'])->toBe(1)
            ->and($root . '/out/Gadget.md')->toBeFile();
    })->with([
        'a class that cannot be loaded' => [
            "<?php\n\nnamespace OpenFGA;\n\nfinal class Gadget\n{\n}\n",
            'Could not load OpenFGA\Gadget from ',
        ],
        'no class at all' => ["<?php\n", 'Found no class in '],
    ]);

    test('match every page under docs/API today', function (): void {
        $outputDir = TemporaryDirectories::create();
        ToolProcess::run([PHP_BINARY, __DIR__ . '/../../tools/docs/generate.php', '--out=' . $outputDir]);

        expect(pageNames(__DIR__ . '/../../docs/API'))->toBe(pageNames($outputDir));
    });
});

describe('Documentation Generator section pages', function (): void {
    test('link back to the API index from any depth', function (string $directory, string $index): void {
        $generator = new DocumentationGenerator(__DIR__, __DIR__);
        $reflection = new ReflectionClass(DocumentationGenerator::class);
        $breadcrumb = stringResult($reflection->getMethod('generateBreadcrumb')->invoke($generator, $directory));
        $content = stringResult(
            $reflection->getMethod('generateReadmeContent')->invoke($generator, 'Section', $breadcrumb, [], $directory),
        );

        expect($breadcrumb)->toStartWith("[API Documentation]({$index})")
            ->and($content)->toContain("[← Back to API Documentation]({$index})");
    })->with([
        'one level down' => ['Models', '../README.md'],
        'two levels down' => ['Models/Collections', '../../README.md'],
        'three levels down' => ['AuthZen/Models/Enums', '../../../README.md'],
    ]);
});

describe('Documentation Generator parameter types', function (): void {
    test('come from the @param tag that names the parameter', function (string $docComment, ?string $type): void {
        $parameterType = (new ReflectionClass(DocumentationGenerator::class))
            ->getMethod('extractParamTypeFromDocComment');

        expect($parameterType->invoke(new DocumentationGenerator(__DIR__, __DIR__), $docComment, 'user'))->toBe($type);
    })->with([
        'a plain type' => ["/**\n * @param string \$user The user\n */", 'string'],
        'a generic type' => ["/**\n * @param array<string, mixed> \$user The user\n */", 'array<string, mixed>'],
        'a union type' => ["/**\n * @param int | string \$user The user\n */", 'int | string'],
        'a tag after another parameter' => ["/**\n * @param int \$id The ID\n * @param string \$user The user\n */", 'string'],
        'a tag after a longer name with the same start' => [
            "/**\n * @param int \$userId The ID\n * @param string \$user The user\n */",
            'string',
        ],
        'only a longer name with the same start' => ["/**\n * @param int \$userId The ID\n */", null],
        'only another parameter that mentions it' => ["/**\n * @param int \$id The ID of \$user\n */", null],
        'a second tag on the same line' => ['/** @param int $id @param string $user */', null],
        'no docblock' => ['', null],
    ]);
});

describe('Documentation Generator @internal detection', function (): void {
    test('finds @internal as a tag at the start of a docblock line', function (
        string | false $docComment,
        bool $internal,
    ): void {
        $isInternal = (new ReflectionClass(DocumentationGenerator::class))->getMethod('isInternal');

        expect($isInternal->invoke(new DocumentationGenerator(__DIR__, __DIR__), $docComment))->toBe($internal);
    })->with([
        'a tag line' => ["/**\n * Summary.\n *\n * @internal\n */", true],
        'a tag line with a reason' => ["/**\n * @internal Only the SDK calls this\n */", true],
        'a one-line docblock' => ['/** @internal */', true],
        'no docblock' => [false, false],
        'a docblock without the tag' => ["/**\n * Summary.\n */", false],
        'the word in prose' => ["/**\n * Not @internal, despite the name.\n */", false],
        'an inline tag' => ["/**\n * See {@internal the notes}.\n */", false],
        'a longer tag name' => ["/**\n * @internalized\n */", false],
    ]);
});
