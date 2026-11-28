<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket;

use Mezinn\ElasticsearchQueryBuilder\Aggregation\Aggregations;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Size;

/**
 * One bucket per distinct value of a field, the most frequent first by default.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/search-aggregations-bucket-terms-aggregation.html
 */
final readonly class TermsAggregation implements BucketAggregation
{
    /**
     * @param ?Size $size how many buckets to return, 10 by default
     * @param ?int $minDocCount buckets with fewer documents are left out; 0 returns empty buckets too
     * @param list<BucketOrder> $order
     * @param int|float|string|bool|null $missing the bucket of documents without a value; by default they are left out
     *
     * @throws ValueOutOfRangeException
     */
    public function __construct(
        private Field $field,
        private ?Size $size = null,
        private ?int $minDocCount = null,
        private array $order = [],
        private int|float|string|bool|null $missing = null,
        private Aggregations $aggregations = new Aggregations(),
    ) {
        if ($size !== null && $size->value === 0) {
            throw ValueOutOfRangeException::notPositive('size of a terms aggregation', 0);
        }

        if ($minDocCount !== null && $minDocCount < 0) {
            throw ValueOutOfRangeException::negative('minimum document count', $minDocCount);
        }
    }

    public function withField(Field $field): self
    {
        return new self($field, $this->size, $this->minDocCount, $this->order, $this->missing, $this->aggregations);
    }

    public function withSize(?Size $size): self
    {
        return new self($this->field, $size, $this->minDocCount, $this->order, $this->missing, $this->aggregations);
    }

    public function withMinDocCount(?int $minDocCount): self
    {
        return new self($this->field, $this->size, $minDocCount, $this->order, $this->missing, $this->aggregations);
    }

    /**
     * @param list<BucketOrder> $order
     */
    public function withOrder(array $order): self
    {
        return new self($this->field, $this->size, $this->minDocCount, $order, $this->missing, $this->aggregations);
    }

    public function withMissing(int|float|string|bool|null $missing): self
    {
        return new self($this->field, $this->size, $this->minDocCount, $this->order, $missing, $this->aggregations);
    }

    public function withAggregations(Aggregations $aggregations): self
    {
        return new self($this->field, $this->size, $this->minDocCount, $this->order, $this->missing, $aggregations);
    }

    public function aggregations(): Aggregations
    {
        return $this->aggregations;
    }

    /**
     * @return array{terms: array{field: non-empty-string, size?: int, min_doc_count?: int, order?: non-empty-list<array<string, mixed>>, missing?: int|float|string|bool}, aggs?: non-empty-array<non-empty-string, array<string, mixed>>}
     */
    public function toArray(): array
    {
        $terms = ['field' => $this->field->name];

        if ($this->size !== null) {
            $terms['size'] = $this->size->value;
        }

        if ($this->minDocCount !== null) {
            $terms['min_doc_count'] = $this->minDocCount;
        }

        if ($this->order !== []) {
            $terms['order'] = array_map(static fn(BucketOrder $order): array => $order->toArray(), $this->order);
        }

        if ($this->missing !== null) {
            $terms['missing'] = $this->missing;
        }

        $aggregation = ['terms' => $terms];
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
