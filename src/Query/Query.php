<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query;

use Mezinn\ElasticsearchQueryBuilder\Node;

/**
 * A query clause: the value of "query", "post_filter", a bool clause and so on.
 */
interface Query extends Node {}
