<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket;

use DateTimeZone;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Aggregations;
use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyValueException;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;

/**
 * Buckets of a calendar or fixed interval over a date field.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/search-aggregations-bucket-datehistogram-aggregation.html
 */
final readonly class DateHistogramAggregation implements BucketAggregation
{
    /**
     * @param ?string $format the format of the bucket keys as strings, such as "yyyy-MM-dd"
     * @param ?DateTimeZone $timeZone the time zone bucket boundaries are computed in, UTC by default
     * @param list<BucketOrder> $order
     * @param ?bool $keyed return the buckets as an object keyed by the bucket key instead of a list
     *
     * @throws EmptyValueException
     * @throws ValueOutOfRangeException
     */
    public function __construct(
        private Field $field,
        private CalendarInterval|FixedInterval $interval,
        private ?string $format = null,
        private ?DateTimeZone $timeZone = null,
        private ?int $minDocCount = null,
        private array $order = [],
        private ?bool $keyed = null,
        private Aggregations $aggregations = new Aggregations(),
    ) {
        if ($format === '') {
            throw EmptyValueException::option('date format');
        }

        if ($minDocCount !== null && $minDocCount < 0) {
            throw ValueOutOfRangeException::negative('minimum document count', $minDocCount);
        }
    }

    public function withField(Field $field): self
    {
        return new self($field, $this->interval, $this->format, $this->timeZone, $this->minDocCount, $this->order, $this->keyed, $this->aggregations);
    }

    public function withInterval(CalendarInterval|FixedInterval $interval): self
    {
        return new self($this->field, $interval, $this->format, $this->timeZone, $this->minDocCount, $this->order, $this->keyed, $this->aggregations);
    }

    public function withFormat(?string $format): self
    {
        return new self($this->field, $this->interval, $format, $this->timeZone, $this->minDocCount, $this->order, $this->keyed, $this->aggregations);
    }

    public function withTimeZone(?DateTimeZone $timeZone): self
    {
        return new self($this->field, $this->interval, $this->format, $timeZone, $this->minDocCount, $this->order, $this->keyed, $this->aggregations);
    }

    public function withMinDocCount(?int $minDocCount): self
    {
        return new self($this->field, $this->interval, $this->format, $this->timeZone, $minDocCount, $this->order, $this->keyed, $this->aggregations);
    }

    /**
     * @param list<BucketOrder> $order
     */
    public function withOrder(array $order): self
    {
        return new self($this->field, $this->interval, $this->format, $this->timeZone, $this->minDocCount, $order, $this->keyed, $this->aggregations);
    }

    public function withKeyed(?bool $keyed): self
    {
        return new self($this->field, $this->interval, $this->format, $this->timeZone, $this->minDocCount, $this->order, $keyed, $this->aggregations);
    }

    public function withAggregations(Aggregations $aggregations): self
    {
        return new self($this->field, $this->interval, $this->format, $this->timeZone, $this->minDocCount, $this->order, $this->keyed, $aggregations);
    }

    public function aggregations(): Aggregations
    {
        return $this->aggregations;
    }

    /**
     * @return array{date_histogram: array{field: non-empty-string, calendar_interval?: value-of<CalendarInterval>, fixed_interval?: non-empty-string, format?: string, time_zone?: string, min_doc_count?: int, order?: non-empty-list<array<string, mixed>>, keyed?: bool}, aggs?: non-empty-array<non-empty-string, array<string, mixed>>}
     */
    public function toArray(): array
    {
        $dateHistogram = $this->interval instanceof CalendarInterval
            ? ['field' => $this->field->name, 'calendar_interval' => $this->interval->value]
            : ['field' => $this->field->name, 'fixed_interval' => $this->interval->toJsonValue()];

        if ($this->format !== null) {
            $dateHistogram['format'] = $this->format;
        }

        if ($this->timeZone !== null) {
            $dateHistogram['time_zone'] = $this->timeZone->getName();
        }

        if ($this->minDocCount !== null) {
            $dateHistogram['min_doc_count'] = $this->minDocCount;
        }

        if ($this->order !== []) {
            $dateHistogram['order'] = array_map(static fn(BucketOrder $order): array => $order->toArray(), $this->order);
        }

        if ($this->keyed !== null) {
            $dateHistogram['keyed'] = $this->keyed;
        }

        $aggregation = ['date_histogram' => $dateHistogram];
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
