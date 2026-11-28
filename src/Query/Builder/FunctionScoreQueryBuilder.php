<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query\Builder;

use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyCollectionException;
use Mezinn\ElasticsearchQueryBuilder\Exception\InvalidNameException;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Query\Boost;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\BoostMode;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\ScoreFunction;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\ScoreMode;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScoreQuery;
use Mezinn\ElasticsearchQueryBuilder\Query\Query;
use Mezinn\ElasticsearchQueryBuilder\Query\QueryName;

/**
 * Adds the score functions of a function_score query one by one.
 */
final class FunctionScoreQueryBuilder implements QueryBuilder
{
    /** @var list<ScoreFunction> */
    private array $functions = [];

    private ?ScoreMode $scoreMode = null;

    private ?BoostMode $boostMode = null;

    private ?float $maxBoost = null;

    private ?float $minScore = null;

    private ?Boost $boost = null;

    private ?QueryName $name = null;

    private function __construct(
        private readonly ?Query $query,
    ) {}

    /**
     * @param Query|QueryBuilder|null $query the documents to score; all documents without one
     */
    public static function create(Query|QueryBuilder|null $query = null): self
    {
        return new self($query instanceof QueryBuilder ? $query->build() : $query);
    }

    public function function(ScoreFunction ...$functions): self
    {
        $builder = clone $this;
        $builder->functions = [...$this->functions, ...array_values($functions)];

        return $builder;
    }

    public function scoreMode(ScoreMode $scoreMode): self
    {
        $builder = clone $this;
        $builder->scoreMode = $scoreMode;

        return $builder;
    }

    public function boostMode(BoostMode $boostMode): self
    {
        $builder = clone $this;
        $builder->boostMode = $boostMode;

        return $builder;
    }

    public function maxBoost(float $maxBoost): self
    {
        $builder = clone $this;
        $builder->maxBoost = $maxBoost;

        return $builder;
    }

    public function minScore(float $minScore): self
    {
        $builder = clone $this;
        $builder->minScore = $minScore;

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
     * @throws ValueOutOfRangeException
     */
    public function build(): FunctionScoreQuery
    {
        return new FunctionScoreQuery($this->query, $this->functions, $this->scoreMode, $this->boostMode, $this->maxBoost, $this->minScore, $this->boost, $this->name);
    }
}
