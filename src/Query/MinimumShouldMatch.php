<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query;

use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;

/**
 * How many optional clauses or terms a document must match.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/query-dsl-minimum-should-match.html
 */
final readonly class MinimumShouldMatch
{
    private function __construct(
        public int|string $value,
    ) {}

    /**
     * A fixed number of clauses. A negative number means all clauses but that many.
     */
    public static function count(int $count): self
    {
        return new self($count);
    }

    /**
     * A share of the clauses, rounded down. A negative share means all clauses but that share.
     *
     * @throws ValueOutOfRangeException
     */
    public static function percentage(int $percentage): self
    {
        if ($percentage < -100 || $percentage > 100) {
            throw ValueOutOfRangeException::notBetween('percentage of clauses that should match', $percentage, -100, 100);
        }

        return new self(sprintf('%d%%', $percentage));
    }
}
