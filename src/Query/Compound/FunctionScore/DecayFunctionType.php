<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore;

/**
 * The curve along which a decay function lowers the score with the distance from the origin.
 */
enum DecayFunctionType: string
{
    case Gauss = 'gauss';
    case Exponential = 'exp';
    case Linear = 'linear';
}
