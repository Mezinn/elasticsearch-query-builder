<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Response;

/**
 * Whether the total number of hits is exact or a lower bound.
 */
enum TotalHitsRelation: string
{
    case EqualTo = 'eq';
    case GreaterThanOrEqualTo = 'gte';
}
