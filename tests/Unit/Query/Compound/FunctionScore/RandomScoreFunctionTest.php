<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Exception\IncompatibleOptionsException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\RandomScoreFunction;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\Weight;
use Mezinn\ElasticsearchQueryBuilder\Query\TermLevel\TermQuery;

it('serializes to an empty object without a seed', function (): void {
    expect(new RandomScoreFunction())->toSerializeTo('{"random_score": {}}');
});

it('serializes the seed and the field', function (): void {
    expect(new RandomScoreFunction(42, new Field('_seq_no')))
        ->toSerializeTo('{"random_score": {"seed": 42, "field": "_seq_no"}}');
});

it('copies itself with any part changed', function (): void {
    $function = new RandomScoreFunction();

    $copy = $function
        ->withFilter(new TermQuery(new Field('featured'), true))
        ->withWeight(new Weight(2.0));

    expect($copy)->toSerializeTo('{"random_score": {}, "filter": {"term": {"featured": {"value": true}}}, "weight": 2.0}')
        ->and((new RandomScoreFunction(1, new Field('_seq_no')))->withSeed(7)->withField(new Field('id')))
        ->toSerializeTo('{"random_score": {"seed": 7, "field": "id"}}')
        ->and($function)->toSerializeTo('{"random_score": {}}');
});

it('needs a seed and a field together', function (?int $seed, ?Field $field): void {
    new RandomScoreFunction($seed, $field);
})->with([[42, null], [null, new Field('_seq_no')]])
    ->throws(IncompatibleOptionsException::class, 'A random_score function needs both a seed and a field, or neither.');
