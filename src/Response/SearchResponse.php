<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Response;

use Mezinn\ElasticsearchQueryBuilder\Exception\UnexpectedResponseException;
use Mezinn\ElasticsearchQueryBuilder\Response\Aggregation\AggregationResults;

/**
 * The decoded body of a search response, read strictly: a value of an unexpected type fails
 * with its JSON path instead of turning up later as a wrong result.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/search-search.html#search-api-response-body
 */
final readonly class SearchResponse
{
    private function __construct(
        public int $took,
        public bool $timedOut,
        public Hits $hits,
        public AggregationResults $aggregations,
    ) {}

    /**
     * @param array<array-key, mixed> $response the body as json_decode($body, true) returns it
     *
     * @throws UnexpectedResponseException
     */
    public static function fromArray(array $response): self
    {
        $body = JsonObject::from($response, '');

        return new self(
            $body->int('took'),
            $body->bool('timed_out'),
            Hits::fromJson($body->object('hits')),
            AggregationResults::fromJson($body->optionalObject('aggregations')),
        );
    }
}
