<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query\Compound;

use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyCollectionException;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Query\Boost;
use Mezinn\ElasticsearchQueryBuilder\Query\Query;
use Mezinn\ElasticsearchQueryBuilder\Query\QueryName;

/**
 * Matches documents that match any of the queries and scores them by the best one.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/query-dsl-dis-max-query.html
 */
final readonly class DisMaxQuery implements CompoundQuery
{
    /** @var non-empty-list<Query> */
    private array $queries;

    /**
     * @param list<Query> $queries
     * @param ?float $tieBreaker how much the scores of the other matching queries add, from 0.0 to 1.0
     *
     * @throws EmptyCollectionException
     * @throws ValueOutOfRangeException
     */
    public function __construct(
        array $queries,
        private ?float $tieBreaker = null,
        private ?Boost $boost = null,
        private ?QueryName $name = null,
    ) {
        if ($queries === []) {
            throw EmptyCollectionException::needsOne('A dis_max query', 'query');
        }

        if ($tieBreaker !== null && ($tieBreaker < 0.0 || $tieBreaker > 1.0)) {
            throw ValueOutOfRangeException::notBetween('tie breaker', $tieBreaker, 0.0, 1.0);
        }

        $this->queries = $queries;
    }

    /**
     * @param list<Query> $queries
     */
    public function withQueries(array $queries): self
    {
        return new self($queries, $this->tieBreaker, $this->boost, $this->name);
    }

    public function withTieBreaker(?float $tieBreaker): self
    {
        return new self($this->queries, $tieBreaker, $this->boost, $this->name);
    }

    public function withBoost(?Boost $boost): self
    {
        return new self($this->queries, $this->tieBreaker, $boost, $this->name);
    }

    public function withName(?QueryName $name): self
    {
        return new self($this->queries, $this->tieBreaker, $this->boost, $name);
    }

    /**
     * @return array{dis_max: array{queries: non-empty-list<array<string, mixed>>, tie_breaker?: float, boost?: float, _name?: non-empty-string}}
     */
    public function toArray(): array
    {
        $disMax = ['queries' => array_map(static fn(Query $query): array => $query->toArray(), $this->queries)];

        if ($this->tieBreaker !== null) {
            $disMax['tie_breaker'] = $this->tieBreaker;
        }

        if ($this->boost !== null) {
            $disMax['boost'] = $this->boost->value;
        }

        if ($this->name !== null) {
            $disMax['_name'] = $this->name->value;
        }

        return ['dis_max' => $disMax];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
