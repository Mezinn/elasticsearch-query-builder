<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Aggregation\Metric\MaxAggregation;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;

it('serializes the field', function (): void {
    expect(new MaxAggregation(new Field('price')))->toSerializeTo('{"max": {"field": "price"}}');
});

it('serializes the missing value', function (): void {
    expect(new MaxAggregation(new Field('price'), 0.0))->toSerializeTo('{"max": {"field": "price", "missing": 0.0}}');
});

it('copies itself with any option changed', function (): void {
    $aggregation = new MaxAggregation(new Field('price'));

    expect($aggregation->withField(new Field('cost'))->withMissing(1.5))->toSerializeTo('{"max": {"field": "cost", "missing": 1.5}}')
        ->and($aggregation)->toSerializeTo('{"max": {"field": "price"}}');
});

it('rejects a missing value that is not finite', function (): void {
    new MaxAggregation(new Field('price'), NAN);
})->throws(ValueOutOfRangeException::class, 'The missing value must be a finite number.');
