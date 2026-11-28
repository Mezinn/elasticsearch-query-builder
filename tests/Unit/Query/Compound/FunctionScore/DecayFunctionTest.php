<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\DecayFunction;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\DecayFunctionType;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\Weight;
use Mezinn\ElasticsearchQueryBuilder\Query\TermLevel\TermQuery;

$everyOption = <<<'JSON'
    {
        "gauss": {"created_at": {"origin": "2026-11-28T00:00:00.000+00:00", "scale": "30d", "offset": "7d", "decay": 0.3}},
        "filter": {"term": {"category": {"value": "news"}}},
        "weight": 2.0
    }
    JSON;

it('serializes the curve, the origin and the scale', function (DecayFunctionType $type): void {
    expect(new DecayFunction($type, new Field('price'), 100, 20))
        ->toSerializeTo(sprintf('{"%s": {"price": {"origin": 100, "scale": 20}}}', $type->value));
})->with(DecayFunctionType::cases());

it('serializes every option', function () use ($everyOption): void {
    $function = new DecayFunction(
        DecayFunctionType::Gauss,
        new Field('created_at'),
        new DateTimeImmutable('2026-11-28', new DateTimeZone('UTC')),
        '30d',
        offset: '7d',
        decay: 0.3,
        filter: new TermQuery(new Field('category'), 'news'),
        weight: new Weight(2.0),
    );

    expect($function)->toSerializeTo($everyOption);
});

it('copies itself with any option changed', function () use ($everyOption): void {
    $function = new DecayFunction(DecayFunctionType::Linear, new Field('price'), 100, 20);

    $copy = $function
        ->withType(DecayFunctionType::Gauss)
        ->withField(new Field('created_at'))
        ->withOrigin(new DateTimeImmutable('2026-11-28', new DateTimeZone('UTC')))
        ->withScale('30d')
        ->withOffset('7d')
        ->withDecay(0.3)
        ->withFilter(new TermQuery(new Field('category'), 'news'))
        ->withWeight(new Weight(2.0));

    expect($copy)->toSerializeTo($everyOption)
        ->and($function)->toSerializeTo('{"linear": {"price": {"origin": 100, "scale": 20}}}');
});

it('keeps the decay between 0 and 1', function (float $decay): void {
    new DecayFunction(DecayFunctionType::Gauss, new Field('price'), 100, 20, decay: $decay);
})->with([0.0, 1.0])->throws(ValueOutOfRangeException::class);
