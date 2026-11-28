<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query\Builder;

use Mezinn\ElasticsearchQueryBuilder\Exception\InvalidNameException;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Query\Boost;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\BoolQuery;
use Mezinn\ElasticsearchQueryBuilder\Query\MinimumShouldMatch;
use Mezinn\ElasticsearchQueryBuilder\Query\Query;
use Mezinn\ElasticsearchQueryBuilder\Query\QueryName;

/**
 * Adds clauses to a bool query one by one. Each clause method appends to its clause.
 */
final class BoolQueryBuilder implements QueryBuilder
{
    /** @var list<Query> */
    private array $must = [];

    /** @var list<Query> */
    private array $filter = [];

    /** @var list<Query> */
    private array $should = [];

    /** @var list<Query> */
    private array $mustNot = [];

    private ?MinimumShouldMatch $minimumShouldMatch = null;

    private ?Boost $boost = null;

    private ?QueryName $name = null;

    private function __construct() {}

    public static function create(): self
    {
        return new self();
    }

    /**
     * Documents must match these queries, which add to the score.
     */
    public function must(Query|QueryBuilder ...$queries): self
    {
        $builder = clone $this;
        $builder->must = [...$this->must, ...self::buildAll($queries)];

        return $builder;
    }

    /**
     * Documents must match these queries, which do not add to the score.
     */
    public function filter(Query|QueryBuilder ...$queries): self
    {
        $builder = clone $this;
        $builder->filter = [...$this->filter, ...self::buildAll($queries)];

        return $builder;
    }

    /**
     * Documents should match these queries; each match adds to the score.
     */
    public function should(Query|QueryBuilder ...$queries): self
    {
        $builder = clone $this;
        $builder->should = [...$this->should, ...self::buildAll($queries)];

        return $builder;
    }

    /**
     * Documents must not match these queries.
     */
    public function mustNot(Query|QueryBuilder ...$queries): self
    {
        $builder = clone $this;
        $builder->mustNot = [...$this->mustNot, ...self::buildAll($queries)];

        return $builder;
    }

    public function minimumShouldMatch(MinimumShouldMatch $minimumShouldMatch): self
    {
        $builder = clone $this;
        $builder->minimumShouldMatch = $minimumShouldMatch;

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

    public function build(): BoolQuery
    {
        return new BoolQuery($this->must, $this->filter, $this->should, $this->mustNot, $this->minimumShouldMatch, $this->boost, $this->name);
    }

    /**
     * @param array<Query|QueryBuilder> $queries
     *
     * @return list<Query>
     */
    private static function buildAll(array $queries): array
    {
        return array_values(array_map(static fn(Query|QueryBuilder $query): Query => $query instanceof QueryBuilder ? $query->build() : $query, $queries));
    }
}
