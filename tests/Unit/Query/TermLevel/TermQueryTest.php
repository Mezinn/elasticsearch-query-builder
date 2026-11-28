<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Query\Boost;
use Mezinn\ElasticsearchQueryBuilder\Query\QueryName;
use Mezinn\ElasticsearchQueryBuilder\Query\TermLevel\TermQuery;

it('serializes the value in the long form', function (): void {
    expect(new TermQuery(new Field('brand'), 'acme'))->toSerializeTo(<<<'JSON'
        {"term": {"brand": {"value": "acme"}}}
        JSON);
});

it('keeps the type of the value', function (string|int|float|bool $value, string $json): void {
    expect(new TermQuery(new Field('field'), $value))->toSerializeTo(sprintf('{"term": {"field": {"value": %s}}}', $json));
})->with([
    ['42', '"42"'],
    [42, '42'],
    [4.2, '4.2'],
    [true, 'true'],
]);

it('serializes every option', function (): void {
    $query = new TermQuery(
        new Field('brand'),
        'Acme',
        caseInsensitive: true,
        boost: new Boost(2.0),
        name: new QueryName('brand'),
    );

    expect($query)->toSerializeTo(<<<'JSON'
        {"term": {"brand": {"value": "Acme", "case_insensitive": true, "boost": 2.0, "_name": "brand"}}}
        JSON);
});

it('copies itself with any option changed', function (): void {
    $query = new TermQuery(new Field('brand'), 'acme');

    $copy = $query
        ->withField(new Field('vendor'))
        ->withValue('Globex')
        ->withCaseInsensitive(true)
        ->withBoost(new Boost(2.0))
        ->withName(new QueryName('vendor'));

    expect($copy)->toSerializeTo(<<<'JSON'
        {"term": {"vendor": {"value": "Globex", "case_insensitive": true, "boost": 2.0, "_name": "vendor"}}}
        JSON)
        ->and($query)->toSerializeTo('{"term": {"brand": {"value": "acme"}}}')
        ->and($copy->withBoost(null)->withName(null)->withCaseInsensitive(null))
        ->toSerializeTo('{"term": {"vendor": {"value": "Globex"}}}');
});
