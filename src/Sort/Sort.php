<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Sort;

use Mezinn\ElasticsearchQueryBuilder\Node;

/**
 * One entry of "sort". Hits are ordered by the first sort, ties by the next one and so on.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/sort-search-results.html
 */
interface Sort extends Node {}
