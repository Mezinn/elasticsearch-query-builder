<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Aggregation\Metric;

use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;

/**
 * The lowest value of a numeric field.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/search-aggregations-metrics-min-aggregation.html
 */
final readonly class MinAggregation implements MetricAggregation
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
     * @return array{min: array{field: non-empty-string, missing?: float}}
     */
    public function toArray(): array
    {
        $min = ['field' => $this->field->name];

        if ($this->missing !== null) {
            $min['missing'] = $this->missing;
        }

        return ['min' => $min];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
