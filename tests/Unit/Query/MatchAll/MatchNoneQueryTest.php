<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Query\MatchAll\MatchNoneQuery;
use Mezinn\ElasticsearchQueryBuilder\Query\QueryName;

it('serializes to an empty object', function (): void {
    expect(new MatchNoneQuery())->toSerializeTo('{"match_none": {}}');
});

it('serializes the name', function (): void {
    expect(new MatchNoneQuery(new QueryName('nothing')))->toSerializeTo('{"match_none": {"_name": "nothing"}}');
});

it('copies itself with another name', function (): void {
    $query = new MatchNoneQuery();

    expect($query->withName(new QueryName('nothing')))->toSerializeTo('{"match_none": {"_name": "nothing"}}')
        ->and($query)->toSerializeTo('{"match_none": {}}');
});
