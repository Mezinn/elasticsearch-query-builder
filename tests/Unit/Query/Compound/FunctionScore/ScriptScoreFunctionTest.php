<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\ScriptScoreFunction;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\Weight;
use Mezinn\ElasticsearchQueryBuilder\Query\TermLevel\TermQuery;
use Mezinn\ElasticsearchQueryBuilder\Script\Script;
use Mezinn\ElasticsearchQueryBuilder\Script\ScriptParameters;

it('serializes the script', function (): void {
    expect(new ScriptScoreFunction(Script::source("_score * doc['rating'].value")))
        ->toSerializeTo(<<<'JSON'
            {"script_score": {"script": {"source": "_score * doc['rating'].value"}}}
            JSON);
});

it('copies itself with any part changed', function (): void {
    $function = new ScriptScoreFunction(Script::source('_score'));

    $copy = $function
        ->withScript(Script::source('_score * params.factor', parameters: new ScriptParameters(['factor' => 2])))
        ->withFilter(new TermQuery(new Field('featured'), true))
        ->withWeight(new Weight(1.5));

    expect($copy)->toSerializeTo(<<<'JSON'
        {
            "script_score": {"script": {"source": "_score * params.factor", "params": {"factor": 2}}},
            "filter": {"term": {"featured": {"value": true}}},
            "weight": 1.5
        }
        JSON)
        ->and($function)->toSerializeTo('{"script_score": {"script": {"source": "_score"}}}');
});
