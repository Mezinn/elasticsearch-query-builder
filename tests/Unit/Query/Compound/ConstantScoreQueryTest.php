<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Query\Boost;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\ConstantScoreQuery;
use Mezinn\ElasticsearchQueryBuilder\Query\QueryName;
use Mezinn\ElasticsearchQueryBuilder\Query\TermLevel\TermQuery;

it('serializes the filter', function (): void {
    expect(new ConstantScoreQuery(new TermQuery(new Field('brand'), 'acme')))
        ->toSerializeTo('{"constant_score": {"filter": {"term": {"brand": {"value": "acme"}}}}}');
});

it('serializes every option', function (): void {
    expect(new ConstantScoreQuery(new TermQuery(new Field('brand'), 'acme'), new Boost(5.0), new QueryName('brand')))
        ->toSerializeTo('{"constant_score": {"filter": {"term": {"brand": {"value": "acme"}}}, "boost": 5.0, "_name": "brand"}}');
});

it('copies itself with any option changed', function (): void {
    $query = new ConstantScoreQuery(new TermQuery(new Field('brand'), 'acme'));

    expect($query->withFilter(new TermQuery(new Field('brand'), 'globex'))->withBoost(new Boost(5.0))->withName(new QueryName('brand')))
        ->toSerializeTo('{"constant_score": {"filter": {"term": {"brand": {"value": "globex"}}}, "boost": 5.0, "_name": "brand"}}')
        ->and($query)->toSerializeTo('{"constant_score": {"filter": {"term": {"brand": {"value": "acme"}}}}}');
});
