<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Response\Aggregation;

use ArrayIterator;
use Countable;
use IteratorAggregate;
use Mezinn\ElasticsearchQueryBuilder\Exception\UnexpectedResponseException;
use Mezinn\ElasticsearchQueryBuilder\Response\JsonObject;

/**
 * The buckets of a multi-bucket aggregation, such as terms or date_histogram, in response order.
 * Keyed buckets, as filters and "keyed" aggregations return them, take their key from the object key.
 *
 * @implements IteratorAggregate<int, Bucket>
 */
final readonly class Buckets implements IteratorAggregate, Countable
{
    /**
     * @param list<Bucket> $buckets
     * @param ?int $sumOtherDocCount how many documents fell into buckets beyond the size of a terms aggregation
     */
    private function __construct(
        public array $buckets,
        public ?int $sumOtherDocCount,
    ) {}

    /**
     * @internal
     *
     * @throws UnexpectedResponseException
     */
    public static function fromJson(JsonObject $aggregation): self
    {
        $buckets = [];

        if ($aggregation->isList('buckets')) {
            foreach ($aggregation->listOfObjects('buckets') as $bucket) {
                $buckets[] = Bucket::fromJson($bucket, self::key($bucket));
            }
        } else {
            foreach ($aggregation->object('buckets')->objects() as $key => $bucket) {
                $buckets[] = Bucket::fromJson($bucket, $key);
            }
        }

        return new self($buckets, $aggregation->has('sum_other_doc_count') ? $aggregation->int('sum_other_doc_count') : null);
    }

    /**
     * @throws UnexpectedResponseException
     */
    public function withKey(int|float|string $key): Bucket
    {
        foreach ($this->buckets as $bucket) {
            if ($bucket->key === $key) {
                return $bucket;
            }
        }

        throw UnexpectedResponseException::missing(sprintf('buckets.%s', $key));
    }

    /**
     * @return list<int|float|string|null>
     */
    public function keys(): array
    {
        return array_map(static fn(Bucket $bucket): int|float|string|null => $bucket->key, $this->buckets);
    }

    /**
     * @return ArrayIterator<int, Bucket>
     */
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->buckets);
    }

    public function count(): int
    {
        return count($this->buckets);
    }

    /**
     * Range buckets have a key only when they are named.
     *
     * @throws UnexpectedResponseException
     */
    private static function key(JsonObject $bucket): int|float|string|null
    {
        if (!$bucket->has('key')) {
            return null;
        }

        $key = $bucket->scalar('key');

        return is_bool($key) ? throw UnexpectedResponseException::type($bucket->pathOf('key'), 'a number or a string', $key) : $key;
    }
}
