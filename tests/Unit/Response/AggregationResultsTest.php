<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Exception\DuplicateKeyException;
use Mezinn\ElasticsearchQueryBuilder\Exception\UnexpectedResponseException;
use Mezinn\ElasticsearchQueryBuilder\Response\Aggregation\Bucket;
use Mezinn\ElasticsearchQueryBuilder\Response\Aggregation\BucketPath;
use Mezinn\ElasticsearchQueryBuilder\Response\SearchResponse;

$response = static fn(array $aggregations): SearchResponse => SearchResponse::fromArray([
    'took' => 5,
    'timed_out' => false,
    'hits' => ['hits' => []],
    'aggregations' => $aggregations,
]);

$sizes = static fn(string $size, int $count, float $price): array => [
    'key' => $size,
    'doc_count' => $count,
    'average_price' => ['value' => $price],
];

/*
 * in_stock (filter) > categories (terms) > brands (terms) > variants (nested) > colors (terms) > sizes (terms)
 */
$deep = static fn(): array => ['in_stock' => [
    'doc_count' => 7,
    'categories' => ['buckets' => [
        ['key' => 'shoes', 'doc_count' => 5, 'brands' => ['buckets' => [
            ['key' => 'acme', 'doc_count' => 3, 'variants' => ['doc_count' => 6, 'colors' => ['buckets' => [
                ['key' => 'red', 'doc_count' => 4, 'sizes' => ['buckets' => [$sizes('42', 3, 79.0), $sizes('43', 1, 89.0)]]],
                ['key' => 'blue', 'doc_count' => 2, 'sizes' => ['buckets' => [$sizes('42', 2, 75.5)]]],
            ]]]],
        ]]],
        ['key' => 'boots', 'doc_count' => 2, 'brands' => ['buckets' => [
            ['key' => 'globex', 'doc_count' => 2, 'variants' => ['doc_count' => 2, 'colors' => ['buckets' => [
                ['key' => 'black', 'doc_count' => 2, 'sizes' => ['buckets' => [$sizes('44', 2, 129.0)]]],
            ]]]],
        ]]],
    ]],
]];

it('walks down six levels of aggregations, one path per bucket of the last level', function () use ($response, $deep): void {
    $rows = [];

    foreach ($response($deep())->aggregations->walk('in_stock', 'categories', 'brands', 'variants', 'colors', 'sizes') as $path) {
        $rows[] = [...$path->keys(), 'count' => $path->leaf()->docCount, 'price' => $path->leaf()->aggregations->metric('average_price')->value];
    }

    expect($rows)->toBe([
        ['in_stock' => null, 'categories' => 'shoes', 'brands' => 'acme', 'variants' => null, 'colors' => 'red', 'sizes' => '42', 'count' => 3, 'price' => 79.0],
        ['in_stock' => null, 'categories' => 'shoes', 'brands' => 'acme', 'variants' => null, 'colors' => 'red', 'sizes' => '43', 'count' => 1, 'price' => 89.0],
        ['in_stock' => null, 'categories' => 'shoes', 'brands' => 'acme', 'variants' => null, 'colors' => 'blue', 'sizes' => '42', 'count' => 2, 'price' => 75.5],
        ['in_stock' => null, 'categories' => 'boots', 'brands' => 'globex', 'variants' => null, 'colors' => 'black', 'sizes' => '44', 'count' => 2, 'price' => 129.0],
    ]);
});

it('gives every level of a path', function () use ($response, $deep): void {
    $paths = iterator_to_array($response($deep())->aggregations->walk('in_stock', 'categories', 'brands'), false);

    expect($paths)->toHaveCount(2)
        ->and(array_map(static fn(BucketPath $path): int => $path->bucket('in_stock')->docCount, $paths))->toBe([7, 7])
        ->and(array_map(static fn(BucketPath $path): int => $path->bucket('categories')->docCount, $paths))->toBe([5, 2])
        ->and(array_map(static fn(BucketPath $path): int|float|string|null => $path->leaf()->key, $paths))->toBe(['acme', 'globex']);
});

it('reads one level at a time', function () use ($response, $deep): void {
    $categories = $response($deep())->aggregations->bucket('in_stock')->aggregations->buckets('categories');

    expect($categories)->toHaveCount(2)
        ->and($categories->keys())->toBe(['shoes', 'boots'])
        ->and($categories->withKey('boots')->docCount)->toBe(2)
        ->and(array_map(static fn(Bucket $bucket): int => $bucket->docCount, iterator_to_array($categories)))->toBe([5, 2]);
});

