<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Query\Boost;
use Mezinn\ElasticsearchQueryBuilder\Query\Builder\BoolQueryBuilder;
use Mezinn\ElasticsearchQueryBuilder\Query\Builder\FunctionScoreQueryBuilder;
use Mezinn\ElasticsearchQueryBuilder\Query\Builder\MultiMatchQueryBuilder;
use Mezinn\ElasticsearchQueryBuilder\Query\Builder\RangeQueryBuilder;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\ConstantScoreQuery;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\DisMaxQuery;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\BoostMode;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\DecayFunction;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\DecayFunctionType;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\FieldValueFactorFunction;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\FieldValueFactorModifier;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\RandomScoreFunction;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\ScoreMode;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\ScriptScoreFunction;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\Weight;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\WeightFunction;
use Mezinn\ElasticsearchQueryBuilder\Query\FullText\MatchPhraseQuery;
use Mezinn\ElasticsearchQueryBuilder\Query\FullText\MatchQuery;
use Mezinn\ElasticsearchQueryBuilder\Query\FullText\MultiMatchType;
use Mezinn\ElasticsearchQueryBuilder\Query\Fuzziness;
use Mezinn\ElasticsearchQueryBuilder\Query\Joining\NestedQuery;
use Mezinn\ElasticsearchQueryBuilder\Query\Joining\ScoreMode as NestedScoreMode;
use Mezinn\ElasticsearchQueryBuilder\Query\MatchAll\MatchAllQuery;
use Mezinn\ElasticsearchQueryBuilder\Query\MatchAll\MatchNoneQuery;
use Mezinn\ElasticsearchQueryBuilder\Query\MinimumShouldMatch;
use Mezinn\ElasticsearchQueryBuilder\Query\Operator;
use Mezinn\ElasticsearchQueryBuilder\Query\Query;
use Mezinn\ElasticsearchQueryBuilder\Query\QueryName;
use Mezinn\ElasticsearchQueryBuilder\Query\TermLevel\ExistsQuery;
use Mezinn\ElasticsearchQueryBuilder\Query\TermLevel\PrefixQuery;
use Mezinn\ElasticsearchQueryBuilder\Query\TermLevel\RangeBound;
use Mezinn\ElasticsearchQueryBuilder\Query\TermLevel\RangeQuery;
use Mezinn\ElasticsearchQueryBuilder\Query\TermLevel\TermQuery;
use Mezinn\ElasticsearchQueryBuilder\Query\TermLevel\TermsQuery;
use Mezinn\ElasticsearchQueryBuilder\Response\Hit;
use Mezinn\ElasticsearchQueryBuilder\Script\Script;
use Mezinn\ElasticsearchQueryBuilder\Script\ScriptParameters;
use Mezinn\ElasticsearchQueryBuilder\Search\Builder\SearchRequestBuilder;
use Mezinn\ElasticsearchQueryBuilder\Tests\Integration\Catalogue;

beforeEach(function (): void {
    $this->catalogue = Catalogue::index();
});

/**
 * Every matching product, by id.
 */
$matching = static fn(Catalogue $catalogue, Query $query): array => (static function (array $ids): array {
    sort($ids);

    return $ids;
})($catalogue->ids(SearchRequestBuilder::create()->query($query)->size(100)->build()));

it('matches term-level queries', function (Query $query, array $ids) use ($matching): void {
    expect($matching($this->catalogue, $query))->toBe($ids);
})->with([
    'term' => [new TermQuery(new Field('brand'), 'globex'), ['p-3', 'p-4', 'p-8']],
    'case-insensitive term' => [new TermQuery(new Field('brand'), 'GLOBEX', caseInsensitive: true), ['p-3', 'p-4', 'p-8']],
    'terms' => [new TermsQuery(new Field('tags'), ['new', 'trail']), ['p-1', 'p-2', 'p-3', 'p-5', 'p-6']],
    'boolean term' => [new TermQuery(new Field('in_stock'), false), ['p-4', 'p-8']],
    'number range' => [new RangeQuery(new Field('price'), RangeBound::inclusive(49), RangeBound::exclusive(119)), ['p-1', 'p-7']],
    'date range' => [new RangeQuery(new Field('created_at'), RangeBound::inclusive(new DateTimeImmutable('2026-02-01T00:00:00+00:00'))), ['p-2', 'p-5', 'p-6']],
    'formatted date range' => [new RangeQuery(new Field('created_at'), upperBound: RangeBound::exclusive('01.01.2026'), format: 'dd.MM.yyyy', timeZone: new DateTimeZone('Europe/Berlin')), ['p-3', 'p-4', 'p-8']],
    'exists' => [new ExistsQuery(new Field('discount')), ['p-1', 'p-4']],
    'prefix' => [new PrefixQuery(new Field('sku'), 'GL-'), ['p-3', 'p-4', 'p-8']],
    'match all' => [new MatchAllQuery(new Boost(2.0)), ['p-1', 'p-2', 'p-3', 'p-4', 'p-5', 'p-6', 'p-7', 'p-8']],
    'match none' => [new MatchNoneQuery(), []],
]);

