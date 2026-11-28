<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query;

/**
 * Whether a document must match any or all of the terms of an analysed query.
 */
enum Operator: string
{
    case Or = 'or';
    case And = 'and';
}
