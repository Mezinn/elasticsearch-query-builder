<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Query\Boost;
use Mezinn\ElasticsearchQueryBuilder\Query\QueryName;
use Mezinn\ElasticsearchQueryBuilder\Query\TermLevel\ExistsQuery;

it('serializes the field', function (): void {
    expect(new ExistsQuery(new Field('discount')))->toSerializeTo('{"exists": {"field": "discount"}}');
});

it('serializes every option', function (): void {
    expect(new ExistsQuery(new Field('discount'), new Boost(0.5), new QueryName('discounted')))
        ->toSerializeTo('{"exists": {"field": "discount", "boost": 0.5, "_name": "discounted"}}');
});

it('copies itself with any option changed', function (): void {
    $query = new ExistsQuery(new Field('discount'));

    expect($query->withField(new Field('rating'))->withBoost(new Boost(0.5))->withName(new QueryName('rated')))
        ->toSerializeTo('{"exists": {"field": "rating", "boost": 0.5, "_name": "rated"}}')
        ->and($query)->toSerializeTo('{"exists": {"field": "discount"}}');
});
