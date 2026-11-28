<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Aggregation\Metric;

use Mezinn\ElasticsearchQueryBuilder\Aggregation\Aggregation;

/**
 * An aggregation that computes values, such as an average, from the documents of its bucket.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/search-aggregations-metrics.html
 */
interface MetricAggregation extends Aggregation {}
