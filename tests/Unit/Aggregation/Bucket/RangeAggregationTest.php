<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Aggregation\Aggregations;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket\BucketRange;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket\RangeAggregation;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Metric\AvgAggregation;
use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyCollectionException;
use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyValueException;
use Mezinn\ElasticsearchQueryBuilder\Exception\InvalidRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;

$everyOption = <<<'JSON'
    {
        "range": {
            "field": "price",
            "ranges": [{"key": "cheap", "to": 50}, {"key": "average", "from": 50, "to": 150}, {"key": "expensive", "from": 150}],
            "keyed": true
        },
        "aggs": {"average_rating": {"avg": {"field": "rating"}}}
    }
    JSON;

$ranges = static fn(): array => [
    new BucketRange(to: 50, key: 'cheap'),
    new BucketRange(50, 150, 'average'),
    new BucketRange(from: 150, key: 'expensive'),
];

it('serializes the field and the ranges', function (): void {
    expect(new RangeAggregation(new Field('price'), [new BucketRange(0, 9.99)]))
        ->toSerializeTo('{"range": {"field": "price", "ranges": [{"from": 0, "to": 9.99}]}}');
});

it('serializes every option and the sub-aggregations', function () use ($everyOption, $ranges): void {
    $aggregation = new RangeAggregation(
        new Field('price'),
        $ranges(),
        keyed: true,
        aggregations: new Aggregations(['average_rating' => new AvgAggregation(new Field('rating'))]),
    );

    expect($aggregation)->toSerializeTo($everyOption);
});

it('copies itself with any option changed', function () use ($everyOption, $ranges): void {
    $aggregation = new RangeAggregation(new Field('weight'), [new BucketRange(0, 1)]);

    $copy = $aggregation
        ->withField(new Field('price'))
        ->withRanges($ranges())
        ->withKeyed(true)
        ->withAggregations(new Aggregations(['average_rating' => new AvgAggregation(new Field('rating'))]));

    expect($copy)->toSerializeTo($everyOption)
        ->and($aggregation)->toSerializeTo('{"range": {"field": "weight", "ranges": [{"from": 0, "to": 1}]}}');
});

it('needs at least one range', function (): void {
    new RangeAggregation(new Field('price'), []);
})->throws(EmptyCollectionException::class, 'A range aggregation on "price" needs at least one range.');

it('copies a bucket range with any part changed', function (): void {
    $range = new BucketRange(0, 10);

    expect($range->withTo(20)->withFrom(10)->withKey('teens'))->toSerializeTo('{"key": "teens", "from": 10, "to": 20}')
        ->and($range)->toSerializeTo('{"from": 0, "to": 10}');
});

it('rejects bucket ranges without bounds or with bounds out of order', function (int|float|null $from, int|float|null $to): void {
    new BucketRange($from, $to);
})->with([[null, null], [10, 10], [20, 10]])->throws(InvalidRangeException::class);

it('rejects an empty bucket key', function (): void {
    new BucketRange(0, 10, '');
})->throws(EmptyValueException::class);
