<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Query\Boost;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\BoolQuery;
use Mezinn\ElasticsearchQueryBuilder\Query\Joining\NestedQuery;
use Mezinn\ElasticsearchQueryBuilder\Query\Joining\ScoreMode;
use Mezinn\ElasticsearchQueryBuilder\Query\QueryName;
use Mezinn\ElasticsearchQueryBuilder\Query\TermLevel\TermQuery;

$everyOption = <<<'JSON'
    {"nested": {
        "path": "variants",
        "query": {"bool": {"filter": [{"term": {"variants.color": {"value": "red"}}}, {"term": {"variants.size": {"value": "M"}}}]}},
        "score_mode": "max",
        "ignore_unmapped": true,
        "boost": 2.0,
        "_name": "variant"
    }}
    JSON;

$variant = static fn(): BoolQuery => new BoolQuery(filter: [
    new TermQuery(new Field('variants.color'), 'red'),
    new TermQuery(new Field('variants.size'), 'M'),
]);

it('serializes the path and the query', function (): void {
    expect(new NestedQuery(new Field('variants'), new TermQuery(new Field('variants.color'), 'red')))
        ->toSerializeTo('{"nested": {"path": "variants", "query": {"term": {"variants.color": {"value": "red"}}}}}');
});

it('serializes every option', function () use ($everyOption, $variant): void {
    $query = new NestedQuery(
        new Field('variants'),
        $variant(),
        scoreMode: ScoreMode::Maximum,
        ignoreUnmapped: true,
        boost: new Boost(2.0),
        name: new QueryName('variant'),
    );

    expect($query)->toSerializeTo($everyOption);
});

it('copies itself with any option changed', function () use ($everyOption, $variant): void {
    $query = new NestedQuery(new Field('offers'), new TermQuery(new Field('offers.shop'), 'berlin'));

    $copy = $query
        ->withPath(new Field('variants'))
        ->withQuery($variant())
        ->withScoreMode(ScoreMode::Maximum)
        ->withIgnoreUnmapped(true)
        ->withBoost(new Boost(2.0))
        ->withName(new QueryName('variant'));

    expect($copy)->toSerializeTo($everyOption)
        ->and($query)->toSerializeTo('{"nested": {"path": "offers", "query": {"term": {"offers.shop": {"value": "berlin"}}}}}');
});
