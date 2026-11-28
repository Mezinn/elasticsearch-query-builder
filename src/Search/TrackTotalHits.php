<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Search;

use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;

/**
 * How exactly a search counts the matching documents. By default it counts up to 10 000.
 */
final readonly class TrackTotalHits
{
    private function __construct(
        public bool|int $value,
    ) {}

    public static function accurately(): self
    {
        return new self(true);
    }

    public static function disabled(): self
    {
        return new self(false);
    }

    /**
     * Counts exactly up to the limit and reports "gte" the limit above it.
     *
     * @throws ValueOutOfRangeException
     */
    public static function upTo(int $limit): self
    {
        if ($limit < 0) {
            throw ValueOutOfRangeException::negative('limit of tracked total hits', $limit);
        }

        return new self($limit);
    }
}
