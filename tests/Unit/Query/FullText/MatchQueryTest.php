<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyValueException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Query\Boost;
use Mezinn\ElasticsearchQueryBuilder\Query\FullText\MatchQuery;
use Mezinn\ElasticsearchQueryBuilder\Query\Fuzziness;
use Mezinn\ElasticsearchQueryBuilder\Query\MinimumShouldMatch;
use Mezinn\ElasticsearchQueryBuilder\Query\Operator;
use Mezinn\ElasticsearchQueryBuilder\Query\QueryName;
use Mezinn\ElasticsearchQueryBuilder\Query\ZeroTermsQuery;

$everyOption = <<<'JSON'
    {"match": {"title": {
        "query": "running shoes",
        "operator": "and",
        "minimum_should_match": "75%",
        "fuzziness": "AUTO",
        "analyzer": "english",
        "zero_terms_query": "all",
        "boost": 2.0,
        "_name": "title"
    }}}
    JSON;

it('serializes the text in the long form', function (): void {
    expect(new MatchQuery(new Field('title'), 'running shoes'))
        ->toSerializeTo('{"match": {"title": {"query": "running shoes"}}}');
});

it('serializes every option', function () use ($everyOption): void {
    $query = new MatchQuery(
        new Field('title'),
        'running shoes',
        operator: Operator::And,
        minimumShouldMatch: MinimumShouldMatch::percentage(75),
        fuzziness: Fuzziness::auto(),
        analyzer: 'english',
        zeroTermsQuery: ZeroTermsQuery::All,
        boost: new Boost(2.0),
        name: new QueryName('title'),
    );

    expect($query)->toSerializeTo($everyOption);
});

it('copies itself with any option changed', function () use ($everyOption): void {
    $query = new MatchQuery(new Field('description'), 'boots');

    $copy = $query
        ->withField(new Field('title'))
        ->withQuery('running shoes')
        ->withOperator(Operator::And)
        ->withMinimumShouldMatch(MinimumShouldMatch::percentage(75))
        ->withFuzziness(Fuzziness::auto())
        ->withAnalyzer('english')
        ->withZeroTermsQuery(ZeroTermsQuery::All)
        ->withBoost(new Boost(2.0))
        ->withName(new QueryName('title'));

    expect($copy)->toSerializeTo($everyOption)
        ->and($query)->toSerializeTo('{"match": {"description": {"query": "boots"}}}');
});

it('rejects an empty analyzer', function (): void {
    new MatchQuery(new Field('title'), 'shoes', analyzer: '');
})->throws(EmptyValueException::class, 'The analyzer must not be empty.');
