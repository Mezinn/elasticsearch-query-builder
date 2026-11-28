<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket;

use Mezinn\ElasticsearchQueryBuilder\Aggregation\Aggregations;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;

/**
 * Buckets of a fixed width over a numeric field.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/search-aggregations-bucket-histogram-aggregation.html
 */
final readonly class HistogramAggregation implements BucketAggregation
{
    /**
     * @param ?float $offset shifts the bucket boundaries, which start at 0 by default
     * @param list<BucketOrder> $order
     * @param ?bool $keyed return the buckets as an object keyed by the bucket key instead of a list
     *
     * @throws ValueOutOfRangeException
     */
    public function __construct(
        private Field $field,
        private float $interval,
        private ?float $offset = null,
        private ?int $minDocCount = null,
        private array $order = [],
        private ?bool $keyed = null,
        private ?float $missing = null,
        private Aggregations $aggregations = new Aggregations(),
    ) {
        if (!is_finite($interval) || $interval <= 0) {
            throw ValueOutOfRangeException::notPositive('histogram interval', $interval);
        }

        if ($offset !== null && !is_finite($offset)) {
            throw ValueOutOfRangeException::notFinite('histogram offset');
        }

        if ($minDocCount !== null && $minDocCount < 0) {
            throw ValueOutOfRangeException::negative('minimum document count', $minDocCount);
        }

        if ($missing !== null && !is_finite($missing)) {
            throw ValueOutOfRangeException::notFinite('missing value');
        }
    }

    public function withField(Field $field): self
    {
        return new self($field, $this->interval, $this->offset, $this->minDocCount, $this->order, $this->keyed, $this->missing, $this->aggregations);
    }

    public function withInterval(float $interval): self
    {
        return new self($this->field, $interval, $this->offset, $this->minDocCount, $this->order, $this->keyed, $this->missing, $this->aggregations);
    }

    public function withOffset(?float $offset): self
    {
        return new self($this->field, $this->interval, $offset, $this->minDocCount, $this->order, $this->keyed, $this->missing, $this->aggregations);
    }

    public function withMinDocCount(?int $minDocCount): self
    {
        return new self($this->field, $this->interval, $this->offset, $minDocCount, $this->order, $this->keyed, $this->missing, $this->aggregations);
    }

    /**
     * @param list<BucketOrder> $order
     */
    public function withOrder(array $order): self
    {
        return new self($this->field, $this->interval, $this->offset, $this->minDocCount, $order, $this->keyed, $this->missing, $this->aggregations);
    }

    public function withKeyed(?bool $keyed): self
    {
        return new self($this->field, $this->interval, $this->offset, $this->minDocCount, $this->order, $keyed, $this->missing, $this->aggregations);
    }

    public function withMissing(?float $missing): self
    {
        return new self($this->field, $this->interval, $this->offset, $this->minDocCount, $this->order, $this->keyed, $missing, $this->aggregations);
    }

    public function withAggregations(Aggregations $aggregations): self
    {
        return new self($this->field, $this->interval, $this->offset, $this->minDocCount, $this->order, $this->keyed, $this->missing, $aggregations);
    }

    public function aggregations(): Aggregations
    {
        return $this->aggregations;
    }

    /**
     * @return array{histogram: array{field: non-empty-string, interval: float, offset?: float, min_doc_count?: int, order?: non-empty-list<array<string, mixed>>, keyed?: bool, missing?: float}, aggs?: non-empty-array<non-empty-string, array<string, mixed>>}
     */
    public function toArray(): array
    {
        $histogram = ['field' => $this->field->name, 'interval' => $this->interval];

        if ($this->offset !== null) {
            $histogram['offset'] = $this->offset;
        }

        if ($this->minDocCount !== null) {
            $histogram['min_doc_count'] = $this->minDocCount;
        }

        if ($this->order !== []) {
            $histogram['order'] = array_map(static fn(BucketOrder $order): array => $order->toArray(), $this->order);
        }

        if ($this->keyed !== null) {
            $histogram['keyed'] = $this->keyed;
        }

        if ($this->missing !== null) {
            $histogram['missing'] = $this->missing;
        }

        $aggregation = ['histogram' => $histogram];
        $aggregations = $this->aggregations->toArray();

        if ($aggregations !== []) {
            $aggregation['aggs'] = $aggregations;
        }

        return $aggregation;
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
