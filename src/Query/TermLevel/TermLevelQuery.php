<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query\TermLevel;

use Mezinn\ElasticsearchQueryBuilder\Query\Query;

/**
 * A query that matches exact, unanalysed values of structured fields.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/term-level-queries.html
 */
interface TermLevelQuery extends Query {}
