<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Aggregation\Aggregations;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket\FiltersAggregation;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Metric\AvgAggregation;
use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyCollectionException;
use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyValueException;
use Mezinn\ElasticsearchQueryBuilder\Exception\InvalidNameException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Query\TermLevel\TermQuery;

$everyOption = <<<'JSON'
    {
        "filters": {
            "filters": {"red": {"term": {"color": {"value": "red"}}}, "blue": {"term": {"color": {"value": "blue"}}}},
            "other_bucket_key": "other"
        },
        "aggs": {"average_price": {"avg": {"field": "price"}}}
    }
    JSON;

$filters = static fn(): array => [
    'red' => new TermQuery(new Field('color'), 'red'),
    'blue' => new TermQuery(new Field('color'), 'blue'),
];

it('serializes the filters by bucket key', function (): void {
    expect(new FiltersAggregation(['red' => new TermQuery(new Field('color'), 'red')]))
        ->toSerializeTo('{"filters": {"filters": {"red": {"term": {"color": {"value": "red"}}}}}}');
});

it('serializes every option and the sub-aggregations', function () use ($everyOption, $filters): void {
    $aggregation = new FiltersAggregation(
        $filters(),
        otherBucketKey: 'other',
        aggregations: new Aggregations(['average_price' => new AvgAggregation(new Field('price'))]),
    );

    expect($aggregation)->toSerializeTo($everyOption);
});

it('copies itself with any option changed', function () use ($everyOption, $filters): void {
    $aggregation = new FiltersAggregation(['green' => new TermQuery(new Field('color'), 'green')]);

    $copy = $aggregation
        ->withFilters($filters())
        ->withOtherBucketKey('other')
        ->withAggregations(new Aggregations(['average_price' => new AvgAggregation(new Field('price'))]));

    expect($copy)->toSerializeTo($everyOption)
        ->and($aggregation)->toSerializeTo('{"filters": {"filters": {"green": {"term": {"color": {"value": "green"}}}}}}');
});

it('needs at least one filter', function (): void {
    new FiltersAggregation([]);
})->throws(EmptyCollectionException::class, 'A filters aggregation needs at least one filter.');

it('needs a key for every filter', function (array $filters): void {
    new FiltersAggregation($filters);
})->with([
    'list' => [[new TermQuery(new Field('color'), 'red')]],
    'empty' => [['' => new TermQuery(new Field('color'), 'red')]],
])->throws(InvalidNameException::class);

it('rejects an empty other bucket key', function (): void {
    new FiltersAggregation(['red' => new TermQuery(new Field('color'), 'red')], '');
})->throws(EmptyValueException::class);
