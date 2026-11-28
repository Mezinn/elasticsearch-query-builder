<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query\TermLevel;

use DateTimeInterface;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;

/**
 * One end of a range. Strings pass through as they are, so date math such as "now-1d/d" works.
 */
final readonly class RangeBound
{
    /**
     * @throws ValueOutOfRangeException
     */
    private function __construct(
        public int|float|string|DateTimeInterface $value,
        public bool $inclusive,
    ) {
        if (is_float($value) && !is_finite($value)) {
            throw ValueOutOfRangeException::notFinite('range bound');
        }
    }

    /**
     * @throws ValueOutOfRangeException
     */
    public static function inclusive(int|float|string|DateTimeInterface $value): self
    {
        return new self($value, true);
    }

    /**
     * @throws ValueOutOfRangeException
     */
    public static function exclusive(int|float|string|DateTimeInterface $value): self
    {
        return new self($value, false);
    }

    /**
     * @return int|float|string dates in RFC 3339 with milliseconds, which Elasticsearch parses by default
     */
    public function toJsonValue(): int|float|string
    {
        return $this->value instanceof DateTimeInterface
            ? $this->value->format(DateTimeInterface::RFC3339_EXTENDED)
            : $this->value;
    }

    /**
     * Whether no value lies between this lower bound and the given upper bound.
     * Strings are never compared: they may hold date math or formats only Elasticsearch understands.
     */
    public function excludesEverythingUpTo(self $upper): bool
    {
        $lower = $this->value;
        $upperValue = $upper->value;

        $comparable = (is_int($lower) || is_float($lower)) && (is_int($upperValue) || is_float($upperValue))
            || $lower instanceof DateTimeInterface && $upperValue instanceof DateTimeInterface;

        if (!$comparable) {
            return false;
        }

        $order = $lower <=> $upperValue;

        return $order > 0 || $order === 0 && !($this->inclusive && $upper->inclusive);
    }
}
