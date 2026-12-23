<?php

declare(strict_types=1);

namespace OpenFGA\Tools;

use Exception;
use FilesystemIterator;
use OpenFGA\Tools\Wiki\{MarkdownLinks, Snippets, WikiPages};
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

use function array_key_exists;
use function array_slice;
use function dirname;
use function strlen;

// Load Composer autoloader from project root
$autoloader = __DIR__ . '/../vendor/autoload.php';

if (! file_exists($autoloader)) {
    fwrite(STDERR, "Error: Run 'composer install' in the project root first.\n");

    exit(1);
}

require_once $autoloader;

require_once __DIR__ . '/CommandLine.php';

require_once __DIR__ . '/wiki/load.php';

/**
 * Writes llms.txt, the index of the documentation for AI assistants, in the format of https://llmstxt.org.
 *
 * Every page under docs/API is linked, so run tools/docs/generate.php first.
 */
final readonly class LlmsGenerator
{
    /**
     * The docs/API folders an application developer works with, in the order they are listed.
     *
     * Every other folder goes under the Optional heading, so a new one is linked without a change here.
     */
    private const array APPLICATION_FOLDERS = [
        '',
        'Authentication',
        'AuthZen',
        'AuthZen/Models',
        'AuthZen/Models/Collections',
        'AuthZen/Models/Enums',
        'Models',
        'Models/Collections',
        'Models/Enums',
        'Results',
        'Exceptions',
        'Observability',
        'Events',
    ];

    private const string WIKI = 'https://github.com/evansims/openfga-php/wiki/';

    private string $docsDir;

    private string $outputFile;

    private string $projectRoot;

    private Snippets $snippets;

    public function __construct(string $projectRoot)
    {
        $this->projectRoot = rtrim($projectRoot, '/');
        $this->docsDir = $this->projectRoot . '/docs';
        $this->outputFile = $this->projectRoot . '/llms.txt';
        $this->snippets = new Snippets($this->projectRoot . '/examples/snippets');
    }

    /**
     * @throws RuntimeException When docs/README.md, a snippet or an API page cannot be read, or llms.txt cannot be written
     */
    public function generate(): void
    {
        echo "Generating llms.txt for LLM consumption...\n";

        $content = $this->buildLlmsFriendlyContent();

        $result = file_put_contents($this->outputFile, $content);

        if (false === $result) {
            throw new RuntimeException('Failed to write llms.txt file');
        }

        echo 'Successfully generated llms.txt (' . number_format(strlen($content)) . " bytes)\n";
    }

    /**
     * Point a link of docs/README.md at the wiki page of the file it names.
     *
     * @param string $destination The destination as written, for example Getting%20Started/Introduction.md
     */
    private static function wikiDestination(string $destination): string
    {
        if (1 !== preg_match('/^([^:#]+\.md)(#.*)?$/', $destination, $matches)) {
            return $destination;
        }

        return self::WIKI . WikiPages::name(rawurldecode($matches[1])) . ($matches[2] ?? '');
    }

    /**
     * Adjust markdown header levels to maintain proper hierarchy in unified document.
     *
     * @param  string $content   The markdown content to adjust
     * @param  int    $baseLevel The base level to start headers at (for example 3 means H1 becomes H4)
     * @return string Content with adjusted header levels
     */
    private function adjustHeaderLevels(string $content, int $baseLevel): string
    {
        // Convert headers to maintain proper hierarchy
        // H1 (#) becomes H(baseLevel+1), H2 (##) becomes H(baseLevel+2), etc.

        $lines = explode("\n", $content);
        $adjustedLines = [];

        foreach ($lines as $line) {
            if (1 === preg_match('/^(#{1,6})\s(.+)$/', $line, $matches)) {
                $currentLevel = strlen($matches[1]);
                $headerText = $matches[2];

                // Calculate new level: base level + current level
                $newLevel = min($baseLevel + $currentLevel, 6); // Max H6
                $newHeaderPrefix = str_repeat('#', $newLevel);

                $adjustedLines[] = "{$newHeaderPrefix} {$headerText}";
            } else {
                $adjustedLines[] = $line;
            }
        }

        return implode("\n", $adjustedLines);
    }

    /**
     * List the pages of docs/API by folder, each folder's README.md first.
     *
     * @throws RuntimeException When docs/API is missing or holds no page
     *
     * @return array<string, list<string>> The paths relative to docs/API, keyed by folder; '' is docs/API itself
     */
    private function apiPages(): array
    {
        $directory = $this->docsDir . '/API';
        $pages = [];

        if (is_dir($directory)) {
            $files = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
            );

            foreach ($files as $_) {
                $path = str_replace('\\', '/', $files->getSubPathname());

                if (str_ends_with($path, '.md')) {
                    $folder = dirname($path);
                    $pages['.' === $folder ? '' : $folder][] = $path;
                }
            }
        }

        if ([] === $pages) {
            throw new RuntimeException('docs/API holds no page. Run: php tools/docs/generate.php');
        }

        ksort($pages);

        return array_map(static function (array $paths): array {
            usort($paths, static fn (string $a, string $b): int => ['README.md' !== basename($a), $a] <=> ['README.md' !== basename($b), $b]);

            return $paths;
        }, $pages);
    }

    /**
     * Link every page of some docs/API folders, under a heading for each folder's namespace.
     *
     * @param array<string, list<string>> $pages The paths relative to docs/API, keyed by folder
     *
     * @throws RuntimeException When a page has no description
     */
    private function buildApiLinks(array $pages): string
    {
        $blocks = [];

        foreach ($pages as $folder => $paths) {
            $blocks[] = '### ' . rtrim('OpenFGA\\' . str_replace('/', '\\', $folder), '\\');
            $links = [];

            foreach ($paths as $path) {
                $name = basename($path, '.md');
                $title = 'README' === $name ? 'Overview' : $name;
                $url = self::WIKI . WikiPages::name('API/' . $path);
                $links[] = "- [{$title}]({$url}): {$this->pageDescription($path)}";
            }

            $blocks[] = implode("\n", $links);
        }

        return implode("\n\n", $blocks);
    }

    /**
     * Join the document's sections.
     *
     * @throws RuntimeException When docs/README.md, a snippet or an API page cannot be read
     */
    private function buildLlmsFriendlyContent(): string
    {
        $pages = $this->apiPages();
        $application = [];

        foreach (self::APPLICATION_FOLDERS as $folder) {
            if (array_key_exists($folder, $pages)) {
                $application[$folder] = $pages[$folder];
                unset($pages[$folder]);
            }
        }

        return implode("\n\n", [
            $this->generateHeader(),
            $this->generateGuidesSection(),
            $this->generateQuickReference(),
            "## API Reference\n\nThe helper functions have no page here; the Helper Functions guide covers them.",
            $this->buildApiLinks($application),
            '## Optional',
            $this->buildApiLinks($pages),
        ]) . "\n";
    }

    /**
     * Build the guides section from docs/README.md, which links every guide.
     *
     * @throws RuntimeException When docs/README.md cannot be read
     */
    private function generateGuidesSection(): string
    {
        $readme = file_get_contents($this->docsDir . '/README.md');

        if (false === $readme) {
            throw new RuntimeException('Failed to read docs/README.md, which links every guide');
        }

        $guides = str_replace("<br />\n  ", ': ', preg_replace('/\A.*?(?=^## )/ms', '', $readme) ?? $readme);

        return "## Guides\n\n" . trim($this->adjustHeaderLevels(MarkdownLinks::replace($guides, self::wikiDestination(...)), 1));
    }

    private function generateHeader(): string
    {
        $links = implode("  \n", [
            '**Repository:** https://github.com/evansims/openfga-php',
            '**Documentation Wiki:** https://github.com/evansims/openfga-php/wiki',
            '**OpenFGA Documentation:** https://openfga.dev/docs',
        ]) . '  ';

        return <<<MD
            # OpenFGA PHP SDK

            > An index of the OpenFGA PHP SDK's documentation for AI assistants and language models. It links every guide and every page of the API reference in the GitHub wiki, and holds a quick reference with examples to help implement fine-grained authorization in PHP applications.

            {$links}

            ## Key Information for AI Assistants

            - **Language:** PHP 8.3+
            - **Package Name:** `evansims/openfga-php`
            - **Installation:** `composer require evansims/openfga-php guzzlehttp/guzzle`, or any other PSR-18 client with PSR-7 and PSR-17 implementations in place of Guzzle
            - **Purpose:** Fine-grained authorization and relationship-based access control
            - **Architecture:** Result pattern for error handling, PSR-7/17/18 HTTP standards
            - **Testing:** `composer test` (unit, integration, contract, and tools tests; the integration tests need Docker)
            - **Documentation Generation:** `composer docs:update` regenerates the API reference and `llms.txt`, and `composer docs` checks the documentation
            MD;
    }

    /**
     * Build the quick reference, with its examples taken from examples/snippets.
     *
     * The integration suite runs those snippets. The Laravel example has no
     * application to run in, so it is the only one written here.
     *
     * @throws RuntimeException When a snippet file or region does not exist
     */
    private function generateQuickReference(): string
    {
        return rtrim($this->snippets->expand(<<<'MD'
            ## Quick Reference for AI Assistants

            ### Common Usage Patterns

            The examples share the `$client`, `$storeId`, and `$modelId` set up here. Functions such as `dsl()`, `tuple()`, and `write()` are the SDK's helpers: where an example doesn't import one, add it, as in `use function OpenFGA\{dsl, model, tuple};`.

            #### Setting Up the Client
            [Snippet](examples/snippets/queries-setup.php)

            #### Basic Authorization Check
            `allowed()` returns `false` for a denial and for a check that failed. To tell them apart, use the client's `check()`, shown under Result Pattern Usage.

            [Snippet](examples/snippets/queries-check.php#helper)

            #### Batch Authorization Checks
            `checks()` sends the checks together and returns whether each is allowed, keyed by its correlation ID.

            [Snippet](examples/snippets/queries-batch-check.php#helper)

            #### DSL Authorization Model
            `dsl()` parses the model, and `model()` creates it in the store and returns its ID.

            [Snippet](examples/snippets/models-dsl.php#dsl)

            #### Writing Relationship Tuples
            `write()` takes one tuple or a collection, and throws when the write fails.

            [Snippet](examples/snippets/tuples-basic.php#write)

            #### List Objects a User Can Access
            [Snippet](examples/snippets/queries-list-objects.php#helper)

            ### Result Pattern Usage

            The client's methods return a `Success` or `Failure` instead of throwing for expected failures.

            #### Handling a Result with Conditionals
            [Snippet](examples/snippets/queries-check.php#client)

            #### Handling a Result with Method Chaining
            [Snippet](examples/snippets/tuples-error-handling.php#error-handling)

            ### Authentication Configuration

            #### Pre-shared Key
            [Snippet](examples/snippets/authentication-pre-shared-key.php#intro)

            #### OAuth 2.0 Client Credentials
            [Snippet](examples/snippets/authentication-client-credentials.php#intro)

            ### Common Commands

            - **Install:** `composer require evansims/openfga-php guzzlehttp/guzzle`
            - **Run Tests:** `composer test`
            - **Regenerate the API reference and `llms.txt`:** `composer docs:update`
            - **Lint Code:** `composer lint`

            ### Framework Integration

            #### Laravel Service Provider
            ```php
            use OpenFGA\{Client, ClientInterface};

            // In the register() method of a service provider of your own
            $this->app->singleton(ClientInterface::class, static fn (): ClientInterface => new Client(
                url: config('openfga.url')
            ));
            ```

            The SDK has no Laravel service provider, so bind the client in one of yours.

            ### Key Architecture Concepts

            1. **Result Pattern:** Every client method that calls the API returns a `Success` or `Failure` instead of throwing for expected failures. The helpers that call the API return plain values and throw when a call fails, except `allowed()`, which returns `false`
            2. **Interface-First Design:** The client and every model, collection, request, response, and result implements an interface you can type-hint and mock
            3. **Type Safety:** Full PHP 8.3+ type hints throughout
            4. **PSR Compliance:** Uses PSR-7/17/18 for HTTP handling, with the implementations your application installs
            5. **Immutable Models:** Models are value objects that don't change once created. Collections do: `add()` changes the collection it is called on
            6. **Collection Types:** Type-safe collections for working with multiple objects
            7. **Schema Validation:** API responses are validated against JSON schemas before they become objects
            MD), "\n");
    }

    /**
     * Read the first sentence of the description an API page opens with.
     *
     * @param string $path The page relative to docs/API, for example Models/Store.md
     *
     * @throws RuntimeException When the page cannot be read or has no description
     */
    private function pageDescription(string $path): string
    {
        $page = file_get_contents("{$this->docsDir}/API/{$path}");

        if (false === $page) {
            throw new RuntimeException("Failed to read docs/API/{$path}");
        }

        foreach (explode("\n", $page) as $line) {
            if ('' === $line || str_starts_with($line, '#') || str_starts_with($line, '[API Documentation](')) {
                continue;
            }

            if (str_starts_with($line, '<details>') || str_starts_with($line, '**Total Components:**')) {
                break;
            }

            $text = html_entity_decode($line, ENT_QUOTES | ENT_HTML5);

            return 1 === preg_match('/^.+?[.!?](?=\s+[^\s\p{Ll}]|\s*$)/u', $text, $matches) ? $matches[0] : $text;
        }

        throw new RuntimeException("docs/API/{$path} has no description. Add one to the class's docblock, or for a README.md " . 'to getDirectoryDescription() in tools/docs/DocumentationGenerator.php, then run: composer docs:update');
    }
}

// CLI execution
if (PHP_SAPI === 'cli' && isset($argv[0]) && __FILE__ === realpath($argv[0])) {
    try {
        $commandLine = CommandLine::parse(array_slice($argv, 1), ['help' => null]);
        CommandLine::refusePaths($commandLine['paths']);

        if (isset($commandLine['options']['help'])) {
            echo <<<'HELP'
                Usage: php tools/llms-generator.php

                Writes llms.txt, the index of the documentation for AI assistants, from docs/README.md,
                examples/snippets/ and docs/API/. Run tools/docs/generate.php first, as composer docs:update does.

                Exit codes: 0 when llms.txt is written, 1 when it can't be.

                HELP;

            exit(0);
        }

        (new LlmsGenerator(dirname(__DIR__)))->generate();
        echo "LLMs.txt generation completed successfully!\n";
    } catch (Exception $e) {
        echo 'Error: ' . $e->getMessage() . "\n";

        exit(1);
    }
}
