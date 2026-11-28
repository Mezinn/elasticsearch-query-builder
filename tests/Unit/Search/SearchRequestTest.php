<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Aggregation\Aggregations;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket\TermsAggregation;
use Mezinn\ElasticsearchQueryBuilder\Exception\IncompatibleOptionsException;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\FieldPattern;
use Mezinn\ElasticsearchQueryBuilder\Highlight\Highlight;
use Mezinn\ElasticsearchQueryBuilder\Highlight\HighlightField;
use Mezinn\ElasticsearchQueryBuilder\Query\FullText\MatchQuery;
use Mezinn\ElasticsearchQueryBuilder\Query\TermLevel\TermQuery;
use Mezinn\ElasticsearchQueryBuilder\Search\Collapse;
use Mezinn\ElasticsearchQueryBuilder\Search\SearchAfter;
use Mezinn\ElasticsearchQueryBuilder\Search\SearchRequest;
use Mezinn\ElasticsearchQueryBuilder\Search\Source;
use Mezinn\ElasticsearchQueryBuilder\Search\TrackTotalHits;
use Mezinn\ElasticsearchQueryBuilder\Size;
use Mezinn\ElasticsearchQueryBuilder\Sort\FieldSort;
use Mezinn\ElasticsearchQueryBuilder\Sort\ScoreSort;
use Mezinn\ElasticsearchQueryBuilder\Suggest\Suggest;
use Mezinn\ElasticsearchQueryBuilder\Suggest\TermSuggester;

$everyOption = <<<'JSON'
    {
        "query": {"match": {"title": {"query": "shoes"}}},
        "post_filter": {"term": {"brand": {"value": "acme"}}},
        "aggs": {"brands": {"terms": {"field": "brand"}}},
        "sort": [{"_score": {"order": "desc"}}, {"id": {"order": "asc"}}],
        "from": 0,
        "size": 20,
        "search_after": [1.5, "p-17"],
        "_source": {"includes": ["title"]},
        "highlight": {"fields": {"title": {}}},
        "collapse": {"field": "brand"},
        "suggest": {"spelling": {"text": "shoes", "term": {"field": "title"}}},
        "track_total_hits": true,
        "min_score": 0.1
    }
    JSON;

$parts = static fn(): array => [
    'query' => new MatchQuery(new Field('title'), 'shoes'),
    'postFilter' => new TermQuery(new Field('brand'), 'acme'),
    'aggregations' => new Aggregations(['brands' => new TermsAggregation(new Field('brand'))]),
    'sort' => [new ScoreSort(), new FieldSort(new Field('id'))],
    'from' => 0,
    'size' => new Size(20),
    'searchAfter' => new SearchAfter([1.5, 'p-17']),
    'source' => Source::filter([new FieldPattern('title')]),
    'highlight' => new Highlight([new HighlightField(new FieldPattern('title'))]),
    'collapse' => new Collapse(new Field('brand')),
    'suggest' => new Suggest(['spelling' => new TermSuggester('shoes', new Field('title'))]),
    'trackTotalHits' => TrackTotalHits::accurately(),
    'minScore' => 0.1,
];

it('serializes an empty request to an empty object', function (): void {
    expect(new SearchRequest())->toSerializeTo('{}')
        ->and((new SearchRequest())->toArray())->toBe([]);
});

it('serializes every part', function () use ($everyOption, $parts): void {
    expect(new SearchRequest(...$parts()))->toSerializeTo($everyOption);
});

it('copies itself with any part changed', function () use ($everyOption, $parts): void {
    $part = $parts();
    $request = new SearchRequest();

    $copy = $request
        ->withQuery($part['query'])
        ->withPostFilter($part['postFilter'])
        ->withAggregations($part['aggregations'])
        ->withSort($part['sort'])
        ->withFrom($part['from'])
        ->withSize($part['size'])
        ->withSearchAfter($part['searchAfter'])
        ->withSource($part['source'])
        ->withHighlight($part['highlight'])
        ->withCollapse($part['collapse'])
        ->withSuggest($part['suggest'])
        ->withTrackTotalHits($part['trackTotalHits'])
        ->withMinScore($part['minScore']);

    expect($copy)->toSerializeTo($everyOption)
        ->and($request)->toSerializeTo('{}');
});

it('turns the source off', function (): void {
    expect(new SearchRequest(source: Source::disabled()))->toSerializeTo('{"_source": false}');
});

it('rejects a negative offset', function (): void {
    new SearchRequest(from: -1);
})->throws(ValueOutOfRangeException::class, 'The offset of the first hit must not be negative, got -1.');

it('starts search_after pages at the given hit, not at an offset', function (): void {
    new SearchRequest(sort: [new ScoreSort()], from: 20, searchAfter: new SearchAfter([1.5]));
})->throws(IncompatibleOptionsException::class);

it('needs a sort for search_after', function (): void {
    new SearchRequest(searchAfter: new SearchAfter([1.5]));
})->throws(IncompatibleOptionsException::class, 'A search with search_after needs a sort to compare its values with.');

it('rejects a minimum score that is not finite', function (): void {
    new SearchRequest(minScore: NAN);
})->throws(ValueOutOfRangeException::class);
