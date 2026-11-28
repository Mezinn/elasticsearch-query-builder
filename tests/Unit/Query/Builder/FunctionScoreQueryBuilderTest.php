<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyCollectionException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Query\Builder\BoolQueryBuilder;
use Mezinn\ElasticsearchQueryBuilder\Query\Builder\FunctionScoreQueryBuilder;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\BoostMode;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\FieldValueFactorFunction;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\FieldValueFactorModifier;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\ScoreMode;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\Weight;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\WeightFunction;
use Mezinn\ElasticsearchQueryBuilder\Query\FullText\MatchQuery;
use Mezinn\ElasticsearchQueryBuilder\Query\TermLevel\TermQuery;

it('builds every option around a query builder', function (): void {
    $query = FunctionScoreQueryBuilder::create(BoolQueryBuilder::create()->must(new MatchQuery(new Field('title'), 'shoes')))
        ->function(new WeightFunction(new Weight(2), new TermQuery(new Field('featured'), true)))
        ->function(new FieldValueFactorFunction(new Field('popularity'), modifier: FieldValueFactorModifier::Log1p))
        ->scoreMode(ScoreMode::Sum)
        ->boostMode(BoostMode::Multiply)
        ->maxBoost(10)
        ->minScore(0.5)
        ->boost(1)
        ->name('ranking')
        ->build();

    expect($query)->toSerializeTo(<<<'JSON'
        {"function_score": {
            "query": {"bool": {"must": [{"match": {"title": {"query": "shoes"}}}]}},
            "functions": [
                {"filter": {"term": {"featured": {"value": true}}}, "weight": 2.0},
                {"field_value_factor": {"field": "popularity", "modifier": "log1p"}}
            ],
            "score_mode": "sum",
            "boost_mode": "multiply",
            "max_boost": 10.0,
            "min_score": 0.5,
            "boost": 1.0,
            "_name": "ranking"
        }}
        JSON);
});

it('scores all documents without a query', function (): void {
    expect(FunctionScoreQueryBuilder::create()->function(new WeightFunction(new Weight(3)))->build())
        ->toSerializeTo('{"function_score": {"functions": [{"weight": 3.0}]}}');
});

it('needs a function when built', function (): void {
    FunctionScoreQueryBuilder::create()->build();
})->throws(EmptyCollectionException::class);
