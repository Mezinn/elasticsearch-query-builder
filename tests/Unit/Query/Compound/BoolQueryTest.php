<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Query\Boost;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\BoolQuery;
use Mezinn\ElasticsearchQueryBuilder\Query\FullText\MatchQuery;
use Mezinn\ElasticsearchQueryBuilder\Query\MinimumShouldMatch;
use Mezinn\ElasticsearchQueryBuilder\Query\QueryName;
use Mezinn\ElasticsearchQueryBuilder\Query\TermLevel\ExistsQuery;
use Mezinn\ElasticsearchQueryBuilder\Query\TermLevel\TermQuery;

$everyOption = <<<'JSON'
    {"bool": {
        "must": [{"match": {"title": {"query": "shoes"}}}],
        "filter": [{"term": {"brand": {"value": "acme"}}}, {"exists": {"field": "price"}}],
        "should": [{"term": {"tags": {"value": "sale"}}}],
        "must_not": [{"term": {"discontinued": {"value": true}}}],
        "minimum_should_match": 1,
        "boost": 1.0,
        "_name": "catalogue"
    }}
    JSON;

it('serializes an empty bool query to an empty object', function (): void {
    expect(new BoolQuery())->toSerializeTo('{"bool": {}}');
});

it('serializes only the clauses it has', function (): void {
    expect(new BoolQuery(filter: [new TermQuery(new Field('brand'), 'acme')]))
        ->toSerializeTo('{"bool": {"filter": [{"term": {"brand": {"value": "acme"}}}]}}');
});

it('serializes every clause and option', function () use ($everyOption): void {
    $query = new BoolQuery(
        must: [new MatchQuery(new Field('title'), 'shoes')],
        filter: [new TermQuery(new Field('brand'), 'acme'), new ExistsQuery(new Field('price'))],
        should: [new TermQuery(new Field('tags'), 'sale')],
        mustNot: [new TermQuery(new Field('discontinued'), true)],
        minimumShouldMatch: MinimumShouldMatch::count(1),
        boost: new Boost(1.0),
        name: new QueryName('catalogue'),
    );

    expect($query)->toSerializeTo($everyOption);
});

it('nests bool queries', function (): void {
    $query = new BoolQuery(should: [
        new BoolQuery(filter: [new TermQuery(new Field('color'), 'red')]),
        new BoolQuery(filter: [new TermQuery(new Field('color'), 'blue')]),
    ]);

    expect($query)->toSerializeTo(<<<'JSON'
        {"bool": {"should": [
            {"bool": {"filter": [{"term": {"color": {"value": "red"}}}]}},
            {"bool": {"filter": [{"term": {"color": {"value": "blue"}}}]}}
        ]}}
        JSON);
});

it('copies itself with any clause or option changed', function () use ($everyOption): void {
    $query = new BoolQuery();

    $copy = $query
        ->withMust([new MatchQuery(new Field('title'), 'shoes')])
        ->withFilter([new TermQuery(new Field('brand'), 'acme'), new ExistsQuery(new Field('price'))])
        ->withShould([new TermQuery(new Field('tags'), 'sale')])
        ->withMustNot([new TermQuery(new Field('discontinued'), true)])
        ->withMinimumShouldMatch(MinimumShouldMatch::count(1))
        ->withBoost(new Boost(1.0))
        ->withName(new QueryName('catalogue'));

    expect($copy)->toSerializeTo($everyOption)
        ->and($query)->toSerializeTo('{"bool": {}}');
});
