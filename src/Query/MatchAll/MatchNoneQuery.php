<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query\MatchAll;

use Mezinn\ElasticsearchQueryBuilder\Query\Query;
use Mezinn\ElasticsearchQueryBuilder\Query\QueryName;
use stdClass;

/**
 * Matches no documents.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/query-dsl-match-all-query.html#query-dsl-match-none-query
 */
final readonly class MatchNoneQuery implements Query
{
    public function __construct(
        private ?QueryName $name = null,
    ) {}

    public function withName(?QueryName $name): self
    {
        return new self($name);
    }

    /**
     * @return array{match_none: stdClass|array{_name: non-empty-string}}
     */
    public function toArray(): array
    {
        return ['match_none' => $this->name === null ? new stdClass() : ['_name' => $this->name->value]];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
