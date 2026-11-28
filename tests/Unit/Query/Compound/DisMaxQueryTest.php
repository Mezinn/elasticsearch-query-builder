<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyCollectionException;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Query\Boost;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\DisMaxQuery;
use Mezinn\ElasticsearchQueryBuilder\Query\FullText\MatchQuery;
use Mezinn\ElasticsearchQueryBuilder\Query\QueryName;

$everyOption = <<<'JSON'
    {"dis_max": {
        "queries": [{"match": {"title": {"query": "shoes"}}}, {"match": {"description": {"query": "shoes"}}}],
        "tie_breaker": 0.7,
        "boost": 1.2,
        "_name": "text"
    }}
    JSON;

it('serializes the queries', function (): void {
    expect(new DisMaxQuery([new MatchQuery(new Field('title'), 'shoes')]))
        ->toSerializeTo('{"dis_max": {"queries": [{"match": {"title": {"query": "shoes"}}}]}}');
});

it('serializes every option', function () use ($everyOption): void {
    $query = new DisMaxQuery(
        [new MatchQuery(new Field('title'), 'shoes'), new MatchQuery(new Field('description'), 'shoes')],
        tieBreaker: 0.7,
        boost: new Boost(1.2),
        name: new QueryName('text'),
    );

    expect($query)->toSerializeTo($everyOption);
});

it('copies itself with any option changed', function () use ($everyOption): void {
    $query = new DisMaxQuery([new MatchQuery(new Field('name'), 'boots')]);

    $copy = $query
        ->withQueries([new MatchQuery(new Field('title'), 'shoes'), new MatchQuery(new Field('description'), 'shoes')])
        ->withTieBreaker(0.7)
        ->withBoost(new Boost(1.2))
        ->withName(new QueryName('text'));

    expect($copy)->toSerializeTo($everyOption)
        ->and($query)->toSerializeTo('{"dis_max": {"queries": [{"match": {"name": {"query": "boots"}}}]}}');
});

it('needs at least one query', function (): void {
    new DisMaxQuery([]);
})->throws(EmptyCollectionException::class, 'A dis_max query needs at least one query.');

it('keeps the tie breaker between 0 and 1', function (float $tieBreaker): void {
    new DisMaxQuery([new MatchQuery(new Field('title'), 'shoes')], $tieBreaker);
})->with([-0.5, 1.5])->throws(ValueOutOfRangeException::class);