it('reads keyed buckets, date keys and ranges without keys', function () use ($response): void {
    $aggregations = $response([
        'colors' => ['buckets' => ['red' => ['doc_count' => 3], 'blue' => ['doc_count' => 1]]],
        'months' => ['buckets' => [['key' => 1_767_225_600_000, 'key_as_string' => '2026-01', 'doc_count' => 4]]],
        'prices' => ['buckets' => [['to' => 50.0, 'doc_count' => 2], ['key' => 'expensive', 'from' => 50.0, 'doc_count' => 1]]],
        'brands' => ['doc_count_error_upper_bound' => 0, 'sum_other_doc_count' => 12, 'buckets' => []],
    ])->aggregations;

    expect($aggregations->buckets('colors')->keys())->toBe(['red', 'blue'])
        ->and($aggregations->buckets('months')->buckets[0]->key)->toBe(1_767_225_600_000)
        ->and($aggregations->buckets('months')->buckets[0]->keyAsString)->toBe('2026-01')
        ->and($aggregations->buckets('prices')->keys())->toBe([null, 'expensive'])
        ->and($aggregations->buckets('prices')->buckets[0]->aggregations->names())->toBe([])
        ->and($aggregations->buckets('brands'))->toHaveCount(0)
        ->and($aggregations->buckets('brands')->sumOtherDocCount)->toBe(12)
        ->and($aggregations->names())->toBe(['colors', 'months', 'prices', 'brands']);
});

it('reads metrics', function () use ($response): void {
    $aggregations = $response([
        'average_price' => ['value' => 79.5],
        'buyers' => ['value' => 42],
        'last_order' => ['value' => 1_767_225_600_000, 'value_as_string' => '2026-01-01T00:00:00.000Z'],
        'empty' => ['value' => null],
    ])->aggregations;

    expect($aggregations->metric('average_price')->value)->toBe(79.5)
        ->and($aggregations->metric('buyers')->value)->toBe(42.0)
        ->and($aggregations->metric('last_order')->valueAsString)->toBe('2026-01-01T00:00:00.000Z')
        ->and($aggregations->metric('empty')->value)->toBeNull()
        ->and($aggregations->has('empty'))->toBeTrue()
        ->and($aggregations->has('missing'))->toBeFalse();
});

it('reads a response without aggregations', function () use ($response): void {
    expect(SearchResponse::fromArray(['took' => 1, 'timed_out' => false, 'hits' => ['hits' => []]])->aggregations->names())->toBe([])
        ->and($response([])->aggregations->has('brands'))->toBeFalse();
});

it('names the path of a result of an unexpected kind', function (Closure $read, string $message) use ($response): void {
    expect(static fn(): mixed => $read($response(['brands' => ['buckets' => [['key' => 'acme', 'doc_count' => '3']]], 'price' => ['value' => 'high']])->aggregations))
        ->toThrow(UnexpectedResponseException::class, $message);
})->with([
    'missing' => [static fn($aggregations): mixed => $aggregations->buckets('colors'), 'The response has no "aggregations.colors".'],
    'wrong type' => [static fn($aggregations): mixed => $aggregations->buckets('brands'), 'Expected an integer at "aggregations.brands.buckets.0.doc_count", got string.'],
    'not a metric' => [static fn($aggregations): mixed => $aggregations->metric('brands'), 'The response has no "aggregations.brands.value".'],
    'not a number' => [static fn($aggregations): mixed => $aggregations->metric('price'), 'Expected a number at "aggregations.price.value", got string.'],
    'not buckets' => [static fn($aggregations): mixed => iterator_to_array($aggregations->walk('price')), 'Expected a bucket aggregation at "aggregations.price", got array.'],
]);

it('fails on a bucket key the buckets do not have', function () use ($response, $deep): void {
    $response($deep())->aggregations->bucket('in_stock')->aggregations->buckets('categories')->withKey('sandals');
})->throws(UnexpectedResponseException::class, 'The response has no "buckets.sandals".');

it('walks every aggregation once', function () use ($response, $deep): void {
    iterator_to_array($response($deep())->aggregations->walk('in_stock', 'categories', 'in_stock'));
})->throws(DuplicateKeyException::class, '"in_stock" is already in the aggregations to walk.');
