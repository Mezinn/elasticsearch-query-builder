<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Aggregation\Metric;

use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;

/**
 * The average of a numeric field.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/search-aggregations-metrics-avg-aggregation.html
 */
final readonly class AvgAggregation implements MetricAggregation
{
    /**
     * @param ?float $missing the value of documents without one; by default they are ignored
     *
     * @throws ValueOutOfRangeException
     */
    public function __construct(
        private Field $field,
        private ?float $missing = null,
    ) {
        if ($missing !== null && !is_finite($missing)) {
            throw ValueOutOfRangeException::notFinite('missing value');
        }
    }

    public function withField(Field $field): self
    {
        return new self($field, $this->missing);
    }

    public function withMissing(?float $missing): self
    {
        return new self($this->field, $missing);
    }

    /**
     * @return array{avg: array{field: non-empty-string, missing?: float}}
     */
    public function toArray(): array
    {
        $avg = ['field' => $this->field->name];

        if ($this->missing !== null) {
            $avg['missing'] = $this->missing;
        }

        return ['avg' => $avg];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
