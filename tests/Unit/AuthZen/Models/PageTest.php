<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\AuthZen\Models;

use OpenFGA\AuthZen\Models\{Page, PageInterface};
use OpenFGA\Schemas\SchemaValidator;

describe('Page model', function (): void {
    test('implements PageInterface', function (): void {
        expect(new Page)->toBeInstanceOf(PageInterface::class);
    });

    test('returns the next token, count and total it was given', function (): void {
        $page = new Page('eyJvZmZzZXQiOjUwfQ', 50, 120);

        expect($page->getNextToken())->toBe('eyJvZmZzZXQiOjUwfQ');
        expect($page->getCount())->toBe(50);
        expect($page->getTotal())->toBe(120);
    });

    test('is an empty last page unless told otherwise', function (): void {
        $page = new Page;

        expect($page->getNextToken())->toBe('');
        expect($page->getCount())->toBe(0);
        expect($page->getTotal())->toBe(0);
        expect($page->hasMore())->toBeFalse();
    });

    test('has more results while it has a next token', function (): void {
        expect((new Page('eyJvZmZzZXQiOjUwfQ', 50))->hasMore())->toBeTrue();
        expect((new Page('', 20, 70))->hasMore())->toBeFalse();
    });

    test('is sent with every field', function (): void {
        expect(json_encode(new Page('eyJvZmZzZXQiOjUwfQ', 50, 120)))
            ->toBe('{"next_token":"eyJvZmZzZXQiOjUwfQ","count":50,"total":120}');
    });

    test('its schema requires nothing and defaults to an empty last page', function (): void {
        $schema = Page::schema();
        $properties = $schema->getProperties();

        expect($schema->getClassName())->toBe(Page::class);
        expect(array_keys($properties))->toBe(['next_token', 'count', 'total']);
        expect($properties['next_token']->type)->toBe('string');
        expect($properties['next_token']->default)->toBe('');
        expect($properties['count']->type)->toBe('integer');
        expect($properties['count']->default)->toBe(0);
        expect($properties['total']->type)->toBe('integer');
        expect($properties['total']->default)->toBe(0);

        foreach ($properties as $property) {
            expect($property->required)->toBeFalse();
        }
    });

    test('its schema is cached', function (): void {
        expect(Page::schema())->toBe(Page::schema());
    });

    test('names the API model it implements', function (): void {
        expect(Page::OPENAPI_MODEL)->toBe('PageResponse');
    });

    test('reads the wire shape back into an equal page', function (): void {
        $validator = (new SchemaValidator)->registerSchema(Page::schema());

        expect($validator->validateAndTransform(
            ['next_token' => 'eyJvZmZzZXQiOjUwfQ', 'count' => 50, 'total' => 120],
            Page::class,
        ))->toEqual(new Page('eyJvZmZzZXQiOjUwfQ', 50, 120));
        expect($validator->validateAndTransform([], Page::class))->toEqual(new Page);
    });

    test('reads a count and total sent as strings, as int64 values are', function (): void {
        $validator = (new SchemaValidator)->registerSchema(Page::schema());

        expect($validator->validateAndTransform(['next_token' => '', 'count' => '20', 'total' => '70'], Page::class))
            ->toEqual(new Page('', 20, 70));
    });
});
