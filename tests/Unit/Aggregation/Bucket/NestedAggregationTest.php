<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Aggregation\Aggregations;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket\NestedAggregation;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket\TermsAggregation;
use Mezinn\ElasticsearchQueryBuilder\Field;

it('serializes the path', function (): void {
    expect(new NestedAggregation(new Field('variants')))->toSerializeTo('{"nested": {"path": "variants"}}');
});

it('copies itself with any part changed', function (): void {
    $aggregation = new NestedAggregation(new Field('offers'));

    $copy = $aggregation
        ->withPath(new Field('variants'))
        ->withAggregations(new Aggregations(['colors' => new TermsAggregation(new Field('variants.color'))]));

    expect($copy)->toSerializeTo(<<<'JSON'
        {"nested": {"path": "variants"}, "aggs": {"colors": {"terms": {"field": "variants.color"}}}}
        JSON)
        ->and($aggregation)->toSerializeTo('{"nested": {"path": "offers"}}');
});
