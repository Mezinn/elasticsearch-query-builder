<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Sort;

/**
 * Where documents without a value for the sort field go.
 */
final readonly class Missing
{
    private function __construct(
        public int|float|string|bool $value,
    ) {}

    public static function first(): self
    {
        return new self('_first');
    }

    public static function last(): self
    {
        return new self('_last');
    }

    /**
     * Sorts documents without a value as if they had this one.
     */
    public static function as(int|float|string|bool $value): self
    {
        return new self($value);
    }
}
