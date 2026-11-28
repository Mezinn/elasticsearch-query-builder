<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query;

use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;

/**
 * Multiplies the relevance score of a query. 1.0 is neutral, values below 1.0 decrease the score.
 */
final readonly class Boost
{
    public float $value;

    /**
     * @throws ValueOutOfRangeException
     */
    public function __construct(float $value)
    {
        if (!is_finite($value)) {
            throw ValueOutOfRangeException::notFinite('boost');
        }

        if ($value < 0) {
            throw ValueOutOfRangeException::negative('boost', $value);
        }

        $this->value = $value;
    }
}
