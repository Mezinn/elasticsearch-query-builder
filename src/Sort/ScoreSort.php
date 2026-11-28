<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Sort;

/**
 * Sorts by relevance, the best match first unless the order says otherwise.
 */
final readonly class ScoreSort implements Sort
{
    public function __construct(
        private SortOrder $order = SortOrder::Descending,
    ) {}

    public function withOrder(SortOrder $order): self
    {
        return new self($order);
    }

    /**
     * @return array{_score: array{order: value-of<SortOrder>}}
     */
    public function toArray(): array
    {
        return ['_score' => ['order' => $this->order->value]];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
