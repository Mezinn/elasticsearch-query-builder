<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore;

use Mezinn\ElasticsearchQueryBuilder\Node;

/**
 * One entry of "functions" in a function_score query. Every function can be limited to the
 * documents that match a filter and multiplied by a weight.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/query-dsl-function-score-query.html
 */
interface ScoreFunction extends Node {}
