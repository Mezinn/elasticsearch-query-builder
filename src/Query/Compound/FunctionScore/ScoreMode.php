<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore;

/**
 * How a function_score query combines the results of its functions.
 */
enum ScoreMode: string
{
    case Multiply = 'multiply';
    case Sum = 'sum';
    case Average = 'avg';
    case First = 'first';
    case Maximum = 'max';
    case Minimum = 'min';
}
