<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder;

use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;

/**
 * The number of hits, buckets or suggestions to return.
 */
final readonly class Size
{
    /** @var non-negative-int */
    public int $value;

    /**
     * @throws ValueOutOfRangeException
     */
    public function __construct(int $value)
    {
        if ($value < 0) {
            throw ValueOutOfRangeException::negative('size', $value);
        }

        $this->value = $value;
    }
}
