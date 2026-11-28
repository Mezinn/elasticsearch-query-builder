<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Aggregation\Aggregations;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket\FilterAggregation;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Metric\AvgAggregation;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Query\TermLevel\TermQuery;

it('serializes the filter', function (): void {
    expect(new FilterAggregation(new TermQuery(new Field('in_stock'), true)))
        ->toSerializeTo('{"filter": {"term": {"in_stock": {"value": true}}}}');
});

it('copies itself with any part changed', function (): void {
    $aggregation = new FilterAggregation(new TermQuery(new Field('in_stock'), true));

    $copy = $aggregation
        ->withFilter(new TermQuery(new Field('brand'), 'acme'))
        ->withAggregations(new Aggregations(['average_price' => new AvgAggregation(new Field('price'))]));

    expect($copy)->toSerializeTo(<<<'JSON'
        {"filter": {"term": {"brand": {"value": "acme"}}}, "aggs": {"average_price": {"avg": {"field": "price"}}}}
        JSON)
        ->and($aggregation)->toSerializeTo('{"filter": {"term": {"in_stock": {"value": true}}}}');
});
