<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket;

use Mezinn\ElasticsearchQueryBuilder\Aggregation\Aggregations;
use Mezinn\ElasticsearchQueryBuilder\Query\Query;

/**
 * A single bucket of the documents that match the filter.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/search-aggregations-bucket-filter-aggregation.html
 */
final readonly class FilterAggregation implements BucketAggregation
{
    public function __construct(
        private Query $filter,
        private Aggregations $aggregations = new Aggregations(),
    ) {}

    public function withFilter(Query $filter): self
    {
        return new self($filter, $this->aggregations);
    }

    public function withAggregations(Aggregations $aggregations): self
    {
        return new self($this->filter, $aggregations);
    }

    public function aggregations(): Aggregations
    {
        return $this->aggregations;
    }

    /**
     * @return array{filter: array<string, mixed>, aggs?: non-empty-array<non-empty-string, array<string, mixed>>}
     */
    public function toArray(): array
    {
        $aggregation = ['filter' => $this->filter->toArray()];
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
