<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Aggregation\Aggregations;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket\CalendarInterval;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket\DateHistogramAggregation;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket\FilterAggregation;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket\NestedAggregation;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket\TermsAggregation;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Builder\BucketAggregationBuilder;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Metric\AvgAggregation;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Metric\CardinalityAggregation;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Metric\SumAggregation;
use Mezinn\ElasticsearchQueryBuilder\Exception\DuplicateKeyException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Query\TermLevel\TermQuery;
use Mezinn\ElasticsearchQueryBuilder\Size;

it('nests aggregations level by level', function (): void {
    $aggregation = BucketAggregationBuilder::create(new FilterAggregation(new TermQuery(new Field('in_stock'), true)))
        ->aggregation('categories', BucketAggregationBuilder::create(new TermsAggregation(new Field('category')))
            ->aggregation('brands', BucketAggregationBuilder::create(new TermsAggregation(new Field('brand'), new Size(5)))
                ->aggregation('average_price', new AvgAggregation(new Field('price')))))
        ->aggregation('colors', BucketAggregationBuilder::create(new NestedAggregation(new Field('variants')))
            ->aggregation('values', new TermsAggregation(new Field('variants.color'))))
        ->build();

    expect($aggregation)->toSerializeTo(<<<'JSON'
        {
            "filter": {"term": {"in_stock": {"value": true}}},
            "aggs": {
                "categories": {
                    "terms": {"field": "category"},
                    "aggs": {"brands": {
                        "terms": {"field": "brand", "size": 5},
                        "aggs": {"average_price": {"avg": {"field": "price"}}}
                    }}
                },
                "colors": {
                    "nested": {"path": "variants"},
                    "aggs": {"values": {"terms": {"field": "variants.color"}}}
                }
            }
        }
        JSON);
});

it('keeps the sub-aggregations the aggregation already has', function (): void {
    $histogram = new DateHistogramAggregation(
        new Field('created_at'),
        CalendarInterval::Month,
        aggregations: new Aggregations(['revenue' => new SumAggregation(new Field('price'))]),
    );

    expect(BucketAggregationBuilder::create($histogram)->aggregation('buyers', new CardinalityAggregation(new Field('customer_id')))->build())
        ->toSerializeTo(<<<'JSON'
            {
                "date_histogram": {"field": "created_at", "calendar_interval": "month"},
                "aggs": {"revenue": {"sum": {"field": "price"}}, "buyers": {"cardinality": {"field": "customer_id"}}}
            }
            JSON);
});

it('leaves the builder it was called on as it was', function (): void {
    $brands = BucketAggregationBuilder::create(new TermsAggregation(new Field('brand')));

    expect($brands->aggregation('average_price', new AvgAggregation(new Field('price')))->build())
        ->toSerializeTo('{"terms": {"field": "brand"}, "aggs": {"average_price": {"avg": {"field": "price"}}}}')
        ->and($brands->build())->toSerializeTo('{"terms": {"field": "brand"}}');
});

it('does not replace a sub-aggregation silently', function (): void {
    BucketAggregationBuilder::create(new TermsAggregation(new Field('brand')))
        ->aggregation('price', new AvgAggregation(new Field('price')))
        ->aggregation('price', new SumAggregation(new Field('price')));
})->throws(DuplicateKeyException::class, '"price" is already in the aggregations.');
