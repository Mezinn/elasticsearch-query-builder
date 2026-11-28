<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query\TermLevel;

/**
 * How a range query treats range fields, such as "date_range", that overlap the queried range.
 */
enum RangeRelation: string
{
    case Intersects = 'INTERSECTS';
    case Contains = 'CONTAINS';
    case Within = 'WITHIN';
}
