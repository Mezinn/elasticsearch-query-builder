<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket\BucketOrder;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket\BucketRange;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket\CalendarInterval;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket\DateHistogramAggregation;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket\FilterAggregation;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket\FiltersAggregation;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket\FixedInterval;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket\HistogramAggregation;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket\NestedAggregation;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket\RangeAggregation;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket\TermsAggregation;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket\TimeUnit;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Builder\BucketAggregationBuilder;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Metric\AvgAggregation;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Metric\CardinalityAggregation;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Metric\MaxAggregation;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Metric\MinAggregation;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Metric\SumAggregation;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Query\TermLevel\TermQuery;
use Mezinn\ElasticsearchQueryBuilder\Response\Aggregation\Bucket;
use Mezinn\ElasticsearchQueryBuilder\Search\Builder\SearchRequestBuilder;
use Mezinn\ElasticsearchQueryBuilder\Size;
use Mezinn\ElasticsearchQueryBuilder\Sort\SortOrder;
use Mezinn\ElasticsearchQueryBuilder\Tests\Integration\Catalogue;

beforeEach(function (): void {
    $this->catalogue = Catalogue::index();
});

$counts = static fn(iterable $buckets): array => array_map(
    static fn(Bucket $bucket): array => [$bucket->keyAsString ?? $bucket->key, $bucket->docCount],
    is_array($buckets) ? $buckets : iterator_to_array($buckets),
);

it('computes metrics', function (): void {
    $aggregations = $this->catalogue->search(SearchRequestBuilder::create()
        ->size(0)
        ->aggregation('average_price', new AvgAggregation(new Field('price')))
        ->aggregation('revenue', new SumAggregation(new Field('popularity')))
        ->aggregation('cheapest', new MinAggregation(new Field('price')))
        ->aggregation('dearest', new MaxAggregation(new Field('price')))
        ->aggregation('average_rating', new AvgAggregation(new Field('rating'), missing: 0))
        ->aggregation('brands', new CardinalityAggregation(new Field('brand'), 100))
        ->build())->aggregations;

    expect($aggregations->metric('average_price')->value)->toEqualWithDelta(96.79875, 0.0001)
        ->and($aggregations->metric('revenue')->value)->toBe(1195.0)
        ->and($aggregations->metric('cheapest')->value)->toBe(9.99)
        ->and($aggregations->metric('dearest')->value)->toBe(199.0)
        ->and($aggregations->metric('average_rating')->value)->toEqualWithDelta(3.5625, 0.0001)
        ->and($aggregations->metric('brands')->value)->toBe(3.0);
});

it('groups into buckets', function () use ($counts): void {
    $aggregations = $this->catalogue->search(SearchRequestBuilder::create()
        ->size(0)
        ->aggregation('brands', new TermsAggregation(new Field('brand'), new Size(2), order: [BucketOrder::byCount(SortOrder::Descending), BucketOrder::byKey(SortOrder::Ascending)]))
        ->aggregation('prices', new HistogramAggregation(new Field('price'), 100, minDocCount: 0))
        ->aggregation('months', new DateHistogramAggregation(new Field('created_at'), CalendarInterval::Quarter, format: 'yyyy-QQQ', minDocCount: 1))
        ->aggregation('weeks', new DateHistogramAggregation(new Field('created_at'), new FixedInterval(30, TimeUnit::Days), minDocCount: 1))
        ->aggregation('ranges', new RangeAggregation(new Field('price'), [new BucketRange(to: 50, key: 'cheap'), new BucketRange(50, 150), new BucketRange(from: 150)], keyed: true))
        ->aggregation('stock', new FiltersAggregation(['in stock' => new TermQuery(new Field('in_stock'), true)], otherBucketKey: 'sold out'))
        ->build())->aggregations;

    expect($counts($aggregations->buckets('brands')))->toBe([['acme', 3], ['globex', 3]])
        ->and($aggregations->buckets('brands')->sumOtherDocCount)->toBe(2)
        ->and($counts($aggregations->buckets('prices')))->toBe([[0.0, 4], [100.0, 4]])
        ->and($counts($aggregations->buckets('months')))->toBe([['2024-Q3', 1], ['2025-Q4', 2], ['2026-Q1', 5]])
        ->and(array_sum(array_map(static fn(Bucket $bucket): int => $bucket->docCount, $aggregations->buckets('weeks')->buckets)))->toBe(8)
        ->and($counts($aggregations->buckets('ranges')))->toBe([['cheap', 3], ['50.0-150.0', 4], ['150.0-*', 1]])
        ->and($counts($aggregations->buckets('stock')))->toBe([['in stock', 6], ['sold out', 2]]);
});

it('walks down six levels of nested aggregations', function (): void {
    $request = SearchRequestBuilder::create()
        ->size(0)
        ->aggregation('in_stock', BucketAggregationBuilder::create(new FilterAggregation(new TermQuery(new Field('in_stock'), true)))
            ->aggregation('categories', BucketAggregationBuilder::create(new TermsAggregation(new Field('category'), order: [BucketOrder::byKey(SortOrder::Ascending)]))
                ->aggregation('brands', BucketAggregationBuilder::create(new TermsAggregation(new Field('brand'), order: [BucketOrder::byKey(SortOrder::Ascending)]))
                    ->aggregation('variants', BucketAggregationBuilder::create(new NestedAggregation(new Field('variants')))
                        ->aggregation('colors', BucketAggregationBuilder::create(new TermsAggregation(new Field('variants.color'), order: [BucketOrder::byKey(SortOrder::Ascending)]))
                            ->aggregation('sizes', BucketAggregationBuilder::create(new TermsAggregation(new Field('variants.size'), order: [BucketOrder::byKey(SortOrder::Ascending)]))
                                ->aggregation('average_price', new AvgAggregation(new Field('variants.price')))))))))
        ->build();

    $rows = [];

    foreach ($this->catalogue->search($request)->aggregations->walk('in_stock', 'categories', 'brands', 'variants', 'colors', 'sizes') as $path) {
        $keys = $path->keys();
        $rows[] = sprintf(
            '%s/%s/%s/%s: %d at %.2f',
            $keys['categories'],
            $keys['brands'],
            $keys['colors'],
            $keys['sizes'],
            $path->leaf()->docCount,
            $path->leaf()->aggregations->metric('average_price')->value,
        );
    }

    expect($rows)->toBe([
        'accessories/initech/white/M: 1 at 9.99',
        'apparel/initech/red/L: 1 at 199.00',
        'apparel/initech/red/M: 1 at 199.00',
        'boots/globex/black/44: 1 at 159.50',
        'boots/globex/brown/43: 1 at 149.50',
        'shoes/acme/black/44: 1 at 119.00',
        'shoes/acme/blue/42: 2 at 99.45',
        'shoes/acme/red/32: 1 at 49.00',
        'shoes/acme/red/42: 1 at 89.90',
        'shoes/acme/red/43: 1 at 89.90',
    ]);
});
