<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore;

use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;

/**
 * Multiplies the result of a score function. Scores must not be negative, so neither may the weight.
 */
final readonly class Weight
{
    public float $value;

    /**
     * @throws ValueOutOfRangeException
     */
    public function __construct(float $value)
    {
        if (!is_finite($value)) {
            throw ValueOutOfRangeException::notFinite('weight');
        }

        if ($value < 0) {
            throw ValueOutOfRangeException::negative('weight', $value);
        }

        $this->value = $value;
    }
}
