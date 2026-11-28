<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Highlight;

/**
 * Whether the text around the tags is escaped as HTML.
 */
enum HighlightEncoder: string
{
    case Default = 'default';
    case Html = 'html';
}
