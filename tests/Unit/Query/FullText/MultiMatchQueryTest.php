<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Exception\DuplicateKeyException;
use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyCollectionException;
use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyValueException;
use Mezinn\ElasticsearchQueryBuilder\Exception\IncompatibleOptionsException;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\FieldPattern;
use Mezinn\ElasticsearchQueryBuilder\Query\Boost;
use Mezinn\ElasticsearchQueryBuilder\Query\BoostedField;
use Mezinn\ElasticsearchQueryBuilder\Query\FullText\MultiMatchQuery;
use Mezinn\ElasticsearchQueryBuilder\Query\FullText\MultiMatchType;
use Mezinn\ElasticsearchQueryBuilder\Query\Fuzziness;
use Mezinn\ElasticsearchQueryBuilder\Query\MinimumShouldMatch;
use Mezinn\ElasticsearchQueryBuilder\Query\Operator;
use Mezinn\ElasticsearchQueryBuilder\Query\QueryName;
use Mezinn\ElasticsearchQueryBuilder\Query\ZeroTermsQuery;

$everyOption = <<<'JSON'
    {"multi_match": {
        "query": "running shoes",
        "fields": ["title^3", "description", "tags.*"],
        "type": "most_fields",
        "operator": "or",
        "minimum_should_match": 2,
        "fuzziness": "AUTO:4,8",
        "tie_breaker": 0.3,
        "analyzer": "english",
        "zero_terms_query": "all",
        "boost": 1.5,
        "_name": "text"
    }}
    JSON;

$fields = static fn(): array => [
    new BoostedField(new FieldPattern('title'), new Boost(3.0)),
    new BoostedField(new FieldPattern('description')),
    new BoostedField(new FieldPattern('tags.*')),
];

it('serializes the text and the fields', function (): void {
    expect(new MultiMatchQuery('running shoes', [new BoostedField(new FieldPattern('title'))]))
        ->toSerializeTo('{"multi_match": {"query": "running shoes", "fields": ["title"]}}');
});

it('serializes every option', function () use ($everyOption, $fields): void {
    $query = new MultiMatchQuery(
        'running shoes',
        $fields(),
        type: MultiMatchType::MostFields,
        operator: Operator::Or,
        minimumShouldMatch: MinimumShouldMatch::count(2),
        fuzziness: Fuzziness::autoBetween(4, 8),
        tieBreaker: 0.3,
        analyzer: 'english',
        zeroTermsQuery: ZeroTermsQuery::All,
        boost: new Boost(1.5),
        name: new QueryName('text'),
    );

    expect($query)->toSerializeTo($everyOption);
});

it('copies itself with any option changed', function () use ($everyOption, $fields): void {
    $query = new MultiMatchQuery('boots', [new BoostedField(new FieldPattern('name'))]);

    $copy = $query
        ->withQuery('running shoes')
        ->withFields($fields())
        ->withType(MultiMatchType::MostFields)
        ->withOperator(Operator::Or)
        ->withMinimumShouldMatch(MinimumShouldMatch::count(2))
        ->withFuzziness(Fuzziness::autoBetween(4, 8))
        ->withTieBreaker(0.3)
        ->withAnalyzer('english')
        ->withZeroTermsQuery(ZeroTermsQuery::All)
        ->withBoost(new Boost(1.5))
        ->withName(new QueryName('text'));

    expect($copy)->toSerializeTo($everyOption)
        ->and($query)->toSerializeTo('{"multi_match": {"query": "boots", "fields": ["name"]}}');
});

it('needs at least one field', function (): void {
    new MultiMatchQuery('shoes', []);
})->throws(EmptyCollectionException::class, 'A multi_match query needs at least one field.');

it('rejects a field listed twice', function (): void {
    new MultiMatchQuery('shoes', [
        new BoostedField(new FieldPattern('title')),
        new BoostedField(new FieldPattern('title'), new Boost(2.0)),
    ]);
})->throws(DuplicateKeyException::class, '"title" is already in the multi_match query.');

it('allows fuzziness for the types that support it', function (MultiMatchType $type) use ($fields): void {
    expect(new MultiMatchQuery('shoes', $fields(), type: $type, fuzziness: Fuzziness::auto()))
        ->toBeInstanceOf(MultiMatchQuery::class);
})->with([MultiMatchType::BestFields, MultiMatchType::MostFields, MultiMatchType::BoolPrefix]);

it('rejects fuzziness for the types that do not support it', function (MultiMatchType $type) use ($fields): void {
    expect(static fn(): MultiMatchQuery => new MultiMatchQuery('shoes', $fields(), type: $type, fuzziness: Fuzziness::auto()))
        ->toThrow(IncompatibleOptionsException::class, sprintf('A multi_match query of type "%s" does not support fuzziness.', $type->value));
})->with([MultiMatchType::CrossFields, MultiMatchType::Phrase, MultiMatchType::PhrasePrefix]);

it('keeps the tie breaker between 0 and 1', function (float $tieBreaker) use ($fields): void {
    new MultiMatchQuery('shoes', $fields(), tieBreaker: $tieBreaker);
})->with([-0.1, 1.1])->throws(ValueOutOfRangeException::class);

it('rejects an empty analyzer', function () use ($fields): void {
    new MultiMatchQuery('shoes', $fields(), analyzer: '');
})->throws(EmptyValueException::class);
