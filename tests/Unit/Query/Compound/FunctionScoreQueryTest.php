<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyCollectionException;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Query\Boost;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\BoostMode;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\FieldValueFactorFunction;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\ScoreMode;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\Weight;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\WeightFunction;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScoreQuery;
use Mezinn\ElasticsearchQueryBuilder\Query\FullText\MatchQuery;
use Mezinn\ElasticsearchQueryBuilder\Query\QueryName;
use Mezinn\ElasticsearchQueryBuilder\Query\TermLevel\TermQuery;

$everyOption = <<<'JSON'
    {"function_score": {
        "query": {"match": {"title": {"query": "shoes"}}},
        "functions": [
            {"filter": {"term": {"featured": {"value": true}}}, "weight": 2.0},
            {"field_value_factor": {"field": "popularity"}}
        ],
        "score_mode": "sum",
        "boost_mode": "multiply",
        "max_boost": 10.0,
        "min_score": 0.5,
        "boost": 1.0,
        "_name": "ranking"
    }}
    JSON;

$functions = static fn(): array => [
    new WeightFunction(new Weight(2.0), new TermQuery(new Field('featured'), true)),
    new FieldValueFactorFunction(new Field('popularity')),
];

it('serializes the functions without a query', function (): void {
    expect(new FunctionScoreQuery(null, [new WeightFunction(new Weight(2.0))]))
        ->toSerializeTo('{"function_score": {"functions": [{"weight": 2.0}]}}');
});

it('serializes every option', function () use ($everyOption, $functions): void {
    $query = new FunctionScoreQuery(
        new MatchQuery(new Field('title'), 'shoes'),
        $functions(),
        scoreMode: ScoreMode::Sum,
        boostMode: BoostMode::Multiply,
        maxBoost: 10.0,
        minScore: 0.5,
        boost: new Boost(1.0),
        name: new QueryName('ranking'),
    );

    expect($query)->toSerializeTo($everyOption);
});

it('copies itself with any option changed', function () use ($everyOption, $functions): void {
    $query = new FunctionScoreQuery(null, [new WeightFunction(new Weight(3.0))]);

    $copy = $query
        ->withQuery(new MatchQuery(new Field('title'), 'shoes'))
        ->withFunctions($functions())
        ->withScoreMode(ScoreMode::Sum)
        ->withBoostMode(BoostMode::Multiply)
        ->withMaxBoost(10.0)
        ->withMinScore(0.5)
        ->withBoost(new Boost(1.0))
        ->withName(new QueryName('ranking'));

    expect($copy)->toSerializeTo($everyOption)
        ->and($query)->toSerializeTo('{"function_score": {"functions": [{"weight": 3.0}]}}');
});

it('needs at least one function', function (): void {
    new FunctionScoreQuery(null, []);
})->throws(EmptyCollectionException::class, 'A function_score query needs at least one function.');

it('rejects a negative or infinite maximum boost and minimum score', function (?float $maxBoost, ?float $minScore): void {
    new FunctionScoreQuery(null, [new WeightFunction(new Weight(1.0))], maxBoost: $maxBoost, minScore: $minScore);
})->with([[-1.0, null], [INF, null], [null, -1.0], [null, NAN]])->throws(ValueOutOfRangeException::class);
