<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyCollectionException;
use Mezinn\ElasticsearchQueryBuilder\FieldPattern;
use Mezinn\ElasticsearchQueryBuilder\Search\Source;

it('turns the source off', function (): void {
    expect(Source::disabled()->toJsonValue())->toBeFalse();
});

it('includes and excludes fields', function (): void {
    expect(Source::filter([new FieldPattern('title'), new FieldPattern('price')], [new FieldPattern('*.internal')])->toJsonValue())
        ->toBe(['includes' => ['title', 'price'], 'excludes' => ['*.internal']])
        ->and(Source::filter([], [new FieldPattern('description')])->toJsonValue())
        ->toBe(['excludes' => ['description']]);
});

it('needs a field to include or exclude', function (): void {
    Source::filter([]);
})->throws(EmptyCollectionException::class, 'A source filter needs at least one included or excluded field.');
