<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyValueException;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Query\Boost;
use Mezinn\ElasticsearchQueryBuilder\Query\FullText\MatchPhraseQuery;
use Mezinn\ElasticsearchQueryBuilder\Query\QueryName;
use Mezinn\ElasticsearchQueryBuilder\Query\ZeroTermsQuery;

$everyOption = <<<'JSON'
    {"match_phrase": {"title": {
        "query": "trail running",
        "slop": 1,
        "analyzer": "english",
        "zero_terms_query": "none",
        "boost": 3.0,
        "_name": "phrase"
    }}}
    JSON;

it('serializes the phrase in the long form', function (): void {
    expect(new MatchPhraseQuery(new Field('title'), 'trail running'))
        ->toSerializeTo('{"match_phrase": {"title": {"query": "trail running"}}}');
});

it('serializes every option', function () use ($everyOption): void {
    $query = new MatchPhraseQuery(
        new Field('title'),
        'trail running',
        slop: 1,
        analyzer: 'english',
        zeroTermsQuery: ZeroTermsQuery::None,
        boost: new Boost(3.0),
        name: new QueryName('phrase'),
    );

    expect($query)->toSerializeTo($everyOption);
});

it('copies itself with any option changed', function () use ($everyOption): void {
    $query = new MatchPhraseQuery(new Field('description'), 'road running');

    $copy = $query
        ->withField(new Field('title'))
        ->withQuery('trail running')
        ->withSlop(1)
        ->withAnalyzer('english')
        ->withZeroTermsQuery(ZeroTermsQuery::None)
        ->withBoost(new Boost(3.0))
        ->withName(new QueryName('phrase'));

    expect($copy)->toSerializeTo($everyOption)
        ->and($query)->toSerializeTo('{"match_phrase": {"description": {"query": "road running"}}}');
});

it('rejects a negative slop', function (): void {
    new MatchPhraseQuery(new Field('title'), 'trail running', slop: -1);
})->throws(ValueOutOfRangeException::class, 'The slop must not be negative, got -1.');

it('rejects an empty analyzer', function (): void {
    new MatchPhraseQuery(new Field('title'), 'trail running', analyzer: '');
})->throws(EmptyValueException::class);
