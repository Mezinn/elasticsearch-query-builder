<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Suggest;

/**
 * For which terms of the text a term suggester suggests corrections.
 */
enum SuggestMode: string
{
    /** Only for terms that are not in the index. */
    case Missing = 'missing';

    /** For any term, with corrections that occur in more documents than the term. */
    case Popular = 'popular';

    /** For any term. */
    case Always = 'always';
}
