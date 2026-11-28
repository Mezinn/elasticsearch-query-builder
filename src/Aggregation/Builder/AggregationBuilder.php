<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Aggregation\Builder;

use Mezinn\ElasticsearchQueryBuilder\Aggregation\Aggregation;
use Mezinn\ElasticsearchQueryBuilder\NodeBuilder;

/**
 * Builds an aggregation. Wherever a builder takes an aggregation, it takes an aggregation builder too.
 */
interface AggregationBuilder extends NodeBuilder
{
    public function build(): Aggregation;
}
