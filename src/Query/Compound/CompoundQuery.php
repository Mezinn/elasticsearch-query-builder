<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query\Compound;

use Mezinn\ElasticsearchQueryBuilder\Query\Query;

/**
 * A query that wraps other queries and combines their results or scores.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/compound-queries.html
 */
interface CompoundQuery extends Query {}
