<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\FieldValueFactorFunction;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\FieldValueFactorModifier;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\Weight;
use Mezinn\ElasticsearchQueryBuilder\Query\TermLevel\ExistsQuery;

$everyOption = <<<'JSON'
    {
        "field_value_factor": {"field": "popularity", "factor": 1.2, "modifier": "log1p", "missing": 1.0},
        "filter": {"exists": {"field": "popularity"}},
        "weight": 0.5
    }
    JSON;

it('serializes the field', function (): void {
    expect(new FieldValueFactorFunction(new Field('popularity')))
        ->toSerializeTo('{"field_value_factor": {"field": "popularity"}}');
});

it('serializes every option', function () use ($everyOption): void {
    $function = new FieldValueFactorFunction(
        new Field('popularity'),
        factor: 1.2,
        modifier: FieldValueFactorModifier::Log1p,
        missing: 1.0,
        filter: new ExistsQuery(new Field('popularity')),
        weight: new Weight(0.5),
    );

    expect($function)->toSerializeTo($everyOption);
});

it('copies itself with any option changed', function () use ($everyOption): void {
    $function = new FieldValueFactorFunction(new Field('rating'));

    $copy = $function
        ->withField(new Field('popularity'))
        ->withFactor(1.2)
        ->withModifier(FieldValueFactorModifier::Log1p)
        ->withMissing(1.0)
        ->withFilter(new ExistsQuery(new Field('popularity')))
        ->withWeight(new Weight(0.5));

    expect($copy)->toSerializeTo($everyOption)
        ->and($function)->toSerializeTo('{"field_value_factor": {"field": "rating"}}');
});

it('rejects a factor or a missing value that is not finite', function (?float $factor, ?float $missing): void {
    new FieldValueFactorFunction(new Field('popularity'), factor: $factor, missing: $missing);
})->with([[INF, null], [null, NAN]])->throws(ValueOutOfRangeException::class);
