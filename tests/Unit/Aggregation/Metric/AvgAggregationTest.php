<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Aggregation\Metric\AvgAggregation;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;

it('serializes the field', function (): void {
    expect(new AvgAggregation(new Field('price')))->toSerializeTo('{"avg": {"field": "price"}}');
});

it('serializes the missing value', function (): void {
    expect(new AvgAggregation(new Field('price'), 0.0))->toSerializeTo('{"avg": {"field": "price", "missing": 0.0}}');
});

it('copies itself with any option changed', function (): void {
    $aggregation = new AvgAggregation(new Field('price'));

    expect($aggregation->withField(new Field('cost'))->withMissing(1.5))->toSerializeTo('{"avg": {"field": "cost", "missing": 1.5}}')
        ->and($aggregation)->toSerializeTo('{"avg": {"field": "price"}}');
});

it('rejects a missing value that is not finite', function (): void {
    new AvgAggregation(new Field('price'), NAN);
})->throws(ValueOutOfRangeException::class, 'The missing value must be a finite number.');
