<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query\TermLevel;

use DateTimeZone;
use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyValueException;
use Mezinn\ElasticsearchQueryBuilder\Exception\InvalidRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Query\Boost;
use Mezinn\ElasticsearchQueryBuilder\Query\QueryName;

/**
 * Matches documents whose field lies between the bounds: "gt" or "gte" below, "lt" or "lte" above.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/query-dsl-range-query.html
 */
final readonly class RangeQuery implements TermLevelQuery
{
    /**
     * @param ?string $format the date format of string bounds, such as "yyyy-MM-dd"
     *
     * @throws InvalidRangeException
     * @throws EmptyValueException
     */
    public function __construct(
        private Field $field,
        private ?RangeBound $lowerBound = null,
        private ?RangeBound $upperBound = null,
        private ?string $format = null,
        private ?RangeRelation $relation = null,
        private ?DateTimeZone $timeZone = null,
        private ?Boost $boost = null,
        private ?QueryName $name = null,
    ) {
        $owner = sprintf('A range query on "%s"', $field->name);

        if ($lowerBound === null && $upperBound === null) {
            throw InvalidRangeException::unbounded($owner);
        }

        if ($lowerBound !== null && $upperBound !== null && $lowerBound->excludesEverythingUpTo($upperBound)) {
            throw InvalidRangeException::empty($owner);
        }

        if ($format === '') {
            throw EmptyValueException::option('date format');
        }
    }

    public function withField(Field $field): self
    {
        return new self($field, $this->lowerBound, $this->upperBound, $this->format, $this->relation, $this->timeZone, $this->boost, $this->name);
    }

    public function withLowerBound(?RangeBound $lowerBound): self
    {
        return new self($this->field, $lowerBound, $this->upperBound, $this->format, $this->relation, $this->timeZone, $this->boost, $this->name);
    }

    public function withUpperBound(?RangeBound $upperBound): self
    {
        return new self($this->field, $this->lowerBound, $upperBound, $this->format, $this->relation, $this->timeZone, $this->boost, $this->name);
    }

    public function withFormat(?string $format): self
    {
        return new self($this->field, $this->lowerBound, $this->upperBound, $format, $this->relation, $this->timeZone, $this->boost, $this->name);
    }

    public function withRelation(?RangeRelation $relation): self
    {
        return new self($this->field, $this->lowerBound, $this->upperBound, $this->format, $relation, $this->timeZone, $this->boost, $this->name);
    }

    public function withTimeZone(?DateTimeZone $timeZone): self
    {
        return new self($this->field, $this->lowerBound, $this->upperBound, $this->format, $this->relation, $timeZone, $this->boost, $this->name);
    }

    public function withBoost(?Boost $boost): self
    {
        return new self($this->field, $this->lowerBound, $this->upperBound, $this->format, $this->relation, $this->timeZone, $boost, $this->name);
    }

    public function withName(?QueryName $name): self
    {
        return new self($this->field, $this->lowerBound, $this->upperBound, $this->format, $this->relation, $this->timeZone, $this->boost, $name);
    }

    /**
     * @return array{range: non-empty-array<non-empty-string, array{gt?: int|float|string, gte?: int|float|string, lt?: int|float|string, lte?: int|float|string, format?: string, relation?: value-of<RangeRelation>, time_zone?: string, boost?: float, _name?: non-empty-string}>}
     */
    public function toArray(): array
    {
        $range = [];

        if ($this->lowerBound !== null) {
            $range[$this->lowerBound->inclusive ? 'gte' : 'gt'] = $this->lowerBound->toJsonValue();
        }

        if ($this->upperBound !== null) {
            $range[$this->upperBound->inclusive ? 'lte' : 'lt'] = $this->upperBound->toJsonValue();
        }

        if ($this->format !== null) {
            $range['format'] = $this->format;
        }

        if ($this->relation !== null) {
            $range['relation'] = $this->relation->value;
        }

        if ($this->timeZone !== null) {
            $range['time_zone'] = $this->timeZone->getName();
        }

        if ($this->boost !== null) {
            $range['boost'] = $this->boost->value;
        }

        if ($this->name !== null) {
            $range['_name'] = $this->name->value;
        }

        return ['range' => [$this->field->name => $range]];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
