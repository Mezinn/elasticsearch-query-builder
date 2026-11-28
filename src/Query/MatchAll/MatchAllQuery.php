<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query\MatchAll;

use Mezinn\ElasticsearchQueryBuilder\Query\Boost;
use Mezinn\ElasticsearchQueryBuilder\Query\Query;
use Mezinn\ElasticsearchQueryBuilder\Query\QueryName;
use stdClass;

/**
 * Matches every document with a score of 1.0, or of the boost.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/query-dsl-match-all-query.html
 */
final readonly class MatchAllQuery implements Query
{
    public function __construct(
        private ?Boost $boost = null,
        private ?QueryName $name = null,
    ) {}

    public function withBoost(?Boost $boost): self
    {
        return new self($boost, $this->name);
    }

    public function withName(?QueryName $name): self
    {
        return new self($this->boost, $name);
    }

    /**
     * @return array{match_all: stdClass|array{boost?: float, _name?: non-empty-string}}
     */
    public function toArray(): array
    {
        $matchAll = [];

        if ($this->boost !== null) {
            $matchAll['boost'] = $this->boost->value;
        }

        if ($this->name !== null) {
            $matchAll['_name'] = $this->name->value;
        }

        return ['match_all' => $matchAll === [] ? new stdClass() : $matchAll];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
