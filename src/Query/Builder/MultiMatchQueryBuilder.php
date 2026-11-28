<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query\Builder;

use Mezinn\ElasticsearchQueryBuilder\Exception\DuplicateKeyException;
use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyCollectionException;
use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyValueException;
use Mezinn\ElasticsearchQueryBuilder\Exception\IncompatibleOptionsException;
use Mezinn\ElasticsearchQueryBuilder\Exception\InvalidFieldException;
use Mezinn\ElasticsearchQueryBuilder\Exception\InvalidNameException;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\FieldPattern;
use Mezinn\ElasticsearchQueryBuilder\Query\Boost;
use Mezinn\ElasticsearchQueryBuilder\Query\BoostedField;
use Mezinn\ElasticsearchQueryBuilder\Query\FullText\MultiMatchQuery;
use Mezinn\ElasticsearchQueryBuilder\Query\FullText\MultiMatchType;
use Mezinn\ElasticsearchQueryBuilder\Query\Fuzziness;
use Mezinn\ElasticsearchQueryBuilder\Query\MinimumShouldMatch;
use Mezinn\ElasticsearchQueryBuilder\Query\Operator;
use Mezinn\ElasticsearchQueryBuilder\Query\QueryName;
use Mezinn\ElasticsearchQueryBuilder\Query\ZeroTermsQuery;

/**
 * Adds the fields of a multi_match query one by one, each with its own boost.
 */
final class MultiMatchQueryBuilder implements QueryBuilder
{
    /** @var list<BoostedField> */
    private array $fields = [];

    private ?MultiMatchType $type = null;

    private ?Operator $operator = null;

    private ?MinimumShouldMatch $minimumShouldMatch = null;

    private ?Fuzziness $fuzziness = null;

    private ?float $tieBreaker = null;

    private ?string $analyzer = null;

    private ?ZeroTermsQuery $zeroTermsQuery = null;

    private ?Boost $boost = null;

    private ?QueryName $name = null;

    private function __construct(
        private readonly string $query,
    ) {}

    public static function create(string $query): self
    {
        return new self($query);
    }

    /**
     * @param string $field a field or a pattern such as "title.*"
     *
     * @throws InvalidFieldException
     * @throws ValueOutOfRangeException
     */
    public function field(string $field, ?float $boost = null): self
    {
        $builder = clone $this;
        $builder->fields = [...$this->fields, new BoostedField(new FieldPattern($field), $boost === null ? null : new Boost($boost))];

        return $builder;
    }

    public function type(MultiMatchType $type): self
    {
        $builder = clone $this;
        $builder->type = $type;

        return $builder;
    }

    public function operator(Operator $operator): self
    {
        $builder = clone $this;
        $builder->operator = $operator;

        return $builder;
    }

    public function minimumShouldMatch(MinimumShouldMatch $minimumShouldMatch): self
    {
        $builder = clone $this;
        $builder->minimumShouldMatch = $minimumShouldMatch;

        return $builder;
    }

    public function fuzziness(Fuzziness $fuzziness): self
    {
        $builder = clone $this;
        $builder->fuzziness = $fuzziness;

        return $builder;
    }

    public function tieBreaker(float $tieBreaker): self
    {
        $builder = clone $this;
        $builder->tieBreaker = $tieBreaker;

        return $builder;
    }

    public function analyzer(string $analyzer): self
    {
        $builder = clone $this;
        $builder->analyzer = $analyzer;

        return $builder;
    }

    public function zeroTermsQuery(ZeroTermsQuery $zeroTermsQuery): self
    {
        $builder = clone $this;
        $builder->zeroTermsQuery = $zeroTermsQuery;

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
     * @throws EmptyCollectionException
     * @throws DuplicateKeyException
     * @throws IncompatibleOptionsException
     * @throws ValueOutOfRangeException
     * @throws EmptyValueException
     */
    public function build(): MultiMatchQuery
    {
        return new MultiMatchQuery(
            $this->query,
            $this->fields,
            $this->type,
            $this->operator,
            $this->minimumShouldMatch,
            $this->fuzziness,
            $this->tieBreaker,
            $this->analyzer,
            $this->zeroTermsQuery,
            $this->boost,
            $this->name,
        );
    }
}
