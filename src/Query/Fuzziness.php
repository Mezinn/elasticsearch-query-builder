<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query;

use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;

/**
 * The number of edits a term may differ by and still match.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/common-options.html#fuzziness
 */
final readonly class Fuzziness
{
    /**
     * @param 0|1|2|non-empty-string $value
     */
    private function __construct(
        public int|string $value,
    ) {}

    /**
     * No edits for terms of up to 2 characters, one for 3 to 5 characters, two for longer terms.
     */
    public static function auto(): self
    {
        return new self('AUTO');
    }

    /**
     * No edits below $low characters, one edit below $high characters, two edits from $high on.
     *
     * @throws ValueOutOfRangeException
     */
    public static function autoBetween(int $low, int $high): self
    {
        if ($low < 0) {
            throw ValueOutOfRangeException::negative('low term length of the fuzziness', $low);
        }

        if ($high <= $low) {
            throw ValueOutOfRangeException::notGreaterThan('high term length of the fuzziness', $high, $low);
        }

        return new self(sprintf('AUTO:%d,%d', $low, $high));
    }

    /**
     * @throws ValueOutOfRangeException
     */
    public static function edits(int $edits): self
    {
        if ($edits !== 0 && $edits !== 1 && $edits !== 2) {
            throw ValueOutOfRangeException::notBetween('number of edits', $edits, 0, 2);
        }

        return new self($edits);
    }
}
