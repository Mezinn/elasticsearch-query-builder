<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Highlight;

/**
 * The order of the fragments: as they appear in the text, or the best first.
 */
enum HighlightOrder: string
{
    case None = 'none';
    case Score = 'score';
}
