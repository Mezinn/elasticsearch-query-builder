<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Aggregation\Metric\CardinalityAggregation;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;

it('serializes the field', function (): void {
    expect(new CardinalityAggregation(new Field('brand')))->toSerializeTo('{"cardinality": {"field": "brand"}}');
});

it('serializes every option', function (): void {
    expect(new CardinalityAggregation(new Field('brand'), 3_000, 'unknown'))
        ->toSerializeTo('{"cardinality": {"field": "brand", "precision_threshold": 3000, "missing": "unknown"}}');
});

it('copies itself with any option changed', function (): void {
    $aggregation = new CardinalityAggregation(new Field('brand'));

    expect($aggregation->withField(new Field('seller'))->withPrecisionThreshold(100)->withMissing(0))
        ->toSerializeTo('{"cardinality": {"field": "seller", "precision_threshold": 100, "missing": 0}}')
        ->and($aggregation)->toSerializeTo('{"cardinality": {"field": "brand"}}');
});

it('keeps the precision threshold between 0 and 40 000', function (int $threshold): void {
    new CardinalityAggregation(new Field('brand'), $threshold);
})->with([-1, 40_001])->throws(ValueOutOfRangeException::class);
