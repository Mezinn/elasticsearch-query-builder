<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Search;

use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyCollectionException;

/**
 * The sort values of the last hit of the previous page; the next page starts after it.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/paginate-search-results.html#search-after
 */
final readonly class SearchAfter
{
    /** @var non-empty-list<int|float|string|bool|null> */
    public array $values;

    /**
     * @param list<int|float|string|bool|null> $values one value per sort, in the order of the sorts
     *
     * @throws EmptyCollectionException
     */
    public function __construct(array $values)
    {
        if ($values === []) {
            throw EmptyCollectionException::needsOne('A search_after', 'sort value');
        }

        $this->values = $values;
    }
}
