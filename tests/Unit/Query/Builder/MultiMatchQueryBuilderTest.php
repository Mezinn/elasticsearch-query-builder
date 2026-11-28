<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Exception\DuplicateKeyException;
use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyCollectionException;
use Mezinn\ElasticsearchQueryBuilder\Exception\IncompatibleOptionsException;
use Mezinn\ElasticsearchQueryBuilder\Query\Builder\MultiMatchQueryBuilder;
use Mezinn\ElasticsearchQueryBuilder\Query\FullText\MultiMatchType;
use Mezinn\ElasticsearchQueryBuilder\Query\Fuzziness;
use Mezinn\ElasticsearchQueryBuilder\Query\MinimumShouldMatch;
use Mezinn\ElasticsearchQueryBuilder\Query\Operator;
use Mezinn\ElasticsearchQueryBuilder\Query\ZeroTermsQuery;

it('builds every option', function (): void {
    $query = MultiMatchQueryBuilder::create('running shoes')
        ->field('title', 3)
        ->field('description')
        ->field('tags.*', 0.5)
        ->type(MultiMatchType::BestFields)
        ->operator(Operator::And)
        ->minimumShouldMatch(MinimumShouldMatch::percentage(75))
        ->fuzziness(Fuzziness::auto())
        ->tieBreaker(0.3)
        ->analyzer('english')
        ->zeroTermsQuery(ZeroTermsQuery::None)
        ->boost(2)
        ->name('text')
        ->build();

    expect($query)->toSerializeTo(<<<'JSON'
        {"multi_match": {
            "query": "running shoes",
            "fields": ["title^3", "description", "tags.*^0.5"],
            "type": "best_fields",
            "operator": "and",
            "minimum_should_match": "75%",
            "fuzziness": "AUTO",
            "tie_breaker": 0.3,
            "analyzer": "english",
            "zero_terms_query": "none",
            "boost": 2.0,
            "_name": "text"
        }}
        JSON);
});

it('leaves the builder it was called on as it was', function (): void {
    $title = MultiMatchQueryBuilder::create('shoes')->field('title');

    expect($title->field('description')->build())->toSerializeTo('{"multi_match": {"query": "shoes", "fields": ["title", "description"]}}')
        ->and($title->build())->toSerializeTo('{"multi_match": {"query": "shoes", "fields": ["title"]}}');
});

it('checks the query when built', function (MultiMatchQueryBuilder $builder, string $exception): void {
    expect(static fn(): mixed => $builder->build())->toThrow($exception);
})->with([
    'without fields' => [MultiMatchQueryBuilder::create('shoes'), EmptyCollectionException::class],
    'with a field twice' => [MultiMatchQueryBuilder::create('shoes')->field('title')->field('title', 2), DuplicateKeyException::class],
    'with fuzzy phrases' => [MultiMatchQueryBuilder::create('shoes')->field('title')->type(MultiMatchType::Phrase)->fuzziness(Fuzziness::auto()), IncompatibleOptionsException::class],
]);
