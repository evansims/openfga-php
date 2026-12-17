<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools;

use OpenFGA\Tests\Support\DocumentationGenerator\Widget;
use OpenFGA\Tools\DocumentationGenerator;
use ReflectionClass;

use function array_keys;
use function file_exists;
use function file_get_contents;
use function implode;
use function ob_end_clean;
use function ob_start;
use function sys_get_temp_dir;
use function uniqid;

require_once implode(DIRECTORY_SEPARATOR, [__DIR__, '..', '..', 'tools', 'docs', 'generate.php']);

describe('Documentation Generator', function (): void {
    test('method signature prints default values using PHP syntax', function (): void {
        final class DocumentationGeneratorTest
        {
            public function foo(string $bar = 'baz', array $data = [1, 2]): void
            {
            }
        }

        $generator = new DocumentationGenerator(__DIR__, __DIR__);
        $method = (new ReflectionClass(DocumentationGeneratorTest::class))->getMethod('foo');

        $signatureMethod = (new ReflectionClass(DocumentationGenerator::class))
            ->getMethod('getMethodSignature');
        $signature = $signatureMethod->invoke($generator, $method);

        expect($signature)
            ->toContain("= 'baz'")
            ->and($signature)->toContain('array')
            ->and($signature)->toContain('[1, 2]');
    });

    test('method signature prints associative arrays with key => value syntax', function (): void {
        final class DocumentationGeneratorTestAssoc
        {
            public function foo(array $config = ['key' => 'value', 'enabled' => true]): void
            {
            }
        }

        $generator = new DocumentationGenerator(__DIR__, __DIR__);
        $method = (new ReflectionClass(DocumentationGeneratorTestAssoc::class))->getMethod('foo');

        $signatureMethod = (new ReflectionClass(DocumentationGenerator::class))
            ->getMethod('getMethodSignature');
        $signature = $signatureMethod->invoke($generator, $method);

        expect($signature)
            ->toContain("'key' => 'value'")
            ->and($signature)->toContain("'enabled' => true");
    });
});

describe('Documentation Generator and @internal', function (): void {
    beforeEach(function (): void {
        $this->outputDir = sys_get_temp_dir() . '/docs-generator-' . uniqid();
        $this->pageDir = $this->outputDir . '/Tests/Support/DocumentationGenerator';

        ob_start();
        (new DocumentationGenerator(
            implode(DIRECTORY_SEPARATOR, [__DIR__, '..', 'Support', 'DocumentationGenerator']),
            $this->outputDir,
        ))->generate();
        ob_end_clean();
    });

    afterEach(function (): void {
        DocumentationGenerator::deleteDir($this->outputDir);
    });

    test('an @internal class gets no page and no entry in the API index or table of contents', function (): void {
        $index = file_get_contents($this->outputDir . '/API-Index.md');
        $contents = file_get_contents($this->pageDir . '/README.md');

        expect(file_exists($this->pageDir . '/Widget.md'))->toBeTrue()
            ->and(file_exists($this->pageDir . '/WidgetCache.md'))->toBeFalse()
            ->and($index)->toContain('Widget.md')
            ->and($index)->not->toContain('WidgetCache')
            ->and($contents)->toContain('Widget.md')
            ->and($contents)->not->toContain('WidgetCache');
    });

    test('an @internal method is not listed, whether the class or its interface marks it', function (): void {
        $classPage = file_get_contents($this->pageDir . '/Widget.md');
        $interfacePage = file_get_contents($this->pageDir . '/WidgetInterface.md');

        expect($classPage)->toContain('### render')
            ->and($classPage)->not->toContain('renderUnescaped')
            ->and($classPage)->not->toContain('flush')
            ->and($classPage)->not->toContain('reset')
            ->and($interfacePage)->toContain('### render')
            ->and($interfacePage)->toContain('### reset')
            ->and($interfacePage)->not->toContain('flush');
    });

    test('interface method documentation leaves out @internal interface methods', function (): void {
        $interfaceMethods = (new ReflectionClass(DocumentationGenerator::class))
            ->getMethod('getInterfaceMethodsDocumentation')
            ->invoke(new DocumentationGenerator(__DIR__, $this->outputDir), new ReflectionClass(Widget::class));

        expect(array_keys($interfaceMethods))->toBe(['render', 'reset']);
    });

    test('an @internal constant or enum case is not listed', function (): void {
        $classPage = file_get_contents($this->pageDir . '/Widget.md');
        $enumPage = file_get_contents($this->pageDir . '/WidgetSize.md');

        expect($classPage)->toContain('`LABEL`')
            ->and($classPage)->not->toContain('LOG_LABEL')
            ->and($enumPage)->toContain('`Large`')
            ->and($enumPage)->toContain('`Small`')
            ->and($enumPage)->not->toContain('Probe');
    });

    test('a type naming an @internal class renders as code text, not a link', function (): void {
        $classPage = file_get_contents($this->pageDir . '/Widget.md');

        expect($classPage)->toContain('[`WidgetInterface`](WidgetInterface.md)')
            ->and($classPage)->toContain('`WidgetCache`')
            ->and($classPage)->not->toContain('WidgetCache.md');
    });
});

describe('Documentation Generator section pages', function (): void {
    test('link back to the API index from any depth', function (string $directory, string $index): void {
        $generator = new DocumentationGenerator(__DIR__, __DIR__);
        $reflection = new ReflectionClass(DocumentationGenerator::class);
        $breadcrumb = $reflection->getMethod('generateBreadcrumb')->invoke($generator, $directory);
        $content = $reflection->getMethod('generateReadmeContent')
            ->invoke($generator, 'Section', $breadcrumb, [], $directory);

        expect($breadcrumb)->toStartWith("[API Documentation]({$index})")
            ->and($content)->toContain("[← Back to API Documentation]({$index})");
    })->with([
        'one level down' => ['Models', '../README.md'],
        'two levels down' => ['Models/Collections', '../../README.md'],
        'three levels down' => ['AuthZen/Models/Enums', '../../../README.md'],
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
