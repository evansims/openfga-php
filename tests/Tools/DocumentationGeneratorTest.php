<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools;

use LogicException;
use OpenFGA\Tests\Support\DocumentationGenerator\Widget;
use OpenFGA\Tools\DocumentationGenerator;
use PHPUnit\Framework\{Assert, Exception, ExpectationFailedException};
use ReflectionClass;
use RuntimeException;
use Symfony\Component\Finder\Exception\DirectoryNotFoundException;
use Twig\Error\{LoaderError, RuntimeError, SyntaxError};

use function array_keys;
use function file_exists;
use function file_get_contents;
use function ob_end_clean;
use function ob_start;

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

        expect(array_keys($interfaceMethods))->toBe(['render', 'reset']);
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
