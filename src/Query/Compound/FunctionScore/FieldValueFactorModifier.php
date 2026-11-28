<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore;

/**
 * The function a field_value_factor applies to the field value after multiplying it by the factor.
 */
enum FieldValueFactorModifier: string
{
    case None = 'none';
    case Log = 'log';
    case Log1p = 'log1p';
    case Log2p = 'log2p';
    case Ln = 'ln';
    case Ln1p = 'ln1p';
    case Ln2p = 'ln2p';
    case Square = 'square';
    case SquareRoot = 'sqrt';
    case Reciprocal = 'reciprocal';
}
