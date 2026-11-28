<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Response\Aggregation;

use Mezinn\ElasticsearchQueryBuilder\Exception\UnexpectedResponseException;
use Mezinn\ElasticsearchQueryBuilder\Response\JsonObject;

/**
 * One bucket with its document count and the results of its sub-aggregations.
 */
final readonly class Bucket
{
    /**
     * Keys of a bucket that are not sub-aggregations.
     */
    private const array OWN_KEYS = [
        'key',
        'key_as_string',
        'doc_count',
        'doc_count_error_upper_bound',
        'from',
        'from_as_string',
        'to',
        'to_as_string',
        'meta',
    ];

    /**
     * @param int|float|string|null $key the value the bucket stands for; null for the single bucket of a filter or nested aggregation
     * @param ?string $keyAsString the key in the format of the field, such as a date
     */
    private function __construct(
        public int|float|string|null $key,
        public ?string $keyAsString,
        public int $docCount,
        public AggregationResults $aggregations,
    ) {}

    /**
     * @internal
     *
     * @throws UnexpectedResponseException
     */
    public static function fromJson(JsonObject $bucket, int|float|string|null $key): self
    {
        return new self(
            $key,
            $bucket->optionalString('key_as_string'),
            $bucket->int('doc_count'),
            AggregationResults::fromJson($bucket->without(self::OWN_KEYS)),
        );
    }
}
