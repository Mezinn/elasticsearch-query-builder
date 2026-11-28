<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Exception\InvalidNameException;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Query\Builder\BoolQueryBuilder;
use Mezinn\ElasticsearchQueryBuilder\Query\Builder\MultiMatchQueryBuilder;
use Mezinn\ElasticsearchQueryBuilder\Query\Builder\RangeQueryBuilder;
use Mezinn\ElasticsearchQueryBuilder\Query\MinimumShouldMatch;
use Mezinn\ElasticsearchQueryBuilder\Query\TermLevel\ExistsQuery;
use Mezinn\ElasticsearchQueryBuilder\Query\TermLevel\TermQuery;
use Mezinn\ElasticsearchQueryBuilder\Query\TermLevel\TermsQuery;

it('builds an empty bool query', function (): void {
    expect(BoolQueryBuilder::create()->build())->toSerializeTo('{"bool": {}}');
});

it('appends queries and builders to each clause', function (): void {
    $query = BoolQueryBuilder::create()
        ->must(MultiMatchQueryBuilder::create('running shoes')->field('title', 3)->field('description'))
        ->filter(new TermQuery(new Field('brand'), 'acme'))
        ->filter(RangeQueryBuilder::create('price')->greaterThanOrEqualTo(10)->lessThan(100))
        ->should(new TermsQuery(new Field('tags'), ['sale']), new ExistsQuery(new Field('discount')))
        ->mustNot(new TermQuery(new Field('discontinued'), true))
        ->minimumShouldMatch(MinimumShouldMatch::count(1))
        ->boost(1.5)
        ->name('catalogue')
        ->build();

    expect($query)->toSerializeTo(<<<'JSON'
        {"bool": {
            "must": [{"multi_match": {"query": "running shoes", "fields": ["title^3", "description"]}}],
            "filter": [{"term": {"brand": {"value": "acme"}}}, {"range": {"price": {"gte": 10, "lt": 100}}}],
            "should": [{"terms": {"tags": ["sale"]}}, {"exists": {"field": "discount"}}],
            "must_not": [{"term": {"discontinued": {"value": true}}}],
            "minimum_should_match": 1,
            "boost": 1.5,
            "_name": "catalogue"
        }}
        JSON);
});

it('nests bool builders', function (): void {
    $query = BoolQueryBuilder::create()
        ->filter(BoolQueryBuilder::create()
            ->should(new TermQuery(new Field('color'), 'red'))
            ->should(new TermQuery(new Field('color'), 'blue')))
        ->build();

    expect($query)->toSerializeTo(<<<'JSON'
        {"bool": {"filter": [{"bool": {"should": [{"term": {"color": {"value": "red"}}}, {"term": {"color": {"value": "blue"}}}]}}]}}
        JSON);
});

it('leaves the builder it was called on as it was', function (): void {
    $inStock = BoolQueryBuilder::create()->filter(new TermQuery(new Field('in_stock'), true));

    $acme = $inStock->filter(new TermQuery(new Field('brand'), 'acme'));
    $globex = $inStock->filter(new TermQuery(new Field('brand'), 'globex'));

    expect($inStock->build())->toSerializeTo('{"bool": {"filter": [{"term": {"in_stock": {"value": true}}}]}}')
        ->and($acme->build())->toSerializeTo('{"bool": {"filter": [{"term": {"in_stock": {"value": true}}}, {"term": {"brand": {"value": "acme"}}}]}}')
        ->and($globex->build())->toSerializeTo('{"bool": {"filter": [{"term": {"in_stock": {"value": true}}}, {"term": {"brand": {"value": "globex"}}}]}}');
});

it('checks the boost and the name', function (Closure $build, string $exception): void {
    expect($build)->toThrow($exception);
})->with([
    [static fn(): BoolQueryBuilder => BoolQueryBuilder::create()->boost(-1), ValueOutOfRangeException::class],
    [static fn(): BoolQueryBuilder => BoolQueryBuilder::create()->name(''), InvalidNameException::class],
]);
