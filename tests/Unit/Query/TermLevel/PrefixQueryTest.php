<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyValueException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Query\Boost;
use Mezinn\ElasticsearchQueryBuilder\Query\QueryName;
use Mezinn\ElasticsearchQueryBuilder\Query\TermLevel\PrefixQuery;

it('serializes the prefix in the long form', function (): void {
    expect(new PrefixQuery(new Field('sku'), 'AC-'))->toSerializeTo('{"prefix": {"sku": {"value": "AC-"}}}');
});

it('serializes every option', function (): void {
    expect(new PrefixQuery(new Field('sku'), 'ac-', caseInsensitive: true, boost: new Boost(1.0), name: new QueryName('sku')))
        ->toSerializeTo('{"prefix": {"sku": {"value": "ac-", "case_insensitive": true, "boost": 1.0, "_name": "sku"}}}');
});

it('rejects an empty prefix', function (): void {
    new PrefixQuery(new Field('sku'), '');
})->throws(EmptyValueException::class, 'The prefix must not be empty.');

it('copies itself with any option changed', function (): void {
    $query = new PrefixQuery(new Field('sku'), 'AC-');

    $copy = $query
        ->withField(new Field('code'))
        ->withPrefix('ac-')
        ->withCaseInsensitive(true)
        ->withBoost(new Boost(1.0))
        ->withName(new QueryName('code'));

    expect($copy)->toSerializeTo('{"prefix": {"code": {"value": "ac-", "case_insensitive": true, "boost": 1.0, "_name": "code"}}}')
        ->and($query)->toSerializeTo('{"prefix": {"sku": {"value": "AC-"}}}');
});
