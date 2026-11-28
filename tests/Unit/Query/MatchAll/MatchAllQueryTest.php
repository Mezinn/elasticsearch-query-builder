<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Query\Boost;
use Mezinn\ElasticsearchQueryBuilder\Query\MatchAll\MatchAllQuery;
use Mezinn\ElasticsearchQueryBuilder\Query\QueryName;

it('serializes to an empty object', function (): void {
    expect(new MatchAllQuery())->toSerializeTo('{"match_all": {}}');
});

it('serializes every option', function (): void {
    expect(new MatchAllQuery(new Boost(1.2), new QueryName('everything')))
        ->toSerializeTo('{"match_all": {"boost": 1.2, "_name": "everything"}}');
});

it('copies itself with any option changed', function (): void {
    $query = new MatchAllQuery();

    expect($query->withBoost(new Boost(1.2))->withName(new QueryName('everything')))
        ->toSerializeTo('{"match_all": {"boost": 1.2, "_name": "everything"}}')
        ->and($query)->toSerializeTo('{"match_all": {}}');
});
