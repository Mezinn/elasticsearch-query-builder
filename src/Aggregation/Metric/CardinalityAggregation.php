<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Aggregation\Metric;

use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;

/**
 * An approximate count of the distinct values of a field.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/search-aggregations-metrics-cardinality-aggregation.html
 */
final readonly class CardinalityAggregation implements MetricAggregation
{
    private const int MAXIMUM_PRECISION_THRESHOLD = 40_000;

    /**
     * @param ?int $precisionThreshold below this count the result is close to exact; up to 40 000
     * @param int|float|string|bool|null $missing the value of documents without one; by default they are ignored
     *
     * @throws ValueOutOfRangeException
     */
    public function __construct(
        private Field $field,
        private ?int $precisionThreshold = null,
        private int|float|string|bool|null $missing = null,
    ) {
        if ($precisionThreshold !== null && ($precisionThreshold < 0 || $precisionThreshold > self::MAXIMUM_PRECISION_THRESHOLD)) {
            throw ValueOutOfRangeException::notBetween('precision threshold', $precisionThreshold, 0, self::MAXIMUM_PRECISION_THRESHOLD);
        }
    }

    public function withField(Field $field): self
    {
        return new self($field, $this->precisionThreshold, $this->missing);
    }

    public function withPrecisionThreshold(?int $precisionThreshold): self
    {
        return new self($this->field, $precisionThreshold, $this->missing);
    }

    public function withMissing(int|float|string|bool|null $missing): self
    {
        return new self($this->field, $this->precisionThreshold, $missing);
    }

    /**
     * @return array{cardinality: array{field: non-empty-string, precision_threshold?: int, missing?: int|float|string|bool}}
     */
    public function toArray(): array
    {
        $cardinality = ['field' => $this->field->name];

        if ($this->precisionThreshold !== null) {
            $cardinality['precision_threshold'] = $this->precisionThreshold;
        }

        if ($this->missing !== null) {
            $cardinality['missing'] = $this->missing;
        }

        return ['cardinality' => $cardinality];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
