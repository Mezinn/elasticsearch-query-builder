<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query\Joining;

use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Query\Boost;
use Mezinn\ElasticsearchQueryBuilder\Query\Query;
use Mezinn\ElasticsearchQueryBuilder\Query\QueryName;

/**
 * Matches documents with at least one nested object at the path that matches the query.
 * Fields in the query are written in full, such as "variants.color".
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/query-dsl-nested-query.html
 */
final readonly class NestedQuery implements JoiningQuery
{
    /**
     * @param ?bool $ignoreUnmapped match nothing instead of failing on indices without the path
     */
    public function __construct(
        private Field $path,
        private Query $query,
        private ?ScoreMode $scoreMode = null,
        private ?bool $ignoreUnmapped = null,
        private ?Boost $boost = null,
        private ?QueryName $name = null,
    ) {}

    public function withPath(Field $path): self
    {
        return new self($path, $this->query, $this->scoreMode, $this->ignoreUnmapped, $this->boost, $this->name);
    }

    public function withQuery(Query $query): self
    {
        return new self($this->path, $query, $this->scoreMode, $this->ignoreUnmapped, $this->boost, $this->name);
    }

    public function withScoreMode(?ScoreMode $scoreMode): self
    {
        return new self($this->path, $this->query, $scoreMode, $this->ignoreUnmapped, $this->boost, $this->name);
    }

    public function withIgnoreUnmapped(?bool $ignoreUnmapped): self
    {
        return new self($this->path, $this->query, $this->scoreMode, $ignoreUnmapped, $this->boost, $this->name);
    }

    public function withBoost(?Boost $boost): self
    {
        return new self($this->path, $this->query, $this->scoreMode, $this->ignoreUnmapped, $boost, $this->name);
    }

    public function withName(?QueryName $name): self
    {
        return new self($this->path, $this->query, $this->scoreMode, $this->ignoreUnmapped, $this->boost, $name);
    }

    /**
     * @return array{nested: array{path: non-empty-string, query: array<string, mixed>, score_mode?: value-of<ScoreMode>, ignore_unmapped?: bool, boost?: float, _name?: non-empty-string}}
     */
    public function toArray(): array
    {
        $nested = ['path' => $this->path->name, 'query' => $this->query->toArray()];

        if ($this->scoreMode !== null) {
            $nested['score_mode'] = $this->scoreMode->value;
        }

        if ($this->ignoreUnmapped !== null) {
            $nested['ignore_unmapped'] = $this->ignoreUnmapped;
        }

        if ($this->boost !== null) {
            $nested['boost'] = $this->boost->value;
        }

        if ($this->name !== null) {
            $nested['_name'] = $this->name->value;
        }

        return ['nested' => $nested];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
