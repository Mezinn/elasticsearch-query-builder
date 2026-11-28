<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Sort;

/**
 * Sorts by index order: the cheapest sort, for when the order does not matter, as in deep paging.
 */
final readonly class DocSort implements Sort
{
    public function __construct(
        private SortOrder $order = SortOrder::Ascending,
    ) {}

    public function withOrder(SortOrder $order): self
    {
        return new self($order);
    }

    /**
     * @return array{_doc: array{order: value-of<SortOrder>}}
     */
    public function toArray(): array
    {
        return ['_doc' => ['order' => $this->order->value]];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
