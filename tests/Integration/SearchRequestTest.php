<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket\TermsAggregation;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Highlight\Builder\HighlightBuilder;
use Mezinn\ElasticsearchQueryBuilder\Highlight\HighlighterType;
use Mezinn\ElasticsearchQueryBuilder\Query\FullText\MatchQuery;
use Mezinn\ElasticsearchQueryBuilder\Query\Fuzziness;
use Mezinn\ElasticsearchQueryBuilder\Query\TermLevel\TermQuery;
use Mezinn\ElasticsearchQueryBuilder\Response\Hit;
use Mezinn\ElasticsearchQueryBuilder\Response\TotalHitsRelation;
use Mezinn\ElasticsearchQueryBuilder\Script\Script;
use Mezinn\ElasticsearchQueryBuilder\Search\Builder\SearchRequestBuilder;
use Mezinn\ElasticsearchQueryBuilder\Search\InnerHits;
use Mezinn\ElasticsearchQueryBuilder\Search\Source;
use Mezinn\ElasticsearchQueryBuilder\Search\TrackTotalHits;
use Mezinn\ElasticsearchQueryBuilder\Size;
use Mezinn\ElasticsearchQueryBuilder\Sort\DocSort;
use Mezinn\ElasticsearchQueryBuilder\Sort\FieldSort;
use Mezinn\ElasticsearchQueryBuilder\Sort\Missing;
use Mezinn\ElasticsearchQueryBuilder\Sort\NestedSort;
use Mezinn\ElasticsearchQueryBuilder\Sort\ScoreSort;
use Mezinn\ElasticsearchQueryBuilder\Sort\ScriptSort;
use Mezinn\ElasticsearchQueryBuilder\Sort\ScriptSortType;
use Mezinn\ElasticsearchQueryBuilder\Sort\SortMode;
use Mezinn\ElasticsearchQueryBuilder\Sort\SortOrder;
use Mezinn\ElasticsearchQueryBuilder\Suggest\CompletionSuggester;
use Mezinn\ElasticsearchQueryBuilder\Suggest\PhraseSuggester;
use Mezinn\ElasticsearchQueryBuilder\Suggest\TermSuggester;
use Mezinn\ElasticsearchQueryBuilder\Tests\Integration\Catalogue;

beforeEach(function (): void {
    $this->catalogue = Catalogue::index();
});

it('sorts by fields, nested fields, scores, scripts and index order', function (array $sorts, array $ids): void {
    expect($this->catalogue->ids(SearchRequestBuilder::create()->sort(...$sorts)->size(3)->build()))->toBe($ids);
})->with([
    'field' => [[new FieldSort(new Field('price'), SortOrder::Descending)], ['p-6', 'p-3', 'p-4']],
    'missing values first' => [[new FieldSort(new Field('rating'), missing: Missing::first()), new FieldSort(new Field('id'))], ['p-7', 'p-8', 'p-4']],
    'cheapest black variant' => [[
        new FieldSort(new Field('variants.price'), SortOrder::Ascending, SortMode::Minimum, Missing::last(), nested: new NestedSort(new Field('variants'), new TermQuery(new Field('variants.color'), 'black'))),
        new FieldSort(new Field('id')),
    ], ['p-2', 'p-4', 'p-3']],
    'unmapped field' => [[new FieldSort(new Field('weight'), unmappedType: 'double'), new FieldSort(new Field('id'))], ['p-1', 'p-2', 'p-3']],
    'script' => [[new ScriptSort(Script::source("doc['popularity'].value * -1"), ScriptSortType::Number)], ['p-5', 'p-2', 'p-1']],
    'score and index order' => [[new ScoreSort(), new DocSort()], ['p-1', 'p-2', 'p-3']],
]);

it('pages with from and size, and with search_after', function (): void {
    $byPrice = SearchRequestBuilder::create()->sortBy('price')->sortBy('id')->size(3);

    $first = $this->catalogue->search($byPrice->build());
    $second = $this->catalogue->search($byPrice->searchAfter(...(array) $first->hits->searchAfter()?->values)->build());

    expect(array_map(static fn(Hit $hit): string => $hit->id, $first->hits->hits))->toBe(['p-5', 'p-8', 'p-7'])
        ->and(array_map(static fn(Hit $hit): string => $hit->id, $second->hits->hits))->toBe(['p-1', 'p-2', 'p-4'])
        ->and($this->catalogue->ids($byPrice->page(2, 3)->build()))->toBe(['p-1', 'p-2', 'p-4']);
});

