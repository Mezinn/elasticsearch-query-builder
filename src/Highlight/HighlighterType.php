<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Highlight;

/**
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/highlighting.html#highlighter-types
 */
enum HighlighterType: string
{
    case Unified = 'unified';
    case Plain = 'plain';
    case FastVector = 'fvh';
}
