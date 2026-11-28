<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query\FullText;

use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyValueException;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Query\Boost;
use Mezinn\ElasticsearchQueryBuilder\Query\QueryName;
use Mezinn\ElasticsearchQueryBuilder\Query\ZeroTermsQuery;

/**
 * Matches documents that contain the terms of the text in the same order.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/query-dsl-match-query-phrase.html
 */
final readonly class MatchPhraseQuery implements FullTextQuery
{
    /**
     * @param ?int $slop how many positions the terms may move and still match
     *
     * @throws ValueOutOfRangeException
     * @throws EmptyValueException
     */
    public function __construct(
        private Field $field,
        private string $query,
        private ?int $slop = null,
        private ?string $analyzer = null,
        private ?ZeroTermsQuery $zeroTermsQuery = null,
        private ?Boost $boost = null,
        private ?QueryName $name = null,
    ) {
        if ($slop !== null && $slop < 0) {
            throw ValueOutOfRangeException::negative('slop', $slop);
        }

        if ($analyzer === '') {
            throw EmptyValueException::option('analyzer');
        }
    }

    public function withField(Field $field): self
    {
        return new self($field, $this->query, $this->slop, $this->analyzer, $this->zeroTermsQuery, $this->boost, $this->name);
    }

    public function withQuery(string $query): self
    {
        return new self($this->field, $query, $this->slop, $this->analyzer, $this->zeroTermsQuery, $this->boost, $this->name);
    }

    public function withSlop(?int $slop): self
    {
        return new self($this->field, $this->query, $slop, $this->analyzer, $this->zeroTermsQuery, $this->boost, $this->name);
    }

    public function withAnalyzer(?string $analyzer): self
    {
        return new self($this->field, $this->query, $this->slop, $analyzer, $this->zeroTermsQuery, $this->boost, $this->name);
    }

    public function withZeroTermsQuery(?ZeroTermsQuery $zeroTermsQuery): self
    {
        return new self($this->field, $this->query, $this->slop, $this->analyzer, $zeroTermsQuery, $this->boost, $this->name);
    }

    public function withBoost(?Boost $boost): self
    {
        return new self($this->field, $this->query, $this->slop, $this->analyzer, $this->zeroTermsQuery, $boost, $this->name);
    }

    public function withName(?QueryName $name): self
    {
        return new self($this->field, $this->query, $this->slop, $this->analyzer, $this->zeroTermsQuery, $this->boost, $name);
    }

    /**
     * @return array{match_phrase: non-empty-array<non-empty-string, array{query: string, slop?: int, analyzer?: string, zero_terms_query?: value-of<ZeroTermsQuery>, boost?: float, _name?: non-empty-string}>}
     */
    public function toArray(): array
    {
        $matchPhrase = ['query' => $this->query];

        if ($this->slop !== null) {
            $matchPhrase['slop'] = $this->slop;
        }

        if ($this->analyzer !== null) {
            $matchPhrase['analyzer'] = $this->analyzer;
        }

        if ($this->zeroTermsQuery !== null) {
            $matchPhrase['zero_terms_query'] = $this->zeroTermsQuery->value;
        }

        if ($this->boost !== null) {
            $matchPhrase['boost'] = $this->boost->value;
        }

        if ($this->name !== null) {
            $matchPhrase['_name'] = $this->name->value;
        }

        return ['match_phrase' => [$this->field->name => $matchPhrase]];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
