<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Aggregation;

use Mezinn\ElasticsearchQueryBuilder\Node;

/**
 * An aggregation, without its name: the name is the key it gets in "aggs".
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/search-aggregations.html
 */
interface Aggregation extends Node {}
