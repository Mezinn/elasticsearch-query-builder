<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket;

use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyValueException;
use Mezinn\ElasticsearchQueryBuilder\Node;
use Mezinn\ElasticsearchQueryBuilder\Sort\SortOrder;

/**
 * One entry of the "order" of a terms or histogram aggregation.
 */
final readonly class BucketOrder implements Node
{
    /**
     * @param non-empty-string $key
     */
    private function __construct(
        private string $key,
        private SortOrder $order,
    ) {}

    public static function byCount(SortOrder $order): self
    {
        return new self('_count', $order);
    }

    public static function byKey(SortOrder $order): self
    {
        return new self('_key', $order);
    }

    /**
     * @param string $path the name of a single-value metric sub-aggregation, or a path such as "stats.avg"
     *
     * @throws EmptyValueException
     */
    public static function byAggregation(string $path, SortOrder $order): self
    {
        if ($path === '') {
            throw EmptyValueException::option('aggregation path of the bucket order');
        }

        return new self($path, $order);
    }

    /**
     * @return non-empty-array<non-empty-string, value-of<SortOrder>>
     */
    public function toArray(): array
    {
        return [$this->key => $this->order->value];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
