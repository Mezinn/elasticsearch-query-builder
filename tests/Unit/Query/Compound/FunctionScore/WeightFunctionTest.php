<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\Weight;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\WeightFunction;
use Mezinn\ElasticsearchQueryBuilder\Query\TermLevel\TermQuery;

it('serializes the weight', function (): void {
    expect(new WeightFunction(new Weight(2.0)))->toSerializeTo('{"weight": 2.0}');
});

it('serializes the filter', function (): void {
    expect(new WeightFunction(new Weight(2.0), new TermQuery(new Field('featured'), true)))
        ->toSerializeTo('{"filter": {"term": {"featured": {"value": true}}}, "weight": 2.0}');
});

it('copies itself with any part changed', function (): void {
    $function = new WeightFunction(new Weight(2.0));

    expect($function->withWeight(new Weight(3.0))->withFilter(new TermQuery(new Field('featured'), true)))
        ->toSerializeTo('{"filter": {"term": {"featured": {"value": true}}}, "weight": 3.0}')
        ->and($function)->toSerializeTo('{"weight": 2.0}');
});
