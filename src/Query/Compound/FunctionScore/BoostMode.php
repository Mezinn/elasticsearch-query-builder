<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore;

/**
 * How a function_score query combines the score of its functions with the score of its query.
 */
enum BoostMode: string
{
    case Multiply = 'multiply';
    case Replace = 'replace';
    case Sum = 'sum';
    case Average = 'avg';
    case Maximum = 'max';
    case Minimum = 'min';
}
