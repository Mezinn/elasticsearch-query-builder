<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Exception\UnexpectedResponseException;
use Mezinn\ElasticsearchQueryBuilder\Response\Hit;
use Mezinn\ElasticsearchQueryBuilder\Response\SearchResponse;
use Mezinn\ElasticsearchQueryBuilder\Response\TotalHitsRelation;

$searchResponse = static fn(array $hits): array => ['took' => 3, 'timed_out' => false, 'hits' => $hits];

$body = $searchResponse([
    'total' => ['value' => 10_000, 'relation' => 'gte'],
    'max_score' => 2.5,
    'hits' => [
        [
            '_index' => 'products-v2',
            '_id' => 'p-1',
            '_score' => 2.5,
            '_source' => ['title' => 'Trail running shoes', 'price' => 89.9],
            'highlight' => ['title' => ['Trail <em>running</em> shoes']],
            'sort' => [2.5, 'p-1'],
            'matched_queries' => ['title'],
            'inner_hits' => ['cheapest' => ['hits' => [
                'total' => ['value' => 1, 'relation' => 'eq'],
                'max_score' => null,
                'hits' => [['_index' => 'products-v2', '_id' => 'p-7', '_score' => null, '_source' => ['price' => 49]]],
            ]]],
        ],
        ['_index' => 'products-v2', '_id' => 'p-2', '_score' => 1, 'sort' => [1.0, 'p-2']],
    ],
]);

it('reads the response and its hits', function () use ($body): void {
    $response = SearchResponse::fromArray($body);

    expect($response->took)->toBe(3)
        ->and($response->timedOut)->toBeFalse()
        ->and($response->hits->total?->value)->toBe(10_000)
        ->and($response->hits->total?->relation)->toBe(TotalHitsRelation::GreaterThanOrEqualTo)
        ->and($response->hits->total?->isExact())->toBeFalse()
        ->and($response->hits->maxScore)->toBe(2.5)
        ->and($response->hits)->toHaveCount(2);

    $first = $response->hits->hits[0];

    expect($first->index)->toBe('products-v2')
        ->and($first->id)->toBe('p-1')
        ->and($first->score)->toBe(2.5)
        ->and($first->source)->toBe(['title' => 'Trail running shoes', 'price' => 89.9])
        ->and($first->highlight)->toBe(['title' => ['Trail <em>running</em> shoes']])
        ->and($first->sort)->toBe([2.5, 'p-1'])
        ->and($first->matchedQueries)->toBe(['title'])
        ->and($first->innerHits('cheapest')->hits[0]->source)->toBe(['price' => 49]);
});

it('iterates over the hits', function () use ($body): void {
    $ids = array_map(static fn(Hit $hit): string => $hit->id, iterator_to_array(SearchResponse::fromArray($body)->hits));

    expect($ids)->toBe(['p-1', 'p-2']);
});

it('leaves out what the response does not have', function () use ($searchResponse): void {
    $response = SearchResponse::fromArray($searchResponse([
        'max_score' => null,
        'hits' => [['_index' => 'products', '_id' => 'p-1', '_score' => null]],
    ]));
    $hit = $response->hits->hits[0];

    expect($response->hits->total)->toBeNull()
        ->and($response->hits->maxScore)->toBeNull()
        ->and($hit->score)->toBeNull()
        ->and($hit->source)->toBeNull()
        ->and($hit->highlight)->toBe([])
        ->and($hit->sort)->toBe([])
        ->and($hit->matchedQueries)->toBe([]);
});

it('starts the next page after the last hit', function () use ($body, $searchResponse): void {
    expect(SearchResponse::fromArray($body)->hits->searchAfter()?->values)->toBe([1.0, 'p-2'])
        ->and(SearchResponse::fromArray($searchResponse(['hits' => []]))->hits->searchAfter())->toBeNull()
        ->and(SearchResponse::fromArray($searchResponse(['hits' => [['_index' => 'products', '_id' => 'p-1']]]))->hits->searchAfter())->toBeNull();
});

it('names the path of a value of an unexpected type', function (array $response, string $message): void {
    expect(static fn(): SearchResponse => SearchResponse::fromArray($response))
        ->toThrow(UnexpectedResponseException::class, $message);
})->with([
    'missing' => [['took' => 1, 'timed_out' => false], 'The response has no "hits".'],
    'wrong type' => [$searchResponse(['hits' => [['_index' => 'products', '_id' => 7]]]), 'Expected a string at "hits.hits.0._id", got int.'],
    'not an object' => [$searchResponse(['hits' => ['p-1']]), 'Expected an object at "hits.hits.0", got string.'],
    'unknown relation' => [$searchResponse(['total' => ['value' => 1, 'relation' => 'lt'], 'hits' => []]), 'Expected "eq" or "gte" at "hits.total.relation", got string.'],
]);

it('fails on inner hits the hit does not have', function () use ($body): void {
    SearchResponse::fromArray($body)->hits->hits[1]->innerHits('cheapest');
})->throws(UnexpectedResponseException::class, 'The response has no "inner_hits.cheapest".');
