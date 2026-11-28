<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Aggregation\Aggregations;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket\BucketOrder;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket\HistogramAggregation;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Metric\SumAggregation;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Sort\SortOrder;

$everyOption = <<<'JSON'
    {
        "histogram": {
            "field": "price",
            "interval": 50.0,
            "offset": 5.0,
            "min_doc_count": 1,
            "order": [{"_key": "desc"}],
            "keyed": true,
            "missing": 0.0
        },
        "aggs": {"stock": {"sum": {"field": "stock"}}}
    }
    JSON;

it('serializes the field and the interval', function (): void {
    expect(new HistogramAggregation(new Field('price'), 50))
        ->toSerializeTo('{"histogram": {"field": "price", "interval": 50.0}}');
});

it('serializes every option and the sub-aggregations', function () use ($everyOption): void {
    $aggregation = new HistogramAggregation(
        new Field('price'),
        50,
        offset: 5,
        minDocCount: 1,
        order: [BucketOrder::byKey(SortOrder::Descending)],
        keyed: true,
        missing: 0,
        aggregations: new Aggregations(['stock' => new SumAggregation(new Field('stock'))]),
    );

    expect($aggregation)->toSerializeTo($everyOption);
});

it('copies itself with any option changed', function () use ($everyOption): void {
    $aggregation = new HistogramAggregation(new Field('weight'), 10);

    $copy = $aggregation
        ->withField(new Field('price'))
        ->withInterval(50)
        ->withOffset(5)
        ->withMinDocCount(1)
        ->withOrder([BucketOrder::byKey(SortOrder::Descending)])
        ->withKeyed(true)
        ->withMissing(0)
        ->withAggregations(new Aggregations(['stock' => new SumAggregation(new Field('stock'))]));

    expect($copy)->toSerializeTo($everyOption)
        ->and($aggregation)->toSerializeTo('{"histogram": {"field": "weight", "interval": 10.0}}');
});

it('needs a positive interval', function (float $interval): void {
    new HistogramAggregation(new Field('price'), $interval);
})->with([0.0, -10.0, INF])->throws(ValueOutOfRangeException::class);

it('rejects an offset or a missing value that is not finite', function (?float $offset, ?float $missing): void {
    new HistogramAggregation(new Field('price'), 10, offset: $offset, missing: $missing);
})->with([[NAN, null], [null, INF]])->throws(ValueOutOfRangeException::class);
