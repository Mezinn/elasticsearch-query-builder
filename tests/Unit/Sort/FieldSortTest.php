<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyValueException;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Query\TermLevel\TermQuery;
use Mezinn\ElasticsearchQueryBuilder\Sort\FieldSort;
use Mezinn\ElasticsearchQueryBuilder\Sort\Missing;
use Mezinn\ElasticsearchQueryBuilder\Sort\NestedSort;
use Mezinn\ElasticsearchQueryBuilder\Sort\SortMode;
use Mezinn\ElasticsearchQueryBuilder\Sort\SortOrder;

$everyOption = <<<'JSON'
    {"variants.price": {
        "order": "desc",
        "mode": "min",
        "missing": "_last",
        "unmapped_type": "double",
        "nested": {"path": "variants", "filter": {"term": {"variants.in_stock": {"value": true}}}, "max_children": 10}
    }}
    JSON;

$nested = static fn(): NestedSort => new NestedSort(
    new Field('variants'),
    new TermQuery(new Field('variants.in_stock'), true),
    maxChildren: 10,
);

it('sorts in ascending order by default', function (): void {
    expect(new FieldSort(new Field('price')))->toSerializeTo('{"price": {"order": "asc"}}');
});

it('serializes every option', function () use ($everyOption, $nested): void {
    $sort = new FieldSort(
        new Field('variants.price'),
        SortOrder::Descending,
        mode: SortMode::Minimum,
        missing: Missing::last(),
        unmappedType: 'double',
        nested: $nested(),
    );

    expect($sort)->toSerializeTo($everyOption);
});

it('copies itself with any option changed', function () use ($everyOption, $nested): void {
    $sort = new FieldSort(new Field('price'));

    $copy = $sort
        ->withField(new Field('variants.price'))
        ->withOrder(SortOrder::Descending)
        ->withMode(SortMode::Minimum)
        ->withMissing(Missing::last())
        ->withUnmappedType('double')
        ->withNested($nested());

    expect($copy)->toSerializeTo($everyOption)
        ->and($sort)->toSerializeTo('{"price": {"order": "asc"}}');
});

it('places documents without a value first, last or as a given value', function (Missing $missing, string $json): void {
    expect(new FieldSort(new Field('price'), missing: $missing))
        ->toSerializeTo(sprintf('{"price": {"order": "asc", "missing": %s}}', $json));
})->with([
    [Missing::first(), '"_first"'],
    [Missing::last(), '"_last"'],
    [Missing::as(0), '0'],
]);

it('rejects an empty unmapped type', function (): void {
    new FieldSort(new Field('price'), unmappedType: '');
})->throws(EmptyValueException::class, 'The unmapped type must not be empty.');

it('nests nested sorts and copies them', function (): void {
    $sort = new NestedSort(new Field('offers'), nested: new NestedSort(new Field('offers.variants')));

    expect($sort)->toSerializeTo('{"path": "offers", "nested": {"path": "offers.variants"}}')
        ->and($sort->withPath(new Field('shops'))->withFilter(new TermQuery(new Field('shops.open'), true))->withMaxChildren(3)->withNested(null))
        ->toSerializeTo('{"path": "shops", "filter": {"term": {"shops.open": {"value": true}}}, "max_children": 3}');
});

it('considers at least one nested object', function (): void {
    new NestedSort(new Field('variants'), maxChildren: 0);
})->throws(ValueOutOfRangeException::class, 'The maximum number of children must be positive, got 0.');
