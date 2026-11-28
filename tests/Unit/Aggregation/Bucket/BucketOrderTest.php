<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket\BucketOrder;
use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyValueException;
use Mezinn\ElasticsearchQueryBuilder\Sort\SortOrder;

it('orders by count, key or a sub-aggregation', function (BucketOrder $order, string $json): void {
    expect($order)->toSerializeTo($json);
})->with([
    [BucketOrder::byCount(SortOrder::Descending), '{"_count": "desc"}'],
    [BucketOrder::byKey(SortOrder::Ascending), '{"_key": "asc"}'],
    [BucketOrder::byAggregation('price_stats.avg', SortOrder::Descending), '{"price_stats.avg": "desc"}'],
]);

it('rejects an empty aggregation path', function (): void {
    BucketOrder::byAggregation('', SortOrder::Ascending);
})->throws(EmptyValueException::class);
