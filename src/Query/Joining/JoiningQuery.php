<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query\Joining;

use Mezinn\ElasticsearchQueryBuilder\Query\Query;

/**
 * A query that matches documents by their nested or related documents.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/joining-queries.html
 */
interface JoiningQuery extends Query {}
