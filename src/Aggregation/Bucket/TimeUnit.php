<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket;

/**
 * A unit of a fixed interval. Months and longer units vary in length and have no fixed unit.
 */
enum TimeUnit: string
{
    case Milliseconds = 'ms';
    case Seconds = 's';
    case Minutes = 'm';
    case Hours = 'h';
    case Days = 'd';
}
