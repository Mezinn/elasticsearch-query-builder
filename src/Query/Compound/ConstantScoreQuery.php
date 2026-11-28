<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query\Compound;

use Mezinn\ElasticsearchQueryBuilder\Query\Boost;
use Mezinn\ElasticsearchQueryBuilder\Query\Query;
use Mezinn\ElasticsearchQueryBuilder\Query\QueryName;

/**
 * Runs the query as a filter and gives every match the same score: the boost, 1.0 by default.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/query-dsl-constant-score-query.html
 */
final readonly class ConstantScoreQuery implements CompoundQuery
{
    public function __construct(
        private Query $filter,
        private ?Boost $boost = null,
        private ?QueryName $name = null,
    ) {}

    public function withFilter(Query $filter): self
    {
        return new self($filter, $this->boost, $this->name);
    }

    public function withBoost(?Boost $boost): self
    {
        return new self($this->filter, $boost, $this->name);
    }

    public function withName(?QueryName $name): self
    {
        return new self($this->filter, $this->boost, $name);
    }

    /**
     * @return array{constant_score: array{filter: array<string, mixed>, boost?: float, _name?: non-empty-string}}
     */
    public function toArray(): array
    {
        $constantScore = ['filter' => $this->filter->toArray()];

        if ($this->boost !== null) {
            $constantScore['boost'] = $this->boost->value;
        }

        if ($this->name !== null) {
            $constantScore['_name'] = $this->name->value;
        }

        return ['constant_score' => $constantScore];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
