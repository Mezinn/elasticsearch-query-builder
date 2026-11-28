<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Aggregation\Aggregations;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket\BucketOrder;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket\TermsAggregation;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Metric\AvgAggregation;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Size;
use Mezinn\ElasticsearchQueryBuilder\Sort\SortOrder;

$everyOption = <<<'JSON'
    {
        "terms": {
            "field": "brand",
            "size": 20,
            "min_doc_count": 0,
            "order": [{"average_price": "desc"}, {"_key": "asc"}],
            "missing": "unknown"
        },
        "aggs": {"average_price": {"avg": {"field": "price"}}}
    }
    JSON;

it('serializes the field', function (): void {
    expect(new TermsAggregation(new Field('brand')))->toSerializeTo('{"terms": {"field": "brand"}}');
});

it('serializes every option and the sub-aggregations', function () use ($everyOption): void {
    $aggregation = new TermsAggregation(
        new Field('brand'),
        size: new Size(20),
        minDocCount: 0,
        order: [BucketOrder::byAggregation('average_price', SortOrder::Descending), BucketOrder::byKey(SortOrder::Ascending)],
        missing: 'unknown',
        aggregations: new Aggregations(['average_price' => new AvgAggregation(new Field('price'))]),
    );

    expect($aggregation)->toSerializeTo($everyOption);
});

it('copies itself with any option changed', function () use ($everyOption): void {
    $aggregation = new TermsAggregation(new Field('seller'));

    $copy = $aggregation
        ->withField(new Field('brand'))
        ->withSize(new Size(20))
        ->withMinDocCount(0)
        ->withOrder([BucketOrder::byAggregation('average_price', SortOrder::Descending), BucketOrder::byKey(SortOrder::Ascending)])
        ->withMissing('unknown')
        ->withAggregations(new Aggregations(['average_price' => new AvgAggregation(new Field('price'))]));

    expect($copy)->toSerializeTo($everyOption)
        ->and($aggregation)->toSerializeTo('{"terms": {"field": "seller"}}');
});

it('nests bucket aggregations', function (): void {
    $aggregation = new TermsAggregation(
        new Field('category'),
        aggregations: new Aggregations(['brands' => new TermsAggregation(new Field('brand'), new Size(5))]),
    );

    expect($aggregation)->toSerializeTo(<<<'JSON'
        {"terms": {"field": "category"}, "aggs": {"brands": {"terms": {"field": "brand", "size": 5}}}}
        JSON);
});

it('returns at least one bucket', function (): void {
    new TermsAggregation(new Field('brand'), new Size(0));
})->throws(ValueOutOfRangeException::class, 'The size of a terms aggregation must be positive, got 0.');

it('rejects a negative minimum document count', function (): void {
    new TermsAggregation(new Field('brand'), minDocCount: -1);
})->throws(ValueOutOfRangeException::class);

it('exposes its sub-aggregations', function (): void {
    $aggregations = new Aggregations(['average_price' => new AvgAggregation(new Field('price'))]);

    expect((new TermsAggregation(new Field('brand'), aggregations: $aggregations))->aggregations())->toBe($aggregations);
});
