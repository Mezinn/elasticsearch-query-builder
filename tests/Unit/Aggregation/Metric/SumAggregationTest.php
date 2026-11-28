<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Aggregation\Metric\SumAggregation;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;

it('serializes the field', function (): void {
    expect(new SumAggregation(new Field('quantity')))->toSerializeTo('{"sum": {"field": "quantity"}}');
});

it('serializes the missing value', function (): void {
    expect(new SumAggregation(new Field('quantity'), 0.0))->toSerializeTo('{"sum": {"field": "quantity", "missing": 0.0}}');
});

it('copies itself with any option changed', function (): void {
    $aggregation = new SumAggregation(new Field('quantity'));

    expect($aggregation->withField(new Field('cost'))->withMissing(1.5))->toSerializeTo('{"sum": {"field": "cost", "missing": 1.5}}')
        ->and($aggregation)->toSerializeTo('{"sum": {"field": "quantity"}}');
});

it('rejects a missing value that is not finite', function (): void {
    new SumAggregation(new Field('quantity'), NAN);
})->throws(ValueOutOfRangeException::class, 'The missing value must be a finite number.');
