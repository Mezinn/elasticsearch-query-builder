<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Response\Aggregation;

use Mezinn\ElasticsearchQueryBuilder\Exception\UnexpectedResponseException;

/**
 * One way down nested aggregations: a bucket of every level, by aggregation name.
 * AggregationResults::walk() returns one path per bucket of the last level.
 */
final readonly class BucketPath
{
    /**
     * @param non-empty-array<string, Bucket> $buckets from the outermost aggregation to the innermost
     */
    public function __construct(
        private array $buckets,
    ) {}

    /**
     * @throws UnexpectedResponseException
     */
    public function bucket(string $aggregation): Bucket
    {
        return $this->buckets[$aggregation] ?? throw UnexpectedResponseException::missing($aggregation);
    }

    /**
     * The bucket of the innermost aggregation, with its document count and sub-aggregations.
     */
    public function leaf(): Bucket
    {
        $buckets = $this->buckets;

        return array_pop($buckets);
    }

    /**
     * The key of the bucket of every level, by aggregation name.
     *
     * @return non-empty-array<string, int|float|string|null>
     */
    public function keys(): array
    {
        return array_map(static fn(Bucket $bucket): int|float|string|null => $bucket->key, $this->buckets);
    }
}
