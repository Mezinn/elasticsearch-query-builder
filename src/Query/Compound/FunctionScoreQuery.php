<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query\Compound;

use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyCollectionException;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Query\Boost;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\BoostMode;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\ScoreFunction;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\ScoreMode;
use Mezinn\ElasticsearchQueryBuilder\Query\Query;
use Mezinn\ElasticsearchQueryBuilder\Query\QueryName;

/**
 * Changes the scores of the documents a query matches with score functions.
 * Without a query it scores all documents.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/query-dsl-function-score-query.html
 */
final readonly class FunctionScoreQuery implements CompoundQuery
{
    /** @var non-empty-list<ScoreFunction> */
    private array $functions;

    /**
     * @param list<ScoreFunction> $functions
     * @param ?float $maxBoost the upper limit of the combined function score
     * @param ?float $minScore documents with a lower final score do not match
     *
     * @throws EmptyCollectionException
     * @throws ValueOutOfRangeException
     */
    public function __construct(
        private ?Query $query,
        array $functions,
        private ?ScoreMode $scoreMode = null,
        private ?BoostMode $boostMode = null,
        private ?float $maxBoost = null,
        private ?float $minScore = null,
        private ?Boost $boost = null,
        private ?QueryName $name = null,
    ) {
        if ($functions === []) {
            throw EmptyCollectionException::needsOne('A function_score query', 'function');
        }

        if ($maxBoost !== null && !is_finite($maxBoost)) {
            throw ValueOutOfRangeException::notFinite('maximum boost');
        }

        if ($maxBoost !== null && $maxBoost < 0) {
            throw ValueOutOfRangeException::negative('maximum boost', $maxBoost);
        }

        if ($minScore !== null && !is_finite($minScore)) {
            throw ValueOutOfRangeException::notFinite('minimum score');
        }

        if ($minScore !== null && $minScore < 0) {
            throw ValueOutOfRangeException::negative('minimum score', $minScore);
        }

        $this->functions = $functions;
    }

    public function withQuery(?Query $query): self
    {
        return new self($query, $this->functions, $this->scoreMode, $this->boostMode, $this->maxBoost, $this->minScore, $this->boost, $this->name);
    }

    /**
     * @param list<ScoreFunction> $functions
     */
    public function withFunctions(array $functions): self
    {
        return new self($this->query, $functions, $this->scoreMode, $this->boostMode, $this->maxBoost, $this->minScore, $this->boost, $this->name);
    }

    public function withScoreMode(?ScoreMode $scoreMode): self
    {
        return new self($this->query, $this->functions, $scoreMode, $this->boostMode, $this->maxBoost, $this->minScore, $this->boost, $this->name);
    }

    public function withBoostMode(?BoostMode $boostMode): self
    {
        return new self($this->query, $this->functions, $this->scoreMode, $boostMode, $this->maxBoost, $this->minScore, $this->boost, $this->name);
    }

    public function withMaxBoost(?float $maxBoost): self
    {
        return new self($this->query, $this->functions, $this->scoreMode, $this->boostMode, $maxBoost, $this->minScore, $this->boost, $this->name);
    }

    public function withMinScore(?float $minScore): self
    {
        return new self($this->query, $this->functions, $this->scoreMode, $this->boostMode, $this->maxBoost, $minScore, $this->boost, $this->name);
    }

    public function withBoost(?Boost $boost): self
    {
        return new self($this->query, $this->functions, $this->scoreMode, $this->boostMode, $this->maxBoost, $this->minScore, $boost, $this->name);
    }

    public function withName(?QueryName $name): self
    {
        return new self($this->query, $this->functions, $this->scoreMode, $this->boostMode, $this->maxBoost, $this->minScore, $this->boost, $name);
    }

    /**
     * @return array{function_score: array{query?: array<string, mixed>, functions: non-empty-list<array<string, mixed>>, score_mode?: value-of<ScoreMode>, boost_mode?: value-of<BoostMode>, max_boost?: float, min_score?: float, boost?: float, _name?: non-empty-string}}
     */
    public function toArray(): array
    {
        $functionScore = [];

        if ($this->query !== null) {
            $functionScore['query'] = $this->query->toArray();
        }

        $functionScore['functions'] = array_map(static fn(ScoreFunction $function): array => $function->toArray(), $this->functions);

        if ($this->scoreMode !== null) {
            $functionScore['score_mode'] = $this->scoreMode->value;
        }

        if ($this->boostMode !== null) {
            $functionScore['boost_mode'] = $this->boostMode->value;
        }

        if ($this->maxBoost !== null) {
            $functionScore['max_boost'] = $this->maxBoost;
        }

        if ($this->minScore !== null) {
            $functionScore['min_score'] = $this->minScore;
        }

        if ($this->boost !== null) {
            $functionScore['boost'] = $this->boost->value;
        }

        if ($this->name !== null) {
            $functionScore['_name'] = $this->name->value;
        }

        return ['function_score' => $functionScore];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
