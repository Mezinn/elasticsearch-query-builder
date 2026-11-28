<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket;

use Mezinn\ElasticsearchQueryBuilder\Aggregation\Aggregation;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Aggregations;

/**
 * An aggregation that groups documents into buckets. Sub-aggregations run once per bucket.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/search-aggregations-bucket.html
 */
interface BucketAggregation extends Aggregation
{
    public function aggregations(): Aggregations;

    public function withAggregations(Aggregations $aggregations): self;
}
