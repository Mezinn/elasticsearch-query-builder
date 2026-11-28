<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyCollectionException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Query\Boost;
use Mezinn\ElasticsearchQueryBuilder\Query\QueryName;
use Mezinn\ElasticsearchQueryBuilder\Query\TermLevel\TermsQuery;

it('serializes the values', function (): void {
    expect(new TermsQuery(new Field('tags'), ['sale', 'new', 7]))->toSerializeTo(<<<'JSON'
        {"terms": {"tags": ["sale", "new", 7]}}
        JSON);
});

it('serializes every option', function (): void {
    $query = new TermsQuery(new Field('tags'), ['sale'], boost: new Boost(1.5), name: new QueryName('tags'));

    expect($query)->toSerializeTo(<<<'JSON'
        {"terms": {"tags": ["sale"], "boost": 1.5, "_name": "tags"}}
        JSON);
});

it('needs at least one value', function (): void {
    new TermsQuery(new Field('tags'), []);
})->throws(EmptyCollectionException::class, 'A terms query on "tags" needs at least one value.');

it('copies itself with any option changed', function (): void {
    $query = new TermsQuery(new Field('tags'), ['sale']);

    $copy = $query
        ->withField(new Field('labels'))
        ->withValues(['new', 'hot'])
        ->withBoost(new Boost(1.5))
        ->withName(new QueryName('labels'));

    expect($copy)->toSerializeTo('{"terms": {"labels": ["new", "hot"], "boost": 1.5, "_name": "labels"}}')
        ->and($query)->toSerializeTo('{"terms": {"tags": ["sale"]}}');
});

it('checks the values of a copy', function (): void {
    (new TermsQuery(new Field('tags'), ['sale']))->withValues([]);
})->throws(EmptyCollectionException::class);
