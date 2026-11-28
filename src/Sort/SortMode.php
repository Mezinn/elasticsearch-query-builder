<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Sort;

/**
 * Which value of a multi-valued field a document is sorted by.
 */
enum SortMode: string
{
    case Minimum = 'min';
    case Maximum = 'max';
    case Sum = 'sum';
    case Average = 'avg';
    case Median = 'median';
}
