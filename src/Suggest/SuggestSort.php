<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Suggest;

/**
 * The order of the corrections of a term suggester.
 */
enum SuggestSort: string
{
    case Score = 'score';
    case Frequency = 'frequency';
}
