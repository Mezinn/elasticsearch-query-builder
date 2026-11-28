<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Sort;

/**
 * The type of the values a sort script returns.
 */
enum ScriptSortType: string
{
    case Number = 'number';
    case String = 'string';
    case Version = 'version';
}
