<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query;

/**
 * What a full-text query matches when the analyser removes every term, for example stop words.
 */
enum ZeroTermsQuery: string
{
    case None = 'none';
    case All = 'all';
}
