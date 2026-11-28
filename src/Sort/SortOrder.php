<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Sort;

enum SortOrder: string
{
    case Ascending = 'asc';
    case Descending = 'desc';
}
