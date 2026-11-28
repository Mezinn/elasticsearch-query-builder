<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query\Builder;

use DateTimeInterface;
use DateTimeZone;
use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyValueException;
use Mezinn\ElasticsearchQueryBuilder\Exception\InvalidFieldException;
use Mezinn\ElasticsearchQueryBuilder\Exception\InvalidNameException;
use Mezinn\ElasticsearchQueryBuilder\Exception\InvalidRangeException;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Query\Boost;
use Mezinn\ElasticsearchQueryBuilder\Query\QueryName;
use Mezinn\ElasticsearchQueryBuilder\Query\TermLevel\RangeBound;
use Mezinn\ElasticsearchQueryBuilder\Query\TermLevel\RangeQuery;
use Mezinn\ElasticsearchQueryBuilder\Query\TermLevel\RangeRelation;

/**
 * Sets the bounds of a range query one by one. A new lower or upper bound replaces the old one;
 * the range is checked when built.
 */
final class RangeQueryBuilder implements QueryBuilder
{
    private ?RangeBound $lowerBound = null;

    private ?RangeBound $upperBound = null;

    private ?string $format = null;

    private ?RangeRelation $relation = null;

    private ?DateTimeZone $timeZone = null;

    private ?Boost $boost = null;

    private ?QueryName $name = null;

    private function __construct(
        private readonly Field $field,
    ) {}

    /**
     * @throws InvalidFieldException
     */
    public static function create(string $field): self
    {
        return new self(new Field($field));
    }

    /**
     * @throws ValueOutOfRangeException
     */
    public function greaterThan(int|float|string|DateTimeInterface $value): self
    {
        $builder = clone $this;
        $builder->lowerBound = RangeBound::exclusive($value);

        return $builder;
    }

    /**
     * @throws ValueOutOfRangeException
     */
    public function greaterThanOrEqualTo(int|float|string|DateTimeInterface $value): self
    {
        $builder = clone $this;
        $builder->lowerBound = RangeBound::inclusive($value);

        return $builder;
    }

    /**
     * @throws ValueOutOfRangeException
     */
    public function lessThan(int|float|string|DateTimeInterface $value): self
    {
        $builder = clone $this;
        $builder->upperBound = RangeBound::exclusive($value);

        return $builder;
    }

    /**
     * @throws ValueOutOfRangeException
     */
    public function lessThanOrEqualTo(int|float|string|DateTimeInterface $value): self
    {
        $builder = clone $this;
        $builder->upperBound = RangeBound::inclusive($value);

        return $builder;
    }

    /**
     * @param string $format the date format of string bounds, such as "yyyy-MM-dd"
     */
    public function format(string $format): self
    {
        $builder = clone $this;
        $builder->format = $format;

        return $builder;
    }

    public function relation(RangeRelation $relation): self
    {
        $builder = clone $this;
        $builder->relation = $relation;

        return $builder;
    }

    public function timeZone(DateTimeZone $timeZone): self
    {
        $builder = clone $this;
        $builder->timeZone = $timeZone;

        return $builder;
    }

    /**
     * @throws ValueOutOfRangeException
     */
    public function boost(float $boost): self
    {
        $builder = clone $this;
        $builder->boost = new Boost($boost);

        return $builder;
    }

    /**
     * @throws InvalidNameException
     */
    public function name(string $name): self
    {
        $builder = clone $this;
        $builder->name = new QueryName($name);

        return $builder;
    }

    /**
     * @throws InvalidRangeException
     * @throws EmptyValueException
     */
    public function build(): RangeQuery
    {
        return new RangeQuery($this->field, $this->lowerBound, $this->upperBound, $this->format, $this->relation, $this->timeZone, $this->boost, $this->name);
    }
}
