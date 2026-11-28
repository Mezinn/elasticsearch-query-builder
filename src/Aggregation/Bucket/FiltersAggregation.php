<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket;

use Mezinn\ElasticsearchQueryBuilder\Aggregation\Aggregations;
use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyCollectionException;
use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyValueException;
use Mezinn\ElasticsearchQueryBuilder\Exception\InvalidNameException;
use Mezinn\ElasticsearchQueryBuilder\Query\Query;

/**
 * One bucket per filter, keyed by name. A document can fall into several buckets.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/search-aggregations-bucket-filters-aggregation.html
 */
final readonly class FiltersAggregation implements BucketAggregation
{
    /** @var non-empty-array<non-empty-string, Query> */
    private array $filters;

    /**
     * @param array<array-key, Query> $filters the filters by bucket key
     * @param ?string $otherBucketKey adds a bucket under this key for the documents no filter matches
     *
     * @throws EmptyCollectionException
     * @throws InvalidNameException
     * @throws EmptyValueException
     */
    public function __construct(
        array $filters,
        private ?string $otherBucketKey = null,
        private Aggregations $aggregations = new Aggregations(),
    ) {
        $named = [];

        foreach ($filters as $key => $filter) {
            if (!is_string($key) || $key === '') {
                throw InvalidNameException::bucket((string) $key);
            }

            $named[$key] = $filter;
        }

        if ($named === []) {
            throw EmptyCollectionException::needsOne('A filters aggregation', 'filter');
        }

        if ($otherBucketKey === '') {
            throw EmptyValueException::option('other bucket key');
        }

        $this->filters = $named;
    }

    /**
     * @param array<array-key, Query> $filters
     */
    public function withFilters(array $filters): self
    {
        return new self($filters, $this->otherBucketKey, $this->aggregations);
    }

    public function withOtherBucketKey(?string $otherBucketKey): self
    {
        return new self($this->filters, $otherBucketKey, $this->aggregations);
    }

    public function withAggregations(Aggregations $aggregations): self
    {
        return new self($this->filters, $this->otherBucketKey, $aggregations);
    }

    public function aggregations(): Aggregations
    {
        return $this->aggregations;
    }

    /**
     * @return array{filters: array{filters: non-empty-array<non-empty-string, array<string, mixed>>, other_bucket_key?: string}, aggs?: non-empty-array<non-empty-string, array<string, mixed>>}
     */
    public function toArray(): array
    {
        $filters = ['filters' => array_map(static fn(Query $filter): array => $filter->toArray(), $this->filters)];

        if ($this->otherBucketKey !== null) {
            $filters['other_bucket_key'] = $this->otherBucketKey;
        }

        $aggregation = ['filters' => $filters];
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
