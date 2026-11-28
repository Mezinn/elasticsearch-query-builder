<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Aggregation\Metric\MinAggregation;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;

it('serializes the field', function (): void {
    expect(new MinAggregation(new Field('price')))->toSerializeTo('{"min": {"field": "price"}}');
});

it('serializes the missing value', function (): void {
    expect(new MinAggregation(new Field('price'), 0.0))->toSerializeTo('{"min": {"field": "price", "missing": 0.0}}');
});

it('copies itself with any option changed', function (): void {
    $aggregation = new MinAggregation(new Field('price'));

    expect($aggregation->withField(new Field('cost'))->withMissing(1.5))->toSerializeTo('{"min": {"field": "cost", "missing": 1.5}}')
        ->and($aggregation)->toSerializeTo('{"min": {"field": "price"}}');
});

it('rejects a missing value that is not finite', function (): void {
    new MinAggregation(new Field('price'), NAN);
})->throws(ValueOutOfRangeException::class, 'The missing value must be a finite number.');
