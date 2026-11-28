<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Response\Aggregation;

use Mezinn\ElasticsearchQueryBuilder\Exception\UnexpectedResponseException;
use Mezinn\ElasticsearchQueryBuilder\Response\JsonObject;

/**
 * The result of a single-value metric aggregation, such as avg or cardinality.
 */
final readonly class Metric
{
    /**
     * @param ?float $value null when no document of the bucket had a value
     * @param ?string $valueAsString the value in the format of the field, such as a date
     */
    private function __construct(
        public ?float $value,
        public ?string $valueAsString,
    ) {}

    /**
     * @internal
     *
     * @throws UnexpectedResponseException
     */
    public static function fromJson(JsonObject $metric): self
    {
        if (!$metric->has('value')) {
            throw UnexpectedResponseException::missing($metric->pathOf('value'));
        }

        return new self($metric->optionalFloat('value'), $metric->optionalString('value_as_string'));
    }
}
