<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query\Compound;

use Mezinn\ElasticsearchQueryBuilder\Query\Boost;
use Mezinn\ElasticsearchQueryBuilder\Query\MinimumShouldMatch;
use Mezinn\ElasticsearchQueryBuilder\Query\Query;
use Mezinn\ElasticsearchQueryBuilder\Query\QueryName;
use stdClass;

/**
 * Combines queries: "must" and "should" clauses score, "filter" and "must_not" clauses only match.
 * A bool query without clauses matches every document.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/query-dsl-bool-query.html
 */
final readonly class BoolQuery implements CompoundQuery
{
    /**
     * @param list<Query> $must
     * @param list<Query> $filter
     * @param list<Query> $should
     * @param list<Query> $mustNot
     */
    public function __construct(
        private array $must = [],
        private array $filter = [],
        private array $should = [],
        private array $mustNot = [],
        private ?MinimumShouldMatch $minimumShouldMatch = null,
        private ?Boost $boost = null,
        private ?QueryName $name = null,
    ) {}

    /**
     * @param list<Query> $must
     */
    public function withMust(array $must): self
    {
        return new self($must, $this->filter, $this->should, $this->mustNot, $this->minimumShouldMatch, $this->boost, $this->name);
    }

    /**
     * @param list<Query> $filter
     */
    public function withFilter(array $filter): self
    {
        return new self($this->must, $filter, $this->should, $this->mustNot, $this->minimumShouldMatch, $this->boost, $this->name);
    }

    /**
     * @param list<Query> $should
     */
    public function withShould(array $should): self
    {
        return new self($this->must, $this->filter, $should, $this->mustNot, $this->minimumShouldMatch, $this->boost, $this->name);
    }

    /**
     * @param list<Query> $mustNot
     */
    public function withMustNot(array $mustNot): self
    {
        return new self($this->must, $this->filter, $this->should, $mustNot, $this->minimumShouldMatch, $this->boost, $this->name);
    }

    public function withMinimumShouldMatch(?MinimumShouldMatch $minimumShouldMatch): self
    {
        return new self($this->must, $this->filter, $this->should, $this->mustNot, $minimumShouldMatch, $this->boost, $this->name);
    }

    public function withBoost(?Boost $boost): self
    {
        return new self($this->must, $this->filter, $this->should, $this->mustNot, $this->minimumShouldMatch, $boost, $this->name);
    }

    public function withName(?QueryName $name): self
    {
        return new self($this->must, $this->filter, $this->should, $this->mustNot, $this->minimumShouldMatch, $this->boost, $name);
    }

    /**
     * @return array{bool: stdClass|array{must?: non-empty-list<array<string, mixed>>, filter?: non-empty-list<array<string, mixed>>, should?: non-empty-list<array<string, mixed>>, must_not?: non-empty-list<array<string, mixed>>, minimum_should_match?: int|string, boost?: float, _name?: non-empty-string}}
     */
    public function toArray(): array
    {
        $bool = [];

        if ($this->must !== []) {
            $bool['must'] = array_map(static fn(Query $query): array => $query->toArray(), $this->must);
        }

        if ($this->filter !== []) {
            $bool['filter'] = array_map(static fn(Query $query): array => $query->toArray(), $this->filter);
        }

        if ($this->should !== []) {
            $bool['should'] = array_map(static fn(Query $query): array => $query->toArray(), $this->should);
        }

        if ($this->mustNot !== []) {
            $bool['must_not'] = array_map(static fn(Query $query): array => $query->toArray(), $this->mustNot);
        }

        if ($this->minimumShouldMatch !== null) {
            $bool['minimum_should_match'] = $this->minimumShouldMatch->value;
        }

        if ($this->boost !== null) {
            $bool['boost'] = $this->boost->value;
        }

        if ($this->name !== null) {
            $bool['_name'] = $this->name->value;
        }

        return ['bool' => $bool === [] ? new stdClass() : $bool];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
