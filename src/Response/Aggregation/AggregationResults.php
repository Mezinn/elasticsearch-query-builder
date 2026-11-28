<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Response\Aggregation;

use Generator;
use Mezinn\ElasticsearchQueryBuilder\Exception\DuplicateKeyException;
use Mezinn\ElasticsearchQueryBuilder\Exception\UnexpectedResponseException;
use Mezinn\ElasticsearchQueryBuilder\Response\JsonObject;

/**
 * The results of aggregations by name: of a response, or of the sub-aggregations of a bucket.
 *
 * A result is read when asked for, as the kind of result the caller names, so the results
 * of aggregations nobody reads are never parsed.
 */
final readonly class AggregationResults
{
    private function __construct(
        private JsonObject $results,
    ) {}

    /**
     * @internal
     */
    public static function fromJson(JsonObject $results): self
    {
        return new self($results);
    }

    public function has(string $name): bool
    {
        return $this->results->has($name);
    }

    /**
     * @return list<string>
     */
    public function names(): array
    {
        return $this->results->keys();
    }

    /**
     * The buckets of a multi-bucket aggregation, such as terms, histogram or filters.
     *
     * @throws UnexpectedResponseException
     */
    public function buckets(string $name): Buckets
    {
        return Buckets::fromJson($this->results->object($name));
    }

    /**
     * The single bucket of a filter or nested aggregation.
     *
     * @throws UnexpectedResponseException
     */
    public function bucket(string $name): Bucket
    {
        return Bucket::fromJson($this->results->object($name), null);
    }

    /**
     * The result of a single-value metric aggregation, such as avg, sum or cardinality.
     *
     * @throws UnexpectedResponseException
     */
    public function metric(string $name): Metric
    {
        return Metric::fromJson($this->results->object($name));
    }

    /**
     * Walks down nested aggregations, any number of levels deep, and returns one path per
     * bucket of the last level. Single-bucket levels, such as filter and nested aggregations,
     * take part in the path with a bucket whose key is null.
     *
     *     foreach ($results->walk('categories', 'brands', 'colors') as $path) {
     *         [$category, $brand, $color] = array_values($path->keys());
     *         $count = $path->leaf()->docCount;
     *     }
     *
     * @return Generator<int, BucketPath>
     *
     * @throws DuplicateKeyException
     * @throws UnexpectedResponseException
     */
    public function walk(string $aggregation, string ...$aggregations): Generator
    {
        $names = [$aggregation, ...array_values($aggregations)];

        $walked = [];

        foreach ($names as $name) {
            if (in_array($name, $walked, true)) {
                throw DuplicateKeyException::in('the aggregations to walk', $name);
            }

            $walked[] = $name;
        }

        return self::descend($this, $names, []);
    }

    /**
     * @param non-empty-list<string> $names
     * @param array<string, Bucket> $parents
     *
     * @return Generator<int, BucketPath>
     *
     * @throws UnexpectedResponseException
     */
    private static function descend(self $results, array $names, array $parents): Generator
    {
        $name = array_shift($names);

        foreach ($results->bucketsOf($name) as $bucket) {
            $path = [...$parents, $name => $bucket];

            if ($names === []) {
                yield new BucketPath($path);

                continue;
            }

            foreach (self::descend($bucket->aggregations, $names, $path) as $descendant) {
                yield $descendant;
            }
        }
    }

    /**
     * @return list<Bucket>
     *
     * @throws UnexpectedResponseException
     */
    private function bucketsOf(string $name): array
    {
        $result = $this->results->object($name);

        return match (true) {
            $result->has('buckets') => Buckets::fromJson($result)->buckets,
            $result->has('doc_count') => [Bucket::fromJson($result, null)],
            default => throw UnexpectedResponseException::type($this->results->pathOf($name), 'a bucket aggregation', $result->toArray()),
        };
    }
}
