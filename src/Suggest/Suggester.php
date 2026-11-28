<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Suggest;

use Mezinn\ElasticsearchQueryBuilder\Node;

/**
 * A suggester with its input text, without its name: the name is the key it gets in "suggest".
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/search-suggesters.html
 */
interface Suggester extends Node {}