it('matches full-text queries', function (Query $query, array $ids) use ($matching): void {
    expect($matching($this->catalogue, $query))->toBe($ids);
})->with([
    'match all terms' => [new MatchQuery(new Field('title'), 'running shoes', Operator::And), ['p-1', 'p-2', 'p-7']],
    'match with a typo' => [new MatchQuery(new Field('title'), 'runing', fuzziness: Fuzziness::auto()), ['p-1', 'p-2', 'p-5', 'p-6', 'p-7']],
    'match two of three terms' => [new MatchQuery(new Field('title'), 'trail running boots', minimumShouldMatch: MinimumShouldMatch::count(2)), ['p-1', 'p-6']],
    'phrase' => [new MatchPhraseQuery(new Field('title'), 'running shoes'), ['p-1', 'p-2', 'p-7']],
    'phrase with slop' => [new MatchPhraseQuery(new Field('title'), 'trail shoes', slop: 1), ['p-1']],
    'multi_match' => [MultiMatchQueryBuilder::create('trail')->field('title', 2)->field('tags')->type(MultiMatchType::MostFields)->build(), ['p-1', 'p-3', 'p-6']],
]);

it('combines queries in compound queries', function (Query $query, array $ids) use ($matching): void {
    expect($matching($this->catalogue, $query))->toBe($ids);
})->with([
    'bool' => [
        BoolQueryBuilder::create()
            ->must(new MatchQuery(new Field('title'), 'running'))
            ->filter(new TermQuery(new Field('in_stock'), true), RangeQueryBuilder::create('price')->lessThan(150))
            ->should(new TermQuery(new Field('tags'), 'sale'), new TermQuery(new Field('tags'), 'new'))
            ->minimumShouldMatch(MinimumShouldMatch::count(1))
            ->mustNot(new TermQuery(new Field('category'), 'accessories'))
            ->build(),
        ['p-1', 'p-2'],
    ],
    'dis_max' => [new DisMaxQuery([new TermQuery(new Field('brand'), 'initech'), new TermQuery(new Field('category'), 'boots')], 0.3), ['p-3', 'p-4', 'p-5', 'p-6']],
    'nested' => [
        new NestedQuery(
            new Field('variants'),
            BoolQueryBuilder::create()->filter(new TermQuery(new Field('variants.color'), 'black'), new TermQuery(new Field('variants.size'), '44'))->build(),
            NestedScoreMode::Maximum,
        ),
        ['p-2', 'p-3'],
    ],
]);

it('scores a constant_score query with its boost', function (): void {
    $response = $this->catalogue->search(SearchRequestBuilder::create()
        ->query(new ConstantScoreQuery(new TermQuery(new Field('brand'), 'initech'), new Boost(3.5)))
        ->build());

    expect(array_values(array_unique(array_map(static fn(Hit $hit): ?float => $hit->score, $response->hits->hits))))->toBe([3.5]);
});

it('scores with every kind of score function', function (): void {
    $response = $this->catalogue->search(SearchRequestBuilder::create()
        ->query(FunctionScoreQueryBuilder::create(new TermQuery(new Field('category'), 'shoes'))
            ->function(new WeightFunction(new Weight(100), new TermQuery(new Field('brand'), 'globex')))
            ->function(new FieldValueFactorFunction(new Field('popularity'), 0.01, FieldValueFactorModifier::Log1p, 1))
            ->function(new ScriptScoreFunction(Script::source("params.base + doc['price'].value / 1000", parameters: new ScriptParameters(['base' => 1]))))
            ->function(new RandomScoreFunction(42, new Field('_seq_no'), weight: new Weight(0.001)))
            ->function(new DecayFunction(DecayFunctionType::Gauss, new Field('created_at'), new DateTimeImmutable('2026-03-01T00:00:00+00:00'), '30d', decay: 0.5))
            ->scoreMode(ScoreMode::Sum)
            ->boostMode(BoostMode::Replace)
            ->name('ranking'))
        ->build());

    expect($response->hits->hits[0]->id)->toBe('p-8')
        ->and($response->hits->hits[0]->matchedQueries)->toBe(['ranking'])
        ->and($response->hits)->toHaveCount(4);
});

it('names the queries a hit matched', function (): void {
    $response = $this->catalogue->search(SearchRequestBuilder::create()
        ->query(BoolQueryBuilder::create()
            ->should(new TermQuery(new Field('tags'), 'sale', name: new QueryName('on sale')))
            ->should(new TermQuery(new Field('tags'), 'new', name: new QueryName('new'))))
        ->sortBy('id')
        ->build());

    $matched = [];

    foreach ($response->hits as $hit) {
        $names = $hit->matchedQueries;
        sort($names);
        $matched[] = [$hit->id => $names];
    }

    expect($matched)->toBe([
        ['p-1' => ['on sale']],
        ['p-2' => ['new']],
        ['p-4' => ['on sale']],
        ['p-5' => ['new', 'on sale']],
        ['p-8' => ['on sale']],
    ]);
});
