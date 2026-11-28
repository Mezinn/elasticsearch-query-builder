<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query\Joining;

/**
 * How the scores of the matching nested or child documents make up the score of the parent.
 */
enum ScoreMode: string
{
    case Average = 'avg';
    case Maximum = 'max';
    case Minimum = 'min';
    case None = 'none';
    case Sum = 'sum';
}
