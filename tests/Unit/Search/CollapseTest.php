<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Exception\DuplicateKeyException;
use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyValueException;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\FieldPattern;
use Mezinn\ElasticsearchQueryBuilder\Search\Collapse;
use Mezinn\ElasticsearchQueryBuilder\Search\InnerHits;
use Mezinn\ElasticsearchQueryBuilder\Search\Source;
use Mezinn\ElasticsearchQueryBuilder\Size;
use Mezinn\ElasticsearchQueryBuilder\Sort\FieldSort;
use Mezinn\ElasticsearchQueryBuilder\Sort\SortOrder;

$everyOption = <<<'JSON'
    {
        "field": "brand",
        "inner_hits": [
            {"name": "cheapest", "size": 3, "from": 0, "sort": [{"price": {"order": "asc"}}], "_source": {"includes": ["title", "price"]}},
            {"name": "newest", "sort": [{"created_at": {"order": "desc"}}], "_source": false}
        ],
        "max_concurrent_group_searches": 4
    }
    JSON;

$innerHits = static fn(): array => [
    new InnerHits(
        'cheapest',
        new Size(3),
        0,
        [new FieldSort(new Field('price'))],
        Source::filter([new FieldPattern('title'), new FieldPattern('price')]),
    ),
    new InnerHits('newest', sort: [new FieldSort(new Field('created_at'), SortOrder::Descending)], source: Source::disabled()),
];

it('serializes the field', function (): void {
    expect(new Collapse(new Field('brand')))->toSerializeTo('{"field": "brand"}');
});

it('serializes every option', function () use ($everyOption, $innerHits): void {
    expect(new Collapse(new Field('brand'), $innerHits(), 4))->toSerializeTo($everyOption);
});

it('copies itself with any option changed', function () use ($everyOption, $innerHits): void {
    $collapse = new Collapse(new Field('seller'));

    expect($collapse->withField(new Field('brand'))->withInnerHits($innerHits())->withMaxConcurrentGroupSearches(4))
        ->toSerializeTo($everyOption)
        ->and($collapse)->toSerializeTo('{"field": "seller"}');
});

it('copies inner hits with any option changed', function (): void {
    $innerHits = new InnerHits('top');

    $copy = $innerHits
        ->withName('cheapest')
        ->withSize(new Size(3))
        ->withFrom(0)
        ->withSort([new FieldSort(new Field('price'))])
        ->withSource(Source::filter([new FieldPattern('title'), new FieldPattern('price')]));

    expect($copy)->toSerializeTo(<<<'JSON'
        {"name": "cheapest", "size": 3, "from": 0, "sort": [{"price": {"order": "asc"}}], "_source": {"includes": ["title", "price"]}}
        JSON)
        ->and($innerHits)->toSerializeTo('{"name": "top"}');
});

it('needs a distinct name for each inner hits', function (): void {
    new Collapse(new Field('brand'), [new InnerHits('top'), new InnerHits('top')]);
})->throws(DuplicateKeyException::class, '"top" is already in the inner hits of the collapse.');

it('rejects an empty name or a negative offset of inner hits', function (string $name, ?int $from, string $exception): void {
    expect(static fn(): InnerHits => new InnerHits($name, from: $from))->toThrow($exception);
})->with([
    ['', null, EmptyValueException::class],
    ['top', -1, ValueOutOfRangeException::class],
]);

it('runs at least one group search at a time', function (): void {
    new Collapse(new Field('brand'), maxConcurrentGroupSearches: 0);
})->throws(ValueOutOfRangeException::class);
