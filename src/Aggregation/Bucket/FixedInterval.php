<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket;

use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;

/**
 * A fixed interval of a date histogram, such as 90 minutes, written as "90m".
 */
final readonly class FixedInterval
{
    /** @var positive-int */
    public int $amount;

    /**
     * @throws ValueOutOfRangeException
     */
    public function __construct(
        int $amount,
        public TimeUnit $unit,
    ) {
        if ($amount < 1) {
            throw ValueOutOfRangeException::notPositive('fixed interval', $amount);
        }

        $this->amount = $amount;
    }

    public function withAmount(int $amount): self
    {
        return new self($amount, $this->unit);
    }

    public function withUnit(TimeUnit $unit): self
    {
        return new self($this->amount, $unit);
    }

    /**
     * @return non-empty-string
     */
    public function toJsonValue(): string
    {
        return $this->amount . $this->unit->value;
    }
}
