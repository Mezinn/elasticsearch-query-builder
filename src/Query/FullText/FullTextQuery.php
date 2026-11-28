<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query\FullText;

use Mezinn\ElasticsearchQueryBuilder\Query\Query;

/**
 * A query that analyses its text the way the field was analysed when indexed.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/full-text-queries.html
 */
interface FullTextQuery extends Query {}
