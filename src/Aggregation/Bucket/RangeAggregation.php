<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket;

use Mezinn\ElasticsearchQueryBuilder\Aggregation\Aggregations;
use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyCollectionException;
use Mezinn\ElasticsearchQueryBuilder\Field;

/**
 * One bucket per range of a numeric field. Ranges may overlap.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/search-aggregations-bucket-range-aggregation.html
 */
final readonly class RangeAggregation implements BucketAggregation
{
    /** @var non-empty-list<BucketRange> */
    private array $ranges;

    /**
     * @param list<BucketRange> $ranges
     * @param ?bool $keyed return the buckets as an object keyed by the bucket key instead of a list
     *
     * @throws EmptyCollectionException
     */
    public function __construct(
        private Field $field,
        array $ranges,
        private ?bool $keyed = null,
        private Aggregations $aggregations = new Aggregations(),
    ) {
        if ($ranges === []) {
            throw EmptyCollectionException::needsOne(sprintf('A range aggregation on "%s"', $field->name), 'range');
        }

        $this->ranges = $ranges;
    }

    public function withField(Field $field): self
    {
        return new self($field, $this->ranges, $this->keyed, $this->aggregations);
    }

    /**
     * @param list<BucketRange> $ranges
     */
    public function withRanges(array $ranges): self
    {
        return new self($this->field, $ranges, $this->keyed, $this->aggregations);
    }

    public function withKeyed(?bool $keyed): self
    {
        return new self($this->field, $this->ranges, $keyed, $this->aggregations);
    }

    public function withAggregations(Aggregations $aggregations): self
    {
        return new self($this->field, $this->ranges, $this->keyed, $aggregations);
    }

    public function aggregations(): Aggregations
    {
        return $this->aggregations;
    }

    /**
     * @return array{range: array{field: non-empty-string, ranges: non-empty-list<array<string, mixed>>, keyed?: bool}, aggs?: non-empty-array<non-empty-string, array<string, mixed>>}
     */
    public function toArray(): array
    {
        $range = [
            'field' => $this->field->name,
            'ranges' => array_map(static fn(BucketRange $range): array => $range->toArray(), $this->ranges),
        ];

        if ($this->keyed !== null) {
            $range['keyed'] = $this->keyed;
        }

        $aggregation = ['range' => $range];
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
