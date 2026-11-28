<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query\Builder;

use Mezinn\ElasticsearchQueryBuilder\NodeBuilder;
use Mezinn\ElasticsearchQueryBuilder\Query\Query;

/**
 * Builds a query. Wherever a builder takes a query, it takes a query builder too.
 */
interface QueryBuilder extends NodeBuilder
{
    public function build(): Query;
}
