<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket\TermsAggregation;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Builder\BucketAggregationBuilder;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Metric\AvgAggregation;
use Mezinn\ElasticsearchQueryBuilder\Exception\DuplicateKeyException;
use Mezinn\ElasticsearchQueryBuilder\Exception\IncompatibleOptionsException;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Highlight\Builder\HighlightBuilder;
use Mezinn\ElasticsearchQueryBuilder\Query\Builder\BoolQueryBuilder;
use Mezinn\ElasticsearchQueryBuilder\Query\Builder\MultiMatchQueryBuilder;
use Mezinn\ElasticsearchQueryBuilder\Query\Builder\RangeQueryBuilder;
use Mezinn\ElasticsearchQueryBuilder\Query\TermLevel\TermQuery;
use Mezinn\ElasticsearchQueryBuilder\Search\Builder\SearchRequestBuilder;
use Mezinn\ElasticsearchQueryBuilder\Search\InnerHits;
use Mezinn\ElasticsearchQueryBuilder\Search\Source;
use Mezinn\ElasticsearchQueryBuilder\Search\TrackTotalHits;
use Mezinn\ElasticsearchQueryBuilder\Size;
use Mezinn\ElasticsearchQueryBuilder\Sort\ScoreSort;
use Mezinn\ElasticsearchQueryBuilder\Sort\SortOrder;
use Mezinn\ElasticsearchQueryBuilder\Suggest\TermSuggester;

it('builds an empty request', function (): void {
    expect(SearchRequestBuilder::create()->build())->toSerializeTo('{}');
});

it('builds a request from builders on every level', function (): void {
    $request = SearchRequestBuilder::create()
        ->query(BoolQueryBuilder::create()
            ->must(MultiMatchQueryBuilder::create('running shoes')->field('title', 3)->field('description'))
            ->filter(RangeQueryBuilder::create('price')->lessThan(100)))
        ->postFilter(new TermQuery(new Field('brand'), 'acme'))
        ->aggregation('brands', BucketAggregationBuilder::create(new TermsAggregation(new Field('brand')))
            ->aggregation('average_price', new AvgAggregation(new Field('price'))))
        ->sort(new ScoreSort())
        ->sortBy('id')
        ->page(3, 20)
        ->sourceIncludes('title', 'price')
        ->highlight(HighlightBuilder::create()->field('title'))
        ->collapse('brand', new InnerHits('cheapest', new Size(1)))
        ->suggest('spelling', new TermSuggester('running shoes', new Field('title')))
        ->trackTotalHits(TrackTotalHits::upTo(1_000))
        ->minScore(0.5)
        ->build();

    expect($request)->toSerializeTo(<<<'JSON'
        {
            "query": {"bool": {
                "must": [{"multi_match": {"query": "running shoes", "fields": ["title^3", "description"]}}],
                "filter": [{"range": {"price": {"lt": 100}}}]
            }},
            "post_filter": {"term": {"brand": {"value": "acme"}}},
            "aggs": {"brands": {"terms": {"field": "brand"}, "aggs": {"average_price": {"avg": {"field": "price"}}}}},
            "sort": [{"_score": {"order": "desc"}}, {"id": {"order": "asc"}}],
            "from": 40,
            "size": 20,
            "_source": {"includes": ["title", "price"]},
            "highlight": {"fields": {"title": {}}},
            "collapse": {"field": "brand", "inner_hits": [{"name": "cheapest", "size": 1}]},
            "suggest": {"spelling": {"text": "running shoes", "term": {"field": "title"}}},
            "track_total_hits": 1000,
            "min_score": 0.5
        }
        JSON);
});

it('pages with search_after', function (): void {
    $request = SearchRequestBuilder::create()
        ->sortBy('price', SortOrder::Descending)
        ->sortBy('id')
        ->searchAfter(19.99, 'p-1042')
        ->size(20)
        ->build();

    expect($request)->toSerializeTo(<<<'JSON'
        {"sort": [{"price": {"order": "desc"}}, {"id": {"order": "asc"}}], "size": 20, "search_after": [19.99, "p-1042"]}
        JSON);
});

it('excludes or disables the source', function (): void {
    expect(SearchRequestBuilder::create()->sourceExcludes('*.internal')->build())->toSerializeTo('{"_source": {"excludes": ["*.internal"]}}')
        ->and(SearchRequestBuilder::create()->source(Source::disabled())->build())->toSerializeTo('{"_source": false}');
});

it('leaves the builder it was called on as it was', function (): void {
    $base = SearchRequestBuilder::create()->query(new TermQuery(new Field('in_stock'), true));

    expect($base->size(0)->build())->toSerializeTo('{"query": {"term": {"in_stock": {"value": true}}}, "size": 0}')
        ->and($base->build())->toSerializeTo('{"query": {"term": {"in_stock": {"value": true}}}}');
});

it('checks the request', function (Closure $build, string $exception): void {
    expect($build)->toThrow($exception);
})->with([
    'page 0' => [static fn(): mixed => SearchRequestBuilder::create()->page(0, 20), ValueOutOfRangeException::class],
    'negative size' => [static fn(): mixed => SearchRequestBuilder::create()->size(-1), ValueOutOfRangeException::class],
    'aggregation twice' => [
        static fn(): mixed => SearchRequestBuilder::create()
            ->aggregation('brands', new TermsAggregation(new Field('brand')))
            ->aggregation('brands', new TermsAggregation(new Field('vendor'))),
        DuplicateKeyException::class,
    ],
    'search_after without sort' => [static fn(): mixed => SearchRequestBuilder::create()->searchAfter(1)->build(), IncompatibleOptionsException::class],
]);