it('filters the source', function (): void {
    $catalogue = $this->catalogue;
    $search = static fn(SearchRequestBuilder $builder): ?array => $catalogue->search($builder->query(new TermQuery(new Field('id'), 'p-5'))->build())->hits->hits[0]->source;

    expect($search(SearchRequestBuilder::create()->sourceIncludes('title', 'price')))->toEqual(['title' => 'Running socks', 'price' => 9.99])
        ->and($search(SearchRequestBuilder::create()->sourceExcludes('variants', 'sug*')))->toHaveKey('title')->not->toHaveKeys(['variants', 'suggest'])
        ->and($search(SearchRequestBuilder::create()->source(Source::disabled())))->toBeNull();
});

it('highlights the matching terms', function (): void {
    $response = $this->catalogue->search(SearchRequestBuilder::create()
        ->query(new MatchQuery(new Field('title'), 'boots'))
        ->highlight(HighlightBuilder::create()->field('title')->type(HighlighterType::Unified)->tags('<mark>', '</mark>'))
        ->sortBy('id')
        ->build());

    expect(array_map(static fn(Hit $hit): array => $hit->highlight, $response->hits->hits))->toBe([
        ['title' => ['Waterproof hiking <mark>boots</mark>']],
        ['title' => ['Leather city <mark>boots</mark>']],
    ]);
});

it('collapses hits by a field and returns the inner hits of each group', function (): void {
    $response = $this->catalogue->search(SearchRequestBuilder::create()
        ->sortBy('popularity', SortOrder::Descending)
        ->collapse('brand', new InnerHits('cheapest', new Size(1), sort: [new FieldSort(new Field('price'))]))
        ->build());

    $groups = array_map(static fn(Hit $hit): array => [$hit->id, $hit->innerHits('cheapest')->hits[0]->id], $response->hits->hits);

    expect($groups)->toBe([['p-5', 'p-5'], ['p-2', 'p-7'], ['p-3', 'p-8']]);
});

it('counts total hits up to a limit and filters after aggregating', function (): void {
    $response = $this->catalogue->search(SearchRequestBuilder::create()
        ->trackTotalHits(TrackTotalHits::upTo(2))
        ->postFilter(new TermQuery(new Field('brand'), 'acme'))
        ->aggregation('brands', new TermsAggregation(new Field('brand')))
        ->build());

    expect($response->hits->total?->value)->toBe(2)
        ->and($response->hits->total?->relation)->toBe(TotalHitsRelation::GreaterThanOrEqualTo)
        ->and($response->hits)->toHaveCount(3)
        ->and($response->aggregations->buckets('brands')->keys())->toBe(['acme', 'globex', 'initech']);
});

it('leaves out hits below the minimum score', function (): void {
    $ids = $this->catalogue->ids(SearchRequestBuilder::create()
        ->query(new MatchQuery(new Field('title'), 'trail running'))
        ->minScore(0.5)
        ->build());

    expect($ids)->not->toBeEmpty()->not->toContain('p-3', 'p-8');
});

it('suggests corrections and completions', function (): void {
    $response = $this->catalogue->searchRaw(SearchRequestBuilder::create()
        ->size(0)
        ->suggest('spelling', new TermSuggester('runing', new Field('title')))
        ->suggest('phrase', new PhraseSuggester('trial runing', new Field('title')))
        ->suggest('completion', new CompletionSuggester('wat', new Field('suggest'), fuzziness: Fuzziness::edits(1)))
        ->build());

    expect($response['suggest']['spelling'][0]['options'][0]['text'] ?? null)->toBe('run')
        ->and($response['suggest']['phrase'][0]['options'] ?? null)->not->toBeEmpty()
        ->and($response['suggest']['completion'][0]['options'][0]['text'] ?? null)->toBe('Waterproof hiking boots');
});
