<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\AuthZen\Models;

use JsonSerializable;
use OpenFGA\AuthZen\Models\{Action, EvaluationItem, EvaluationItemInterface, Resource, Subject};
use OpenFGA\Schemas\SchemaValidator;
use Override;
use stdClass;

describe('EvaluationItem model', function (): void {
    test('implements EvaluationItemInterface', function (): void {
        expect(new EvaluationItem)->toBeInstanceOf(EvaluationItemInterface::class);
    });

    test('returns the subject, action, resource and context it was given', function (): void {
        $subject = new Subject('user', 'anne');
        $action = new Action('can_read');
        $resource = new Resource('document', 'roadmap');
        $context = (object) ['ip' => '10.0.0.1'];

        $item = new EvaluationItem($subject, $action, $resource, $context);

        expect($item->getSubject())->toBe($subject);
        expect($item->getAction())->toBe($action);
        expect($item->getResource())->toBe($resource);
        expect($item->getContext())->toBe($context);
    });

    test('has nothing set unless it is given', function (): void {
        $item = new EvaluationItem;

        expect($item->getSubject())->toBeNull();
        expect($item->getAction())->toBeNull();
        expect($item->getResource())->toBeNull();
        expect($item->getContext())->toBeNull();
    });

    test('is sent with every field it sets', function (): void {
        $item = new EvaluationItem(
            subject: new Subject('user', 'anne'),
            action: new Action('can_read'),
            resource: new Resource('document', 'roadmap'),
            context: (object) ['ip' => '10.0.0.1'],
        );

        expect(json_encode($item))->toBe(
            '{"subject":{"type":"user","id":"anne"},"action":{"name":"can_read"},'
            . '"resource":{"type":"document","id":"roadmap"},"context":{"ip":"10.0.0.1"}}',
        );
    });

    test('is sent with only the fields it sets', function (): void {
        expect(json_encode(new EvaluationItem(action: new Action('can_write'))))
            ->toBe('{"action":{"name":"can_write"}}');
    });

    test('is sent as an empty object when nothing is set', function (): void {
        expect(json_encode(new EvaluationItem))->toBe('{}');
    });

    test('an empty context is sent as an empty object', function (): void {
        expect(json_encode(new EvaluationItem(context: new stdClass)))->toBe('{"context":{}}');
    });

    test('a stdClass context is sent as its properties', function (): void {
        expect(json_encode(new EvaluationItem(context: (object) ['ip' => '10.0.0.1', 'region' => 'us'])))
            ->toBe('{"context":{"ip":"10.0.0.1","region":"us"}}');
    });

    test('keeps the context object it was given when serialized', function (): void {
        $context = (object) ['ip' => '10.0.0.1'];

        expect((new EvaluationItem(context: $context))->jsonSerialize()['context'])->toBe($context);
    });

    test('a JsonSerializable context keeps its own output', function (): void {
        $context = new class implements JsonSerializable {
            #[Override]
            public function jsonSerialize(): array
            {
                return ['tenant' => 'acme', 'tier' => 'gold'];
            }
        };

        expect(json_encode(new EvaluationItem(context: $context)))
            ->toBe('{"context":{"tenant":"acme","tier":"gold"}}');
    });

    test('a context with only numeric keys is sent as an object', function (): void {
        expect(json_encode(new EvaluationItem(context: (object) ['us', 'ca'])))
            ->toBe('{"context":{"0":"us","1":"ca"}}');
    });

    test('its schema requires nothing and reads nested models', function (): void {
        $schema = EvaluationItem::schema();
        $properties = $schema->getProperties();

        expect($schema->getClassName())->toBe(EvaluationItem::class);
        expect(array_keys($properties))->toBe(['subject', 'action', 'resource', 'context']);
        expect($properties['subject']->className)->toBe(Subject::class);
        expect($properties['action']->className)->toBe(Action::class);
        expect($properties['resource']->className)->toBe(Resource::class);
        expect($properties['context']->type)->toBe('object');
        expect($properties['context']->format)->toBe('map');

        foreach ($properties as $property) {
            expect($property->required)->toBeFalse();
        }
    });

    test('its schema is cached', function (): void {
        expect(EvaluationItem::schema())->toBe(EvaluationItem::schema());
    });

    test('names the API model it implements', function (): void {
        expect(EvaluationItem::OPENAPI_MODEL)->toBe('EvaluationsItemRequest');
    });

    test('reads the wire shape back into an equal item', function (): void {
        $validator = (new SchemaValidator)
            ->registerSchema(EvaluationItem::schema())
            ->registerSchema(Subject::schema())
            ->registerSchema(Action::schema())
            ->registerSchema(Resource::schema());

        expect($validator->validateAndTransform([
            'subject' => ['type' => 'user', 'id' => 'anne'],
            'action' => ['name' => 'can_read'],
            'resource' => ['type' => 'document', 'id' => 'roadmap'],
            'context' => ['ip' => '10.0.0.1'],
        ], EvaluationItem::class))->toEqual(new EvaluationItem(
            new Subject('user', 'anne'),
            new Action('can_read'),
            new Resource('document', 'roadmap'),
            (object) ['ip' => '10.0.0.1'],
        ));
        expect($validator->validateAndTransform(['action' => ['name' => 'can_write']], EvaluationItem::class))
            ->toEqual(new EvaluationItem(action: new Action('can_write')));
    });
});
